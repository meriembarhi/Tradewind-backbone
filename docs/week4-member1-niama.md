# Week 4 — Member 1 (Niama) — Machine 1: SOC (Wazuh), detection of the attacks, deliverables

**Dates:** Mon 14/12 → Sun 20/12/2026 (defence date to confirm).
**Goal of the week:** SRV-WAZUH collects the logs of both machines, every Kali attack raises an alert (T6), SSH brute force
is detected and the source blocked (T7), and the final flow matrix, exports and Niama's report chapters are done.
**Rule (specification §11): no new network/security configuration in week 4** — SOC configuration (agents, syslog inputs,
rules, active response) is the planned exception. Overview: `docs/plan/plan-4-weeks.md`.

Format: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Meriem online.
Ask Claude: *"I'm Niama, Member 1. Help me with task X of docs/week4-member1-niama.md."*

---

## Day 1 (Mon 14/12) — Wazuh server ready for both machines

- [ ] **1. SRV-WAZUH (10.1.20.20) health**: dashboard reachable from ADMIN, disk space, time synced (NTP INET-RTR), version
  noted (Meriem installs agents of the same version). Registration password set (`/var/ossec/etc/authd.pass`, never in Git).
- [ ] **2. Agents on HQ servers**: SRV-AD (Windows agent + Security/Sysmon-style event channels), SRV-WEB-DMZ (Linux agent:
  auth.log, nginx/apache logs), PC-HQ (optional). Done when all are **Active**. 📸 agents list.
- [ ] **3. Syslog inputs** in `/var/ossec/etc/ossec.conf`:
  `<remote><connection>syslog</connection><port>514</port><protocol>udp</protocol><allowed-ips>…</allowed-ips></remote>` for
  FG-HQ (10.1.0.1), FW-HQ-01/02 (10.1.0.2/.3), OPNsense branch 2 (10.3.0.1, through the tunnel), FG-A1 (through the tunnel,
  if its policy budget allows). FG-HQ: `config log syslogd setting` → server 10.1.20.20, port 514, source-ip 10.1.0.1.
  FW-HQ: System → Settings → Logging → Remote (filter + suricata).
  Done when: firewall events and Suricata alerts appear in Discover. 📸.
- [ ] **4. Machine 2 agents ⚠️ JOINT**: Meriem installs LXC-DNS, VM-CLOUD-WEB (and VPN-B2) agents
  (`docs/week4-member2-meriem.md` tasks 2–4); Niama checks they are Active and their logs arrive.

## Day 2 (Tue 15/12) — Detection of the attacks ⚠️ JOINT (Meriem attacks from Kali)

- [ ] **5. T6 — Nmap → IPS + Wazuh (100 %)**: Suricata alerts from FW-HQ and OPNsense branch 2 arrive in Wazuh (rule groups
  `ids`, `suricata`); if a scan is not visible, check decoders (`/var/ossec/bin/wazuh-logtest` with a raw line).
  📸 alert per target in `tests/results/T6/`.
- [ ] **6. T7 — SSH brute force → alert + source blocked**
  - Target agreed with Meriem (open decision: SRV-WEB-DMZ via a test-only path from 192.0.2.100).
  - Detection: Wazuh SSH authentication failure / brute-force rules (multiple failures from one source).
  - Block: Wazuh **active response** `firewall-drop` on the target host (blocks 192.0.2.100 for e.g. 600 s), or an API call to
    FW-HQ adding 192.0.2.100 to a block alias — choose one and document it.
  - Done when: Hydra gets no more answers after N attempts; Wazuh shows the alert and the active-response event. 📸 `tests/results/T7/`.
- [ ] **7. T8 log check**: ModSecurity/nginx events from VM-CLOUD-WEB visible in Wazuh (Meriem runs sqlmap). 📸.
- [ ] **8. Cross-checks for Meriem's tests** (Niama = "Contrôle"): T2, T3 (FG-HQ side), T5 (curl from HQ), T8 (log). 📸.

## Day 3 (Wed 16/12) — Final flow matrix + exports
- [ ] **9. Final flow matrix** (deliverable): every allowed flow from CLAUDE.md §5 with the device and rule that implements it
  (FG-HQ policy id, FW-HQ rule, OPNsense branch 2 rule, FG-A1 policy), and the test that proves it. File
  `docs/report/flow-matrix.md` + table in the report doc.
- [ ] **10. Exports without secrets**: FG-HQ full config (PSKs → placeholders) in `machine1/fg-hq/`, FW-HQ rules tables in
  `machine1/fw-hq-01/README.md`, Wazuh custom rules/decoders (if any) in `machine1/srv-wazuh/`. XML backups stay outside Git.

## Day 4 (Thu 17/12) — Report chapters (Niama)
- [ ] **11. Chapters** in the shared report doc: HQ design (D030 two-tier, CARP HA, T4) · hub tunnels + SD-WAN (HQ side) ·
  HQ security (zones, flow matrix, IPS on FW-HQ, filtering, DMZ, remote-access VPN, roles + MFA, hardening) · SOC Wazuh
  (architecture, sources, alerts T6/T7, active response) · limits (EVAL licence: no FortiGuard, 3 policies/routes, DES).

## Day 5 (Fri 18/12) — Video + defence rehearsal ⚠️ JOINT
- [ ] **12. Video** segments for the HQ: HA failover (T4), Wazuh alerts during the attacks, read-only admin (T10).
- [ ] **13. Defence rehearsal**: slides, timing, jury questions (why OPNsense HA instead of FortiGate HA, why IPS on FW-HQ,
  how Wazuh blocks T7, what the academic licence would change).

## Day 6–7 (Sat 19/12 – Sun 20/12) — Freeze
- [ ] **14.** Snapshots `final` on every Machine 1 VM · final `progress.md` entry · push · help Meriem check that the cloud
  resources are deleted after the demo.

## Concepts to learn this week
Wazuh manager/indexer/dashboard · agents vs agentless syslog · decoders, rules, levels · `wazuh-logtest` · active response ·
correlating events from two machines (NTP) · writing evidence for a requirement.
