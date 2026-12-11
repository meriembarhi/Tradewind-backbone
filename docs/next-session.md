# Next session — Meriem (Machine 2)

Updated 2026-12-11 (after D044: cloud = Microsoft Azure). Boot Windows into the **"Lab"** entry first (VBS = 0),
then start INET-RTR → FG-A1 → PVE. Start with `git pull`; end with `scripts\git-sync.ps1`. Snapshot before each risky change.
Plan of the week: `docs/week3-member2-meriem.md` · overview `docs/plan/plan-4-weeks.md` · SOC runbook `docs/plan/wazuh-cloud.md`.

## Done so far (short)
- W1 Machine 2 ✅ · plan B VPN-B2 (D040) ✅ · Suricata IDS/IPS on OPNsense (D041) ✅ · LXC-DNS fix ✅ · OPNsense IPsec service off ✅
- J1 (07/12) ✅: link restored, reboot test, **T1 branch 1 + branch 2** (B6), screenshots `tests/results/T1/`
- SD-WAN FG-A1 ✅ (08/12, D042: SLA on loss ≤ 5 %, 3 policies on zones, `LAN-to-WAN-temp` gone) · PC-A1 Internet OK
- Branch 2 rules: LAN ✅ (06/12), SERVERS S1–S3 ✅ (08/12, S3 = `SERVERS-to-WAZUH-cloud`)
- D043 documented: SOC on Wazuh Cloud, relays per site
- 11/12 block 1 ✅: LXC-DNS relay receives OPNsense `filterlog` + Suricata (Nmap from Kali → `[Drop] ET SCAN NMAP -sS`), `w4-06c-relay-suricata-lines.png`
- 11/12 C1 ✅: Azure for Students, budget alert (**D044** — Google Cloud tried then abandoned)

## ▶️ Resume here (11/12) — block 3: create the Azure VM (task C2, `docs/week3-member2-meriem.md` task 7)
Everything is in **`cloud/README.md`** (fill in the public IP there once it exists). In the Azure portal:
1. Resource group **`rg-tradewind-cloud`**, region **France Central** (or the region the subscription allows).
2. VNet **`vnet-tradewind-cloud` 10.10.0.0/16**, subnet **`snet-web` 10.10.1.0/24**.
3. VM **VM-CLOUD-WEB**: Debian 12/13 or Ubuntu 24.04, small B-series size, user `labadmin`, **SSH key only**, static public IP,
   NIC private IP **10.10.1.10 (static)**.
4. NSG: TCP 22 from **your public IP only**, TCP 80/443 from anywhere, UDP 500/4500 (tunnel).
5. Check: `ssh labadmin@<public IP>` with the key; `curl http://<public IP>` from INET-RTR. 📸 `w3-17-cloud-vpc-vm.png` (crop or blur
   the subscription ID if it is visible).
6. Then C3 WAF → C4 T8 from Kali; give Niama the public IP (tunnel sheet `shared/tunnel-sheets/hq-cloud.md`) and the PSK privately.
- Still open from 11/12: Wazuh agent on LXC-DNS reading `/var/log/remote/*.log` (needs the Wazuh Cloud values from Niama);
  LXC-DNS file times one hour ahead of UTC log times → check `timedatectl` there (also `timedatectl` on INET-RTR and
  `get system status` System time on FG-A1, carried over from 09/12).

## Previous list
1. **Push** the D043 documentation: `scripts\git-sync.ps1`.
2. **Branch 2 rules, step 5 ✅ (08/12)** — 7 rules disabled (incl. LAN-to-HQ-apps), GW_VPNB2 online. ▶️ **Step 6 tests** from PC-A2 / LXC-WEB
   (getent, curl 10.3.20.10, curl https Internet, ping 10.2.10.x blocked in Live View, `nc -zv 10.3.20.10 22` blocked, apt update on LXC-WEB).
   📸 Live View deny → `w3-15-opnsense-live-view-deny.png`.
3. **Cloud** C1 ✅ (Azure, **D044**) → C2 VNet/VM-CLOUD-WEB (block 3 above) → C3 WAF → C4 T8 from Kali.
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
