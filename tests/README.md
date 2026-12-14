# Tests

| Test | Scripts | Where | Needs |
|---|---|---|---|
| **T2** cut WAN1 → failover < 5 s | `t2-wan1-cut.sh` (INET-RTR) + `t2-measure.sh` (PC-A1) | Machine 2 | FG-HQ up, SD-WAN on FG-A1 (route 10.1.0.0/16 via ZN-VPN) |
| **T3** degrade WAN1 → SD-WAN picks the SLA-compliant link | `t3-netem.sh` (INET-RTR) | Machine 2 | idem |

Both INET-RTR scripts act on `vxlan10` (WAN1 between the two machines): WAN1 traffic between FG-A1 and FG-HQ is
**bridged** through INET-RTR (`br-wan1`), not routed, so the degradation is applied on the bridge port, not on `br-wan1`.
They always remove the netem qdisc at the end (trap on EXIT / Ctrl+C). Manual cleanup if needed:
`sudo tc qdisc del dev vxlan10 root` · check: `tc qdisc show dev vxlan10`.
Side effect: branch 2 (VPN-B2) also loses WAN1 towards FG-HQ → it should fail over to 198.51.100.10 (WAN2 of FG-HQ).

## T2 procedure (joint session)
1. Copy the scripts: `scp tests/t2-wan1-cut.sh tests/t3-netem.sh inet-rtr:~` and `scp tests/t2-measure.sh labadmin@10.2.10.100:~`, then `chmod +x` them.
2. PC-A1: `./t2-measure.sh 10.1.0.1 60`
3. Within ~10 s, INET-RTR: `sudo ./t2-wan1-cut.sh 30`
4. FG-A1 during the cut: `diagnose sys sdwan health-check` (HQ-WAN1 dead) and `diagnose sys sdwan service` (HQ-WAN2 selected).
5. Read "longest gap" at the end of t2-measure → T2 PASS if < 5 s. Screenshot + log in `tests/results/`.

## T3 procedure (joint session)
1. FG-A1: `diagnose sys sdwan health-check` (both links in SLA).
2. INET-RTR: `sudo ./t3-netem.sh 60`
3. FG-A1 after ~5 s: HQ-WAN1 out of SLA (**loss > 5 %**, D042 — the script injects 20 % loss), `diagnose sys sdwan service4` → HQ-WAN2.
4. After the restore: traffic back on HQ-WAN1. Screenshots in `tests/results/`.

## T11 procedure (bonus, D047)
1. Kali: `sudo wg-quick up wg0` then `sudo wg show` (latest handshake < 2 min). OPNsense shell: `wg show`.
2. Kali: `curl -v --max-time 15 http://10.3.20.10/` → 200 OK, "from 10.9.0.2".
3. Kali: `nc -zv -w 5 10.3.20.10 22` → timeout (least privilege).
4. OPNsense Firewall → Log Files → Live View, filter `src contains 10.9.0.2`: pass on :80, block on :22.
5. If the rule does not apply: `grep -n opt4 /tmp/rules.debug` must not show `Interface opt4 not found` (interface must be enabled).

## T6 / T7 / T8 — expected results (SOC = Wazuh Cloud, D043)
Procedures and commands: `docs/plan/wazuh-cloud.md` §7. Alerts are read in the **Wazuh Cloud** dashboard (Niama) and
exported as CSV right after each test (the trial environment is deleted at expiry).

| Test | Attack (Kali 192.0.2.100) | Expected result |
|---|---|---|
| **T6** | `sudo nmap -sS -Pn -p 1-1000 <target>`, `sudo nmap -sV -Pn -p 22,80,443 <target>` (203.0.113.30, 203.0.113.10, 198.51.100.10) | Suricata alert (ET SCAN, blocked on branch 2 — D041) **and** a **Wazuh Cloud alert** (group `suricata`, src 192.0.2.100) received through the site relay (LXC-DNS / HQ relay) — 100 % of runs |
| **T7** | `hydra -l labadmin -P machine2/kali/wordlists/passwords.txt ssh://<target> -t 4 -V` | **Wazuh Cloud alert** sshd brute force (5763 / 5712) from the target's agent **and** active response `firewall-drop` blocks 192.0.2.100 for 600 s (`iptables` DROP on the target, Hydra gets no answer) |
| **T8** | `sqlmap -u "http://<public IP>/?id=1" --batch --level 1 --risk 1` | WAF returns 403 (ModSecurity CRS 942xxx in the audit/error log) **and** a **Wazuh Cloud alert** (web attack / SQL injection) from the VM-CLOUD-WEB agent; source = home router's public IP (NAT) |

