# FG-A1 — Branch 1 FortiGate — week 2 configuration (export 2026-12-05)

Status: **applied**. Exported with `show` on 2026-12-05. No secret here (D025): the PSKs are replaced by placeholders
(on the device they are stored encrypted as `ENC …`); real values in `C:\ISO\lab-passwords.txt`.
Week-1 settings (interfaces, DNS, NTP, DHCP, admin): `fg-a1-week1.md`. Tunnel procedure: `ipsec-hq-a1.md`.

## Licence and budget
- `get system status` → **License Status: Valid** (2026-12-05).
- Interfaces: 3/3 physical (port1–3) + 2 IPsec tunnel interfaces (not counted). Policies **3/3**. Static routes **1/3**.
- Factory `fortilink` address removed (2026-11-30).

## IPsec — phase 1
```
config vpn ipsec phase1-interface
    edit "HQ-WAN1"
        set interface "port1"
        set ike-version 2
        set keylife 28800
        set peertype any
        set net-device disable
        set proposal des-sha256
        set dpd on-idle
        set dhgrp 14
        set nattraversal disable
        set remote-gw 203.0.113.10
        set psksecret <PSK_HQ_A1_WAN1>
        set dpd-retryinterval 10
    next
    edit "HQ-WAN2"
        set interface "port2"
        set ike-version 2
        set keylife 28800
        set peertype any
        set net-device disable
        set proposal des-sha256
        set dpd on-idle
        set dhgrp 14
        set nattraversal disable
        set remote-gw 198.51.100.10
        set psksecret <PSK_HQ_A1_WAN2>
        set dpd-retryinterval 10
    next
end
```

## IPsec — phase 2
```
config vpn ipsec phase2-interface
    edit "HQ-WAN1"
        set phase1name "HQ-WAN1"
        set proposal des-sha256
        set dhgrp 14
        set auto-negotiate enable
        set keylifeseconds 3600
    next
    edit "HQ-WAN2"
        set phase1name "HQ-WAN2"
        set proposal des-sha256
        set dhgrp 14
        set auto-negotiate enable
        set keylifeseconds 3600
    next
end
```
Tunnel interfaces: `HQ-WAN1` 10.255.1.2/32 remote 10.255.1.1/30 · `HQ-WAN2` 10.255.1.6/32 remote 10.255.1.5/30 · allowaccess ping.

## Firewall addresses and policies
Addresses: `A1-LAN` 10.2.10.0/24 · `HQ-NETS` 10.1.0.0/16.
```
config firewall policy
    edit 1
        set name "LAN-to-WAN-temp"
        set srcintf "port3"
        set dstintf "port1"
        set action accept
        set srcaddr "all"
        set dstaddr "all"
        set schedule "always"
        set service "ALL"
        set nat enable
    next
    edit 2
        set name "A1-to-HQ"
        set srcintf "port3"
        set dstintf "HQ-WAN1" "HQ-WAN2"
        set action accept
        set srcaddr "A1-LAN"
        set dstaddr "HQ-NETS"
        set schedule "always"
        set service "ALL"
        set logtraffic all
    next
    edit 3
        set name "HQ-to-A1"
        set srcintf "HQ-WAN1" "HQ-WAN2"
        set dstintf "port3"
        set action accept
        set srcaddr "HQ-NETS"
        set dstaddr "A1-LAN"
        set schedule "always"
        set service "ALL"
        set logtraffic all
    next
end
```
Policies 2 and 3 exist mainly to bring the route-based tunnels up ("no policy configured" otherwise).

## Routing
```
config router static
    edit 1
        set gateway 203.0.113.1
        set device "port1"
    next
end
```
⚠️ **No route to HQ (10.1.0.0/16) yet.** The tunnels are up (selectors 1/1, transit pings OK), but PC-A1 → 10.1.x
still follows the default route to port1 (Internet), so LAN ↔ HQ traffic does not use the tunnels yet. Planned with the
SD-WAN step (joint session): delete policies 2/3 → zones ZN-INET (port1, port2) / ZN-VPN (HQ-WAN1, HQ-WAN2) →
routes `0.0.0.0/0 → ZN-INET` and `10.1.0.0/16 → ZN-VPN` → recreate the policies on the zones (`docs/week2-member2-meriem.md`, task 5).
Quick test alternative before SD-WAN: `config router static` → `edit 2` → `set dst 10.1.0.0 255.255.0.0` →
`set device "HQ-WAN1"` → `end` (route 2/3; to delete before the SD-WAN step).

## To tighten in week 3
`LAN-to-WAN-temp` (service ALL, dst all) → HTTP/HTTPS/DNS only, logged, per the flow matrix.
