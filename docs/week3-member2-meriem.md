# Week 3 — Member 2 (Meriem) — Machine 2: security of branch 2, cloud + WAF, joint WAN tests

**Dates:** Sun 06/12 (Suricata started early) → Sun 13/12/2026.
**Goal of the week:** branch 2 is protected (IPS, tightened rules, working DNS), the customer web app runs in the cloud
behind a WAF, the HQ–Cloud tunnel is up, and the week-2 joint tests are finally done.
**Week 3 milestone (specification §11):** T5 (cloud app via tunnel), T8 (SQL injection blocked by WAF), plus the
leftovers T1 branch 2, T2, T3 — and the **full attack rehearsal** with Niama at the end of the week.
Overview of both members: `docs/plan/plan-4-weeks.md`.

> **D043 (08/12): SOC = Wazuh Cloud** (SRV-WAZUH / 10.1.20.20 dropped). Branch-2 agents go **out over the Internet**
> (TCP 1514/1515), not through the tunnel; OPNsense syslog/Suricata goes to the **local relay LXC-DNS 10.3.20.11**.
> Runbook: `docs/plan/wazuh-cloud.md`.

Format of each task: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Niama online at the same time
(ZT-BRIDGE + FG-HQ running). Ask Claude: *"I'm Meriem, Member 2. Help me with task X of docs/week3-member2-meriem.md."*
Screenshots: send them to Claude, who annotates and saves them in `docs/report/img/` or `tests/results/<test>/`.

**RAM budget:** INET-RTR 1 GB · FG-A1 2 GB · PC-A1 0.5 GB · PVE 10 GB (OPNsense 3 GB, VPN-B2 1 GB, LXCs) · Kali 2 GB
(only for tests) ≈ 15.5 GB. The cloud VM (VM-CLOUD-WEB) runs in Microsoft Azure (D044).

---

## Status 2026-12-11
| Task | State |
|---|---|
| 1 Suricata IDS/IPS on OPNsense (C5, D041) | ✅ 06/12 — Nmap from Kali detected then **blocked** on WAN |
| 2 LXC-DNS (dnsmasq) start-up fix | ✅ 06/12 (`bind-dynamic`, survives `pct reboot 102`) |
| 3 Disable the unused IPsec service on OPNsense | ✅ 06/12 (+ leftover `test-a1.conf` deleted) |
| 4 Branch 2 rules = flow matrix | ▶️ LAN rules ✅ (06/12), SERVERS S1–S3 ✅ (08/12, `w3-13-opnsense-rules-servers.png`) · next: disable defaults/TEMP, tests |
| 5 FG-A1 `LAN-to-WAN-temp` → final policy | ✅ 08/12 (`A1-to-Internet`: web/DNS/ping, NAT, via ZN-INET) |
| 6–9 Cloud C1–C4 (account, VM, WAF, T8) | C1 ✅ 11/12 (Azure for Students, budget 10 $ + alerts, **D044**) · ▶️ C2 VNet + VM |
| 10 HQ–Cloud tunnel (T5) | ⏳ ⚠️ JOINT |
| 11 Week-2 joint leftovers | ✅ J1 07/12: link restored, **T1 branch 1 ✅**, **B6 + T1 branch 2 ✅**, reboot test ✅; **SD-WAN FG-A1 ✅ 08/12 (D042)** · ▶️ J2: FG-HQ SD-WAN (Niama), T2/T3 |
| D043 prep (Wazuh Cloud) | S3 ✅ · LXC-DNS relay receives OPNsense `filterlog` + Suricata ✅ 11/12 (`w4-06c-relay-suricata-lines.png`) · ▶️ Wazuh agent on LXC-DNS |
| 12 Full attack rehearsal | ⏳ ⚠️ JOINT (Sat 12/12) |
| 13 End of week | ⏳ |

---

## Day 0 (Sun 06/12) — Suricata on OPNsense ✅

- [x] **1. Suricata IDS/IPS on OPNsense** — done 2026-12-06, decision **D041**, details `machine2/opnsense/README.md` § Suricata
  - What was done: VM 100 → 2 cores / 3 GB (snapshot `pre-suricata`); offloading CRC/TSO/LRO disabled; Capture mode
    **Netmap (IPS)** on WAN, LAN, SERVERS, TRANSIT; HOME_NET + `203.0.113.30/32`; ET Open scan, exploit, web_server, sql,
    attack_response, dos; 320 ET SCAN rules enabled; policy alert → **drop** for exploit/scan/sql/web_server + ET SCAN set to drop.
  - Result: Kali `nmap -sS -Pn -p 1-200 203.0.113.30` → sid 2009582 *allowed* (IDS phase) then **blocked** (51 probes).
  - 📸 `docs/report/img/w3-02` … `w3-10` (annotated).
  - Lessons (Troubleshooting 37–39): capture mode is global; HOME_NET must contain the public IP; manual rule
    adjustments override policies; internal attacks are not covered by default ET rules.

