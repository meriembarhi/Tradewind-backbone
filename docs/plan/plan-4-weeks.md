# 4-week plan — both members (updated 2026-12-06)

This file replaces the kickoff split `docs/plan/Repartition_projet_SDWAN_2_machines.pdf` (20/11) as the **current** plan.
The PDF is kept for history; it predates D030 (OPNsense HA at HQ), D037 (VXLAN over ZeroTier), D039/D040 (VPN-B2) and
D041 (Suricata). Details of each week: `docs/weekN-member1-niama.md` and `docs/weekN-member2-meriem.md`.

| Week | Dates | Theme | Milestone (specification §11) |
|---|---|---|---|
| W1 | 21/11 → 29/11 | Foundations | every site reaches the Internet router |
| W2 | 30/11 → 06/12 | WAN: IPsec, SD-WAN, SLA, HA | T1, T2, T3, T4 |
| W3 | 07/12 → 13/12 | Cloud + security | T5, T8, T9, T10 configured; **full attack rehearsal at the end of the week** |
| W4 | 14/12 → 20/12 | SOC + deliverables — **no new network/security configuration** (SOC agents and tests only) | T6, T7, test table, report, video |

## Overview by member
| Week | Member 1 — Niama (Machine 1, HQ) | Member 2 — Meriem (Machine 2, Internet/branches/cloud/attacker) |
|---|---|---|
| W1 | VMnets, FG-HQ (edge, 3 ports), FW-HQ-01/02 (OPNsense, D030), ZT-BRIDGE (VXLAN, D037), SRV-AD, SRV-WAZUH, SRV-WEB-DMZ, PC-HQ | ✅ INET-RTR, ZeroTier/VXLAN, FG-A1, PC-A1, Proxmox, OPNsense, LXC-WEB/DNS, PC-A2, Kali |
| W2 | HQ hub tunnels A1 ✅ + **B2 (B6)**, SD-WAN on FG-HQ, routing FG-HQ ↔ FW-HQ, **CARP HA + T4** | ✅ A1 spoke tunnels, ✅ plan B VPN-B2, ⏸ SD-WAN FG-A1, ⏸ T2/T3 |
| W3 | Zones + flow matrix on FW-HQ, IPS (Suricata on FW-HQ), web filter/AV (licence-limited), DMZ VIP, SSL VPN, admin roles + MFA, hardening, HQ side of cloud tunnel | ✅ Suricata on OPNsense (D041), LXC-DNS fix, branch rules, **cloud + WAF + T8**, cloud tunnel (joint, T5) |
| W4 | Wazuh agents (HQ) + syslog firewalls, alerts T6/T7, active response, T9/T10, exports, report chapters | Wazuh agents (LXC-DNS, cloud VM, OPNsense syslog/Suricata), Kali attacks T6/T7/T8, MITRE map, cloud deletion, report chapters |

## Joint sessions (⚠️ both machines on, ZT-BRIDGE + INET-RTR up)
| # | When | Content | Tests |
|---|---|---|---|
| J1 | ASAP (W3 day 1) | week-1 leftovers: WAN2 ping, reboot test INET-RTR/ZT-BRIDGE · T1 branch 1 screenshots · **B6** FG-HQ ↔ VPN-B2 | T1 |
| J2 | right after J1 | SD-WAN FG-A1 + FG-HQ · **T2, T3** (scripts in `tests/`) | T2, T3 |
| J3 | W3 mid-week | HQ–Cloud tunnel FG-HQ ↔ GW-CLOUD | T5 |
| J4 | W3 Saturday | **full attack rehearsal** T1–T10 (specification: end of week 3) | all |
| J5 | W4 | Wazuh agents of Machine 2 → SRV-WAZUH, final tests with screenshots, video recording | T6, T7, T8 final |

## Test ownership (who runs / who checks)
| Test | Runs | Checks | Status 06/12 |
|---|---|---|---|
| T1 tunnels up | both | — | branch 1 ✅ (30/11); branch 2 ⏸ B6 |
| T2 WAN1 cut < 5 s | Meriem | Niama | scripts ready, ⏸ SD-WAN |
| T3 netem → SLA link | Meriem | Niama | scripts ready, ⏸ SD-WAN |
| T4 stop FW-HQ-01 ≤ 5 lost | Niama | Meriem | to confirm |
| T5 cloud app via tunnel | Meriem | Niama | W3 |
| T6 Nmap → IPS + Wazuh | Meriem (attack) | Niama (alert) | IPS part ✅ on branch 2 (D041); Wazuh W4 |
| T7 SSH brute force → alert + block | Meriem (attack) | Niama (alert, block) | W4 |
| T8 SQLi blocked by WAF | Meriem | Niama (log) | W3 |
| T9 DMZ → LAN denied | Niama | Meriem | W3 |
| T10 read-only admin | Niama | Meriem | W3 |

## Deliverables
| Deliverable | Owner |
|---|---|
| Architecture diagram + final addressing (`docs/plan/Architecture_SDWAN.pdf`, v2.2) | Niama (HQ), Meriem keeps Machine 2 parts updated |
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
| Machine 1 off | no tunnels, no Wazuh for Machine 2 | book joint sessions; Machine 2 tests that do not need HQ first |
| ZeroTier latency | SLA thresholds | measured thresholds (`week2-member2-meriem.md` task 5) |
| Cloud costs | money | free tier only, budget alert, delete after the demo |
