# Tunnel sheet — HQ ↔ Cloud

> Status: **DRAFT — not configured** (week 3, joint session J3, test T5). Fill the blanks (`____`) together; both ends MUST
> match exactly. Values already decided are filled in. Never put the real PSK here (D025).
> Since **D043** this tunnel carries only the HQ ↔ cloud application traffic (T5): the cloud VM's Wazuh agent goes straight to
> Wazuh Cloud over the Internet, not through this tunnel.

## 1. Endpoints
| | HQ side (Machine 1) | Cloud side |
|---|---|---|
| Device | FG-HQ (edge FortiGate, D030) | **VM-CLOUD-WEB 10.10.1.10 = GW-CLOUD role** (one Azure VM, D044) — Debian/Ubuntu + strongSwan `swanctl` (like VPN-B2: the Linux kernel accepts ESP-DES, D039/D040) |
| WAN link | ____ (WAN1 port1 or WAN2 port2 — open decision) | cloud public IP |
| Public / WAN IP | 203.0.113.10 or 198.51.100.10 inside the lab; the cloud sees the **home router's public IP** (INET-RTR NAT + home NAT) | **51.107.188.73** (Azure **static** public IP, D044). Azure does 1:1 NAT: the VM itself only sees 10.10.1.10 → NAT-T, identity not based on the IP |
| Tunnel interface name | `CLOUD` | strongSwan connection `hq`, child `hq-cloud` |
| Transit IP (10.255.3.0/30) | 10.255.3.1 (optional, like B2) | — (policy-based) |
| Peer ID (local / remote) | ____ (FQDN or keyid, because the source address is NATed) | ____; `remote_addrs = %any` |

## 2. Authentication
| Field | Value |
|---|---|
| Method | PSK |
| PSK placeholder (real value in `C:\ISO\lab-passwords.txt`) | `<PSK_HQ_CLOUD>` |

## 3. Phase 1 (IKE)
| Field | Value |
|---|---|
| IKE version | 2 |
| Encryption / Integrity / PRF | DES-CBC / HMAC-SHA2-256 (`des-sha256`) — only option with the FortiGate EVAL licence (D039) |
| DH group | 14 (MODP 2048) |
| Lifetime (s) | 28800 |
| DPD | FG-HQ on-idle 10 s · GW-CLOUD dpd_delay 10 s, action restart |
| NAT-T | **enabled** (both ends are behind NAT) |

## 4. Phase 2 (IPsec / ESP)
| Field | Value |
|---|---|
| Encryption / Integrity | DES-CBC / HMAC-SHA2-256 |
| PFS / DH group | 14 |
| Lifetime (s) | 3600 |
| Auto-negotiate / keepalive | FG-HQ auto-negotiate enable · GW-CLOUD `start_action = trap` (cloud side cannot initiate through the home NAT) |

## 5. Protected subnets (selectors)
| HQ side | Cloud side |
|---|---|
| 10.1.20.0/24 (CLAUDE.md §4) | 10.10.1.0/24 |

Selector style: explicit subnets (as for branch 2).

## 6. Routing
| Field | Value |
|---|---|
| FG-HQ | covered by the planned `10.0.0.0/12 → ZN-VPN` route (`machine1/fg-hq/ipsec-hq-b2.md` step 5) or a static route 10.10.1.0/24 → `CLOUD` (route budget 3/3) |
| Cloud | nothing to add: gateway and web app are the **same VM** (D044), so no IP forwarding and no Azure route table entry |
| Cloud firewall | Azure **NSG** on the VM NIC/subnet: inbound UDP 500/4500 from the home public IP; TCP 80/443 for T8; SSH 22 from the admin public IP only |

## 7. Verification commands
- FG-HQ: `diagnose vpn ike gateway list name CLOUD` · `diagnose vpn tunnel list name CLOUD` · `get vpn ipsec tunnel summary`
- VM-CLOUD-WEB (GW-CLOUD role): `sudo swanctl --list-sas 2>&1 | grep -v plugin` (ESTABLISHED + `hq-cloud` INSTALLED)
- T5: from SRV-AD (inside 10.1.20.0/24) `curl -I http://10.10.1.10` → HTTP 200; counters increase. 📸 `tests/results/T5/`.

## 8. Notes
- Provider decided 11/12: **Azure for Students** (D044). Niama needs no Azure account: Meriem gives her the VM public IP (here) and the PSK (privately).
- Azure VM created 11/12: public IP 51.107.188.73, private 10.10.1.10, NSG rule 120 allows UDP 500/4500 from the home public IP only.
- Open: which HQ WAN, peer identities.

## 9. Sign-off
| Member | Reviewed sheet | Configured own end | Date |
|---|---|---|---|
| Member 1 (Niama) | ☐ | ☐ | |
| Member 2 (Meriem) | ☐ | ☐ | |