## Day 1 (Mon 07/12) — Fix branch 2, tighten its rules

- [x] **2. LXC-DNS: dnsmasq must survive a reboot** — done 2026-12-06: `bind-interfaces` → `bind-dynamic`, active after `pct reboot 102`, PC-A2 resolves lxc-web; repo copy synced
  - Symptom (06/12): PC-A2 cannot resolve names; `systemctl status dnsmasq` = *failed*, `unknown interface eth0`.
  - Cause: `/etc/dnsmasq.d/tradewind.conf` has `interface=eth0` + `bind-interfaces`; at boot dnsmasq starts before the
    LXC veth `eth0` exists and gives up.
  - How (on `root@pve`):
    ```
    pct exec 102 -- sed -i 's/^bind-interfaces$/bind-dynamic/' /etc/dnsmasq.d/tradewind.conf
    pct exec 102 -- systemctl restart dnsmasq
    pct exec 102 -- systemctl status dnsmasq --no-pager
    pct exec 103 -- getent hosts lxc-web.tradewind.lab        # → 10.3.20.10
    pct reboot 102 ; sleep 20 ; pct exec 102 -- systemctl is-active dnsmasq   # → active after a reboot
    pct exec 102 -- cat /etc/dnsmasq.d/tradewind.conf          # copy into the repo
    ```
  - Why: DNS for branch 2 is a requirement (EF11); LXC-DNS will also carry a Wazuh agent (W4).
  - Done when: `active` after `pct reboot 102`, PC-A2 resolves `lxc-web.tradewind.lab`; repo copy
    `machine2/branch2/lxc-dns/tradewind.conf` updated (it was missing the `interface=` line). Snapshot `dns-ok2`.

- [x] **3. Disable the unused IPsec service on OPNsense** — done 2026-12-06; leftover test file `swanctl/conf.d/test-a1.conf` deleted (banner gone). 📸 `w3-11-opnsense-ipsec-disabled.png`
  - Why: since plan B (D040) the tunnels end on VPN-B2; the OPNsense IPsec service (charon) still runs, listens on UDP
    500/4500 and adds noise to logs. The Destination NAT already sends 500/4500 to VPN-B2, so nothing depends on it.
  - How: snapshot VM 100 `pre-ipsec-off` (`qm snapshot 100 pre-ipsec-off`) → **VPN → IPsec → Connections** → untick
    **Enable IPsec** → Apply. Check: Lobby dashboard services → no "IPsec VPN"; **GW_VPNB2** still online; from VPN-B2
    `sudo swanctl --list-conns 2>&1 | grep -v plugin` unchanged.
  - Done when: service stopped, plan B unaffected. Note in `machine2/opnsense/README.md`.

