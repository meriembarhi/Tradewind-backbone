# Week 3 — Member 1 (Niama) — Machine 1: HQ security (zones, IPS, DMZ, VPN, roles, hardening) + cloud hub

**Dates:** Mon 07/12 → Sun 13/12/2026.
**Goal of the week:** the HQ follows the flow matrix with default deny, inspects traffic (IPS), publishes the DMZ web server,
offers remote access (SSL VPN), has admin/read-only roles with MFA, is hardened, and terminates the HQ–Cloud tunnel.
**Week 3 milestone:** T5 (with Meriem), T9, T10 configured; **full attack rehearsal Sat 12/12** with Meriem.
Overview: `docs/plan/plan-4-weeks.md`. Catch up any week-2 task still open first (`docs/week2-member1-niama.md`).

> **D043 (08/12): SOC = Wazuh Cloud.** SRV-WAZUH / 10.1.20.20 is dropped. The FW-HQ rules below therefore open **outbound
> TCP 1514/1515 to the Internet** for agents and **UDP 514 to the HQ syslog relay** for firewalls. Runbook: `docs/plan/wazuh-cloud.md`.
> Open question for Niama: which host is the HQ relay (`<HQ_RELAY_IP>`: SRV-WEB-DMZ or a small Debian VM in SERVERS).

**Licence reality (decide first, record the decision):** FG-HQ EVAL = 3 policies, no FortiGuard → no FortiGate IPS/AV/web
filter signatures, and no spare policy for a DMZ VIP or SSL VPN. Recommended split (D030 spirit):
**FG-HQ = edge only (tunnels, SD-WAN, NAT)**; **FW-HQ (OPNsense) = zones, flow matrix, IPS (Suricata), DNS filtering,
DMZ port forward, remote-access VPN, MFA**. If the academic licence arrives, move IPS/AV/web filter/SSL VPN back to FG-HQ.

Format: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Meriem online.
Ask Claude: *"I'm Niama, Member 1. Help me with task X of docs/week3-member1-niama.md."* Snapshot FW-HQ-01/02 before each task.

---

## Day 1 (Mon 07/12) — Zones and flow matrix (ES1, ES2)

- [ ] **1. Zones on FW-HQ (OPNsense)** — USERS 10.1.10.0/24, SERVERS 10.1.20.0/24, DMZ 10.1.30.0/24, TRANSIT 10.1.0.0/29,
  ADMIN 10.99.0.0/24, PFSYNC (no rules except pfsync). Aliases: `HQ_USERS`, `HQ_SERVERS`, `HQ_DMZ`, `BRANCHES`
  (10.2.0.0/16, 10.3.0.0/16), `CLOUD` 10.10.1.0/24, `SRV_AD` 10.1.20.10, `HQ_RELAY` `<HQ_RELAY_IP>` (D043), `SRV_WEB` 10.1.30.10,
  ports `AD_PORTS` (53, 88, 135, 389, 445, 464, 636, 3268), `WEB` (80, 443), `WAZUH_PORTS` (1514, 1515), `SYSLOG` 514.
- [ ] **2. Rules = CLAUDE.md §5** (first match wins, log on every rule, remove the "allow LAN to any" defaults)

  | From | Rule | To | Ports | Action |
  |---|---|---|---|---|
  | USERS | U1 | SRV_AD | AD_PORTS | pass |
  | USERS | U2 | ! RFC1918 (Internet) | WEB, DNS | pass (IPS on) |
  | TRANSIT (branches, cloud) | T1 | SRV_AD | AD_PORTS | pass (limited) |
  | TRANSIT | T3 | HQ_RELAY | UDP SYSLOG | pass — source FG-HQ 10.1.0.1 (+ FG-A1 10.2.10.1 if used, D043) |
  | TRANSIT | T4 | SRV_WEB | WEB | pass (Internet → DMZ via port forward, task 5) |
  | DMZ | D1 | HQ_USERS, HQ_SERVERS | any | **block + log (T9)** |
  | DMZ | D2 | ! RFC1918 | WEB, DNS | pass (updates) |
  | DMZ | D3 | ! RFC1918 | TCP WAZUH_PORTS | pass — SRV-WEB-DMZ agent → Wazuh Cloud (D043) |
  | SERVERS | S1 | ! RFC1918 | WEB, DNS, NTP | pass |
  | SERVERS | S2 | ! RFC1918 | TCP WAZUH_PORTS | pass — SRV-AD (+ relay) agents → Wazuh Cloud (D043) |
  | ADMIN | A1 | firewall + devices | 22, 443 | pass |
  | all | — | — | — | default deny |
  - If the HQ relay sits in the DMZ, T3 targets the DMZ and the relay's agent uses D3; if it sits in SERVERS, it uses S2.
    FW-HQ-01/02 send their own syslog to HQ_RELAY (traffic from the firewall itself, no pass rule needed).
  - FG-HQ: the Internet-egress policy (transit port3 → WAN, NAT) must also allow **TCP 1514/1515** (custom service
    `WAZUH-AGENT`) — modify the existing policy, do not add one (3/3). Check with `show firewall policy`.
  - Done when: each flow tested (allowed ones work, denied ones appear in Live View). 📸 rules per interface.
