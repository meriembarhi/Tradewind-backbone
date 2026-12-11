# Wazuh Cloud runbook — SOC of Tradewind-backbone (D043)

Created 2026-12-08. Owners: **Niama** (account, HQ relay + HQ agents, alert views, T7 active response) ·
**Meriem** (branch-2 relay + agents, VM-CLOUD-WEB agent, Kali attacks). Week plans: `docs/week4-member1-niama.md`,
`docs/week4-member2-meriem.md`. Overview: `docs/plan/plan-4-weeks.md`.

**Secrets (D025):** nothing below contains a real value. Placeholders:
`<WAZUH_CLOUD_ADDRESS>` (agent connection address of the environment, shown in the dashboard), `<WAZUH_ENROLL_PASSWORD>`
(agent enrollment password), `<WAZUH_AGENT_VERSION>` (version offered by the dashboard's *Deploy new agent* wizard),
`<HQ_RELAY_IP>` (HQ relay host, undecided). Defence date: **Fri 18/12/2026** → trial start **Thu 10/12**. Real values live only in
`C:\ISO\lab-passwords.txt` on each PC — never in Git, the report doc, Troubleshooting.txt or a screenshot (blur them).

Each section: **Principle → Steps → Checks → 📸 Evidence**.

---

## 1. Why Wazuh Cloud (D043) and limits for the report

**Principle.** Wazuh = SIEM/XDR: a *manager* decodes and correlates events and triggers responses, an *indexer* stores them,
a *dashboard* shows them, and *agents* on the hosts ship logs and run active responses. On Niama's PC the official OVA never
kept indexer + manager + dashboard running together (RAM), so the SOC moves to **Wazuh Cloud** (same software, hosted by
Wazuh): manager, indexer and dashboard run at Wazuh; only the agents stay in the lab.

**What changes**
| Before (SRV-WAZUH OVA) | Now (Wazuh Cloud) |
|---|---|
| SRV-WAZUH 10.1.20.20 in HQ SERVERS | no VM; environment on the Internet (`<WAZUH_CLOUD_ADDRESS>`) |
| agents → 10.1.20.20 TCP 1514/1515 **through the IPsec tunnels** | agents → **Internet** TCP 1514 (events) / 1515 (enrollment), outbound only |
| firewalls → 10.1.20.20 syslog UDP 514 | firewalls → **local rsyslog relay of their site** UDP 514 → file → that host's agent |
| active response by the agent | unchanged (the manager orders, the agent on the target executes) |

**Limits to state in the report**
- Logs leave the lab over the Internet to a third party (lab data only, no real personal data).
- Depends on the trial window (14 days, environment deleted at expiry — no billing will be added) and on a working
  Internet connection on demo day.
- The SOC no longer depends on the IPsec tunnels — a design improvement (monitoring survives a tunnel outage) but the
  cloud environment is reachable only through each site's Internet breakout.
- Firewalls cannot send syslog to the cloud directly (agents only): hence one relay per site.
- Some firewall logs (OPNsense `filterlog`) have no default Wazuh decoder: they are stored, not alerted, unless a custom
  decoder is written. Suricata (JSON) and sshd/web logs are decoded out of the box.

## 2. Timeline — when to start the trial

**Principle.** Free trial = **14 days**, no credit card; **an agent must be enrolled within 4 days of sign-up**;
the environment is **deleted at expiry** unless billing is added (we will not). So the trial must cover the full
rehearsal (**Sat 12/12**) **and** the defence day.

**✅ Decided 08/12: defence Fri 18/12/2026 → start the trial Thu 10/12** (expires 24/12: covers the 12/12 rehearsal and the defence with 6 days of margin, and leaves 08–09/12 to prepare relays and rules).

General rule kept for reference: start trial = defence − 10 days at the latest (expiry = defence + 4 days of margin). It covers 12/12 only if the start is
on or before 12/12, i.e. defence ≤ 22/12.

| Defence date | Start trial | Expires (start + 14) | Rehearsal 12/12 covered? |
|---|---|---|---|
| ≤ 18/12 | **immediately** (08/12 or the next day) | ≤ 22/12 | yes |
| 20/12 | 10/12 | 24/12 | yes |
| 22/12 | 12/12 (morning, before the rehearsal) | 26/12 | yes |
| 23/12 – 25/12 | defence − 10 = 13–15/12 | 27–29/12 | **no** → either start on 12/12 (margin shrinks to 1–3 days after the defence, risky) or run the 12/12 rehearsal without Wazuh (Suricata/WAF/local logs) and do the SOC part in week 4 |
| > 25/12 | defence − 10 | — | no — rehearsal without Wazuh |

**Ready BEFORE starting the trial** (so the 4-day rule is never a problem):
- [ ] Relays prepared: rsyslog installed and configured (§6) on LXC-DNS (branch 2) and on the HQ relay host.
- [ ] Firewall rules in place (§4): OPNsense S3, FW-HQ S2/D3/T3, FG-HQ egress policy with TCP 1514/1515.
- [ ] Test hosts have Internet + DNS: `getent hosts packages.wazuh.com` works on every Linux agent host.
- [ ] Wazuh APT repo added on the Linux hosts (§5 steps 1–3) but **agent not installed yet** (needs the address).
- [ ] Both members available on the start day (J0 in the plan) to enroll at least one agent that same day.

**At expiry (or the day after the defence, whichever comes first) — export FIRST**
1. Screenshots of every alert used as evidence (already taken during tests — check `tests/results/T6|T7|T8/`).
2. CSV of the alert lists: dashboard *Discover / Threat hunting* → filter → *Share / Reporting* → **Generate CSV**
   → save in `tests/results/<T>/` (check the CSV contains no secret; it contains lab IPs only).
3. Optional PDF reports from the modules (*Generate report*).
4. After the defence: `systemctl disable --now wazuh-agent` on the Linux agents (stops outbound retries); Windows
   `NET STOP WazuhSvc`. Note the end date in `docs/progress.md`.

📸 `docs/report/img/w4-01-wazuh-cloud-trial-dates.png` (environment page with creation/expiry date — blur account e-mail).

## 3. Account and environment

**Principle.** One environment for the whole lab, owned by the SOC owner (Niama), so both machines' agents report to the
same manager and alerts can be correlated.

**Steps (Niama, Meriem online)**
1. wazuh.com/cloud → *Start free trial* with the university e-mail; enable MFA on the account if offered.
2. Create the environment: profile **Small**, **nearest region** to Morocco (an EU region — note which one in
   `docs/progress.md`; the region is not a secret).
3. Note in `C:\ISO\lab-passwords.txt` (both PCs, shared privately — not by Git or chat logs): dashboard URL, admin user,
   admin password, `<WAZUH_CLOUD_ADDRESS>`, `<WAZUH_ENROLL_PASSWORD>`, agent version shown by *Deploy new agent*.
4. Create a second dashboard user for Meriem if the trial allows it (otherwise share the admin login privately).
5. Agent groups (optional but tidy): `hq`, `branch2`, `cloud` — lets you push `<localfile>` blocks centrally later.

**Checks:** dashboard opens; *Deploy new agent* wizard shows the address and the command with the enrollment password.
📸 `docs/report/img/w4-02-wazuh-cloud-environment.png` (blur URL token, e-mail, Cloud ID if it is part of the URL).

## 4. Network requirements per firewall

**Principle.** Agents open **outbound** TCP connections (1515 once to enroll, 1514 permanently for events). Nothing inbound
is opened anywhere. DNS must resolve `<WAZUH_CLOUD_ADDRESS>`. All Internet traffic of the lab leaves through INET-RTR
(`ens36` NAT) and then the home router — both already masquerade everything.

| Device | Change (rule name per CLAUDE.md §8) | Why |
|---|---|---|
| **OPNsense branch 2** | SERVERS rule **S3**: pass TCP, src `B2_SERVERS`, dst **! RFC1918**, ports `WAZUH_PORTS` (1514, 1515), log, description `SERVERS-to-WAZUH-cloud` | LXC-DNS (and LXC-WEB if ever) agents → Internet |
| OPNsense branch 2 | nothing for syslog: OPNsense → LXC-DNS 10.3.20.11 UDP 514 is firewall-originated traffic | relay |
| OPNsense branch 2 (optional) | TRANSIT: pass TCP 10.3.0.2 → ! RFC1918 `WAZUH_PORTS` | only if VPN-B2 gets an agent |
| **FW-HQ-01/02** | SERVERS **S2**: `HQ_SERVERS` → ! RFC1918 TCP `WAZUH_PORTS`; DMZ **D3**: `SRV_WEB` → ! RFC1918 TCP `WAZUH_PORTS`; TRANSIT **T3**: 10.1.0.1 (FG-HQ) [+ 10.2.10.1 FG-A1, optional] → `HQ_RELAY` UDP 514 | HQ agents → Internet; FG-HQ syslog → relay |
| FW-HQ-01/02 | nothing for their own syslog → `HQ_RELAY` (firewall-originated) | relay |
| **FG-HQ** | the existing Internet-egress policy (port3 transit → WAN/ZN-INET, NAT) gets a custom service `WAZUH-AGENT` TCP 1514-1515 **appended** — no new policy (3/3 used). If no egress policy exists yet, that is the 3rd slot: decide with the week-3 licence split | HQ agents leave via FG-HQ NAT |
| FG-HQ | `config log syslogd setting` → server `<HQ_RELAY_IP>` (local-out traffic, no policy needed) | FG-HQ logs |
| **FG-A1** (optional) | `config log syslogd setting` → server `<HQ_RELAY_IP>`, `source-ip 10.2.10.1` so it matches the tunnel selectors; local-out, **no FG-A1 policy used**; FG-HQ policy 2 (A1-to-HQ) must allow UDP 514 and FW-HQ T3 must list 10.2.10.1 — to verify in a joint session | branch-1 logs (otherwise documented as a limit) |
| **Azure NSG** (VM-CLOUD-WEB, D044) | nothing: Azure NSGs allow outbound to the Internet by default, no inbound needed for Wazuh. `ufw` default outgoing = allow | VM-CLOUD-WEB agent |

FG-HQ commands (Niama, snapshot `pre-wazuh` first):
```
config firewall service custom
edit "WAZUH-AGENT"
set tcp-portrange 1514-1515
next
end
show firewall policy                     # find the port3 -> WAN/ZN-INET (NAT) policy id = <EGRESS_ID>
config firewall policy
edit <EGRESS_ID>
append service "WAZUH-AGENT"
next
end
config log syslogd setting
set status enable
set server "<HQ_RELAY_IP>"
set mode udp
set port 514
set source-ip 10.1.0.1
end
config log syslogd filter
set severity information
set forward-traffic enable
set local-traffic disable
end
```
Rollback: `unselect service "WAZUH-AGENT"` in the policy; `config log syslogd setting` → `set status disable`.

**Checks (from each agent host, after the address is known)**
```
getent hosts <WAZUH_CLOUD_ADDRESS>
nc -zv -w 5 <WAZUH_CLOUD_ADDRESS> 1515
nc -zv -w 5 <WAZUH_CLOUD_ADDRESS> 1514
```
Windows (SRV-AD): `Test-NetConnection <WAZUH_CLOUD_ADDRESS> -Port 1514` and `-Port 1515` → `TcpTestSucceeded : True`.
Firewall side: OPNsense / FW-HQ *Firewall → Log Files → Live View* filter port 1514 → pass on S3 / S2 / D3.
📸 `docs/report/img/w4-03-opnsense-s3-wazuh-pass.png`, `w4-04-fwhq-s2-wazuh-pass.png`.

## 5. Agents

**Principle.** One agent per monitored host. It enrolls once on TCP 1515 with the enrollment password (gets a key), then
streams events on TCP 1514. The agent version must not be newer than the manager: use the version the *Deploy new agent*
wizard proposes and hold the package.

| Host | OS | Owner | Agent group | Logs collected | Used by |
|---|---|---|---|---|---|
| SRV-AD 10.1.20.10 | Windows Server 2022 | Niama | hq | Windows Security / System / Application event channels (default) | logons, T9/T10 context |
| SRV-WEB-DMZ 10.1.30.10 | Debian 13 | Niama | hq | `/var/log/auth.log` (sshd), web server logs | **T7** (target, open decision), T9 |
| HQ relay `<HQ_RELAY_IP>` | Debian (to decide) | Niama | hq | `/var/log/remote/*.log` = FG-HQ, FW-HQ-01/02, (FG-A1) syslog incl. FW-HQ Suricata | **T6** (HQ) |
| LXC-DNS 10.3.20.11 | Debian (LXC 102) | Meriem | branch2 | `/var/log/remote/*.log` = OPNsense filter + **Suricata eve**; `/var/log/dnsmasq.log` (if `log-queries` on) | **T6** (branch 2) |
| VM-CLOUD-WEB 10.10.1.10 | Debian/Ubuntu (cloud) | Meriem | cloud | `/var/log/nginx/access.log`, `/var/log/nginx/error.log` (ModSecurity messages), `/var/log/auth.log`; optional ModSecurity audit log in JSON | **T8** |
| VPN-B2 10.3.0.2 (optional) | Debian 13 | Meriem | branch2 | `/var/log/auth.log`, strongSwan (charon) messages | T1/T2 context |
| PC-HQ (optional) | — | Niama | hq | — | — |
| INET-RTR, Kali | — | — | — | **no agent** (they are "the Internet" and the attacker, not Tradewind) | — |

⚠️ **Debian 13 has no `/var/log/auth.log` by default** (journald only). Install rsyslog on every Debian agent host whose
auth/sshd logs matter (`apt install rsyslog`), otherwise T7 sees nothing.

**Install — Debian / Ubuntu** (as root; in the LXC: `pct enter 102`; on a VM prefix with `sudo`)
```
apt-get install -y gnupg curl rsyslog
curl -s https://packages.wazuh.com/key/GPG-KEY-WAZUH | gpg --no-default-keyring --keyring gnupg-ring:/usr/share/keyrings/wazuh.gpg --import
chmod 644 /usr/share/keyrings/wazuh.gpg
echo "deb [signed-by=/usr/share/keyrings/wazuh.gpg] https://packages.wazuh.com/4.x/apt/ stable main" > /etc/apt/sources.list.d/wazuh.list
apt-get update
WAZUH_MANAGER="<WAZUH_CLOUD_ADDRESS>" WAZUH_REGISTRATION_PASSWORD="<WAZUH_ENROLL_PASSWORD>" \
  WAZUH_AGENT_NAME="LXC-DNS" WAZUH_AGENT_GROUP="branch2" apt-get install -y wazuh-agent=<WAZUH_AGENT_VERSION>-1
apt-mark hold wazuh-agent
systemctl daemon-reload
systemctl enable --now wazuh-agent
```
(Agent names = device names of CLAUDE.md §4. The *Deploy new agent* wizard prints the same command with the real values:
copy it from there, never into a committed file. Clear the shell history afterwards: `history -c`.)

**Install — Windows (SRV-AD, PowerShell as Administrator)**
```
Invoke-WebRequest -Uri https://packages.wazuh.com/4.x/windows/wazuh-agent-<WAZUH_AGENT_VERSION>-1.msi -OutFile $env:TEMP\wazuh-agent.msi
msiexec.exe /i $env:TEMP\wazuh-agent.msi /q WAZUH_MANAGER="<WAZUH_CLOUD_ADDRESS>" WAZUH_REGISTRATION_PASSWORD="<WAZUH_ENROLL_PASSWORD>" WAZUH_AGENT_NAME="SRV-AD" WAZUH_AGENT_GROUP="hq"
NET START WazuhSvc
```
Then `Clear-History` and delete `(Get-PSReadLineOption).HistorySavePath` lines containing the password.

**Extra `<localfile>` blocks** — append at the end of `/var/ossec/etc/ossec.conf` (a second `<ossec_config>` block is
allowed), then `systemctl restart wazuh-agent`:
```xml
<!-- VM-CLOUD-WEB -->
<ossec_config>
  <localfile><log_format>apache</log_format><location>/var/log/nginx/access.log</location></localfile>
  <localfile><log_format>apache</log_format><location>/var/log/nginx/error.log</location></localfile>
  <localfile><log_format>syslog</log_format><location>/var/log/auth.log</location></localfile>
</ossec_config>
```
```xml
<!-- LXC-DNS (dnsmasq query log only if log-queries + log-facility=/var/log/dnsmasq.log are set) -->
<ossec_config>
  <localfile><log_format>syslog</log_format><location>/var/log/dnsmasq.log</location></localfile>
</ossec_config>
```
(The relay `<localfile>` is in §6. Recent agents already read `/var/log/auth.log` and nginx logs by default if they exist
at install time — check `grep -A2 "<localfile>" /var/ossec/etc/ossec.conf` before adding duplicates.)

**Checks**
- Host: `/var/ossec/bin/wazuh-control status` (all running) · `grep -iE "connected|error|enroll" /var/ossec/logs/ossec.log | tail`
  → `Connected to the server ([<WAZUH_CLOUD_ADDRESS>]:1514/tcp)`. Windows: `C:\Program Files (x86)\ossec-agent\ossec.log`.
- Dashboard: *Agents* → the host is **Active**, right name, right group, version.
📸 `docs/report/img/w4-05-wazuh-agents-active.png` (all agents list, both machines).

## 6. Syslog relays

**Principle.** Firewalls speak syslog (UDP 514) but Wazuh Cloud only accepts agents. A small Linux host on the same site
receives the syslog with **rsyslog**, writes one file per source IP, and its **Wazuh agent** reads those files
(`<localfile>`) and ships them over TCP 1514. The relay never forwards to the cloud by itself.

| Site | Relay | Senders | Owner |
|---|---|---|---|
| Branch 2 | **LXC-DNS 10.3.20.11** | OPNsense (sends from 10.3.20.1): *filter* + *suricata* | Meriem |
| HQ | **`<HQ_RELAY_IP>`** — open: SRV-WEB-DMZ (no new VM, but logs would sit in the least-trusted zone) or a small Debian VM in SERVERS (recommended, ~512 MB RAM; e.g. reuse the free address 10.1.20.20) | FG-HQ 10.1.0.1, FW-HQ-01/02 (from their interface toward the relay) | Niama |
| Branch 1 | none by default; option = FG-A1 → HQ relay through the tunnel (§4) | FG-A1 | Meriem + Niama |
| Cloud | none (VM-CLOUD-WEB has its own agent) | — | — |

**rsyslog config** — `/etc/rsyslog.d/10-tradewind-relay.conf` (adapt the allowed IPs per site):
```
module(load="imudp")
template(name="RelayPerHost" type="string" string="/var/log/remote/%FROMHOST-IP%.log")
ruleset(name="relay") {
  if ($fromhost-ip == "10.3.20.1") then {
    action(type="omfile" dynaFile="RelayPerHost" template="RSYSLOG_TraditionalFileFormat"
           dirCreateMode="0750" fileCreateMode="0640")
  }
  stop
}
input(type="imudp" port="514" ruleset="relay")
```
HQ relay: replace the `if` by `if ($fromhost-ip == "10.1.0.1" or $fromhost-ip == "<FW_HQ_01_IP>" or $fromhost-ip == "<FW_HQ_02_IP>") then {`
(FW-HQ source IPs = their interface toward the relay; read them in the relay file names or with `tcpdump -n udp port 514`).
Unknown senders are dropped (`stop`) — the relay is not an open syslog server.

```
mkdir -p /var/log/remote
rsyslogd -N1                 # syntax check
systemctl restart rsyslog
ss -ulpn | grep ':514'       # rsyslogd listening on UDP 514
```
Log rotation — `/etc/logrotate.d/tradewind-relay`:
```
/var/log/remote/*.log {
  daily
  rotate 7
  compress
  missingok
  notifempty
}
```
**Agent `<localfile>` on the relay** (append to `/var/ossec/etc/ossec.conf`, restart the agent):
```xml
<ossec_config>
  <localfile>
    <log_format>syslog</log_format>
    <location>/var/log/remote/*.log</location>
  </localfile>
</ossec_config>
```
If FortiGate lines are not decoded (FortiGate sends `date=… time=… devname=…` without a program name), write FortiGate
sources with a message-only template instead: `template(name="MsgOnly" type="string" string="%msg%\n")` and test in
the dashboard *Ruleset test* tool with one raw line.

**Sender configuration**
- OPNsense branch 2: *System → Settings → Logging → Remote* → **+**: Transport `UDP(4)`, Applications **filter** (firewall)
  and **suricata**, Levels info and above, Hostname `10.3.20.11`, Port `514`, RFC5424 **unticked** (BSD format) → Save → Apply.
  Suricata eve syslog output is already on (D041).
- FW-HQ-01/02: same page, Hostname `<HQ_RELAY_IP>`, applications filter + suricata.
- FG-HQ / FG-A1: §4 commands.

**Test with `logger`** (from any Linux host whose IP is allowed, or temporarily allow your test host):
```
logger -n 10.3.20.11 -P 514 -d -t sshd "Failed password for invalid user relaytest from 192.0.2.250 port 4242 ssh2"
tail -n 3 /var/log/remote/*.log          # on the relay: the line is there
```
In the dashboard the line raises an sshd alert (rule family 5710, srcip 192.0.2.250) on the relay agent → the whole chain
relay → agent → cloud works. Then trigger a real event: Kali `sudo nmap -sS -Pn -p 1-200 203.0.113.30` → Suricata alert
in `/var/log/remote/10.3.20.1.log` → Wazuh alert.
📸 `docs/report/img/w4-06-relay-lxcdns-files.png` (terminal: `ss -ulpn`, `ls -l /var/log/remote`, `tail`),
`w4-07-wazuh-relay-logger-test.png`.

## 7. Detection use cases mapped to tests

All attacks from **KALI 192.0.2.100** (snapshot Kali first; note start/end time). Alerts are checked by Niama in the
dashboard (*Threat hunting / Discover*), filter `data.srcip: 192.0.2.100` or `rule.groups: …`. Export a CSV per test (§2).

### T6 — Nmap → IPS detection + Wazuh Cloud alert (100 %)
- Path: Kali → target public IP → Suricata (OPNsense branch 2, D041; FW-HQ at HQ) → eve syslog → relay → agent → cloud.
- Kali (commands already used in the repo):
  `sudo nmap -sS -Pn -p 1-200 203.0.113.30` · `sudo nmap -sS -Pn -p 1-1000 <target>` · `sudo nmap -sV -Pn -p 22,80,443 <target>`
  with `<target>` = 203.0.113.30 (branch 2), 203.0.113.10 / 198.51.100.10 (HQ, published service only).
- Expected: Suricata alerts (e.g. sid 2009582 "ET SCAN NMAP -sS window 1024") → Wazuh rule group **`ids, suricata`**
  (Suricata alert rule 86601), `data.src_ip: 192.0.2.100`, agent = LXC-DNS (branch 2) / HQ relay (HQ). 5 runs → 5 alerts.
- 📸 `tests/results/T6/T6-01-kali-nmap.png`, `T6-02-opnsense-suricata-alerts.png`, `T6-03-wazuh-suricata-alert-b2.png`,
  `T6-04-wazuh-suricata-alert-hq.png`, CSV `T6-wazuh-alerts.csv`.

### T7 — SSH brute force → Wazuh Cloud alert + source IP blocked
- Target: agreed in week 3 (open decision in `docs/decisions.md`: SRV-WEB-DMZ via test-only policy `KALI-to-DMZ-ssh-test`,
  source 192.0.2.100 only). The target needs the agent + rsyslog (`/var/log/auth.log`) + `iptables` (`apt install iptables`,
  used by `firewall-drop`).
- Detection rules (default sshd ruleset): 5760 authentication failed, **5763** brute force (many failures from one IP),
  5710/**5712** for invalid users.
- Active response — manager configuration (Niama, dashboard *Server management → Settings → Edit configuration*; menu
  name differs by version):
  ```xml
  <active-response>
    <disabled>no</disabled>
    <command>firewall-drop</command>
    <location>local</location>
    <rules_id>5763,5712</rules_id>
    <timeout>600</timeout>
  </active-response>
  ```
  (`firewall-drop` command definition is in the default configuration — check it exists.) Save → restart the manager from
  the dashboard. If the trial does not allow editing the manager configuration: open question → fallback = fail2ban on the
  target, documented as a deviation from "Wazuh blocks".
- Kali: `hydra -l labadmin -P machine2/kali/wordlists/passwords.txt ssh://<target> -t 4 -V` (real password not in the list — D016).
- Checks on the target: `tail /var/ossec/logs/active-responses.log` (firewall-drop add 192.0.2.100) ·
  `sudo iptables -L INPUT -n | grep 192.0.2.100` (DROP) · Hydra stops getting answers; after 600 s the rule is removed.
  The alert's `srcip` must be **192.0.2.100** — if it shows a firewall address, the path NATs the source and the block hits
  the wrong IP (fix the test policy, not the response).
- 📸 `tests/results/T7/T7-01-kali-hydra.png`, `T7-02-wazuh-alert-5763.png`, `T7-03-wazuh-active-response.png`,
  `T7-04-target-iptables-drop.png`, CSV `T7-wazuh-alerts.csv`.

### T8 — SQL injection → blocked by WAF + logged (Wazuh Cloud alert)
- Path: Kali → INET-RTR NAT → Internet → VM-CLOUD-WEB public IP; nginx + ModSecurity CRS returns 403; the agent ships
  nginx access/error logs.
- Kali: `sqlmap -u "http://<public IP>/?id=1" --batch --level 1 --risk 1`; quick check:
  `curl -s -o /dev/null -w "%{http_code}\n" "http://<public IP>/?id=1%20UNION%20SELECT%201,2,3--"` → 403.
- Expected in Wazuh: web access-log attack rules (group **`web, attack, sql_injection`**) and the "multiple 4xx from the same
  source" correlation; nginx error.log line `ModSecurity: Access denied with code 403 … [id "942…"]` (CRS 942xxx = SQLi).
  Note: the source IP seen by the cloud VM is **the home router's public IP**, not 192.0.2.100 (NAT) — explain it in the report.
- 📸 `tests/results/T8/T8-01-kali-sqlmap.png`, `T8-02-waf-403-auditlog.png`, `T8-03-wazuh-sqli-alert.png`, CSV `T8-wazuh-alerts.csv`.

## 8. Troubleshooting

| Symptom | Likely cause | Check / fix |
|---|---|---|
| Agent never **Active**; `ossec.log`: `Unable to connect to … 1514` | outbound 1514/1515 blocked (OPNsense S3, FW-HQ S2/D3, FG-HQ egress service, home/university network) | `nc -zv <WAZUH_CLOUD_ADDRESS> 1514/1515` from the host; Live View on each firewall; try from INET-RTR to isolate the home network |
| `Could not resolve hostname` / `Unable to resolve` | DNS | `getent hosts <WAZUH_CLOUD_ADDRESS>`; DNS rule (DNS 53) on the zone; LXC-DNS upstream 8.8.8.8 |
| `Invalid password` / enrollment refused on 1515 | wrong `WAZUH_REGISTRATION_PASSWORD`, or 1515 blocked | re-run with the wizard's command; `/var/ossec/bin/agent-auth -m <WAZUH_CLOUD_ADDRESS> -P '<WAZUH_ENROLL_PASSWORD>'` then restart |
| `Duplicate agent name` | host re-enrolled after a reinstall | remove the old agent in the dashboard, enroll again |
| Agent version error | agent newer than the manager | install `<WAZUH_AGENT_VERSION>` from the wizard; `apt-mark hold wazuh-agent` |
| Relay: nothing in `/var/log/remote` | rsyslog not listening, sender misconfigured, sender IP not in the `if`, firewall | `ss -ulpn \| grep 514`; `tcpdump -n -i any udp port 514` on the relay; sender's remote-logging page; FW-HQ T3 |
| File grows but no Wazuh event | `<localfile>` missing/typo, agent not restarted, permissions | `grep "remote" /var/ossec/logs/ossec.log` (*Analyzing file*); files mode 0640 root (agent reads as root) |
| Events arrive but no alert | no decoder/rule for that format (e.g. OPNsense filterlog), or level 0 | dashboard *Ruleset test* with one raw line; Suricata lines must contain the JSON (`{"timestamp":…"event_type":"alert"`) |
| Wrong source IP on relay files (e.g. 10.3.0.1 instead of 10.3.20.1) | OPNsense sends from the interface of the route to the relay | adjust the rsyslog `if` to the real source IP seen by `tcpdump` |
| T7: alert but no block | active response not enabled, rule id not in `rules_id`, no `iptables` on the target, alert srcip ≠ 192.0.2.100 | `active-responses.log` on the target; manager configuration; `which iptables` |
| No auth events at all on Debian 13 | no `/var/log/auth.log` (journald only) | `apt install rsyslog` then restart the agent |
| Dashboard unreachable / agents disconnected all at once | trial expired → environment deleted | nothing to recover: use the exported screenshots/CSV (§2) |