- [ ] **4. Branch 2 firewall rules = flow matrix (CLAUDE.md §5, default deny)**
  - Why: OPNsense still has the default "LAN → any" rule (and SERVERS/TRANSIT temporary rules). The specification
    (ES1/ES2) requires explicit flows only; T9-style "deny + log" must also be true at the branch.
  - Snapshot first: `qm snapshot 100 pre-rules`. Use aliases (Firewall → Aliases):
    `B2_LAN` 10.3.10.0/24 · `B2_SERVERS` 10.3.20.0/24 · `HQ_NETS` 10.1.0.0/16 · `BRANCH1` 10.2.0.0/16 ·
    `RFC1918` 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16 · ports `WEB` 80, 443 · `DNS` 53 · `NTP` 123 ·
    `WAZUH_PORTS` 1514, 1515 (D043).
  - Target rules (order matters, first match wins, every rule with *Log* ticked):

    | Interface | # | Action | Source | Destination | Ports | Why |
    |---|---|---|---|---|---|---|
    | LAN | L1 | pass | B2_LAN | 10.3.20.11 | DNS (TCP/UDP) | users → branch DNS |
    | LAN | L2 | pass | B2_LAN | 10.3.20.10 | WEB | users → local web server |
    | LAN | L3 | pass | B2_LAN | HQ_NETS | AD/apps (DNS 53, Kerberos 88, LDAP 389, SMB 445, HTTPS 443) | branch → HQ servers via tunnel (limited) |
    | LAN | L4 | block | B2_LAN | BRANCH1 | any | branch → other branch denied |
    | LAN | L5 | pass | B2_LAN | ! RFC1918 | WEB | Internet browsing (IPS on) |
    | LAN | L6 | pass | B2_LAN | LAN address | ICMP | diagnostics |
    | SERVERS | S1 | pass | 10.3.20.11 | ! RFC1918 | DNS | dnsmasq upstream (8.8.8.8, 1.1.1.1) |
    | SERVERS | S2 | pass | B2_SERVERS | ! RFC1918 | WEB | updates (no NTP: the LXCs use the Proxmox host clock) |
    | SERVERS | S3 | pass | B2_SERVERS | ! RFC1918 | TCP WAZUH_PORTS | agents → Wazuh Cloud over the Internet (D043); description `SERVERS-to-WAZUH-cloud` |
    | TRANSIT | R1–R4 | (keep) | | | | tunnel + diagnostics (D040) |
    | all | — | (implicit) block | any | any | any | default deny |
  - Remove: LAN "Default allow LAN to any" (IPv4 + IPv6), any remaining TEMP rule on SERVERS.
  - OPNsense → relay LXC-DNS (UDP 514) is traffic from the firewall itself: no pass rule needed (D043).
    Outbound NAT (automatic) already covers SERVERS → WAN, so S3 reaches the Internet via INET-RTR.
  - Tests (from PC-A2 = `pct enter 103`, LXC-WEB = `pct enter 101`):
    `getent hosts lxc-web.tradewind.lab` ✅ · `curl -s -o /dev/null -w "%{http_code}\n" http://10.3.20.10/` → 200 ✅ ·
    `curl -sI https://deb.debian.org | head -1` ✅ · `ping -c2 10.2.10.101` ❌ (blocked, visible in Firewall → Log Files →
    Live View) · from LXC-WEB `apt update` ✅.
  - Done when: all tests as expected; GW_VPNB2 online; rules exported in `machine2/opnsense/README.md` (table) and a
    config backup in `C:\ISO\backups` (not in Git). 📸 `w3-12-opnsense-rules-lan.png`, `w3-13-opnsense-rules-servers.png`, `w3-14-opnsense-live-view-deny.png`.

- [x] **5. FG-A1: replace `LAN-to-WAN-temp`** → done 08/12 inside the SD-WAN task (D042)
  - The SD-WAN step deletes policy 1 and recreates 3 policies within the EVAL budget: A1-LAN → ZN-INET (web, NAT),
    A1-LAN → ZN-VPN (HQ-NETS), ZN-VPN → A1-LAN. That is the final branch 1 policy set.

## Day 2–3 (Tue 08/12 – Wed 09/12) — Cloud: account, network, web VM, WAF

> **D044 (11/12): provider = Azure for Students.** Vocabulary below: VPC → **VNet** (`vnet-tradewind-cloud`, resource group
> `rg-tradewind-cloud`), security group / cloud firewall → **NSG**, smallest free shape → small B-series VM. One VM
> (VM-CLOUD-WEB 10.10.1.10) also plays GW-CLOUD (task 10). Evidence C1: `w3-16-cloud-budget-alert.png`, `w3-16b-azure-budget-alert-thresholds.png`.

- [x] **6. C1 — Cloud account + budget alert** — ✅ 11/12: **Microsoft Azure, Azure for Students (D044)**; Google Cloud was tried
  first, then abandoned. One VM: GW-CLOUD role and web app on the **same VM** VM-CLOUD-WEB 10.10.1.10 (strongSwan + Nginx).
  - Choice criteria: free, public IP, Debian/Ubuntu image, ready before 12/12.
    Candidates considered: Oracle Cloud *Always Free*, Google Cloud *e2-micro*, AWS, Azure.
  - How: create the account (university email), enable MFA on the cloud account, create a **budget alert** at the
    smallest amount (e.g. 1 €/1 $) with an email notification.
  - Why: zero budget (§14); the alert is the safety net if a paid resource is created by mistake.
  - Done when: account + MFA + budget alert exist. 📸 `w3-16-cloud-budget-alert.png`. No account ID or key in Git.

