# Tunnel sheet — HQ ↔ Cloud

> Status: **DRAFT — not configured.** Fill blanks (`____`) together; both ends MUST match exactly.
> Facts already set by CLAUDE.md are pre-filled. Never put the real PSK here.

## 1. Endpoints
| | HQ side (Machine 1) | Remote side (hq-cloud.md5) |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | GW-CLOUD |
| WAN link | ____ (WAN1 or WAN2 — decision pending) | Cloud public IP |
| Public / WAN IP | ____ | ____ (public IP from provider) |
| Tunnel interface name | ____ | ____ |
| Transit IP (10.255.3.0/30) | hq-cloud.md0 | hq-cloud.md1 |
| Peer ID (local / remote) | ____ | ____ |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value in local `.env`) | `hq-cloud.md4` |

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
| hq-cloud.md2 | hq-cloud.md3 |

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
hq-cloud.md6

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 | ☐ | ☐ | |
| Member 2 | ☐ | ☐ | |
