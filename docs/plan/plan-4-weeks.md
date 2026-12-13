# 4-week plan — both members (updated 2026-12-08, D043 Wazuh Cloud)

This file replaces the kickoff split `docs/plan/Repartition_projet_SDWAN_2_machines.pdf` (20/11) as the **current** plan.
The PDF is kept for history; it predates D030 (OPNsense HA at HQ), D037 (VXLAN over ZeroTier), D039/D040 (VPN-B2) and
D041 (Suricata), D043 (Wazuh Cloud). Details of each week: `docs/weekN-member1-niama.md` and `docs/weekN-member2-meriem.md`.

| Week | Dates | Theme | Milestone (specification §11) |
|---|---|---|---|
| W1 | 21/11 → 29/11 | Foundations | every site reaches the Internet router |
| W2 | 30/11 → 06/12 | WAN: IPsec, SD-WAN, SLA, HA | T1, T2, T3, T4 |
| W3 | 07/12 → 13/12 | Cloud + security | T5, T8, T9, T10 configured; **full attack rehearsal at the end of the week** |
| W4 | 14/12 → **18/12 (defence Fri 18/12)** | SOC + deliverables — **no new network/security configuration** (Wazuh Cloud agents, relays and tests only) | T6, T7, test table, report, video |

**SOC change (D043, 08/12):** Wazuh Cloud (14-day trial) replaces the SRV-WAZUH OVA. Agents go **out over the Internet** (TCP 1514/1515);
firewalls send syslog to a **local relay per site** (rsyslog UDP 514 → file → agent). Trial start = **Thu 10/12** (defence **Fri 18/12/2026**, expiry 24/12)
(must also cover the rehearsal 12/12). Runbook: `docs/plan/wazuh-cloud.md`.

## Overview by member
| Week | Member 1 — Niama (Machine 1, HQ) | Member 2 — Meriem (Machine 2, Internet/branches/cloud/attacker) |
|---|---|---|
| W1 | VMnets, FG-HQ (edge, 3 ports), FW-HQ-01/02 (OPNsense, D030), ZT-BRIDGE (VXLAN, D037), SRV-AD, ~~SRV-WAZUH~~ (D043), SRV-WEB-DMZ, PC-HQ | ✅ INET-RTR, ZeroTier/VXLAN, FG-A1, PC-A1, Proxmox, OPNsense, LXC-WEB/DNS, PC-A2, Kali |
| W2 | HQ hub tunnels A1 ✅ + B2 ✅ (B6, 07/12), ▶️ SD-WAN on FG-HQ (D042 thresholds), routing FG-HQ ↔ FW-HQ, **CARP HA + T4** (to confirm) | ✅ A1 spoke tunnels, ✅ plan B VPN-B2, ✅ reboot test (07/12), ✅ SD-WAN FG-A1 (D042, 08/12), ⏸ T2/T3 (J2, needs FG-HQ on) |
| W3 | Zones + flow matrix on FW-HQ (incl. outbound 1514/1515 + relay rules), IPS (Suricata on FW-HQ), web filter/AV (licence-limited), DMZ VIP, SSL VPN, admin roles + MFA, hardening, HQ side of cloud tunnel · **creates the Wazuh Cloud account** (trial start per date rule) | ✅ Suricata on OPNsense (D041), ✅ LXC-DNS fix, ✅ OPNsense IPsec off, ▶️ branch rules (LAN ✅, SERVERS S1–S3 ✅ incl. S3 → Internet 1514/1515; defaults/TEMP still to disable), ✅ FG-A1 final policies (D042), **cloud + WAF + T8**, cloud tunnel (joint, T5) · branch-2 relay prepared |
| W4 | Wazuh Cloud owner: HQ relay + HQ agents (SRV-AD, SRV-WEB-DMZ), FG-HQ/FW-HQ syslog → relay, alert views, **T7 active response**, T9/T10, exports, report chapters | Branch-2 relay + agents (LXC-DNS, VPN-B2 optional), VM-CLOUD-WEB agent, OPNsense/Suricata → relay, Kali attacks T6/T7/T8, MITRE map, cloud deletion, report chapters |