- [ ] **7. C2 — VNet 10.10.0.0/16 + VM-CLOUD-WEB** (Azure, D044 — resource group `rg-tradewind-cloud`, region France Central
  or the region the subscription allows)
  - How: VNet `vnet-tradewind-cloud` **10.10.0.0/16**, subnet `snet-web` **10.10.1.0/24**; VM-CLOUD-WEB private IP **10.10.1.10**
    (static), Debian 12/13 or Ubuntu 24.04, small B-series size; static public IP; SSH key only (no password login); **NSG**:
    inbound TCP 22 **from your public IP only**, TCP 80/443 from anywhere (needed for T8 from Kali through INET-RTR's NAT),
    UDP 500/4500 from FG-HQ's real public path (set in task 10).
  - In the VM: `sudo apt update && sudo apt -y upgrade`, timezone Africa/Casablanca, user `labadmin`, `ufw` allow 22/80/443.
  - Why: EF9 — the customer web app lives in the public cloud.
  - Done when: `ssh labadmin@<public IP>` works with the key; `curl http://<public IP>` from INET-RTR answers.
    Files: `cloud/README.md` (provider, region, VM size, IPs — public IP may be written, no keys). 📸 `w3-17-cloud-vpc-vm.png`.

- [ ] **8. C3 — Web app + WAF (Nginx + ModSecurity v3 + OWASP CRS)**
  - App: a small test page with a GET parameter that talks to a database (e.g. a 20-line PHP page querying SQLite
    `?id=`), or DVWA in a container — keep it minimal. It only has to be *reachable* and *injectable without WAF*.
  - WAF (Debian/Ubuntu packages): `sudo apt install nginx libnginx-mod-http-modsecurity modsecurity-crs`; enable
    ModSecurity in the server block (`modsecurity on; modsecurity_rules_file /etc/nginx/modsec/main.conf;`), `main.conf`
    includes `/etc/modsecurity/modsecurity.conf`, `crs-setup.conf` and the CRS rules; set `SecRuleEngine DetectionOnly`
    first, check `/var/log/modsec_audit.log`, then **`SecRuleEngine On`** (blocking). Exact paths depend on the
    distribution: check `dpkg -L modsecurity-crs` and ask Claude with the output.
  - Why: ES7 — the WAF blocks web attacks (SQL injection, XSS) before they reach the app.
  - Quick check from the VM: `curl -s -o /dev/null -w "%{http_code}\n" "http://localhost/?id=1"` → 200;
    `curl -s -o /dev/null -w "%{http_code}\n" "http://localhost/?id=1%20UNION%20SELECT%201,2,3--"` → **403**.
  - Done when: normal request 200, injection 403, audit log line with the CRS rule id (942xxx = SQLi).
    Config copied to `cloud/waf/` (nginx site + modsecurity main.conf, no secrets). 📸 `w3-18-waf-403.png`.

- [ ] **9. C4 — T8 from Kali** (external attack, the realistic version of the internal test abandoned on 06/12)
  - Path: Kali 192.0.2.100 → INET-RTR (NAT on ens36) → real Internet → cloud public IP.
  - How (Kali): `sqlmap -u "http://<public IP>/?id=1" --batch --level 1 --risk 1` (WAF On → sqlmap reports 403 /
    "WAF/IPS detected", no injection found). Optional comparison: same command with `SecRuleEngine DetectionOnly` → sqlmap
    finds the injection (then set the WAF back **On**).
  - Done when: sqlmap blocked, audit log shows the source IP and rule ids. Results in `tests/results/T8/`
    (sqlmap output, audit log extract). 📸 Kali terminal + audit log + 403. Update the test table in the report doc.

## Day 4 (Thu 10/12) — HQ–Cloud tunnel ⚠️ JOINT

- [ ] **10. GW-CLOUD + tunnel FG-HQ ↔ GW-CLOUD (T5)** ⚠️ **JOINT** (Niama configures the HQ side)
  - Design: GW-CLOUD role = **VM-CLOUD-WEB 10.10.1.10** itself (D044), Debian/Ubuntu + strongSwan (`swanctl`), like VPN-B2: the Linux kernel accepts ESP-DES (D039), so
    it can talk to the EVAL FortiGate. Transit 10.255.3.0/30; selectors **10.1.20.0/24 ↔ 10.10.1.0/24**; FG-HQ peer =
    the public IP the cloud sees from FG-HQ's side (through INET-RTR NAT and the home router), so **NAT-T on** and
    `remote_addrs = %any` + identity by FQDN/keyid (fill `shared/tunnel-sheets/hq-cloud.md` together first).
  - Cloud side: NSG allows UDP 500/4500 inbound. Gateway and web app are the same VM, so no IP forwarding and no Azure
    route table entry are needed (D044).
  - Why: EF9 — the HQ reaches the cloud app privately; since D043 the cloud VM's Wazuh agent goes straight
    to Wazuh Cloud over the Internet, not through this tunnel.
  - Done when: `swanctl --list-sas` shows the child SA installed; from SRV-AD (10.1.20.0/24 = the protected HQ subnet) `curl http://10.10.1.10` works
    (**T5**). 📸 tunnel up on both sides + curl through the tunnel (`tests/results/T5/`).

## Day 5 (Fri 11/12) — Week-2 joint leftovers ⚠️ JOINT (book the session with Niama now)

- [ ] **11. Joint session J1 + J2** — J1 ✅ 07/12 (items 1–3); SD-WAN FG-A1 ✅ 08/12; **remaining: FG-HQ SD-WAN + item 5 (T2/T3)**
  1. Week-1 leftovers: WAN2 ping FG-HQ ↔ INET-RTR, **reboot test** INET-RTR + ZT-BRIDGE, snapshots `vxlan-ok`.
  2. **T1 branch 1 screenshots** (`docs/report/screenshots-checklist.md`, joint part J1–J4).
  3. **B6** — Niama applies `machine1/fg-hq/ipsec-hq-b2.md` (PSKs sent privately). Meriem watches OPNsense Firewall →
     Live View (UDP 500/4500 to 10.3.0.2) and VPN-B2 `sudo swanctl --list-sas 2>&1 | grep -v plugin`.
     Test: VPN-B2 / PC-A2 ↔ SRV-AD ping. **T1 branch 2** ✅ + screenshots. Check Suricata Alerts: no IKE false positive.
  4. **SD-WAN on FG-A1** (week-2 task 5) and on FG-HQ (Niama), within the 3-policy / 3-route budget.
  5. **T2 and T3** with `tests/t2-wan1-cut.sh`, `tests/t2-measure.sh`, `tests/t3-netem.sh` (procedure `tests/README.md`).
  - Done when: T1 (both branches), T2 (< 5 s), T3 (WAN2 picked) pass with screenshots in `tests/results/T1|T2|T3/`.

## Day 6 (Sat 12/12) — Full attack rehearsal ⚠️ JOINT

- [ ] **12. Rehearsal of all tests T1–T10** (specification: complete rehearsal at the end of week 3)
  - Run each test once, in order, without fixing anything live; note what fails in a list for Sunday.
  - Meriem's attacks: T6 Nmap (`sudo nmap -sS -Pn` against 203.0.113.30, 203.0.113.10, 198.51.100.10), T7 Hydra
    (target agreed with Niama, wordlist `machine2/kali/wordlists/` — D016), T8 sqlmap against the cloud.
  - Niama checks: Suricata alerts and, if the trial is running, Wazuh Cloud alerts (D043); T4, T9, T10.
  - Done when: the test table has a "rehearsal" column filled (pass / fail / note).

## Day 7 (Sun 13/12) — End of week

- [ ] **13. End of week**
  - Fix what failed in the rehearsal (last chance: no new configuration in week 4).
  - Exports without secrets: FG-A1 (`machine2/fg-a1/fg-a1-week3.md`), OPNsense rules table, VPN-B2 `hq.conf` (placeholders),
    cloud configs (`cloud/`). OPNsense XML backup → `C:\ISO\backups` only.
  - **D043 prep** (before the trial starts): `apt install rsyslog` on LXC-DNS + relay config ready (`docs/plan/wazuh-cloud.md` §6),
    rule S3 tested (`nc -zv <WAZUH_CLOUD_ADDRESS> 1514` once the address exists), dnsmasq query-log decision.
  - Snapshots of every Machine 2 VM: `w3-final`.
  - Docs: `progress.md`, `decisions.md` (D044 cloud, others), report doc (chapters cloud/WAF, Suricata, branch 2 security;
    tests table), `next-session.md`, Troubleshooting.txt. Push with `scripts\git-sync.ps1`.

---

## Joint sessions this week
| When | Session | Niama needs |
|---|---|---|
| Thu 10/12 | J3 — HQ–Cloud tunnel (T5) | FG-HQ, tunnel sheet `hq-cloud.md` filled |
| ≤ Fri 11/12 | J2 — FG-HQ SD-WAN, T2/T3 (J1 done 07/12) | ZT-BRIDGE, FG-HQ, FW-HQ, SRV-AD |
| Sat 12/12 | J4 — full rehearsal | everything on; Wazuh Cloud trial running if the date rule allows (D043) |

## Concepts to learn this week (≈ 1 h/day, ask Claude to explain with your addresses)
IDS vs IPS · netmap · HOME_NET/EXTERNAL_NET · rule actions and policies · default deny and rule order · aliases ·
Azure VNet, subnets, NSG, static public IP · NAT-T in the cloud · WAF vs IPS (layer 7 vs signatures on packets) ·
ModSecurity + OWASP CRS anomaly scoring · SQL injection (UNION-based) · sqlmap basics.
