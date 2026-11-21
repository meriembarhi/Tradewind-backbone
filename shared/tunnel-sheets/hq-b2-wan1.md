# Tunnel sheet — HQ ↔ Branch 2 over WAN1 (fibre)

> Status: **DRAFT — not configured.** Fill blanks (`____`) together; both ends MUST match exactly.
> Facts already set by CLAUDE.md are pre-filled. Never put the real PSK here.

## 1. Endpoints
| | HQ side (Machine 1) | Remote side (hq-b2-wan1.md5) |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | OPNsense (Proxmox) |
| WAN link | WAN1 — port1 (VMnet2) | WAN — 203.0.113.0/24 |
| Public / WAN IP | 203.0.113.10 | 203.0.113.30 |
| Tunnel interface name | ____ | ____ |
| Transit IP (10.255.2.0/30) | hq-b2-wan1.md0 | hq-b2-wan1.md1 |
| Peer ID (local / remote) | ____ | ____ |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value in local `.env`) | `hq-b2-wan1.md4` |

## 3. Phase 1 (IKE)
| Field | Value |
|---|---|
| IKE version | ____ |
| Mode (if IKEv1) | ____ |
| Encryption | ____ |
| Integrity / PRF | ____ |
| DH group | ____ |
| Lifetime (s) | ____ |
| DPD (mode / interval / retries) | ____ |
| NAT-T | ____ |

## 4. Phase 2 (IPsec / ESP)
| Field | Value |
|---|---|
| Encryption | ____ |
| Integrity | ____ |
| PFS / DH group | ____ |
| Lifetime (s) | ____ |
| Auto-negotiate / keepalive | ____ |

## 5. Protected subnets (selectors)
| HQ side | Remote side |
|---|---|
| hq-b2-wan1.md2 | hq-b2-wan1.md3 |

Selector style (0.0.0.0/0 route-based vs explicit subnets): ____

## 6. Routing / SD-WAN
| Field | Value |
|---|---|
| Routing (static / BGP) | ____ |
| SD-WAN member / zone (FortiGate) | ____ |
| SLA probe target & thresholds | ____ |

## 7. Verification commands
- FortiGate: `diagnose vpn ike gateway list name <TUNNEL>` · `diagnose vpn tunnel list name <TUNNEL>` · `get vpn ipsec tunnel summary`
- Remote side: ____
- Ping test: ____

## 8. Notes
hq-b2-wan1.md6

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 | ☐ | ☐ | |
| Member 2 | ☐ | ☐ | |
