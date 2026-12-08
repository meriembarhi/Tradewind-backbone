# Tunnel sheet — HQ ↔ Branch 2 over WAN1 (fibre)

> Status: **UP since 2026-12-07** (branch side 05/12, HQ side B6 07/12 — see the end of this sheet). Plan B (D040): the tunnel
> ends on **VPN-B2** (Debian + strongSwan) behind OPNsense. Never put the real PSK here (D025).

## 1. Endpoints
| | HQ side (Machine 1) | Branch side (Machine 2) |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | VPN-B2 (10.3.0.2) behind OPNsense |
| WAN link | WAN1 — port1 (VMnet2) | single WAN of branch 2 (OPNsense WAN, VMnet2) |
| Public / WAN IP | 203.0.113.10 | 203.0.113.30 (OPNsense; UDP 500/4500 forwarded to 10.3.0.2) |
| Tunnel interface name | `B2-WAN1` | strongSwan connection `hq`, child `hq-nets` (one connection for both tunnels) |
| Transit IP (10.255.2.0/30) | optional on FG-HQ (10.255.2.1); VPN-B2 is policy-based (no tunnel IP) | — |
| Peer ID (local / remote) | IP 203.0.113.10 / any (VPN-B2 sends 203.0.113.30) | 203.0.113.30 / %any |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value outside the repo) | `<PSK_HQ_B2_WAN1>` |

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
| FG-HQ | route 10.3.0.0/16 via `B2-WAN1` (B2-WAN2 with a higher distance) or SD-WAN zone ZN-VPN — licence budget 3 routes |
| Branch | OPNsense route 10.1.0.0/16 via GW_VPNB2 (10.3.0.2), done 2026-12-05 |
| FG-HQ policies | add `B2-WAN1` and address B2-NETS 10.3.0.0/16 to the existing HQ↔branch policies (licence budget 3 policies) |

## 7. Verification commands
- FG-HQ: `get vpn ipsec tunnel summary` · `diagnose vpn ike gateway list name B2-WAN1` · debug `diagnose vpn ike log filter rem-addr4 203.0.113.30`
- VPN-B2: `sudo swanctl --list-sas 2>&1 | grep -v plugin` · `sudo journalctl -u strongswan -f`
- OPNsense: Firewall → Log Files → Live View (UDP 500/4500 from 203.0.113.10 redirected to 10.3.0.2)
- Ping test: from SRV-AD / FW-HQ `ping 10.3.10.1` or PC-A2 (TRANSIT rule R3 allows ICMP from 10.1.0.0/16)

## 8. Notes
- VPN-B2 file: `machine2/branch2/vpn-b2/hq.conf` (placeholders). OPNsense side: `machine2/opnsense/README.md` (D038, D040).

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 (Niama) | ☐ | ☐ | |
| Member 2 (Meriem) | ☑ | ☑ | 2026-12-05 |

## Status 2026-12-07
**UP** — FG-HQ B2-WAN1 ↔ VPN-B2 (203.0.113.30 → 10.3.0.2, NAT-T UDP 4500). PSK rotated on 07/12 (both ends), value only in
`C:\ISO\lab-passwords.txt`. Child SA `hq-nets` 10.3.0.0/16 ↔ 10.1.0.0/16 INSTALLED; ping 10.3.0.2 → 10.1.0.1 OK. Signed: Meriem, Niama.