- [ ] **3. T9 — DMZ → LAN denied + logged**: from SRV-WEB-DMZ `ping 10.1.10.100` and `curl http://10.1.20.10` → blocked,
  Live View shows rule D1. 📸 `tests/results/T9/`. Meriem checks.

## Day 2 (Tue 08/12) — IPS and filtering (ES3, ES4)

- [ ] **4. Suricata on FW-HQ** (same method as branch 2 — read D041 and `machine2/opnsense/README.md` § Suricata)
  - Resources: give each FW-HQ node enough RAM (≥ 3 GB) and disable hardware offloading.
  - Netmap IPS on the interfaces where attacks arrive in clear: TRANSIT (from FG-HQ: Internet → DMZ and decrypted branch
    traffic), DMZ, USERS. HOME_NET = RFC1918 + **203.0.113.10/32, 198.51.100.10/32** (FG-HQ public IPs, so attacks on
    them count as inbound). ET Open scan, exploit, web_server, sql, attack_response, dos; enable the ET SCAN rules;
    IDS phase first, then a **policy** alert → drop (avoid per-rule changes: they override policies).
  - Note for T6: Nmap from Kali hits FG-HQ first; FG-HQ only forwards what has a VIP/port forward, so the scan reaches
    Suricata on FW-HQ only for the published service (task 5). Agree with Meriem which target proves T6 at HQ.
  - Done when: Kali scan of the published DMZ service → alert then blocked. 📸.
- [ ] **5. Web filtering and antivirus** (no FortiGuard on EVAL)
  - Web filtering: OPNsense **Unbound DNS → Blocklists** (category lists, e.g. ads/malware) for HQ users, plus Suricata
    `emerging-policy` if needed. Test: blocked domain does not resolve from PC-HQ.
  - Antivirus: OPNsense has no built-in gateway AV; options = ClamAV plugin with the web proxy (heavy) or document as a
    licence limit (FortiGuard AV needs a real licence). Decide and record.
  - Done when: DNS blocklist works (📸), AV decision recorded.

## Day 3 (Wed 09/12) — DMZ publication + remote access (EF10)

- [ ] **6. Publish SRV-WEB-DMZ (Internet → DMZ HTTP/HTTPS)**
  - FG-HQ: VIP 203.0.113.10:80/443 → 10.1.30.10 needs **one more policy** (budget 3/3) → either academic licence, or
    merge with an existing policy (VIP as destination in the WAN → transit direction is a new direction → needs a policy).
    Decide with Meriem: e.g. replace one SD-WAN policy by a broader one, or publish the DMZ through **FW-HQ** only for the demo.
  - Done when: from Kali `curl http://203.0.113.10` shows the DMZ page; logged. 📸.
