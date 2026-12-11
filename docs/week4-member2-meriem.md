# Week 4 — Member 2 (Meriem) — Machine 2: SOC agents (Wazuh Cloud), attacks, evidence, deliverables

> **2026-12-08 — D043: SOC = Wazuh Cloud** (managed, 14-day trial timed for rehearsal + defence). Agents connect over the Internet
> (TCP 1514/1515) instead of 10.1.20.20; firewall syslog goes through a local rsyslog relay + agent. Tasks below that mention
> SRV-WAZUH / 10.1.20.20 apply to the cloud environment instead.


**Dates:** Mon 14/12 → **Fri 18/12/2026 = defence day**. ⚠️ Video, defence rehearsal and freeze move to **Wed 16/12 – Thu 17/12**.
**Goal of the week:** Machine 2's logs reach **Wazuh Cloud** (D043), every Kali attack is detected (and blocked where required)
with evidence, the test table, MITRE map and Meriem's report chapters are finished, cloud resources are deleted after the demo.
**Meriem's SOC role (D043):** branch-2 relay (LXC-DNS) + branch-2 agents (LXC-DNS, VPN-B2 optional), VM-CLOUD-WEB agent,
Kali attacks. Niama owns the Wazuh Cloud environment, HQ relay/agents, alert views and T7 active response.
Runbook with every command: `docs/plan/wazuh-cloud.md` (§ numbers below refer to it).
**Rule (specification §11): no new network or security configuration in week 4.** Allowed: Wazuh agents, relays, log
forwarding (planned SOC step), running tests, fixing a broken test, documentation. Anything else → note it as a limit in the report.
Overview: `docs/plan/plan-4-weeks.md`.

Format of each task: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Niama online (she owns the dashboard).
Ask Claude: *"I'm Meriem, Member 2. Help me with task X of docs/week4-member2-meriem.md."*

---

## Before week 4 — J0, trial start day (**Thu 10/12** — defence Fri 18/12, trial ends 24/12) ⚠️ JOINT
- [ ] **0. Be ready when Niama starts the trial** (runbook §2)
  - Rule S3 on OPNsense SERVERS = `B2_SERVERS → ! RFC1918 TCP WAZUH_PORTS (1514, 1515)`, description `SERVERS-to-WAZUH-cloud`, log on.
  - LXC-DNS: `apt-get install -y rsyslog gnupg curl`, relay file written (task 2), Wazuh APT repo added (runbook §5, steps up to
    `apt-get update`). Receive `<WAZUH_CLOUD_ADDRESS>` / `<WAZUH_ENROLL_PASSWORD>` privately → `C:\ISO\lab-passwords.txt` only.
  - Done when: `pct exec 102 -- getent hosts packages.wazuh.com` answers; first agent can be enrolled the same day (4-day rule).

## Day 1 (Mon 14/12) — Branch-2 relay and Machine 2 agents ⚠️ JOINT (Niama checks the dashboard)

- [ ] **1. Prerequisites**
  - Same time everywhere (NTP from INET-RTR, D013): `timedatectl` on each Linux host.
  - Outbound test from LXC-DNS (`pct enter 102`): `nc -zv -w 5 <WAZUH_CLOUD_ADDRESS> 1515` and `1514` → succeeded
    (if `nc` is missing: `apt-get install -y netcat-openbsd`). OPNsense Live View shows S3 passes.
  - Why: agents now go **out over the Internet** (OPNsense → INET-RTR NAT → home router), no longer through the tunnel.

