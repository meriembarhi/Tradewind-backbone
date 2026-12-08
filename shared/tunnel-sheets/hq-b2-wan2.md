# Tunnel sheet — HQ ↔ Branch 2 over WAN2 (4G)

> Status: **configured on both ends (07/12, B6)**; used when WAN1 is down (strongSwan fails over to 198.51.100.10) — to prove during T2. Plan B (D040): the tunnel
> ends on **VPN-B2** (Debian + strongSwan) behind OPNsense. Never put the real PSK here (D025).

## 1. Endpoints
| | HQ side (Machine 1) | Branch side (Machine 2) |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | VPN-B2 (10.3.0.2) behind OPNsense |
| WAN link | WAN2 — port2 (VMnet3) | single WAN of branch 2 (OPNsense WAN, VMnet2) |
| Public / WAN IP | 198.51.100.10 | 203.0.113.30 (OPNsense; UDP 500/4500 forwarded to 10.3.0.2) |
| Tunnel interface name | `B2-WAN2` | strongSwan connection `hq`, child `hq-nets` (one connection for both tunnels) |
| Transit IP (10.255.2.4/30) | optional on FG-HQ (10.255.2.5); VPN-B2 is policy-based (no tunnel IP) | — |
| Peer ID (local / remote) | IP 198.51.100.10 / any (VPN-B2 sends 203.0.113.30) | 203.0.113.30 / %any |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value outside the repo) | `<PSK_HQ_B2_WAN2>` |

## 3. Phase 1 (IKE)
| Field | Value |
|---|---|
| IKE version | 2 |
| Encryption / Integrity / PRF | DES-CBC / HMAC-SHA2-256-128 / PRF-HMAC-SHA2-256 (`des-sha256`) |
| DH group | 14 (MODP 2048) |
| Lifetime (s) | 28800 |
| DPD | FG-HQ on-idle 10 s · VPN-B2 dpd_delay 10 s, action restart |
| NAT-T | **enabled** on FG-HQ (`set nattraversal enable`): branch 2 is behind OPNsense NAT |

## 4. Phase 2 (IPsec / ESP)
| Field | Value |
|---|---|
| Encryption / Integrity | DES-CBC / HMAC-SHA2-256 (`des-sha256`) |
| PFS / DH group | 14 |
| Lifetime (s) | 3600 |
| Auto-negotiate | FG-HQ enable · VPN-B2 start_action start |

## 5. Protected subnets (selectors)
| HQ side | Branch side |
|---|---|
| 10.1.0.0/16 | 10.3.0.0/16 |

Selector style: **explicit subnets** on both ends (FG-HQ phase 2 `src-subnet 10.1.0.0/16`, `dst-subnet 10.3.0.0/16`), matching
strongSwan `local_ts 10.3.0.0/16` / `remote_ts 10.1.0.0/16`.

## 6. Routing / SD-WAN
| Field | Value |
|---|---|
| FG-HQ | route 10.3.0.0/16 via `B2-WAN2` (B2-WAN2 with a higher distance) or SD-WAN zone ZN-VPN — licence budget 3 routes |
| Branch | OPNsense route 10.1.0.0/16 via GW_VPNB2 (10.3.0.2), done 2026-12-05 |
| FG-HQ policies | add `B2-WAN2` and address B2-NETS 10.3.0.0/16 to the existing HQ↔branch policies (licence budget 3 policies) |

## 7. Verification commands
- FG-HQ: `get vpn ipsec tunnel summary` · `diagnose vpn ike gateway list name B2-WAN2` · debug `diagnose vpn ike log filter rem-addr4 203.0.113.30`
- VPN-B2: `sudo swanctl --list-sas 2>&1 | grep -v plugin` · `sudo journalctl -u strongswan -f`
- OPNsense: Firewall → Log Files → Live View (UDP 500/4500 from 198.51.100.10 redirected to 10.3.0.2)
- Ping test: from SRV-AD / FW-HQ `ping 10.3.10.1` or PC-A2 (TRANSIT rule R3 allows ICMP from 10.1.0.0/16)

## 8. Notes
- VPN-B2 file: `machine2/branch2/vpn-b2/hq.conf` (placeholders). OPNsense side: `machine2/opnsense/README.md` (D038, D040).

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 (Niama) | ☐ | ☐ | |
| Member 2 (Meriem) | ☑ | ☑ | 2026-12-05 |
