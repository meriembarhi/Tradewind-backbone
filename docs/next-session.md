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

## ▶️ Resume here
1. **Push** the D043 documentation: `scripts\git-sync.ps1`.
2. **Branch 2 rules, step 5** (`week3-member2-meriem.md` task 4): disable "Default allow LAN to any" (IPv4 + IPv6), floating
   "TEMP servers outbound", WAN "TEMP test IPsec A1" ×3 → Apply → tests from PC-A2 / LXC-WEB (list in task 4). Snapshot `pre-rules` = rollback.
   Check GW_VPNB2 stays online. 📸 `w3-14-opnsense-live-view-deny.png`.
3. **Cloud** C1 account + budget alert (record **D044**) → C2 VPC/VM-CLOUD-WEB → C3 WAF → C4 T8 from Kali.
4. **Ask the supervisor the defence date** → Wazuh Cloud trial start = defence − 10 days (`wazuh-cloud.md` §2).
   Before that date: LXC-DNS `apt-get install -y rsyslog gnupg curl` + relay config (§6) + Wazuh APT repo (§5, without installing the agent).

## ⚠️ Next joint session with Niama — J2 (ZT-BRIDGE + FG-HQ on)
1. Niama: **SD-WAN on FG-HQ** (`week2-member1-niama.md` task 5, D042 thresholds, health-check names with `_`).
2. Check on FG-A1: `diagnose sys sdwan health-check` → SLA_HQ members alive; route 10.1.0.0/16 installed; PC-A1 → `ping 10.1.0.1`.
3. **T2 and T3** (`tests/README.md`): `t2-wan1-cut.sh` + `t2-measure.sh`, then `t3-netem.sh` (20 % loss) on `vxlan10`; also watch
   VPN-B2 fail over to 198.51.100.10 (B2-WAN2). Screenshots per `tests/README.md`.
4. Then J3 (HQ–Cloud tunnel, T5) once the cloud VM exists — sheet `shared/tunnel-sheets/hq-cloud.md`.

## Pending
- Regenerate `docs/plan/Architecture_SDWAN.pdf` (**v2.3**, D043 Wazuh Cloud) from `docs/plan/src/Architecture_SDWAN.html` (command in the HTML header).
- Academic FortiGate licence: ask the supervisor; also ask approval of plan B (D040), OPNsense HA at HQ (D030) and Wazuh Cloud (D043).
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan`.