- [ ] **2. LXC-DNS = branch-2 syslog relay + agent** (runbook §5–§6)
  - Relay: `/etc/rsyslog.d/10-tradewind-relay.conf` (UDP 514, accept only `10.3.20.1` = OPNsense on SERVERS, one file per
    source in `/var/log/remote/`), `/etc/logrotate.d/tradewind-relay`, then
    `mkdir -p /var/log/remote && rsyslogd -N1 && systemctl restart rsyslog && ss -ulpn | grep :514`.
  - Agent: `WAZUH_MANAGER="<WAZUH_CLOUD_ADDRESS>" WAZUH_REGISTRATION_PASSWORD="<WAZUH_ENROLL_PASSWORD>" WAZUH_AGENT_NAME="LXC-DNS"
    WAZUH_AGENT_GROUP="branch2" apt-get install -y wazuh-agent=<WAZUH_AGENT_VERSION>-1` → `apt-mark hold wazuh-agent` →
    `systemctl enable --now wazuh-agent` → `history -c`.
  - `<localfile>`: `/var/log/remote/*.log` (syslog) and, if dnsmasq logs queries (`log-queries` + `log-facility=/var/log/dnsmasq.log`
    in `tradewind.conf` — decide; it is noisy), `/var/log/dnsmasq.log`. Restart the agent.
  - ⚠️ LXC note: if syscheck/rootcheck complain in the unprivileged container, keep them — note it as a limit.
  - Done when: LXC-DNS **Active** in the dashboard; the `logger` test of runbook §6 raises an sshd alert. 📸
    `docs/report/img/w4-06-relay-lxcdns-files.png`, `w4-07-wazuh-relay-logger-test.png`.

- [ ] **3. OPNsense → relay (syslog) including Suricata alerts**
  - How: OPNsense **System → Settings → Logging → Remote** → **+**: Transport UDP(4), Applications **filter** + **suricata**
    (eve syslog already on, D041), Levels info+, Hostname **10.3.20.11**, Port 514, RFC5424 unticked → Save → Apply.
    No firewall rule needed (traffic from the firewall itself).
  - Check: `tail -f /var/log/remote/10.3.20.1.log` on LXC-DNS while Kali runs `sudo nmap -sS -Pn -p 1-200 203.0.113.30`
    → Suricata JSON line → Wazuh alert (group `suricata`) on agent LXC-DNS. If the file has another source IP, fix the
    rsyslog `if` (runbook §8).
  - Done when: a Suricata alert from Kali appears in Wazuh Cloud. 📸 `tests/results/T6/T6-03-wazuh-suricata-alert-b2.png`.
  - This is a log-forwarding setting (SOC step), allowed in week 4.

- [ ] **4. Agent on VM-CLOUD-WEB (10.10.1.10)** — directly over the Internet (not through the HQ–Cloud tunnel)
  - Cloud side: nothing to open (outbound allowed by default; no inbound for Wazuh). `nc -zv <WAZUH_CLOUD_ADDRESS> 1514/1515` OK.
  - Same APT install with `WAZUH_AGENT_NAME="VM-CLOUD-WEB"`, `WAZUH_AGENT_GROUP="cloud"` (with `sudo`); `<localfile>`
    `/var/log/nginx/access.log` + `/var/log/nginx/error.log` (format apache) + `/var/log/auth.log` (syslog) if not already
    present (runbook §5). Optional: ModSecurity audit log in JSON.
  - Done when: agent Active; a T8 request produces a Wazuh web-attack event (and the ModSecurity 942xxx line). 📸 `docs/report/img/w4-10-wazuh-cloud-web-agent.png`.

- [ ] **5. VPN-B2 (optional)** — agent with group `branch2` (auth.log + strongSwan = tunnel up/down events for T1/T2); needs a
  TRANSIT pass rule 10.3.0.2 → ! RFC1918 TCP WAZUH_PORTS (new rule → decide in the joint session, else skip and note it).
  INET-RTR and Kali: no agent (they are "the Internet" and the attacker, not Tradewind).

## Day 2 (Tue 15/12) — Attacks from Kali (final runs, with Niama watching Wazuh Cloud) ⚠️ JOINT

Every attack: snapshot Kali first, start a screen recording if the video needs it, note start/end time (UTC + local).
After each test Niama exports the CSV of the alerts (`tests/results/<T>/<T>-wazuh-alerts.csv`) — the trial is deleted at expiry.

