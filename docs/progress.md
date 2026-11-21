# Progress log

Format: one entry per completed step — **Done / Next / Blockers**. Newest first.

## Member assignment
| Machine | Sites | Member |
|---|---|---|
| Machine 1 | HQ (hub, HA, central security, SOC) | _TBD_ |
| Machine 2 | INET, Branch 1, Branch 2, Cloud, Attacker | _TBD_ |

## Milestones
| Week | Scope | Milestone | Status |
|---|---|---|---|
| W1 | Foundations: VMnets, FortiGates, OPNsense, Proxmox, INET router, licence check | All sites reach the INET router | Not started |
| W2 | WAN: IPsec, SD-WAN + SLA, failover, HA | T1–T4 pass | Not started |
| W3 | Cloud + security: tunnel, WAF, roles/MFA, policies, IPS, AV, SSL VPN, hardening | T5, T8–T10 pass | Not started |
| W4 | SOC + deliverables: Wazuh, Kali attacks, test table, report, video (no new config) | T6–T7 pass, report delivered | Not started |

## Tests (definition of done)
| ID | Test | Status |
|---|---|---|
| T1 | All tunnels up | ☐ |
| T2 | Cut WAN1 during ping → failover < 5 s | ☐ |
| T3 | tc netem degradation → SD-WAN picks SLA-compliant link | ☐ |
| T4 | Stop FG-HQ-01 → ≤ 5 lost packets | ☐ |
| T5 | Cloud web app reachable via tunnel | ☐ |
| T6 | Nmap → IPS detection + Wazuh alert | ☐ |
| T7 | SSH brute force → Wazuh alert + source IP blocked | ☐ |
| T8 | SQL injection → blocked by WAF + logged | ☐ |
| T9 | DMZ→LAN denied + logged | ☐ |
| T10 | Read-only admin cannot change config | ☐ |

---

## 2026-11-21 — Report: operational scenario
- **Done:** `docs/report/scenario-operationnel.md`: company context, a timeline covering T1–T10 with MITRE mappings, and a verification checklist.
- **Next:** decide the scenario placeholders (cloud public IP, T7 SSH test path, SSL VPN port/pool); confirm the T10 scope.
- **Blockers:** none.

## 2026-11-21 — Repo scaffolding
- **Done:** repo folder structure (machine1/, machine2/, cloud/, shared/, tests/, docs/), `.gitignore` (excludes `.env`), `docs/progress.md`, `docs/decisions.md`, empty tunnel parameter sheets in `shared/tunnel-sheets/`.
- **Next:** agree with teammate who is Member 1 / Member 2; `git init` + shared remote; fill IKE/IPsec proposals in tunnel sheets together; start W1 foundations.
- **Blockers:** member assignment pending; FortiGate academic licence pending (trial limits).
