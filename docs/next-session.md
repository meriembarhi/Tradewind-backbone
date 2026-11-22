# Next session — Meriem (Machine 2)

Updated 2026-11-22 (evening). Do the steps in this order. Snapshot before each risky change.

## Done on 2026-11-22
- ✅ ~~OPNsense: GUI access, interface names, time (task 12)~~ — GUI at https://10.99.0.31 from ADMIN, SERVERS/ADMIN renamed, NTP 203.0.113.1, Dnsmasq DHCP; snapshots `base-ok`, `branch2-ok` (`machine2/opnsense/README.md`).
- ✅ ~~LXC containers (task 13)~~ — 101 `lxc-web` 10.3.20.10, 102 `lxc-dns` 10.3.20.11, 103 `pc-a2` 10.3.10.159 by DHCP; snapshots `nginx-ok`, `dns-ok`, `dhcp-ok`.

- ✅ ~~Kali VM (task 14)~~ — `C:\VMs\kali-linux-2026.1-virtualbox-amd64`, single NIC VMnet4, 192.0.2.100/24 gw 192.0.2.1, SSH `ssh -J inet-rtr kali@192.0.2.100`; pings 8.8.8.8 and 203.0.113.20 OK, 203.0.113.30 blocked (OPNsense WAN default, expected); snapshot `kali-ready`.

**Meriem's week 1 is complete except the inter-machine link and the milestone (step 1 below).**

## 1. 👥 With Niama: VXLAN over ZeroTier + week-1 milestone (task 7, task 15)
Follow **`shared/zerotier-vxlan-runbook.md`, steps 0 → 7**, both online at the same time (~45 min):
- Step 0–1: start INET-RTR / ZT-BRIDGE / FG-HQ, check ZeroTier is ONLINE and both members are authorised.
- Step 2–3: new `zt-bridge.sh` on each side (VXLAN 10 → br-wan1, VXLAN 20 → br-wan2; endpoints INET-RTR **10.139.151.1**, ZT-BRIDGE **10.139.151.2**).
- Step 4: ping 10.139.151.1 ↔ 10.139.151.2 (ZeroTier layer).
- Step 5: Niama puts FG-HQ port1 on **VMnet2**, 203.0.113.10/24.
- Step 6: **week-1 milestone 203.0.113.1 ↔ 203.0.113.10** (INET-RTR `ping 203.0.113.10`, FG-HQ `execute ping 203.0.113.1`).
- Step 7: snapshots (INET-RTR `vxlan-ok`, ZT-BRIDGE `vxlan-ok`, FG-HQ `wan1-ok`); save the new `zt-bridge.sh` in `machine2/inet-router/` and `machine1/zerotier-bridge/`, update progress.
- Then WAN2 (198.51.100.1 ↔ 198.51.100.10) once FG-HQ port2 is on VMnet3.

**Watch PVE** (crashed twice): if it crashes again, set it to 2 cores and note what was running (D036).

## 2. Week 2 preparation
- OPNsense IPsec to FG-HQ (HQ–Branch2, `shared/tunnel-sheets/`): agree proposals/PSK placeholder/subnets with Niama.
- FG-A1 SD-WAN (WAN1 + WAN2, SLA probes) — check the 3 policies / 3 routes licence budget first.

## Pending
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan` after a reboot (it was locked).
