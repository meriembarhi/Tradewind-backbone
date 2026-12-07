# Next session — Meriem (Machine 2)

Updated 2026-12-06. Boot Windows into the **"Lab"** entry first (VBS = 0), then start
INET-RTR → FG-A1 → PVE. Start with `git pull`; end with `scripts\git-sync.ps1`. Snapshot before each risky change.

## Done on 2026-12-05 (plan B, D040)
- ✅ B1 vmbr4 · B2 OPNsense TRANSIT 10.3.0.1/29 · B3 VM 104 VPN-B2 10.3.0.2 · B4 strongSwan + kernel DES test OK + ip_forward
- ✅ B5a Destination NAT UDP 500/4500 from FG_HQ_WAN → 10.3.0.2 · B5b Source NAT Hybrid + static-port · B5c GW_VPNB2 + route 10.1.0.0/16 · B5d rules
- ✅ Docs: D040, `docs/report/plan-b-vpn-b2.md`, architecture v2.2, READMEs, CLAUDE.md, report doc, Troubleshooting.txt
- ⚠️ Push to GitHub: `git-sync.ps1` (or the Claude Code prompt) — check it was done.

## ▶️ Resume here (updated 2026-12-06) — plan of the week: `docs/week3-member2-meriem.md`
- ✅ Jury screenshots weeks 1–2 · ✅ C5 Suricata IDS/IPS (D041, T6 preview blocked).
1. Push: `scripts\git-sync.ps1`.
2. ✅ LXC-DNS fixed (06/12).
3. ✅ OPNsense IPsec service disabled (06/12).
4. ▶️ Branch 2 rules (week 3 task 4): LAN rules ✅ (06/12). **Resume with the SERVERS rules S1–S3** (table in the chat / `machine2/opnsense/README.md`), then step 5: disable "Default allow LAN" IPv4+IPv6, floating "TEMP servers outbound", WAN "TEMP test IPsec A1" ×3 → Apply → tests from PC-A2/LXC-WEB (task 4 list in `week3-member2-meriem.md`). Snapshot `pre-rules` = rollback. FG-A1 `LAN-to-WAN-temp` with SD-WAN (J2).
5. Cloud: C1 account + budget alert → C2 VPC/VM-CLOUD-WEB → C3 WAF → C4 T8.
- Niama: hypervisor fix (Troubleshooting 35); GitHub collaborator + clone/`gh auth login` steps given 06/12.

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