## Evidence (screenshots for the report)
Take them **during** the test; each one shows the device prompt, the command, its output and the time.
Store them in `tests/results/<test>/`, named `T2-03-fga1-sdwan-service-during.png`. Blur any password/PSK (D025).

| Test | Screenshots to take |
|---|---|
| T1 | per tunnel: `diagnose vpn ike gateway list` (phase 1 up), `diagnose vpn tunnel list` (phase 2 + counters), ping PC-A1 → HQ; strongSwan `swanctl --list-sas` for branch 2 |
| T2 | before: `diagnose sys sdwan health-check` (both alive) · during: cut script output + health-check (WAN1 dead) + `diagnose sys sdwan service` (WAN2) · after: t2-measure result (longest gap, PASS) |
| T3 | before: health-check in SLA · during: netem script output + health-check (WAN1 out of SLA) + service (WAN2) · after: back to WAN1 |
| T6 | `T6-01-kali-nmap` · `T6-02-opnsense-suricata-alerts` · `T6-03-wazuh-suricata-alert-b2` · `T6-04-wazuh-suricata-alert-hq` · `T6-wazuh-alerts.csv` |
| T7 | `T7-01-kali-hydra` · `T7-02-wazuh-alert-5763` · `T7-03-wazuh-active-response` · `T7-04-target-iptables-drop` · `T7-wazuh-alerts.csv` |
| T8 | `T8-01-kali-sqlmap` · `T8-02-waf-403-auditlog` · `T8-03-wazuh-sqli-alert` · `T8-wazuh-alerts.csv` |
| T11 | `T11-01a-wg-instance` · `T11-01b-wg-peer` · `T11-02-fw-rule-wan` · `T11-02-fw-rule-wgnomad` · `T11-02b-pfctl-wg0-rules` · `T11-03a-opnsense-wg-handshake` · `T11-03b-kali-wg-handshake` · `T11-04-kali-curl-success` · `T11-05-opnsense-fwlog-pass-block` · `T11-06-kali-ssh-denied` (lists only, never the key edit forms) |

## Results
| Test | Date | Result | Evidence |
|---|---|---|---|
| T1 (branch 1) | 2026-11-30 | HQ-WAN1 / HQ-WAN2 up, 5/5 pings each | `shared/tunnel-sheets/hq-a1-wan1.md`, `hq-a1-wan2.md` |
| T1 (branch 1, final) | 2026-12-07 | HQ-WAN1/HQ-WAN2 established; 5/5 through each tunnel; rx = tx, 0 errors (RTT 240–1240 ms over ZeroTier) | `tests/results/T1/T1-01-fga1-ike.png`, `T1-02-fga1-tunnels.png`, `T1-03-fga1-ping-through-tunnels.png` |
| T1 (branch 2) | 2026-12-07 | FG-HQ B2-WAN1 ↔ VPN-B2 via OPNsense NAT-T 4500: ESTABLISHED + INSTALLED, 5/5 packets in/out, ping VPN-B2 → FG-HQ 10.1.0.1 3/3 | `tests/results/T1/T1-04-vpnb2-sas-ping.png` |
| T11 (bonus, D047) | 2026-12-14 | Kali → WireGuard (OPNsense B2, UDP 51820) → LXC-WEB: handshake OK, `curl` 200 OK from 10.9.0.2; SSH 10.3.20.10:22 blocked (default deny), both visible in Live View | `tests/results/T11/` |
