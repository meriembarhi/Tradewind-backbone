# FG-HQ (Niama) — IPsec tunnels HQ–Branch1 (week 2)

⚠️ **Joint session:** Meriem configures FG-A1 at the same time (`machine2/fg-a1/ipsec-hq-a1.md`).
Machine 1 on: ZT-BRIDGE, FG-HQ. Machine 2 on: INET-RTR, FG-A1.
No secret in this file (D025): the PSKs are in `C:\ISO\lab-passwords.txt` (agree them with Meriem privately).

## Parameters (must be identical on FG-A1)
| | WAN1 tunnel | WAN2 tunnel |
|---|---|---|
| Name on FG-HQ | `A1-WAN1` | `A1-WAN2` |
| Name on FG-A1 | `HQ-WAN1` | `HQ-WAN2` |
| Local port / IP | port1 203.0.113.10 | port2 198.51.100.10 |
| Remote gateway (FG-A1) | 203.0.113.20 | 198.51.100.20 |
| Tunnel IP FG-HQ / FG-A1 | 10.255.1.1 / 10.255.1.2 | 10.255.1.5 / 10.255.1.6 |
| PSK | `<PSK_HQ_A1_WAN1>` | `<PSK_HQ_A1_WAN2>` |

Phase 1: IKEv2, `des-sha256` (the EVAL licence only offers DES), DH 14, keylife 28800 s, DPD on-idle 10 s, NAT-T disabled, peer ID = IP.
Phase 2: `des-sha256`, PFS DH 14, 3600 s, auto-negotiate, selectors 0.0.0.0/0 (route-based).

## Step 0 — Preparation
1. `get system status` → **License Status: Valid** (D026). If not: `execute vm-license-options …` then `execute vm-license`.
2. **Remove the factory `fortilink` address** 10.255.1.1/24 — it overlaps the HQ–A1 transits and blocks `A1-WAN1` (D030, same fix done on FG-A1):
```
config system interface
edit "fortilink"
set ip 0.0.0.0 0.0.0.0
next
end
show system interface fortilink
```
   The `show` must no longer contain `set ip`. If a DHCP server is attached to fortilink (`show system dhcp server`), delete that entry first (never the ones of your real ports).
3. Check port2 = **VMnet3**, 198.51.100.10/24, and ZT-BRIDGE `vxlan20` up (`sudo bridge link`).
4. VMware snapshot of FG-HQ: **`pre-ipsec-a1`**.

## Step 1 — WAN links (both online)
```
execute ping 203.0.113.20
execute ping 198.51.100.20
```
Both must answer. If WAN2 fails, fix port2 / VMnet3 / `vxlan20` first (WAN1 tunnel can be done anyway).

## Step 2 — Phase 1
```
config vpn ipsec phase1-interface
edit "A1-WAN1"
set interface "port1"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 203.0.113.20
set psksecret <PSK_HQ_A1_WAN1>
set dpd on-idle
set dpd-retryinterval 10
set nattraversal disable
set keylife 28800
next
edit "A1-WAN2"
set interface "port2"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 198.51.100.20
set psksecret <PSK_HQ_A1_WAN2>
set dpd on-idle
set dpd-retryinterval 10
set nattraversal disable
set keylife 28800
next
end
```

## Step 3 — Phase 2
```
config vpn ipsec phase2-interface
edit "A1-WAN1"
set phase1name "A1-WAN1"
set proposal des-sha256
set dhgrp 14
set keylifeseconds 3600
set auto-negotiate enable
next
edit "A1-WAN2"
set phase1name "A1-WAN2"
set proposal des-sha256
set dhgrp 14
set keylifeseconds 3600
set auto-negotiate enable
next
end
```

## Step 4 — Tunnel interface addresses
```
config system interface
edit "A1-WAN1"
set ip 10.255.1.1 255.255.255.255
set remote-ip 10.255.1.2 255.255.255.252
set allowaccess ping
next
edit "A1-WAN2"
set ip 10.255.1.5 255.255.255.255
set remote-ip 10.255.1.6 255.255.255.252
set allowaccess ping
next
end
```

## Step 5 — Check the tunnels
```
get vpn ipsec tunnel summary
```
Expected: `'A1-WAN1' 203.0.113.20:0 selectors(total,up): 1/1` and `'A1-WAN2' 198.51.100.20:0 selectors(total,up): 1/1`.
If `1/0`: `execute vpn ipsec tunnel up A1-WAN1` (or `A1-WAN2`).

## Step 6 — Ping through each tunnel
```
execute ping-options source 10.255.1.1
execute ping 10.255.1.2
execute ping-options source 10.255.1.5
execute ping 10.255.1.6
execute ping-options reset
```
Both answer, and `rx`/`tx` counters grow in `get vpn ipsec tunnel summary`.

## Troubleshooting
```
diagnose vpn ike log filter rem-addr4 203.0.113.20
diagnose debug application ike -1
diagnose debug enable
execute vpn ipsec tunnel up A1-WAN1
```
After ~10 s: `diagnose debug disable` and `diagnose debug reset`. (WAN2: filter on 198.51.100.20.)

| Message | Cause |
|---|---|
| `RETRANSMIT_SA_INIT`, no answer | WAN link down or wrong `remote-gw` |
| `NO_PROPOSAL_CHOSEN` | proposals / DH differ |
| `AUTHENTICATION_FAILED` | PSKs differ |
| `A1-WAN1` refuses `set ip 10.255.1.1` | `fortilink` still has 10.255.1.1/24 (step 0.2) |
| tunnel up, ping fails | tunnel IP or `allowaccess ping` missing |
| nothing forwarded at all | licence Invalid (D026) |

## Step 7 — Close
- VMware snapshot of FG-HQ: **`ipsec-ok`**.
- Not done yet (day 3, with Meriem): SD-WAN zone `ZN-VPN`, routes and policies for HQ ↔ Branch 1 traffic. FG-HQ budget is 3 policies / 3 routes for all sites — proposal in `docs/week2-member2-meriem.md` ("Niama's licence budget on FG-HQ").
- Later: tunnels `B2-WAN1` / `B2-WAN2` to branch 2 (203.0.113.30) with **NAT-T enabled** (plan B, D039).

## Rollback
Deleting the phase 1 also removes its tunnel interface:
```
config vpn ipsec phase2-interface
delete "A1-WAN1"
delete "A1-WAN2"
end
config vpn ipsec phase1-interface
delete "A1-WAN1"
delete "A1-WAN2"
end
```
Or restore the snapshot `pre-ipsec-a1`.
