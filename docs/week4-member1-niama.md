# Week 4 — Member 1 (Niama) — Machine 1: SOC (Wazuh Cloud), detection of the attacks, deliverables

> **2026-12-08 — D043: SOC = Wazuh Cloud** (managed, 14-day trial timed for rehearsal + defence). Agents connect over the Internet
> (TCP 1514/1515) instead of 10.1.20.20; firewall syslog goes through a local rsyslog relay + agent. Tasks below that mention
> SRV-WAZUH / 10.1.20.20 apply to the cloud environment instead.


**Dates:** Mon 14/12 → **Fri 18/12/2026 = defence day**. ⚠️ Video, defence rehearsal and freeze move to **Wed 16/12 – Thu 17/12**.
**Goal of the week:** Wazuh Cloud receives the logs of both machines (agents + one syslog relay per site), every Kali attack
raises an alert (T6), SSH brute force is detected and the source blocked by active response (T7), and the final flow matrix,
exports and Niama's report chapters are done.
**Niama's SOC role (D043):** owner of the **Wazuh Cloud environment**, the **HQ relay**, the **HQ agents** (SRV-AD,
SRV-WEB-DMZ, relay), the **alert views** used as evidence and the **T7 active response**. No more SRV-WAZUH health tasks.
Runbook with every command: `docs/plan/wazuh-cloud.md` (§ numbers below refer to it).
**Rule (specification §11): no new network/security configuration in week 4** — SOC configuration (agents, relays,
log forwarding, rules, active response) is the planned exception. Overview: `docs/plan/plan-4-weeks.md`.

Format: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Meriem online.
Ask Claude: *"I'm Niama, Member 1. Help me with task X of docs/week4-member1-niama.md."*

---

## Before week 4 — J0, trial start day (**Thu 10/12** — defence Fri 18/12, trial ends 24/12) ⚠️ JOINT
- [ ] **0. Create the Wazuh Cloud environment** (runbook §2–§3)
  - Prerequisites ticked first (§2 list): HQ relay host chosen and rsyslog ready, FW-HQ rules S2/D3/T3, FG-HQ egress service
    `WAZUH-AGENT`, Wazuh APT repo on the Linux hosts.
  - How: wazuh.com/cloud → free trial (university e-mail, MFA), profile **Small**, nearest region → note dashboard URL, admin
    login, `<WAZUH_CLOUD_ADDRESS>`, `<WAZUH_ENROLL_PASSWORD>`, agent version in `C:\ISO\lab-passwords.txt` only; send them to
    Meriem privately. Groups `hq`, `branch2`, `cloud`.
  - Why: the trial deletes everything 14 days after sign-up: this date covers the rehearsal and the defence.
  - Done when: **one agent enrolled the same day** (4-day rule) — the HQ relay or SRV-AD. 📸 `docs/report/img/w4-01-wazuh-cloud-trial-dates.png`,
    `w4-02-wazuh-cloud-environment.png` (blur e-mail/URL token).

## Day 1 (Mon 14/12) — HQ relay + HQ agents

- [ ] **1. HQ relay** (runbook §6) on `<HQ_RELAY_IP>` (open decision: small Debian VM in SERVERS recommended, or SRV-WEB-DMZ)
  - How: `/etc/rsyslog.d/10-tradewind-relay.conf` (UDP 514, one file per source in `/var/log/remote/`, only FG-HQ 10.1.0.1 and
    FW-HQ-01/02 allowed), logrotate file, `rsyslogd -N1`, `systemctl restart rsyslog`, `ss -ulpn | grep :514`.
    Agent installed (§5, group `hq`) with the `<localfile>` `/var/log/remote/*.log`.
  - Senders: FW-HQ-01/02 *System → Settings → Logging → Remote* → `<HQ_RELAY_IP>` UDP 514, applications filter + suricata;
    FG-HQ `config log syslogd setting` (server `<HQ_RELAY_IP>`, source-ip 10.1.0.1 — §4).
  - Check: `logger -n <HQ_RELAY_IP> -P 514 -d -t sshd "Failed password for invalid user relaytest from 192.0.2.250 port 4242 ssh2"`
    from an allowed host → line in `/var/log/remote/` → sshd alert in the dashboard.
  - Done when: files exist for FG-HQ and FW-HQ-01 (and -02 after a CARP switch), test alert visible.
    📸 `docs/report/img/w4-08-hq-relay-files.png`, `w4-09-wazuh-hq-relay-test.png`.