- [ ] **6. T6 — Nmap → IPS detection + Wazuh Cloud alert (100 %)**
  - Targets: branch 2 `203.0.113.30` (Suricata on OPNsense, D041 → relay LXC-DNS), HQ `203.0.113.10` / `198.51.100.10`
    (Suricata on FW-HQ → HQ relay — Niama's side).
  - How: `sudo nmap -sS -Pn -p 1-1000 <target>` then `sudo nmap -sV -Pn -p 22,80,443 <target>`; 5 runs per target.
  - Done when: each scan = IPS alert (blocked on branch 2) **and** a Wazuh Cloud alert. 📸 `tests/results/T6/T6-01-kali-nmap.png`,
    `T6-02-opnsense-suricata-alerts.png`, `T6-03-wazuh-suricata-alert-b2.png` (+ Niama's `T6-04-…-hq.png`).

- [ ] **7. T7 — SSH brute force → Wazuh Cloud alert + source blocked**
  - Target agreed in week 3 (open decision in `decisions.md`: SRV-WEB-DMZ via a test-only policy from 192.0.2.100).
  - How: `hydra -l labadmin -P machine2/kali/wordlists/passwords.txt ssh://<target> -t 4 -V` (the real password is **not**
    in the list — D016).
  - Done when: Wazuh rule 5763 / 5712 alerts (brute force), active response `firewall-drop` blocks 192.0.2.100 (Niama's config,
    runbook §7), Hydra stops getting answers. Also watch for Suricata SSH-scan hits.
    📸 `tests/results/T7/T7-01-kali-hydra.png` (+ Niama's T7-02…04).

- [ ] **8. T8 — final run** (same as week 3 task 9, now with the Wazuh Cloud event from task 4):
  `sqlmap -u "http://<public IP>/?id=1" --batch --level 1 --risk 1`. In the report: the cloud VM sees the home router's
  public IP as source (NAT), not 192.0.2.100. 📸 `tests/results/T8/T8-01-kali-sqlmap.png`, `T8-02-waf-403-auditlog.png`,
  `T8-03-wazuh-sqli-alert.png`.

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
    T1595 Active Scanning / T1046 Network Service Discovery → Nmap → Suricata ET SCAN (block) + Wazuh Cloud;
    T1110.001 Password Guessing → Hydra → Wazuh brute-force rule + active response;
    T1190 Exploit Public-Facing Application → sqlmap → ModSecurity CRS 942xxx + Wazuh Cloud.
  - Deliverable: `docs/report/mitre-attack.md` (table) + optional ATT&CK Navigator layer JSON.

## Day 4 (Thu 17/12) — Report chapters (Meriem)
- [ ] **12. Chapters** in the shared report doc (https://claude.ai/artifact/FeL5oA5DYDxyM8uVcmEras):
  simulated Internet + ZeroTier/VXLAN (D037) · branch 1 (FG-A1, SD-WAN, licence limits D026/D039) · branch 2 (OPNsense,
  plan B VPN-B2 D040, Suricata D041, rules) · cloud + WAF · SOC on Machine 2 (branch-2 relay, agents to Wazuh Cloud, D043) · attacks + MITRE · limits (EVAL licence, DES, internal threats
  not covered by ET rules, single VPN-B2) · lessons learned (Troubleshooting.txt highlights). Screenshots from `docs/report/img/`.

## Day 5 (Fri 18/12) — Video + defence rehearsal ⚠️ JOINT
- [ ] **13. Video** (script together): architecture → tunnels up → T2 failover live → T6/T7/T8 attacks with alerts → wrap-up.
  Record on the two machines with screen sharing; keep each segment short.
- [ ] **14. Defence rehearsal**: slides (Slides artifact), who presents what, timing, likely jury questions (DES, plan B,
  HOME_NET, why OPNsense HA, cloud choice).

## Thu 17/12 (evening) — Freeze · Fri 18/12 — Defence (was planned Sat 19–Sun 20)
- [ ] **15. Final exports and freeze**: snapshots `final` on every VM; exports without secrets; final `progress.md`;
  push with `scripts\git-sync.ps1`; tag the repo (`git tag v1.0-defence`).
- [ ] **16. Delete the cloud resources after the demo** (§14): delete the resource group **`rg-tradewind-cloud`** (VM, disk, NIC, public IP,
  NSG, VNet — procedure in `cloud/README.md`); check in the portal that no resource is left;
  keep the budget alert until the subscription is closed. Note the deletion date in `progress.md`. 📸 empty resource list.
  Wazuh Cloud end (D043): check Niama exported the CSV/screenshots, then `systemctl disable --now wazuh-agent` on LXC-DNS,
  VM-CLOUD-WEB (deleted anyway) and VPN-B2; let the trial expire (no billing).

## Concepts to learn this week
Wazuh architecture (manager, indexer, dashboard, agents; SaaS vs self-hosted) · decoders and rules · active response ·
syslog relay (rsyslog → file → agent) · outbound-only agent connections ·
MITRE ATT&CK tactics vs techniques · writing a test table that proves a requirement.
