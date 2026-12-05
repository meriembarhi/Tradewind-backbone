# FG-HQ (Niama) — IPsec tunnels HQ–Branch 2 via VPN-B2 (week 2, B6)

⚠️ **Joint session:** Meriem checks VPN-B2 / OPNsense at the same time. Machine 1: ZT-BRIDGE, FG-HQ. Machine 2: INET-RTR, PVE
(OPNsense VM 100 + VPN-B2 VM 104). Plan B (D039/D040): branch 2's tunnels end on **VPN-B2 (Debian + strongSwan)** behind OPNsense
203.0.113.30; OPNsense forwards UDP 500/4500 to it. Branch side is ready (2026-12-05). PSKs: placeholders here; real values in `C:\\ISO\\lab-passwords.txt` (shared privately by Meriem).

## Parameters (branch side already configured — must match)
| | B2-WAN1 | B2-WAN2 |
|---|---|---|
| FG-HQ interface | port1 203.0.113.10 | port2 198.51.100.10 |
| Remote gateway | 203.0.113.30 | 203.0.113.30 |
| PSK | <PSK_HQ_B2_WAN1> | <PSK_HQ_B2_WAN2> |
| Phase 1 | IKEv2, des-sha256, DH 14, 28800 s, DPD on-idle 10 s, **NAT-T enable** | same |
| Phase 2 | des-sha256, PFS DH 14, 3600 s, auto-negotiate, **src 10.1.0.0/16, dst 10.3.0.0/16** | same |

VPN-B2 identifies itself as **203.0.113.30** (OPNsense's address) — `peertype any` accepts it.

## Step 0 — Before
- `git pull`; licence Valid (`get system status`); snapshot FG-HQ **`pre-ipsec-b2`**.
- `show firewall policy` and `show router static`: note what is used (licence = 3 policies, 3 routes). The two A1 policies
  (1 HQ-to-A1, 2 A1-to-HQ) are **extended** below instead of adding new ones.

## Step 1 — Phase 1
```
config vpn ipsec phase1-interface
edit "B2-WAN1"
set interface "port1"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 203.0.113.30
set psksecret <PSK_HQ_B2_WAN1>
set dpd on-idle
set dpd-retryinterval 10
set nattraversal enable
set keylife 28800
next
edit "B2-WAN2"
set interface "port2"
set ike-version 2
set peertype any
set net-device disable
set proposal des-sha256
set dhgrp 14
set remote-gw 203.0.113.30
set psksecret <PSK_HQ_B2_WAN2>
set dpd on-idle
set dpd-retryinterval 10
set nattraversal enable
set keylife 28800
next
end
```

## Step 2 — Phase 2 (explicit selectors, they must match VPN-B2)
```
config vpn ipsec phase2-interface
edit "B2-WAN1"
set phase1name "B2-WAN1"
set proposal des-sha256
set dhgrp 14
set keylifeseconds 3600
set auto-negotiate enable
set src-subnet 10.1.0.0 255.255.0.0
set dst-subnet 10.3.0.0 255.255.0.0
next
edit "B2-WAN2"
set phase1name "B2-WAN2"
set proposal des-sha256
set dhgrp 14
set keylifeseconds 3600
set auto-negotiate enable
set src-subnet 10.1.0.0 255.255.0.0
set dst-subnet 10.3.0.0 255.255.0.0
next
end
```

## Step 3 — Address + extend the two existing policies (stays at 2/3 policies)
```
config firewall address
edit "B2-NETS"
set subnet 10.3.0.0 255.255.0.0
next
end
config firewall policy
edit 1
append dstintf "B2-WAN1" "B2-WAN2"
append dstaddr "B2-NETS"
next
edit 2
append srcintf "B2-WAN1" "B2-WAN2"
append srcaddr "B2-NETS"
next
end
show firewall policy
```
(A route-based tunnel only comes up if a policy uses its interface — lesson of 30/11.) Optionally rename them
`HQ-to-Branches` / `Branches-to-HQ`.

## Step 4 — Check the tunnels
```
get vpn ipsec tunnel summary
diagnose vpn ike gateway list name B2-WAN1
```
Expected: `'B2-WAN1' 203.0.113.30:4500 selectors(total,up): 1/1` (port **4500** = NAT-T detected). On VPN-B2 Meriem sees
`ESTABLISHED` / `INSTALLED` in `sudo swanctl --list-sas`.

Debug if not: `diagnose vpn ike log filter rem-addr4 203.0.113.30` · `diagnose debug application ike -1` · `diagnose debug enable`
· `execute vpn ipsec tunnel up B2-WAN1` · then `diagnose debug disable` / `diagnose debug reset`.
| Message | Cause |
|---|---|
| RETRANSMIT_SA_INIT, no answer | OPNsense forward / FG_HQ_WAN alias / VPN-B2 strongSwan down |
| AUTHENTICATION_FAILED | PSK differs (type it by copy-paste over SSH, never in the AZERTY console) |
| TS_UNACCEPTABLE | phase-2 selectors differ (must be 10.1.0.0/16 ↔ 10.3.0.0/16) |
| NO_PROPOSAL_CHOSEN | proposals / DH differ |

## Step 5 — Routing (decide together — licence = 3 static routes)
Traffic to 10.3.0.0/16 needs a route on FG-HQ. Options:
- **Now (test):** `config router static` → `edit 0` → `set dst 10.3.0.0 255.255.0.0` → `set device "B2-WAN1"` → `next` → `end`
  (one route slot; WAN2 fallback comes with SD-WAN).
- **Target (SD-WAN day):** zone ZN-VPN with A1-WAN1/A1-WAN2/B2-WAN1/B2-WAN2 + one route `10.0.0.0/12 → ZN-VPN` and SD-WAN rules
  by destination (10.2.10.0/24 → A1 tunnels, 10.3.0.0/16 → B2 tunnels). Keeps the budget: default · 10.1.0.0/16 → FW-HQ · 10.0.0.0/12.
- FW-HQ must route 10.3.0.0/16 to FG-HQ (10.1.0.1) with no NAT (D030).

Test: from FG-HQ `execute ping-options source 10.1.0.1` then `execute ping 10.3.0.1`; from VPN-B2 / PC-A2 towards HQ hosts.

## Step 6 — Close
Snapshot **`ipsec-b2-ok`**; Meriem updates `docs/progress.md`, the tunnel sheets `hq-b2-wan1.md` / `hq-b2-wan2.md` and the report (T1).

## Rollback
```
config firewall policy
edit 1
unselect dstintf "B2-WAN1" "B2-WAN2"
unselect dstaddr "B2-NETS"
next
edit 2
unselect srcintf "B2-WAN1" "B2-WAN2"
unselect srcaddr "B2-NETS"
next
end
config vpn ipsec phase2-interface
delete "B2-WAN1"
delete "B2-WAN2"
end
config vpn ipsec phase1-interface
delete "B2-WAN1"
delete "B2-WAN2"
end
```
Or restore the snapshot `pre-ipsec-b2`.
