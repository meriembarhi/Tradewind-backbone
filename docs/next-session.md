# Next session — Meriem (Machine 2)

Updated 2026-11-22 (evening). Do the steps in this order. Snapshot before each risky change.

## Done on 2026-11-22
- ✅ ~~OPNsense: GUI access, interface names, time (task 12)~~ — GUI at https://10.99.0.31 from ADMIN, SERVERS/ADMIN renamed, NTP 203.0.113.1, Dnsmasq DHCP; snapshots `base-ok`, `branch2-ok` (`machine2/opnsense/README.md`).
- ✅ ~~LXC containers (task 13)~~ — 101 `lxc-web` 10.3.20.10, 102 `lxc-dns` 10.3.20.11, 103 `pc-a2` 10.3.10.159 by DHCP; snapshots `nginx-ok`, `dns-ok`, `dhcp-ok`.

- ✅ ~~Kali VM (task 14)~~ — `C:\VMs\kali-linux-2026.1-virtualbox-amd64`, single NIC VMnet4, 192.0.2.100/24 gw 192.0.2.1, SSH `ssh -J inet-rtr kali@192.0.2.100`; pings 8.8.8.8 and 203.0.113.20 OK, 203.0.113.30 blocked (OPNsense WAN default, expected); snapshot `kali-ready`.

**Meriem's week 1 is complete except the inter-machine link and the milestone (step 1 below).**

## 1. 👥 With Niama: ZeroTier link via VXLAN over ZeroTier (task 7, week-1 milestone)
- Why: the ZeroTier free plan drops 802.1Q (VLAN) frames, so the VLAN 10/20 bridges of D029 do not pass.
- Fix: VXLAN over ZeroTier (UDP between the two members):
  - ZeroTier Central managed IPs: **INET-RTR 10.139.151.1**, **ZT-BRIDGE 10.139.151.2**.
  - INET-RTR (ZT-BRIDGE is the mirror, `local`/`remote` swapped):
    ```bash
    ip link add vxlan10 type vxlan id 10 local 10.139.151.1 remote 10.139.151.2 dstport 4789 dev ztpp6nv6bo
    ip link add vxlan20 type vxlan id 20 local 10.139.151.1 remote 10.139.151.2 dstport 4789 dev ztpp6nv6bo
    ip link set vxlan10 master br-wan1 up
    ip link set vxlan20 master br-wan2 up
    ```
    and remove the `ztpp6nv6bo.10` / `.20` VLAN ports from the bridges (update `zt-bridge.sh`).
- **Niama:** FG-HQ port1 → **VMnet2**, 203.0.113.10/24.
- Test **203.0.113.1 ↔ 203.0.113.10** (INET-RTR `ping 203.0.113.10`, FG-HQ `execute ping 203.0.113.1`) = **week-1 milestone**. Then WAN2 (198.51.100.1 ↔ 198.51.100.10).
- Record a decision refining D029; save the new files in `machine2/inet-router/` and `machine1/zerotier-bridge/`.

## 2. Week 2 preparation
- OPNsense IPsec to FG-HQ (HQ–Branch2, `shared/tunnel-sheets/`): agree proposals/PSK placeholder/subnets with Niama.
- FG-A1 SD-WAN (WAN1 + WAN2, SLA probes) — check the 3 policies / 3 routes licence budget first.

## Pending
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan` after a reboot (it was locked).
