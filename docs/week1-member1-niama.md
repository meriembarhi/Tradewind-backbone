# Week 1 — Member 1 (Niama) — Machine 1: Headquarters (HQ)

> **HQ design changed — decision D030 (two-tier HQ).** Because the free FortiGate licence allows only 3 interfaces and no
> FortiGate HA, the HQ is: **FG-HQ** (FortiGate edge: port1 WAN1 203.0.113.10, port2 WAN2 198.51.100.10, port3 transit
> 10.1.0.1/29) + **FW-HQ-01 / FW-HQ-02** (OPNsense, CARP + pfsync) for USERS, SERVERS, DMZ, PFSYNC and ADMIN.
> The zone gateways (10.1.10.1, 10.1.20.1, 10.1.30.1) are CARP VIPs on FW-HQ. Tasks 5, 6, 8, 11, 14, 15 and 16 below follow D030.

**Goal of the week:** every HQ device is installed with its addresses, and FG-HQ can ping the
Internet router (203.0.113.1) on Machine 2 through ZeroTier.
**Week 1 milestone (specifications §11):** *all sites communicate with the Internet router.*

Format of each task: **What → How → Why → Done when**.
Tick the boxes as you go and push this file to Git at the end of each day.
Need help on a step? Ask Claude (free chat at claude.ai is enough) or Meriem: paste the task and any error message.

**RAM budget on Machine 1:** FG-HQ 2 GB · FW-HQ-01 1–2 GB · FW-HQ-02 1–2 GB · SRV-AD 3 GB · ~~SRV-WAZUH 4–6 GB~~ (dropped, D043) · HQ syslog relay 0.5 GB · SRV-WEB-DMZ 0.5–1 GB · PC-HQ 1 GB · bridge VM 0.5 GB ≈ **14 GB**.
You won't need everything running at the same time this week.

---

## Day 1 — Prepare the PC and the accounts

- [ ] **1. Check the PC**
  - How (PowerShell): `systeminfo | findstr /i "Mémoire Memory"` and `Get-PSDrive C`. Task Manager → Performance → CPU → *Virtualization: Enabled*.
  - Why: the HQ is the heaviest site (Windows Server + Wazuh). You need ~150 GB free and ≥ 24 GB RAM.
  - Done when: RAM, free disk and virtualization status are written in `docs/progress.md`.
  - Note: you **don't** need to turn off Hyper-V (no Proxmox on your machine).

- [ ] **2. Get the tools**
  - How: install VMware Workstation Pro (free, Broadcom account), Git, GitHub CLI (`gh auth login`). Accept Meriem's GitHub invitation, then `gh repo clone meriembarhi/Tradewind-backbone`.
  - Why: VMware runs the lab; Git is how you two share configs and docs.
  - Done when: the repo is cloned on your PC and you can open `docs/week1-member1-niama.md`.
  - Optional: Claude Code (paid plan) can read `CLAUDE.md` and generate configs for you. Not required — the free claude.ai chat is enough for questions.

- [ ] **3. Create the accounts**
  - How: Fortinet support account (support.fortinet.com); join Meriem's ZeroTier network `tradewind-wan` later (ID 88c5b1f3396b0b17 — `shared/zerotier.md`).
  - Why: the Fortinet account gives the FortiGate-VM image **and** the licence.

- [ ] **4. Download the images (outside the Git folder, e.g. `D:\ISO` or `C:\ISO`)**
  - FortiGate-VM **7.4.13** for VMware: file **`FGT_VM64-v7.4.13.M-build2933-FORTINET.out.ovf.zip`** ("New deployment of FortiGate for VMware"). Fortinet portal → Support → **VM Images** → FortiGate → VMware ESXi (the *Firmware Images* page needs a paid contract).
  - Windows Server **2022** (Standard Evaluation, ISO, Microsoft Evaluation Center) — decision D012
  - ~~Wazuh OVA~~ — no longer needed (D043: Wazuh Cloud)
  - Debian 13 netinst (for SRV-WEB-DMZ and the ZeroTier bridge VM)
  - A light client for PC-HQ (Debian/Ubuntu desktop or Windows 10/11 eval)
  - Why 7.4: SSL VPN tunnel mode (required, EF10) is removed in 7.6.3+ (and missing on 2 GB VMs from 7.6.0) and in 8.0. Don't take 7.6.x or 8.0.x even if they are listed first.
  - Meriem uses the **same file (7.4.13, build 2933)**: same version on both sides avoids IPsec / SD-WAN surprises. Don't take the `FFW_` files (FortiFirewall) or the `.out` "Upgrade" files.

---

