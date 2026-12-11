# CLAUDE.md — Tradewind-backbone: secure hybrid SD-WAN lab (school project)

You are assisting a 2-person student team building a virtual lab over 4 weeks.
Answer in the language the user writes in (French or English). Be concrete: give exact CLI/config,
file paths and verification commands. One step at a time.

## 1. Project goal
Fictional company **Tradewind** (logistics): 1 headquarters (HQ), 2 branches, 1 customer web app in a public cloud.
Build and prove a resilient, secure, monitored hybrid WAN:
- IPsec hub-and-spoke (HQ = hub), FortiGate SD-WAN with 2 WAN links, SLA probes, automatic failover
- HQ high availability: two-tier HQ (D030) — FortiGate edge **FG-HQ** (IPsec hub, SD-WAN) + OPNsense **FW-HQ-01/02**
  active/passive (CARP + pfsync) for the internal zones. (FortiGate HA cluster impossible with the free licence.)
- OPNsense on Proxmox at branch 2, IPsec interoperable with FortiGate
- Cloud VM (free tier) linked to HQ by IPsec, web app behind a WAF (Nginx + ModSecurity + OWASP CRS)
- Security: zones, default-deny, IPS, AV, web filtering, SSL VPN, admin/read-only roles, MFA, hardening
- SOC: **Wazuh Cloud** (managed SaaS, 14-day trial — D043; the on-prem SRV-WAZUH OVA is abandoned): agents connect out over
  the Internet (TCP 1514/1515), firewall syslog goes through one local rsyslog relay + agent per site; attacks from Kali
  must be detected. Runbook: `docs/plan/wazuh-cloud.md`
- Out of scope: EVE-NG, GNS3, Palo Alto, Cisco ASA, physical gear, paid licences

## 2. Platforms and constraints
- VMware Workstation (main lab) + Proxmox VE (nested VM) ; FortiGate-VM, OPNsense, Wazuh Cloud (D043), Kali,
  Windows Server 2022 Standard eval (SRV-AD, D012), Debian 13 trixie (D011)
- VMware Workstation on Windows only has VMnet0–VMnet19 (D015). The VMnet *number* may differ on a machine;
  subnets/roles of section 4 never change, and VMnet2/VMnet3 keep their numbers on both machines.
  VMnet8 (NAT) is local to each machine and its subnet may differ (D014).
- All devices: timezone Africa/Casablanca, **except FortiGates = UTC** (D018); all sync NTP from INET-RTR (chrony) at
  203.0.113.1 (D013); English UI recommended.
- FortiGates: stay on 7.4.13 build 2933 with auto-firmware-upgrade disabled (D019); DNS 8.8.8.8 / 1.1.1.1 cleartext (D020);
  DHCP servers with vci-match disabled (D023); console keyboard = US layout (D022).
- Debian VMs: standard user `labadmin` on every new VM, both machines (the installer refuses `admin`; INET-RTR's
  `meriem` was renamed `labadmin` on 2026-12-06, so every Debian VM now uses `labadmin`) — D027, `docs/debian-standard.md`.
- FortiGate troubleshooting: if forwarded traffic is silently dropped, first check `get system status | grep -i license`
  (EVAL licence "Invalid" when FortiGuard is unreachable → re-enter vm-license-options, `execute vm-license`) — D026.
- FortiOS: stay on 7.4.x (SSL VPN tunnel mode removed from 7.6.3)
- FortiGate trial licence is very limited (few interfaces/policies/routes, weak crypto). If a command fails
  because of licence limits, say so explicitly and propose a workaround; an academic licence is being requested.
- Zero budget: cloud free tier only, delete cloud resources after the demo.

## 3. Two machines, two members (split by site)
| | Machine 1 — Member 1: **Niama** | Machine 2 — Member 2: **Meriem** (GitHub `meriembarhi`) |
|---|---|---|
| Sites | HQ (hub, HA, central security, SOC) | Simulated Internet, Branch 1, Branch 2, Cloud, Attacker |
| VMs | FG-HQ (FortiGate edge), FW-HQ-01, FW-HQ-02 (OPNsense HA pair, D030), SRV-AD (full VM, Windows Server 2022 Standard eval), SRV-WEB-DMZ, PC-HQ, HQ syslog relay (host to decide — D043; SRV-WAZUH OVA dropped), ZeroTier bridge VM (Debian) | INET router (INET-RTR, Debian 13 VM), FG-A1, PC-A1 (minimal Linux VM, no desktop), Proxmox VM (OPNsense VM 100; **VPN-B2 VM 104**, Debian + strongSwan, D040; LXC: LXC-WEB, LXC-DNS, **PC-A2**), **KALI VM** (existing Kali VM, reused) |
- Only WAN1 (VMnet2) and WAN2 (VMnet3) are shared between machines, extended over the Internet
  with **ZeroTier in Layer-2 bridge mode** (Machine 1: small Debian "bridge" VM; Machine 2: the INET router
  bridges ens33/ens34 as br-wan1/br-wan2). One ZeroTier network `tradewind-wan` (88c5b1f3396b0b17) carrying WAN1/WAN2 in
  **VXLAN** (vxlan10 = WAN1, vxlan20 = WAN2, ZeroTier IPs 10.139.151.1/.2 — D037, `shared/zerotier.md`; the free plan drops
  802.1Q VLAN frames, so the VLAN 10/20 method of D029 is abandoned). Backup: direct Ethernet cable bridged on VMnet2/VMnet3.