- [ ] **7. Remote-access VPN for teleworkers (EF10)**
  - Preferred if the policy budget allows: FortiGate SSL VPN tunnel mode (FortiOS 7.4, port 10443, pool 10.1.250.0/24).
    Otherwise: **OpenVPN or WireGuard on FW-HQ** (OPNsense), published through FG-HQ, users from SRV-AD (LDAP) or local.
  - Test: a client on the attacker/Internet side (e.g. Meriem's PC or a VM on VMnet4) connects and reaches SRV-AD.
  - Done when: client connected, tunnel IP from the pool, access limited to allowed servers. 📸.

## Day 4 (Thu 10/12) — HQ–Cloud tunnel ⚠️ JOINT (with Meriem)

- [ ] **8. Tunnel FG-HQ ↔ GW-CLOUD (EF9, T5)**
  - Fill `shared/tunnel-sheets/hq-cloud.md` together first: transit 10.255.3.0/30, selectors 10.1.20.0/24 ↔ 10.10.1.0/24,
    DES proposals (EVAL), **NAT-T on** (FG-HQ reaches the cloud through INET-RTR's NAT + home router), dead-peer detection.
  - Cloud side (D044, 11/12): one **Azure** VM 10.10.1.10 holds the app, the WAF and the strongSwan end (GW-CLOUD role). No Azure
    account needed: Meriem gives the public IP (tunnel sheet) and the PSK (privately).
  - FG-HQ: phase1/phase2 `CLOUD`, add to SD-WAN zone ZN-VPN (covered by the 10.0.0.0/12 route), extend policies with `append`.
  - Done when: tunnel up both sides; SRV-AD `curl http://10.10.1.10` works (**T5**; selectors cover 10.1.20.0/24 only, not PC-HQ). 📸 `tests/results/T5/`.

## Day 5 (Fri 11/12) — Admin roles, MFA, hardening (ES8, ES9) + week-2 joint leftovers

- [ ] **9. Admin profiles + MFA (T10)**
  - FG-HQ: admin profile `read-only` (all permissions *read*), user `audit` with it; trusted hosts 10.99.0.0/24.
  - FW-HQ (OPNsense): group `auditors` with read-only pages (*Dashboard, Status, Log*), user `audit`; **TOTP MFA**:
    System → Access → Servers → add *Local + Timebased One Time Password*, set it as the GUI authentication server,
    enroll the admin and audit users in an authenticator app.
  - Strong passwords (length ≥ 14) stored only in `C:\ISO\lab-passwords.txt`-style local file.
  - **T10**: log in as `audit` → try to change a setting → refused. 📸 `tests/results/T10/`. Meriem checks.
- [ ] **10. Hardening**: FG-HQ `set admin-telnet disable`, HTTP admin off (HTTPS only), admin access only on port3 from
  10.99.0.0/24; FW-HQ GUI HTTPS only on ADMIN, SSH key-only, no root password login; NTP from INET-RTR; config backups
  scheduled (outside Git). 📸 settings pages.
- [ ] **11. Joint session J2 with Meriem** — J1 done 07/12 (reboot test ✅, B6 ✅, T1 both branches ✅). Remaining: **SD-WAN on FG-HQ**
  (week-2 task 5, D042 thresholds), then T2/T3 (Niama checks FG-HQ side).

## Day 6 (Sat 12/12) — Full attack rehearsal ⚠️ JOINT
- [ ] **12. Rehearsal T1–T10**: Niama runs T4, T9, T10 and checks the alerts of T6/T7/T8 (Suricata FW-HQ, **Wazuh Cloud**
  if the trial is already running — D043, trial start rule in `docs/plan/wazuh-cloud.md` §2); note failures for Sunday.

## Day 7 (Sun 13/12) — End of week
- [ ] **13.** Fix the rehearsal failures (no new configuration in week 4) · **D043 prep**: HQ relay host chosen and rsyslog
  installed (`docs/plan/wazuh-cloud.md` §6), rules S2/D3/T3 + FG-HQ 1514/1515 in place, Wazuh Cloud account created per
  the trial date rule · exports without secrets in `machine1/` ·
  snapshots `w3-final` · `progress.md` + `decisions.md` (licence split IPS/VPN/DMZ, AV decision) · push.

## Concepts to learn this week
Zones and default deny · rule order · aliases · IPS placement (where traffic is in clear) · HOME_NET · DNS blocklists vs
proxy filtering · VIP / port forward · SSL VPN vs IPsec remote access · RBAC · TOTP MFA · hardening checklists (CIS).