## Day 2 — VMware networks + first FortiGate

- [ ] **5. Create the virtual networks** (VMware → Edit → Virtual Network Editor, as administrator)

  | VMnet | Use | Type | DHCP | Host adapter |
  |---|---|---|---|---|
  | VMnet1 | Administration 10.99.0.0/24 | Host-only | **Off** | **On**, host IP 10.99.0.1 |
  | VMnet2 | WAN1 203.0.113.0/24 | Host-only | Off | **Off** |
  | VMnet3 | WAN2 198.51.100.0/24 | Host-only | Off | Off |
  | VMnet10 | HQ users LAN 10.1.10.0/24 | Host-only | Off | Off |
  | VMnet11 | HQ servers 10.1.20.0/24 | Host-only | Off | Off |
  | VMnet12 | DMZ 10.1.30.0/24 | Host-only | Off | Off |
  | VMnet13 | HA pfsync 172.16.255.0/29 (FW-HQ-01/02) | Host-only | Off | Off |
  | VMnet19 (to confirm) | HQ transit 10.1.0.0/29 (FG-HQ ↔ FW-HQ, D030) | Host-only | Off | Off |

  - Why: each VMnet is a virtual switch. DHCP is off because **your** servers (AD, FortiGate) give addresses, not VMware. The host adapter is only on VMnet1, so your PC can administer the devices without being part of the other networks.
  - VMware Workstation only offers **VMnet0–VMnet19**. If a number is already taken, use another one (you use **VMnet19**) and write the mapping in `docs/decisions.md` (D015: "VMnet19 = role, subnet"). The subnet and role never change; **VMnet2 and VMnet3 must keep their numbers and subnets** (shared with Meriem via ZeroTier). VMnet8 (NAT) can keep your own subnet (192.168.159.0/24, D014).
  - Done when: the 8 networks exist with these settings.

- [ ] **6. Import FG-HQ (edge FortiGate, D030)**
  - How: unzip the FortiGate image, open the `.ovf` in VMware, name it `FG-HQ`, 1 vCPU, 2 GB RAM. **Exactly 3 adapters** (free licence):
    port1 = VMnet2 (WAN1) · port2 = VMnet3 (WAN2) · port3 = transit VMnet (10.1.0.0/29).
    Then FW-HQ-01 (OPNsense VM): TRANSIT, USERS (VMnet10), SERVERS (VMnet11), DMZ (VMnet12), PFSYNC (VMnet13), ADMIN (VMnet1).
  - Why: the port order in FortiOS follows the adapter order in VMware. Getting this right now avoids hours of debugging.
  - Done when: the VM boots and you can log in on the console (`admin`, empty password, then set a new one).
  - ⚠️ The FortiGate console uses a **US (QWERTY) keyboard** (D022): switch Windows to US (Win+Space) before typing the password, or it is stored differently from what you typed. A password already typed on AZERTY must be re-set with the US layout. Once SSH works (through FW-HQ over the transit), prefer SSH from Windows PowerShell (copy/paste works).