- Each member owns the VMs on their machine. Learning is shared by pairing, cross-testing and explain-back.
- **Machine 2 choices** (decisions D007 + D010). Addresses are unchanged (section 4):
  - KALI = Meriem's **existing Kali VM**, moved to C:, one adapter on VMnet4, static 192.0.2.100/24, gw 192.0.2.1
    (the INET router's `ens35`). **No Docker container.**
  - PC-A2 = LXC in Proxmox on vmbr2 (DHCP 10.3.10.0/24). PC-A1 = minimal Linux VM (Debian/Alpine, no desktop).
  - Docker Desktop is **never** installed on Windows (it uses WSL2/Hyper-V and breaks nested virtualization).
- **Nested virtualization:** only Machine 2 needs it (Proxmox inside VMware). Meriem boots the "Lab" Windows entry
  without the hypervisor — guide: `docs/setup-nested-virtualization.md`. Machine 1 does not need it.
- **Machine 2 disk budget:** about **106 GB free on C:** after cleanup; the lab needs about **50 GB** including the
  Kali VM (thin-provisioned/growable disks; keep only 1–2 snapshots per VM). The external disk D: is not used.
  ISOs and images go in **`C:\ISO`**, outside the Git repo — never in the repo.
- Machine 1 (Niama) keeps a full VM for SRV-AD; budget about 150 GB free disk. SRV-WAZUH is no longer built (D043: Wazuh Cloud).
- Always ask which machine/member the user is before giving device-specific steps if unclear.

## 4. Addressing (logic 10.<site>.<segment>.0/24 ; 1=HQ, 2=Branch1, 3=Branch2, 10=cloud, 99=admin)
Networks:
- WAN1 fibre VMnet2 203.0.113.0/24 gw .1 | WAN2 4G VMnet3 198.51.100.0/24 gw .1 | Attacker VMnet4 192.0.2.0/24 gw .1
- HQ: LAN VMnet10 10.1.10.0/24 (DHCP .100-.200) | Servers VMnet11 10.1.20.0/24 | DMZ VMnet12 10.1.30.0/24 |
  HA pfsync VMnet13 172.16.255.0/29 (isolated) | HQ transit FG-HQ↔FW-HQ 10.1.0.0/29 (VMnet19 — D030, confirmed in `machine1/progress-checklist.md`)
- Branch1 LAN VMnet14 10.2.10.0/24 | Branch2 LAN vmbr2 10.3.10.0/24 | Branch2 servers vmbr3 10.3.20.0/24 |
  Branch2 transit OPNsense↔VPN-B2 vmbr4 10.3.0.0/29 (D040)
- Admin VMnet1 host-only 10.99.0.0/24 (host 10.99.0.1) | Cloud VNet (Azure, D044) 10.10.0.0/16, subnet 10.10.1.0/24

Devices:
- INET router (INET-RTR): ens33 (VMnet2) 203.0.113.1, ens34 (VMnet3) 198.51.100.1, ens35 (VMnet4) 192.0.2.1,
  ens36 (VMnet8) DHCP/NAT (real Internet, tc netem here) — D017; from W1 day 3 the WAN IPs sit on br-wan1/br-wan2
- FG-HQ (edge, D030): port1 203.0.113.10 (WAN1), port2 198.51.100.10 (WAN2), port3 10.1.0.1/29 (transit) — 3 interfaces;
  admin through FW-HQ from 10.99.0.0/24
- FW-HQ-01 / FW-HQ-02 (OPNsense, CARP): CARP VIPs = gateways 10.1.10.1, 10.1.20.1, 10.1.30.1 (nodes .2/.3 proposed);
  transit 10.1.0.2 / 10.1.0.3 (VIP 10.1.0.4 proposed); pfsync 172.16.255.1 / .2; admin 10.99.0.11 / 10.99.0.12
- FG-A1: port1 203.0.113.20, port2 198.51.100.20, port3 10.2.10.1, port4 10.99.0.21 (optional — **not configured**
  with the free licence: 3 ports only, admin by SSH via INET-RTR, trusthost 203.0.113.1/32 — D021)
- OPNsense: WAN 203.0.113.30 (WAN2 198.51.100.30 optional), LAN 10.3.10.1, SERVERS 10.3.20.1, ADMIN 10.99.0.31,
  TRANSIT (vtnet4/opt3) 10.3.0.1/29 (D040)
- VPN-B2 (Proxmox VM 104, Debian 13 + strongSwan): 10.3.0.2/29, gw 10.3.0.1 — terminates HQ–Branch2 IPsec behind
  OPNsense (D039/D040); OPNsense forwards UDP 500/4500 from FG-HQ to it, static-port source NAT
- SRV-AD 10.1.20.10 (AD/DNS/DHCP) | SRV-WEB-DMZ 10.1.30.10 | PVE 10.99.0.30 | ~~SRV-WAZUH 10.1.20.20~~ removed (D043)
- HQ syslog relay `<HQ_RELAY_IP>` (SRV-WEB-DMZ or a small Debian VM — open, D043) | Wazuh Cloud `<WAZUH_CLOUD_ADDRESS>` (Internet)
- LXC-WEB 10.3.20.10 | LXC-DNS 10.3.20.11 (+Wazuh agent + branch-2 syslog relay, D043) | VM-CLOUD-WEB 10.10.1.10 = GW-CLOUD (same Azure VM, D044)
- KALI 192.0.2.100 | PCs .100 by DHCP

IPsec tunnels (each built on WAN1 AND WAN2 so SD-WAN can fail over; /30 transit):
- HQ–Branch1 (FG-HQ↔FG-A1): 10.255.1.0/30 ; 10.255.1.4/30 — protects 10.1.10/24, 10.1.20/24 ↔ 10.2.10/24
- HQ–Branch2 (FG-HQ↔VPN-B2 behind OPNsense 203.0.113.30, NAT-T on — D040): 10.255.2.0/30 ; 10.255.2.4/30 — 10.1.10/24, 10.1.20/24 ↔ 10.3.10/24, 10.3.20/24
- HQ–Cloud (FG-HQ↔GW-CLOUD): 10.255.3.0/30 — 10.1.20/24 ↔ 10.10.1/24
- No branch-to-branch tunnel.

## 5. Flow matrix (anything not listed is DENIED)
- Users LAN → Internet: HTTP/HTTPS/DNS, allow with IPS + AV + web filter
- Users LAN → HQ servers: DNS, AD, file sharing — allow
- Branches → HQ servers: AD + apps via IPsec — allow (limited)
- Branch → other branch: deny
- Internet → DMZ web: HTTP/HTTPS via VIP — allow
- DMZ → LAN/servers: deny
- Servers/agents (HQ, branch 2, cloud VM) → **Wazuh Cloud over the Internet TCP 1514/1515** — allow (D043; not through the tunnels)
- Firewalls (FG-HQ, FW-HQ-01/02, OPNsense branch 2, FG-A1 optional) → **local syslog relay of their site UDP 514** — allow (D043)
- Admin network → devices HTTPS/SSH — allow (FG-A1, free licence: SSH only from INET-RTR 203.0.113.1 — D021;
  FG-HQ reached through FW-HQ over the transit 10.1.0.0/29 — D030)
- HQ internal routing (D030): FG-HQ ↔ FW-HQ over 10.1.0.0/29, no NAT for branch/cloud networks
- Kali → DMZ and public IPs: attack scenarios — allow for tests, logged

## 6. Tests that define "done"
T1 all tunnels up · T2 cut WAN1 during ping → failover < 5 s · T3 tc netem degradation → SD-WAN picks the
SLA-compliant link · T4 stop FW-HQ-01 → ≤ 5 lost packets (D030) · T5 cloud web app reachable via tunnel ·
T6 Nmap → IPS detection (Suricata on FW-HQ; FortiGate IPS if
FortiGuard available) + Wazuh Cloud alert (100%) · T7 SSH brute force → Wazuh Cloud alert + source IP blocked ·
T8 SQL injection → blocked by WAF + logged · T9 DMZ→LAN denied + logged · T10 read-only admin cannot change config

## 7. Schedule
W1 foundations (VMnets, FortiGates, OPNsense, Proxmox, INET router, licence check) — milestone: all sites reach the INET router
W2 WAN (IPsec, SD-WAN + SLA, failover, HA) · W3 cloud + security (tunnel, WAF, roles/MFA, policies, IPS, AV, SSL VPN, hardening)
W4 SOC + deliverables (Wazuh Cloud agents + relays, Kali attacks, test table, report, video) — NO new configuration in W4.
Wazuh Cloud trial (D043): start it on **Thu 10/12** (defence Fri 18/12/2026) so it covers the rehearsal (12/12) and the defence.

## 8. Repo layout and conventions
```
machine1/   fg-hq/  srv-ad/  srv-wazuh/ (obsolete, D043)  srv-web-dmz/  zerotier-bridge/
machine2/   inet-router/  fg-a1/  opnsense/  proxmox-lxc/  kali/
cloud/      (Azure VNet, VM, WAF, tunnel — D044)
shared/     tunnel-sheets/ (one parameter sheet per tunnel: peers, PSK placeholder, IKE/IPsec proposals, subnets)
tests/      T1..T10 scripts, results, screenshots
docs/       progress.md, decisions.md, report chapters, diagrams
```
- Device names exactly as above (FG-HQ, FW-HQ-01, SRV-AD, …). Policy names: `<src>-to-<dst>-<service>`.
- Never write real secrets in the repo: use placeholders like `<PSK_HQ_A1>`; secrets live in a local `.env` (git-ignored).
  Lab passwords stay local in `C:\ISO\lab-passwords.txt` (D025), never equal to the username and never in the T7
  wordlist (D016). No password, hash, Fortinet account password or private key in any committed file.

## 9. How to help (rules for Claude)
- Before any config, check consistency with sections 4–5 and with `shared/tunnel-sheets/`. Flag mismatches
  (both ends of a tunnel must have identical proposals, PSK, subnets, lifetimes).
- Give: the goal in one line → the config/commands → how to verify (exact show/diagnose commands) → how to roll back.
- Prefer CLI and scripts saved as files in the right folder so they can be committed.
- Remind the user to snapshot the VM before risky changes. Do not run destructive commands without asking.
- When the user pastes an error or log, diagnose root cause first, then fix.
- After each completed step, update `docs/progress.md` (done / next / blockers) and record decisions in `docs/decisions.md`.
- **Documentation rule (requested by Meriem, 2026-12-05): every change to the project — architecture, addressing,
  device, config, decision, plan — is written to the repo in the same session, without being asked:**
  - `docs/progress.md` (entry of the day), `docs/decisions.md` (new Dxxx or update), this `CLAUDE.md` (sections 3–5 when
    addressing, devices or tunnels change), the device folder (`machine1/…`, `machine2/…`, `cloud/`), the tunnel sheets in
    `shared/tunnel-sheets/`, the week plans (`docs/weekN-member1-niama.md`, `docs/weekN-member2-meriem.md`, overview
    `docs/plan/plan-4-weeks.md` — tick tasks and update the status tables), and `docs/report/` for report material;
  - the shared report doc "Rapport de projet — Tradewind-backbone" (https://claude.ai/artifact/FeL5oA5DYDxyM8uVcmEras):
    update the chapter concerned (tests table T1–T10 status, difficulties table);
  - Meriem's `C:\Users\vPro\Desktop\Troubleshooting.txt` (outside the repo): add every problem met
    (symptom → cause → solution) and every notion explained, numbered after the last entry;
  - files are written on Meriem's PC; she commits and pushes with `scripts\git-sync.ps1` (secret check). Remind her to
    push at the end of a session. Never put secrets in any of these files (D025).
- For each step, explain the **principle** and its **usefulness in the project** before the commands (requested by Meriem).
- **Screenshot rule (requested by Meriem, 2026-12-05): say explicitly when to take a screenshot for the report**
  ("📸 Screenshot now: …"), at the moment the output is on screen: what must be visible, and the file name under
  `tests/results/<test>/` or `docs/report/img/`. Covers tests T1–T10 (before / during / after), key config states
  (tunnels up, SD-WAN, Suricata alerts, Wazuh alerts, WAF blocks) and anything the report needs. Remind her to blur secrets.
- **Screenshot editing rule (requested by Meriem, 2026-12-06):** when she sends screenshots, Claude picks the ones worth
  keeping for the report (drops duplicates), crops/annotates them (red boxes on what matters, a short label), checks the
  result visually, and saves them itself to `docs/report/img/` (or `tests/results/<test>/`) with the naming scheme
  `wN-NN-device-subject.png`. She does not save them herself.
- Offensive tooling (Kali, Hydra, sqlmap, Nmap) is only used against this isolated lab.