- [ ] **2. Agents on SRV-AD and SRV-WEB-DMZ** (runbook §5)
  - SRV-AD (PowerShell admin): `Test-NetConnection <WAZUH_CLOUD_ADDRESS> -Port 1514` and `-Port 1515` → True; MSI install with
    `WAZUH_MANAGER`, `WAZUH_REGISTRATION_PASSWORD`, `WAZUH_AGENT_NAME="SRV-AD"`, `WAZUH_AGENT_GROUP="hq"`; `NET START WazuhSvc`;
    clear the PowerShell history.
  - SRV-WEB-DMZ (Debian): `apt install rsyslog iptables` (auth.log + firewall-drop for T7), then the APT install with
    `WAZUH_AGENT_NAME="SRV-WEB-DMZ"`; `apt-mark hold wazuh-agent`.
  - Check: `grep -i connected /var/ossec/logs/ossec.log`; FW-HQ Live View shows S2 / D3 passes on TCP 1514.
  - Done when: SRV-AD, SRV-WEB-DMZ and the relay are **Active** in *Agents*. 📸 `docs/report/img/w4-05-wazuh-agents-active.png`
    (taken once Meriem's agents are Active too).
- [ ] **3. Machine 2 agents ⚠️ JOINT** — Meriem enrolls LXC-DNS (+ branch-2 relay), VM-CLOUD-WEB (and VPN-B2 optional)
  (`docs/week4-member2-meriem.md` tasks 1–4). Niama checks in the dashboard: each agent Active, right group, events arriving.

## Day 2 (Tue 15/12) — Detection of the attacks ⚠️ JOINT (Meriem attacks from Kali)

- [ ] **4. Alert views (evidence)** — in *Threat hunting / Discover* save one search per test:
  `T6-suricata` (`rule.groups: suricata` and `data.src_ip: 192.0.2.100`), `T7-sshd` (`rule.id: 5760 or 5763 or 5712` +
  `rule.groups: active_response`), `T8-web` (`agent.name: VM-CLOUD-WEB` and `rule.groups: web`). After each test:
  *Generate CSV* → `tests/results/<T>/<T>-wazuh-alerts.csv`. Why: the trial is deleted at expiry — evidence must be exported.
- [ ] **5. T6 — Nmap → IPS + Wazuh Cloud alert (100 %)** (runbook §7)
  - Meriem scans 203.0.113.30 (branch 2) and the HQ public IPs (published service). Niama shows the Suricata alerts from the
    HQ relay (FW-HQ) and from LXC-DNS (OPNsense) — rule group `ids, suricata`, `src_ip 192.0.2.100`. If a scan is not visible:
    relay file? → *Ruleset test* with the raw line.
  - Done when: 5 scans = 5 alerts per site. 📸 `tests/results/T6/T6-03-wazuh-suricata-alert-b2.png`, `T6-04-wazuh-suricata-alert-hq.png`.
- [ ] **6. T7 — SSH brute force → alert + source blocked (active response)** (runbook §7)
  - Target = the week-3 decision (open in `decisions.md`: SRV-WEB-DMZ via test policy `KALI-to-DMZ-ssh-test`).
  - Manager configuration (dashboard *Server management → Settings → Edit configuration*):
    ```xml
    <active-response>
      <disabled>no</disabled>
      <command>firewall-drop</command>
      <location>local</location>
      <rules_id>5763,5712</rules_id>
      <timeout>600</timeout>
    </active-response>
    ```
    Save → restart the manager. If Wazuh Cloud does not allow this edit: note it (open question) and use the fallback of
    the runbook (fail2ban on the target, documented as a deviation).
  - Test: Meriem runs `hydra -l labadmin -P machine2/kali/wordlists/passwords.txt ssh://<target> -t 4 -V`.
  - Checks on the target: `tail /var/ossec/logs/active-responses.log`, `sudo iptables -L INPUT -n | grep 192.0.2.100`;
    the alert's `srcip` is 192.0.2.100 (not a firewall IP).
  - Done when: alert 5763 (or 5712) + active-response event in the dashboard, Hydra stops getting answers, DROP rule removed
    after 600 s. 📸 `tests/results/T7/T7-02-wazuh-alert-5763.png`, `T7-03-wazuh-active-response.png`, `T7-04-target-iptables-drop.png`.
- [ ] **7. T8 log check**: VM-CLOUD-WEB events (nginx access/error with ModSecurity 942xxx) visible in Wazuh Cloud while
  Meriem runs sqlmap. 📸 `tests/results/T8/T8-03-wazuh-sqli-alert.png`.
- [ ] **8. Cross-checks for Meriem's tests** (Niama = "Contrôle"): T2, T3 (FG-HQ side), T5 (curl from HQ), T8 (log). 📸.

## Day 3 (Wed 16/12) — Final flow matrix + exports
- [ ] **9. Final flow matrix** (deliverable): every allowed flow from CLAUDE.md §5 with the device and rule that implements it
  (FG-HQ policy id, FW-HQ rule, OPNsense branch 2 rule, FG-A1 policy), and the test that proves it. File
  `docs/report/flow-matrix.md` + table in the report doc.
- [ ] **10. Exports without secrets**: FG-HQ full config (PSKs → placeholders) in `machine1/fg-hq/`, FW-HQ rules tables in
  `machine1/fw-hq-01/README.md`, HQ relay rsyslog file + agent `<localfile>` blocks + active-response block (D043) in
  `machine1/hq-relay/` (folder to create; `machine1/srv-wazuh/` is obsolete). XML backups stay outside Git.

## Day 4 (Thu 17/12) — Report chapters (Niama)
- [ ] **11. Chapters** in the shared report doc: HQ design (D030 two-tier, CARP HA, T4) · hub tunnels + SD-WAN (HQ side) ·
  HQ security (zones, flow matrix, IPS on FW-HQ, filtering, DMZ, remote-access VPN, roles + MFA, hardening) · SOC Wazuh Cloud
  (D043: why the OVA was dropped, agents over the Internet, relays, alerts T6/T7, active response, limits: logs leave the lab,
  trial window, Internet dependency) · limits (EVAL licence: no FortiGuard, 3 policies/routes, DES).

## Day 5 (Fri 18/12) — Video + defence rehearsal ⚠️ JOINT
- [ ] **12. Video** segments for the HQ: HA failover (T4), Wazuh Cloud alerts during the attacks, read-only admin (T10).
- [ ] **13. Defence rehearsal**: slides, timing, jury questions (why OPNsense HA instead of FortiGate HA, why IPS on FW-HQ,
  how Wazuh blocks T7, why Wazuh Cloud and what if the Internet is down, what the academic licence would change).

## Thu 17/12 (evening) — Freeze · Fri 18/12 — Defence (was planned Sat 19–Sun 20)
- [ ] **14.** Snapshots `final` on every Machine 1 VM · final `progress.md` entry · push · help Meriem check that the cloud
  resources are deleted after the demo · **Wazuh Cloud end**: CSV/screenshots exported, agents stopped, trial left to expire
  (no billing) — `docs/plan/wazuh-cloud.md` §2.

## Concepts to learn this week
Wazuh manager/indexer/dashboard (SaaS vs self-hosted) · agents vs syslog relay · decoders, rules, levels · Ruleset test · active response ·
correlating events from two machines (NTP) · writing evidence for a requirement.
