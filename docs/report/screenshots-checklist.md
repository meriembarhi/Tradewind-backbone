# Screenshot checklist — weeks 1 and 2 (jury proofs only)

Only screenshots that prove a result or justify a decision. Topology/addressing is shown by the architecture diagram
(`docs/plan/Architecture_SDWAN.pdf`), not by screenshots. Blur any password/PSK (D025).

## Solo (`docs/report/img/`) — ✅ taken 2026-12-06 except #2 (optional)

| # | Proves | Device / command or page | File name |
|---|---|---|---|
| 1 | Why the design is constrained: EVAL licence | FG-A1 `get system status` | `w1-01-fga1-licence.png` |
| 2 | Why plan B (D039): OPNsense refuses ESP-DES | OPNsense VPN > IPsec > Log File, filter "DES" (if still in the log) | `w2-01-opnsense-des-refused.png` |
| 3 | Plan B: IKE/NAT-T forwarded to VPN-B2 | OPNsense Firewall > NAT > Destination NAT (older versions: Port Forward) | `w2-02-opnsense-dnat-vpnb2.png` |
| 4 | Plan B: static-port source NAT for VPN-B2 | OPNsense Firewall > NAT > Source NAT (older versions: Outbound) | `w2-03-opnsense-snat-vpnb2.png` |
| 4b | Static-port ticked on that rule | Source NAT rule edit window | `w2-03b-opnsense-snat-staticport.png` |
| 5 | Branch 2 returns HQ traffic through VPN-B2 | OPNsense System > Gateways (GW_VPNB2 green) | `w2-04-opnsense-gw-vpnb2.png` |
| 5b | HQ networks routed to VPN-B2 | OPNsense System > Routes > Configuration (10.1.0.0/16 → GW_VPNB2) | `w2-04b-opnsense-route-hq.png` |
| 6 | Branch 2 tunnel ready, waiting for FG-HQ | VPN-B2 `sudo swanctl --list-conns 2>&1 \| grep -v plugin` | `w2-05-vpnb2-conns.png` |

## ⚠️ Joint — T1 branch 1 (Niama online, FG-HQ running) (`tests/results/T1/`)

| # | Proves | Command on FG-A1 | File name |
|---|---|---|---|
| J1 | Phase 1 up on both WANs | `diagnose vpn ike gateway list` | `T1-01-fga1-ike.png` |
| J2 | Phase 2 up, packets counted | `diagnose vpn tunnel list` | `T1-02-fga1-tunnels.png` |
| J3 | Both tunnels green | GUI Dashboard > Network > IPsec | `T1-03-fga1-ipsec-gui.png` |
| J4 | Traffic crosses each tunnel | `execute ping-options source 10.255.1.2` + `execute ping 10.255.1.1`; then source 10.255.1.6 → 10.255.1.5 | `T1-04-ping-wan1.png`, `T1-05-ping-wan2.png` |

✅ Branch 2 T1 (07/12): VPN-B2 `sudo swanctl --list-sas` with hq-nets INSTALLED + ping → `tests/results/T1/T1-04-vpnb2-sas-ping.png`.
