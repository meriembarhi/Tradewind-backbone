# FG-A1 (Meriem) — IPsec tunnels HQ–Branch1 (week 2, task 4)

⚠️ **Joint session:** Niama configures FG-HQ at the same time (`machine1/fg-hq/ipsec-hq-a1.md`).
Machine 2 on: INET-RTR, FG-A1. Machine 1 on: ZT-BRIDGE, FG-HQ.
No secret in this file (D025): the PSKs are in `C:\ISO\lab-passwords.txt`.

## Parameters (must be identical on FG-HQ)
| | WAN1 tunnel | WAN2 tunnel |
|---|---|---|
| Name on FG-A1 | `HQ-WAN1` | `HQ-WAN2` |
| Name on FG-HQ | `A1-WAN1` | `A1-WAN2` |
| Local port / IP | port1 203.0.113.20 | port2 198.51.100.20 |
| Remote gateway (FG-HQ) | 203.0.113.10 | 198.51.100.10 |
| Tunnel IP FG-A1 / FG-HQ | 10.255.1.2 / 10.255.1.1 | 10.255.1.6 / 10.255.1.5 |
| PSK | `<PSK_HQ_A1_WAN1>` | `<PSK_HQ_A1_WAN2>` |

Phase 1: IKEv2, `des-sha256`, DH 14, keylife 28800 s, DPD on-idle 10 s, NAT-T disabled, peer ID = IP.
Phase 2: `des-sha256`, PFS DH 14, 3600 s, auto-negotiate, selectors 0.0.0.0/0 (route-based).

## Step 0 — Preparation
1. `get system status` → **License Status: Valid** (D026).
2. Remove the morning interop test if still there (`get vpn ipsec tunnel summary` must be empty afterwards):
```
config firewall policy
delete 2
delete 3
end
config router static
delete 2
end
config vpn ipsec phase2-interface
delete "TEST"
end
config vpn ipsec phase1-interface
delete "TEST"
end
```
3. `fortilink` has no IP (done 2026-11-30): `show system interface fortilink` → no `set ip`.
4. VMware snapshot of FG-A1: **`pre-ipsec-hq`**.

## Step 1 — WAN links (both online)
```
execute ping 203.0.113.10
execute ping 198.51.100.10
```
Both must answer. If WAN2 fails: Niama checks FG-HQ port2 (VMnet3, 198.51.100.10/24) and `vxlan20` on ZT-BRIDGE. Do the WAN1 tunnel first anyway.

## Step 2 — Phase 1
```
config vpn ipsec phase1-interface
edit "HQ-WAN1"
set interface "port1"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 203.0.113.10
set psksecret <PSK_HQ_A1_WAN1>
set dpd on-idle
set dpd-retryinterval 10
set nattraversal disable
set keylife 28800
next
edit "HQ-WAN2"
set interface "port2"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 198.51.100.10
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
edit "HQ-WAN1"
set phase1name "HQ-WAN1"
set proposal des-sha256
set dhgrp 14
set keylifeseconds 3600
set auto-negotiate enable
next
edit "HQ-WAN2"
set phase1name "HQ-WAN2"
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
edit "HQ-WAN1"
set ip 10.255.1.2 255.255.255.255
set remote-ip 10.255.1.1 255.255.255.252
set allowaccess ping
next
edit "HQ-WAN2"
set ip 10.255.1.6 255.255.255.255
set remote-ip 10.255.1.5 255.255.255.252
set allowaccess ping
next
end
```

## Step 5 — Check the tunnels
```
get vpn ipsec tunnel summary
```
Expected: `'HQ-WAN1' 203.0.113.10:0 selectors(total,up): 1/1` and `'HQ-WAN2' 198.51.100.10:0 selectors(total,up): 1/1`.
If `1/0`: `execute vpn ipsec tunnel up HQ-WAN1` (or `HQ-WAN2`).

## Step 6 — Ping through each tunnel
```
execute ping-options source 10.255.1.2
execute ping 10.255.1.1
execute ping-options source 10.255.1.6
execute ping 10.255.1.5
execute ping-options reset
```
Both answer, and `rx`/`tx` counters grow in `get vpn ipsec tunnel summary`.

## Troubleshooting
```
diagnose vpn ike log filter rem-addr4 203.0.113.10
diagnose debug application ike -1
diagnose debug enable
execute vpn ipsec tunnel up HQ-WAN1
```
After ~10 s: `diagnose debug disable` and `diagnose debug reset`. (WAN2: filter on 198.51.100.10.)

| Message | Cause |
|---|---|
| `RETRANSMIT_SA_INIT`, no answer | WAN link down or wrong `remote-gw` |
| `NO_PROPOSAL_CHOSEN` | proposals / DH differ |
| `AUTHENTICATION_FAILED` | PSKs differ |
| tunnel up, ping fails | tunnel IP or `allowaccess ping` missing |
| nothing forwarded at all | licence Invalid (D026) |

## Step 7 — Close
- VMware snapshot of FG-A1: **`ipsec-ok`**.
- Licence budget after this task: interfaces 3/3 physical + 2 tunnels (not counted), policies 1/3, routes 1/3.
- Not done yet: PC-A1 ↔ HQ traffic (routes + policies) → day 3 with SD-WAN.
- Update `docs/progress.md` and the tunnel sheets `hq-a1-wan1.md` / `hq-a1-wan2.md`.

## Rollback
Deleting the phase 1 also removes its tunnel interface:
```
config vpn ipsec phase2-interface
delete "HQ-WAN1"
delete "HQ-WAN2"
end
config vpn ipsec phase1-interface
delete "HQ-WAN1"
delete "HQ-WAN2"
end
```
Or restore the snapshot `pre-ipsec-hq`.
