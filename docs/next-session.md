# Next session — Meriem (Machine 2)

Updated 2026-12-05 (end of day). Boot Windows into the **"Lab"** entry first (VBS = 0), then start
INET-RTR → FG-A1 → PVE. Start with `git pull`; end with `scripts\git-sync.ps1`. Snapshot before each risky change.

## Done on 2026-12-05 (plan B, D040)
- ✅ B1 vmbr4 · B2 OPNsense TRANSIT 10.3.0.1/29 · B3 VM 104 VPN-B2 10.3.0.2 · B4 strongSwan + kernel DES test OK + ip_forward
- ✅ B5a Destination NAT UDP 500/4500 from FG_HQ_WAN → 10.3.0.2 · B5b Source NAT Hybrid + static-port · B5c GW_VPNB2 + route 10.1.0.0/16 · B5d rules
- ✅ Docs: D040, `docs/report/plan-b-vpn-b2.md`, architecture v2.2, READMEs, CLAUDE.md, report doc, Troubleshooting.txt
- ⚠️ Push to GitHub: `git-sync.ps1` (or the Claude Code prompt) — check it was done.

## ▶️ Resume here (stopped 2026-12-05 evening)
1. Finish the jury screenshots (`docs/report/screenshots-checklist.md`, saved in `docs/report/img/`):
   ✅ done 06/12 (1, 3, 3b, 4, 5, 5b, 6) — only 2 (DES log) left, optional.
2. Push: `scripts\git-sync.ps1` (if not done on 05/12).
3. Start **C5 Suricata on OPNsense**: on root@pve `free -h` + `qm config 100 | grep -E "memory|cores"`, raise RAM if needed, snapshot `pre-suricata`.
- Niama: her PC had the Windows hypervisor on (VBS running, VMware VT-x error). `hypervisorlaunchtype Off` is set on her
  `{current}` entry; she must turn Memory Integrity off, restart and check msinfo32 (VBS "Non activée") — Troubleshooting 35.

## 1. Plan B on OPNsense ✅ done 2026-12-05 (B5c gateway/route, B5d aliases + TRANSIT rules R1–R4, TEMP disabled)

## 2. strongSwan file on VPN-B2 ✅ done 2026-12-05 (B5e) — connection `hq` loaded, tunnel waits for FG-HQ
Send Niama `machine1/fg-hq/ipsec-hq-b2.md` + the confidential PSK file privately; she does `git pull`.

## 3. ⚠️ Joint session with Niama (ZT-BRIDGE + FG-HQ on)
1. Week-1 leftover: reboot test INET-RTR / ZT-BRIDGE, snapshots `vxlan-ok`.
2. **B6** FG-HQ side per `machine1/fg-hq/ipsec-hq-b2.md` (NAT-T on, selectors 10.1.0.0/16 ↔ 10.3.0.0/16, extend policies 1/2, route).
   Meriem watches: OPNsense Live View (UDP 500/4500 redirected), VPN-B2 `sudo swanctl --list-sas 2>&1 | grep -v plugin`.
3. **SD-WAN on FG-A1** (week-2 plan task 5): delete policies 2/3 → zones ZN-INET / ZN-VPN → SLA probes → routes → policies.
4. **T2 / T3** (week-2 plan tasks 8–9) on `vxlan10`; update the tests table in the report doc.

## 4. Week 3 (solo first)
C1 cloud account + budget alert (choose the provider) · C2 VPC + VM-CLOUD-WEB · C3 WAF Nginx + ModSecurity + CRS ·
C4 T8 from Kali · C5 Suricata on OPNsense (IPS LAN + TRANSIT, IDS WAN) · then C6 GW-CLOUD + tunnel with Niama (T5).

## Pending
- Academic FortiGate licence: ask the supervisor; also ask approval of plan B (D040) and of OPNsense HA at HQ (D030).
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan`.
