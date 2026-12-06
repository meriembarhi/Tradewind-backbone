# Week 4 — Member 2 (Meriem) — Machine 2: SOC agents, attacks, evidence, deliverables

**Dates:** Mon 14/12 → Sun 20/12/2026 (defence date to confirm).
**Goal of the week:** Machine 2's logs reach SRV-WAZUH, every Kali attack is detected (and blocked where required) with
evidence, the test table, MITRE map and Meriem's report chapters are finished, cloud resources are deleted after the demo.
**Rule (specification §11): no new network or security configuration in week 4.** Allowed: Wazuh agents/log forwarding
(planned SOC step), running tests, fixing a broken test, documentation. Anything else → note it as a limit in the report.
Overview: `docs/plan/plan-4-weeks.md`.

Format of each task: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Niama online (SRV-WAZUH on Machine 1).
Ask Claude: *"I'm Meriem, Member 2. Help me with task X of docs/week4-member2-meriem.md."*

---

## Day 1 (Mon 14/12) — Wazuh agents on Machine 2 ⚠️ JOINT (SRV-WAZUH 10.1.20.20 must be up)

- [ ] **1. Prerequisites**
  - HQ–Branch2 and HQ–Cloud tunnels up (T1/T5); OPNsense rule S3 (SERVERS → 10.1.20.20 TCP 1514/1515) present;
    Niama has opened 1514/1515 on SRV-WAZUH and FW-HQ for 10.3.0.0/16 and 10.10.1.0/24.
  - Same time everywhere (NTP from INET-RTR, D013): `timedatectl` on each Linux host.

- [ ] **2. Agent on LXC-DNS (10.3.20.11)**
  - How: install the Wazuh agent with the **same major version as SRV-WAZUH** (Niama gives the version and the
    registration password, never committed). Debian: Wazuh repo + `WAZUH_MANAGER="10.1.20.20" apt install wazuh-agent`,
    then `systemctl enable --now wazuh-agent`. Add the dnsmasq query log to the agent (`<localfile>` →
    `/var/log/dnsmasq.log`, format `syslog`).
  - ⚠️ LXC note: if the agent's syscheck/rootcheck complains in an unprivileged container, keep it — note it as a limit.
  - Done when: the agent is **Active** in the Wazuh dashboard; a DNS query from PC-A2 shows up in Discover. 📸 `w4-01`.

- [ ] **3. Agent on VM-CLOUD-WEB (10.10.1.10), through the HQ–Cloud tunnel**
  - Same install; manager 10.1.20.20 (reached via GW-CLOUD). Add `/var/log/nginx/access.log`, `error.log` and the
    ModSecurity audit log as `<localfile>` entries.
  - Done when: agent Active; a T8 request produces a Wazuh event (web attack / ModSecurity). 📸 `w4-02`.

- [ ] **4. OPNsense → Wazuh (syslog) including Suricata alerts**
  - How: OPNsense **System → Settings → Logging → Remote**: destination 10.1.20.20 UDP 514, applications *filter* (pf) and
    *suricata* (eve syslog is already on, D041). Traffic leaves via TRANSIT → VPN-B2 → tunnel (route 10.1.0.0/16 via GW_VPNB2).
  - Niama: SRV-WAZUH must accept syslog from 10.3.0.1 (`<remote><connection>syslog</connection>…<allowed-ips>`).
  - Done when: a Suricata alert (Nmap from Kali) appears in Wazuh with the OPNsense source. 📸 `w4-03`.
  - This is a log-forwarding setting (SOC step), allowed in week 4.

- [ ] **5. VPN-B2 and INET-RTR (optional)** — agent on VPN-B2 (strongSwan logs = tunnel up/down events for T1/T2).
  INET-RTR is the "Internet": no agent (it is not part of Tradewind).

## Day 2 (Tue 15/12) — Attacks from Kali (final runs, with Niama watching Wazuh) ⚠️ JOINT

Every attack: snapshot Kali first, start a screen recording if the video needs it, note start/end time (UTC + local).