## Joint sessions (⚠️ both machines on, ZT-BRIDGE + INET-RTR up)
| # | When | Content | Tests |
|---|---|---|---|
| J1 | ✅ done 07/12 | link restored, reboot test INET-RTR/ZT-BRIDGE ✅, T1 branch 1 ✅ + screenshots, **B6** FG-HQ ↔ VPN-B2 ✅ (T1 branch 2) | T1 ✅ (branches) |
| J2 | next joint session (≤ Fri 11/12) | SD-WAN FG-A1 ✅ (08/12, D042) → **SD-WAN FG-HQ** (same D042 thresholds) · **T2, T3** (scripts in `tests/`) | T2, T3 |
| J3 | W3 mid-week | HQ–Cloud tunnel FG-HQ ↔ GW-CLOUD (= Azure VM-CLOUD-WEB, D044) | T5 |
| J0 | **Thu 10/12** (defence Fri 18/12; trial ends 24/12; first agent enrolled by 14/12) | **Start the Wazuh Cloud trial** (Niama creates it, Meriem online): enroll at least one agent the same day (4-day rule), share the environment address/enrollment password privately (`C:\ISO\lab-passwords.txt` only) | — |
| J4 | W3 Saturday | **full attack rehearsal** T1–T10 (specification: end of week 3) — Wazuh Cloud alerts if the trial is running | all |
| J5 | W4 Mon–Tue | **Enroll all agents + relays** (HQ relay + SRV-AD/SRV-WEB-DMZ, branch-2 relay LXC-DNS, VM-CLOUD-WEB), check each source in the dashboard, final tests with screenshots, video recording | T6, T7, T8 final |

## Test ownership (who runs / who checks)
| Test | Runs | Checks | Status 13/12 |
|---|---|---|---|
| T1 tunnels up | both | — | branch 1 ✅ (07/12), branch 2 ✅ (07/12, B2-WAN1), cloud ✅ (13/12, covered by T5) |
| T2 WAN1 cut < 5 s | Meriem | Niama | ✅ 13/12 (SD-WAN FG-A1: 4 s; Internet side: 0.4 s) |
| T3 netem → SLA link | Meriem | Niama | ✅ 13/12 (validated by Niama, 25 % loss on WAN1) |
| T4 stop FW-HQ-01 ≤ 5 lost | Niama | Meriem | to confirm |
| T5 cloud app via tunnel | Meriem | Niama | ✅ 13/12 (IPsec HQ↔Cloud ESTABLISHED, curl/traceroute and nginx log confirmed) |
| T6 Nmap → IPS + Wazuh Cloud alert | Meriem (attack) | Niama (alert in Wazuh Cloud) | ✅ 13/12 (Suricata on branch 2 + Wazuh rule 100202; D041) |
| T7 SSH brute force → Wazuh Cloud alert + block | Meriem (attack) | Niama (alert, active response `firewall-drop`) | ✅ 13/12 (Option C, D045; rules 5763 and 651; account cleanup still pending) |
| T8 SQLi blocked by WAF | Meriem | Niama (WAF log + Wazuh Cloud alert from VM-CLOUD-WEB) | W3 (WAF), W4 (alert) |
| T9 DMZ → LAN denied | Niama | Meriem | W3 |
| T10 read-only admin | Niama | Meriem | W3 |

## Deliverables
| Deliverable | Owner |
|---|---|
| Architecture diagram + final addressing (`docs/plan/Architecture_SDWAN.pdf`, v2.3 — PDF to regenerate from the HTML) | Niama (HQ), Meriem keeps Machine 2 parts updated |
| Final flow matrix | Niama |
| Exported configs (no secrets) | each for their own devices |
| Test table (expected / obtained / screenshot) | Meriem, completed by Niama |
| MITRE ATT&CK map | Meriem |
| Report | each their chapters (shared doc https://claude.ai/artifact/FeL5oA5DYDxyM8uVcmEras) |
| Video, defence slides | together |

## Pending outside the lab
- Academic FortiGate licence (would allow AES, more policies/routes, FortiGuard IPS/AV/web filter).
- Supervisor approval: D030 (OPNsense HA instead of FortiGate HA), D040 (VPN-B2), lab crypto DES (D039).

## Risks
| Risk | Effect | Mitigation |
|---|---|---|
| EVAL licence: 3 policies / 3 routes, DES, no FortiGuard | SD-WAN rules, VIP, SSL VPN and AV/web filter compete for 3 policies on FG-HQ | put security features on FW-HQ (OPNsense) where possible; academic licence |
| Machine 1 off | no tunnels, no HQ relay/agents | book joint sessions; Machine 2 tests that do not need HQ first (Machine 2 agents reach Wazuh Cloud directly, D043) |
| Wazuh Cloud trial expires / environment deleted (D043) | no SOC on defence day | start on **Thu 10/12** (defence Fri 18/12, expiry 24/12); prepare relays + rules **before** starting; export screenshots/CSV of every alert as soon as each test passes |
| Internet down on demo day | agents cannot reach Wazuh Cloud; no live alerts | evidence already captured (screenshots/CSV in `tests/results/`); 4G hotspot as backup uplink; agents buffer events and resend when back |
| Logs leave the lab (D043) | lab logs stored by a third party | lab data only, no real personal data; stated as a limit in the report; environment deleted at trial end |
| ZeroTier latency (240–1240 ms, unstable) | latency SLA always failed | SLA on **packet loss ≤ 5 %** (D042), T3 degrades with loss; same thresholds on FG-HQ |
| Cloud costs | money | free tier only, budget alert, delete after the demo |