- [ ] **7. Activate the licence and check its limits — IMPORTANT**
  - How: the FortiGate needs Internet access to activate. Until the ZeroTier link to Meriem's router works, temporarily switch port1 to VMware's **NAT** network, set `port1` to DHCP, run `execute vm-license` or log in with your FortiCare account as prompted, then run `get system status`.
  - Why: the free licence never expires but is very limited: **1 per Fortinet account, 1 CPU / 2 GB, max 3 interfaces, 3 firewall policies and 3 routes, low encryption only, no FortiGuard updates** (IPS/AV/web filter signatures). The original single FortiGate HQ (FG-HQ-01) needed 7 interfaces and many policies (hence the two-tier HQ, D030), and HA needs **two** licensed FortiGates — impossible with the free licence. This is the project's biggest risk (§14).
  - Right after activation (same as FG-A1, see `machine2/fg-a1/fg-a1-week1.md`):
    ```
    config system fortiguard
        set auto-firmware-upgrade disable
    end
    config system global
        set timezone "UTC"
    end
    config system dns
        set primary 8.8.8.8
        set secondary 1.1.1.1
        set protocol cleartext
    end
    ```
    Why: stay on 7.4.13 build 2933 (D019); FortiOS maps Casablanca to UTC+1, so FortiGates use UTC (D018); the default DNS over TLS fails without a full licence (D020).
  - Use **your own** Fortinet account (one free licence per account — Meriem's is already used by FG-A1).
  - Action this week: ask the supervisor whether the school (uit.ac.ma) can provide **academic FortiGate-VM licences** (Fortinet Academic Partner Program). Use your university email for the Fortinet account.
  - Done when: `docs/decisions.md` lists exactly what the licence allows (number of interfaces, policies, HA, SD-WAN, VPN). If HA or 7 interfaces are impossible, tell your supervisor **this week** and ask for an academic licence.

---

## Day 3 — Configure FG-HQ + FW-HQ-01 + ZeroTier bridge

- [ ] **8. Configure FG-HQ and FW-HQ-01 interfaces** — built by Niama (D030), fixes below still to do; configs in `machine1/fg-hq/fg-hq.conf` and `machine1/fw-hq-01/config.xml`
  - FG-HQ: hostname `FG-HQ`, port1 **203.0.113.10/24**, port2 **198.51.100.10/24**, port3 **10.1.0.1/29**; static route 0.0.0.0/0 via 203.0.113.1; route 10.1.0.0/16 and 10.99.0.0/24 via the FW-HQ transit address.
  - FW-HQ-01: TRANSIT **10.1.0.2/29**, ADMIN **10.99.0.11/24**, USERS / SERVERS / DMZ with the gateways 10.1.10.1, 10.1.20.1, 10.1.30.1 (CARP VIPs once FW-HQ-02 exists; node .2), PFSYNC 172.16.255.1/29; default route via 10.1.0.1; no NAT toward FG-HQ.
  - **Fixes still to do on FG-HQ (D030):**
    ```
    config system interface
        edit "fortilink"
            unset ip
        next
    end
    config system global
        set timezone "UTC"
    end
    ```
    (the factory `fortilink` address 10.255.1.1/24 overlaps the HQ–Branch1 tunnel 10.255.1.0/30.) Then run the disk check FortiOS asks for (`execute disk list`, `execute disk scan <ref#>`) and re-export the config without paging: `config system console` → `set output standard` → `end`, then `show` → save as `machine1/fg-hq/fg-hq.conf` (no passwords).
  - Done when: from your PC, `https://10.99.0.11` opens FW-HQ-01, FG-HQ answers through the transit, and `show system interface fortilink` has no IP.

- [x] **9. ZeroTier bridge VM** — ✅ done 2026-11-22 (VXLAN, D037) — guide: **`machine1/zerotier-bridge/README.md`**, joint runbook: **`shared/zerotier-vxlan-runbook.md`**
  - How: small Debian 13 VM `ZT-BRIDGE` (`docs/debian-standard.md`, user `labadmin`; 1 vCPU, 512 MB–1 GB, 8 GB), 3 adapters in this order: VMnet2, VMnet3, NAT. Install ZeroTier and join **ONE** network: **`tradewind-wan`, ID `88c5b1f3396b0b17`**. It carries both WAN links in **VXLAN** (the free plan drops 802.1Q VLAN frames): ZeroTier IP **10.139.151.2/24** on `ztpp6nv6bo`, INET-RTR's MAC pinned, **vxlan10 = WAN1** (VMnet2), **vxlan20 = WAN2** (VMnet3) — D037, `shared/zerotier.md`. Send your ZeroTier address to Meriem: she authorises ZT-BRIDGE (no Managed IP). Create 2 bridges **without IP**: `br-wan1` = VMnet2 adapter + `vxlan10`; `br-wan2` = VMnet3 adapter + `vxlan20` (script `machine1/zerotier-bridge/zt-bridge.sh` + service, paste over SSH).
  - Why: this VM extends your VMnet2/VMnet3 to Meriem's machine over the Internet, as if a cable linked them. One network with VXLAN because the free ZeroTier plan allows only one network and drops VLAN tags. No IP on the bridges because it's a pure "switch extension".
  - Done when: **FG-HQ pings 203.0.113.1** (Meriem's router) — ✅ 2026-11-22.

---

## Day 4 — Active Directory server

- [ ] **10. Install SRV-AD**
  - How: Windows Server 2022 Standard Evaluation (**Desktop Experience**) VM, 2 vCPU, 3 GB RAM (4 GB if your PC allows it), 40 GB, adapter on VMnet11. Time zone **(UTC+01:00) Casablanca**; English UI recommended. Static IP **10.1.20.10/24**, gateway **10.1.20.1**, DNS **127.0.0.1**. Rename to `SRV-AD`, install **AD DS**, create a new forest (choose a domain name, e.g. `tradewind.lab`, and write it in `docs/decisions.md`). The DNS role is installed with AD.
  - Time (D013, D018): all lab devices use timezone Africa/Casablanca (**FortiGates: UTC**) and NTP from Meriem's INET-RTR (**203.0.113.1**) once ZeroTier works. On FG-HQ: `config system ntp` → `set ntpsync enable`, `set type custom`, server 203.0.113.1. SRV-AD then syncs from it (how exactly — via the FortiGate or a UDP 123 policy — is an open decision).
  - Why: AD is the central identity service (users, groups, later admin roles). It must have a fixed IP because everyone uses it as their DNS.
  - Done when: you can log in with the domain administrator account and `nslookup tradewind.lab` answers.

- [ ] **11. DHCP for the users LAN (with relay)**
  - How: install the **DHCP** role on SRV-AD, scope **10.1.10.0/24**, range **.100 to .200**, gateway 10.1.10.1, DNS 10.1.20.10. On **FW-HQ-01** (OPNsense, D030): *Services → DHCPv4 → Relay* (or *Services → ISC DHCPv4 → Relay*, depending on the version) → enable on **USERS**, destination server **10.1.20.10**. Do the same on FW-HQ-02.
  - Why: the DHCP server is on the servers network, but clients are on the users network. DHCP requests are broadcasts and don't cross a router by themselves — FW-HQ relays them. A classic real-world setup.
  - Done when: PC-HQ (task 13) gets an address in 10.1.10.100–200.

---

## Day 5 — Wazuh, DMZ, client, milestone

- [x] **12. ~~Import SRV-WAZUH~~ — dropped (D043, 08/12)**: the OVA never ran fully on Machine 1; the SOC uses Wazuh Cloud
  (`docs/plan/wazuh-cloud.md`). Text below kept for history.
  - How: import the Wazuh OVA, set 2 vCPU, 4–6 GB RAM, adapter on VMnet11, static IP **10.1.20.20/24**, gateway 10.1.20.1, DNS 10.1.20.10.
  - Why: Wazuh is installed in week 1 so it is ready to receive logs early (§11: no new configuration in week 4).
  - Done when: the Wazuh dashboard opens from PC-HQ or SRV-AD (`https://10.1.20.20`).

- [ ] **13. SRV-WEB-DMZ and PC-HQ**
  - How: SRV-WEB-DMZ = minimal Debian 13 on VMnet12 (`docs/debian-standard.md`, user `labadmin`, timezone Africa/Casablanca), IP **10.1.30.10/24**, gw 10.1.30.1, `apt install nginx`. PC-HQ = light client on VMnet10, IP by DHCP.
  - Why: the DMZ server is what Internet users (and Kali) will reach in later weeks; PC-HQ is your test user.
  - Done when: PC-HQ has a 10.1.10.x address and pings 10.1.10.1.

- [ ] **14. Temporary firewall policies for testing**
  - How: create only what you need to test this week. Internal rules (LAN → servers, servers → WAN for updates) go on **FW-HQ** (no limit); FG-HQ keeps WAN/tunnel rules only (3-policy licence limit).
  - Why: both firewalls block everything by default (§9). The real policy matrix comes in week 3.

- [ ] **15. FW-HQ-02 (OPNsense, D030)**
  - How: second OPNsense VM, **same adapter order** as FW-HQ-01. Set hostname `fw-hq-02`, ADMIN 10.99.0.12/24, PFSYNC 172.16.255.2/29, TRANSIT 10.1.0.3/29 (proposed). No licence needed.
  - Why: CARP + pfsync HA is configured in week 2 (CARP VIPs = 10.1.10.1, 10.1.20.1, 10.1.30.1 and the transit VIP); T4 = power off FW-HQ-01.

- [x] **16. 👥 Milestone test with Meriem** — ✅ WAN1 reached 2026-11-22: INET-RTR ↔ FG-HQ 203.0.113.10, FG-HQ → FG-A1 203.0.113.20 and 8.8.8.8. OPNsense 203.0.113.30 blocks ICMP on WAN by default (expected). Still to do: WAN2, FW-HQ-01 Internet access (`docs/next-session.md`).
  - FG-HQ → `execute ping 203.0.113.1` (router), `execute ping 203.0.113.20` (FG-A1), `execute ping 203.0.113.30` (OPNsense).
  - Done when: all answer. Write the result in `docs/progress.md`.

- [ ] **17. End of week**
  - Snapshot every VM ("week1-ok"), export configs to `machine1/`, draw the first architecture diagram (draw.io) — it's your deliverable — and push everything.

---

## Concepts to learn this week (≈ 1 h/day, ask Claude to explain them with your own addresses)
- What a VMnet (virtual switch) is; host-only vs NAT vs bridged
- FortiGate basics: interfaces, `allowaccess`, static routes, firewall policies, default deny
- Active Directory, DNS, DHCP, DHCP relay
- Why the admin network is separated from user networks