- [ ] **6. T6 — Nmap → IPS detection + Wazuh alert (100 %)**
  - Targets: branch 2 `203.0.113.30` (Suricata on OPNsense, D041), HQ `203.0.113.10` / `198.51.100.10` (Suricata on FW-HQ or
    FG-HQ IPS — Niama's side).
  - How: `sudo nmap -sS -Pn -p 1-1000 <target>` then `sudo nmap -sV -Pn -p 22,80,443 <target>`.
  - Done when: each scan = IPS alert (blocked on branch 2) **and** a Wazuh alert. 📸 Kali output, OPNsense Alerts, Wazuh alert
    (`tests/results/T6/`).

- [ ] **7. T7 — SSH brute force → Wazuh alert + source blocked**
  - Target agreed in week 3 (open decision in `decisions.md`: SRV-WEB-DMZ via a test-only policy from 192.0.2.100).
  - How: `hydra -l labadmin -P machine2/kali/wordlists/passwords.txt ssh://<target> -t 4 -V` (the real password is **not**
    in the list — D016).
  - Done when: Wazuh rule 5710/5712-type alerts (authentication failures / brute force), active response blocks
    192.0.2.100 (Niama's config), Hydra stops getting answers. Also watch for "ET SCAN Hydra User-Agent"-type IPS hits.
    📸 `tests/results/T7/`.

- [ ] **8. T8 — final run** (same as week 3 task 9, now with the Wazuh event from task 3). 📸 `tests/results/T8/`.

- [ ] **9. Cross-checks for Niama's tests** (Meriem = "Contrôle")
  - T4 (stop FW-HQ-01 → ≤ 5 lost packets): run `ping -i 0.2` from PC-A1 or PC-A2 to SRV-AD during the stop, count losses.
  - T9 (DMZ → LAN denied): check the block log line Niama shows.
  - T10 (read-only admin): log in with the read-only account and try to change one setting → refused. 📸 each.

## Day 3 (Wed 16/12) — Test table + MITRE ATT&CK

- [ ] **10. Test table T1–T10** (owner: Meriem, completed by Niama)
  - Columns: test · requirement (EF/ES) · expected · obtained · evidence (file names) · status · date · who ran / who checked.
  - Where: report doc tests table (Statut enum) + `tests/README.md` results table. Every line links to `tests/results/<T>/`.

- [ ] **11. MITRE ATT&CK map (ES10, bonus)**
  - Map each attack to tactics/techniques and to the control that detects/blocks it, e.g.:
    T1595 Active Scanning / T1046 Network Service Discovery → Nmap → Suricata ET SCAN (block) + Wazuh;
    T1110.001 Password Guessing → Hydra → Wazuh brute-force rule + active response;
    T1190 Exploit Public-Facing Application → sqlmap → ModSecurity CRS 942xxx + Wazuh.
  - Deliverable: `docs/report/mitre-attack.md` (table) + optional ATT&CK Navigator layer JSON.

## Day 4 (Thu 17/12) — Report chapters (Meriem)
- [ ] **12. Chapters** in the shared report doc (https://claude.ai/artifact/FeL5oA5DYDxyM8uVcmEras):
  simulated Internet + ZeroTier/VXLAN (D037) · branch 1 (FG-A1, SD-WAN, licence limits D026/D039) · branch 2 (OPNsense,
  plan B VPN-B2 D040, Suricata D041, rules) · cloud + WAF · attacks + MITRE · limits (EVAL licence, DES, internal threats
  not covered by ET rules, single VPN-B2) · lessons learned (Troubleshooting.txt highlights). Screenshots from `docs/report/img/`.

## Day 5 (Fri 18/12) — Video + defence rehearsal ⚠️ JOINT
- [ ] **13. Video** (script together): architecture → tunnels up → T2 failover live → T6/T7/T8 attacks with alerts → wrap-up.
  Record on the two machines with screen sharing; keep each segment short.
- [ ] **14. Defence rehearsal**: slides (Slides artifact), who presents what, timing, likely jury questions (DES, plan B,
  HOME_NET, why OPNsense HA, cloud choice).

## Day 6–7 (Sat 19/12 – Sun 20/12) — Freeze
- [ ] **15. Final exports and freeze**: snapshots `final` on every VM; exports without secrets; final `progress.md`;
  push with `scripts\git-sync.ps1`; tag the repo (`git tag v1.0-defence`).
- [ ] **16. Delete the cloud resources after the demo** (§14): VMs, disks, public IPs, VPC; check the billing page shows 0;
  keep the budget alert until the account is closed. Note the deletion date in `progress.md`. 📸 billing page.

## Concepts to learn this week
Wazuh architecture (manager, indexer, dashboard, agents) · decoders and rules · active response · syslog forwarding ·
MITRE ATT&CK tactics vs techniques · writing a test table that proves a requirement.
