# Tunnel sheet — HQ ↔ Branch 1 over WAN2 (4G)

> Status: **CONFIGURED and tested 2026-11-30** (Niama: FG-HQ, Meriem: FG-A1). Never put the real PSK here (D025): it is in `C:\ISO\lab-passwords.txt` on both machines.

## 1. Endpoints
| | HQ side (Machine 1) | Remote side (Machine 2) |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | FG-A1 |
| WAN link | WAN2 — port2 (VMnet3) | WAN2 — port2 (VMnet3) |
| Public / WAN IP | 198.51.100.10 | 198.51.100.20 |
| Tunnel interface name | `A1-WAN2` | `HQ-WAN2` |
| Transit IP (10.255.1.4/30) | 10.255.1.5/32, remote-ip 10.255.1.6/30 | 10.255.1.6/32, remote-ip 10.255.1.5/30 |
| Peer ID (local / remote) | IP address / IP address | IP address / IP address |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value outside the repo) | `<PSK_HQ_A1_WAN2>` |

## 3. Phase 1 (IKE)
| Field | Value |
|---|---|
| IKE version | 2 |
| Mode (if IKEv1) | n/a |
| Encryption | DES-CBC (`des-sha256`; FortiGate EVAL licence offers DES only, D039) |
| Integrity / PRF | HMAC-SHA2-256-128 / PRF-HMAC-SHA2-256 |
| DH group | 14 (MODP 2048) |
| Lifetime (s) | 28800 |
| DPD (mode / interval / retries) | on-idle / 10 s / default (3) |
| NAT-T | disabled (no NAT between FG-HQ and FG-A1) |

## 4. Phase 2 (IPsec / ESP)
| Field | Value |
|---|---|
| Encryption | DES-CBC (`des-sha256`) |
| Integrity | HMAC-SHA2-256 |
| PFS / DH group | 14 |
| Lifetime (s) | 3600 |
| Auto-negotiate / keepalive | auto-negotiate enable |

## 5. Protected subnets (selectors)
| HQ side | Remote side |
|---|---|
| 0.0.0.0/0 | 0.0.0.0/0 |

Selector style: route-based (0.0.0.0/0); traffic is chosen by routing / SD-WAN. Firewall policies limit it to 10.1.0.0/16 (`HQ-NETS`) ↔ 10.2.10.0/24 (`A1-LAN`).

## 6. Routing / SD-WAN
| Field | Value |
|---|---|
| Routing (static / BGP) | static via SD-WAN zone (day 3, to do) |
| SD-WAN member / zone (FortiGate) | `HQ-WAN2` / `A1-WAN2` → zone `ZN-VPN` (to do) |
| SLA probe target & thresholds | **D042 (08/12)**: FG-A1 `SLA_HQ` ping 10.1.0.1, interval 2000 ms, timeout 2000 ms, failtime 2, recoverytime 3; loss ≤ 5 %, latency ≤ 2000 ms, jitter ≤ 1000 ms |

Firewall policies (a route-based tunnel only comes up if a policy uses it):
- FG-A1: 2 `A1-to-HQ` (port3 → HQ-WAN1 HQ-WAN2, A1-LAN → HQ-NETS), 3 `HQ-to-A1` (reverse).
- FG-HQ: 1 `HQ-to-A1` (port3 → A1-WAN1 A1-WAN2, HQ-NETS → A1-LAN), 2 `A1-to-HQ` (reverse).

## 7. Verification commands
- FortiGate: `get vpn ipsec tunnel summary` · `diagnose vpn ike gateway list name <TUNNEL>` · `diagnose vpn tunnel list name <TUNNEL>`
- Debug: `diagnose vpn ike log filter rem-addr4 <peer>` · `diagnose debug application ike -1` · `diagnose debug enable`
- Ping test (FG-A1): `execute ping-options source 10.255.1.6` then `execute ping 10.255.1.5`

## 8. Notes
- Test 2026-11-30: `selectors(total,up): 1/1`, 5/5 pings through the tunnel (rx 5 / tx 5, no error).
- Issues met: (1) `ignoring request to establish IPsec SA, no policy configured` → a firewall policy using the tunnel interface is required; (2) `PSK auth failed: probable pre-shared key mismatch` → PSK typed in the VMware console with an AZERTY keyboard (D022/D035); re-entered by copy-paste over SSH.
- Factory `fortilink` address 10.255.1.1/24 removed on both FortiGates (overlapped the transits).
- Config files: `machine2/fg-a1/ipsec-hq-a1.md`, `machine1/fg-hq/ipsec-hq-a1.md`.

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 (Niama) | ☐ | ☑ | 2026-11-30 |
| Member 2 (Meriem) | ☑ | ☑ | 2026-11-30 |
