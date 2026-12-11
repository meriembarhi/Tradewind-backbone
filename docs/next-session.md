# Next session — Meriem (Machine 2)

Updated 2026-12-08 (after D042 SD-WAN FG-A1 and D043 Wazuh Cloud). Boot Windows into the **"Lab"** entry first (VBS = 0),
then start INET-RTR → FG-A1 → PVE. Start with `git pull`; end with `scripts\git-sync.ps1`. Snapshot before each risky change.
Plan of the week: `docs/week3-member2-meriem.md` · overview `docs/plan/plan-4-weeks.md` · SOC runbook `docs/plan/wazuh-cloud.md`.

## Done so far (short)
- W1 Machine 2 ✅ · plan B VPN-B2 (D040) ✅ · Suricata IDS/IPS on OPNsense (D041) ✅ · LXC-DNS fix ✅ · OPNsense IPsec service off ✅
- J1 (07/12) ✅: link restored, reboot test, **T1 branch 1 + branch 2** (B6), screenshots `tests/results/T1/`
- SD-WAN FG-A1 ✅ (08/12, D042: SLA on loss ≤ 5 %, 3 policies on zones, `LAN-to-WAN-temp` gone) · PC-A1 Internet OK
- Branch 2 rules: LAN ✅ (06/12), SERVERS S1–S3 ✅ (08/12, S3 = `SERVERS-to-WAZUH-cloud`)
- D043 documented: SOC on Wazuh Cloud, relays per site

## ▶️ Resume here (09/12)
- **First:** OPNsense remote logging sends nothing (tcpdump on LXC-DNS = 0 packets). Open the destination (✏️): Applications **filter + suricata**,
  Levels ≥ info, 10.3.20.11:514, BSD → Save → **Apply** → on LXC-DNS `timeout 30 tcpdump -ni eth0 -c 5 udp port 514`
  → then `tail /var/log/remote/10.3.20.1.log`. If still nothing: OPNsense shell `tcpdump -ni vtnet2 udp port 514`, *System → Log Files → General*.
- Step 6 rules tests ✅ (09/12) · OPNsense timezone → Etc/UTC ✅ · LXC-DNS relay ready (repo + rsyslog), agent tomorrow.
- Still to check: `timedatectl` on INET-RTR, `get system status` (System time) on FG-A1.

## Previous list
1. **Push** the D043 documentation: `scripts\git-sync.ps1`.
2. **Branch 2 rules, step 5 ✅ (08/12)** — 7 rules disabled (incl. LAN-to-HQ-apps), GW_VPNB2 online. ▶️ **Step 6 tests** from PC-A2 / LXC-WEB
   (getent, curl 10.3.20.10, curl https Internet, ping 10.2.10.x blocked in Live View, `nc -zv 10.3.20.10 22` blocked, apt update on LXC-WEB).
   📸 Live View deny → `w3-15-opnsense-live-view-deny.png`.
3. **Cloud** C1 account + budget alert (record **D044**) → C2 VPC/VM-CLOUD-WEB → C3 WAF → C4 T8 from Kali.
4. Defence **Fri 18/12** → **start the Wazuh Cloud trial Thu 10/12** (Niama + Meriem online, enroll one agent the same day).
   Before that date: LXC-DNS `apt-get install -y rsyslog gnupg curl` + relay config (§6) + Wazuh APT repo (§5, without installing the agent).

## ⚠️ Next joint session with Niama — J2 (ZT-BRIDGE + FG-HQ on)
0. **Resume first (08/12 night):** FG-A1 SD-WAN members 3/4 fixed (Troubleshooting 50) but tunnels were still down and SLA_HQ dead.
   FG-A1 `get vpn ipsec tunnel summary` → if 1/0, IKE debug (`diagnose debug application ike -1`, `diagnose vpn tunnel up HQ-WAN1`);
   Niama on FG-HQ: `get vpn ipsec tunnel summary`, `diagnose vpn ike gateway list`, snapshot `pre-sdwan`, then `show firewall policy`,
   `show router static`, `show firewall address`.
1. Niama: **SD-WAN on FG-HQ** (`week2-member1-niama.md` task 5, D042 thresholds, health-check names with `_`).
2. Check on FG-A1: `diagnose sys sdwan health-check` → SLA_HQ members alive; route 10.1.0.0/16 installed; PC-A1 → `ping 10.1.0.1`.
3. **T2 and T3** (`tests/README.md`): `t2-wan1-cut.sh` + `t2-measure.sh`, then `t3-netem.sh` (20 % loss) on `vxlan10`; also watch
   VPN-B2 fail over to 198.51.100.10 (B2-WAN2). Screenshots per `tests/README.md`.
4. Then J3 (HQ–Cloud tunnel, T5) once the cloud VM exists — sheet `shared/tunnel-sheets/hq-cloud.md`.

## Pending
- Academic FortiGate licence: ask the supervisor; also ask approval of plan B (D040), OPNsense HA at HQ (D030) and Wazuh Cloud (D043).
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan`.
