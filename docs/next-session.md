# Next session — Meriem (Machine 2)

Updated 2026-11-22 (after the ZeroTier session). Do the steps in this order. Snapshot before each risky change.

## Done on 2026-11-22
- ✅ ~~OPNsense: GUI access, interface names, time (task 12)~~ — GUI at https://10.99.0.31 from ADMIN, SERVERS/ADMIN renamed, NTP 203.0.113.1, Dnsmasq DHCP; snapshots `base-ok`, `branch2-ok` (`machine2/opnsense/README.md`).
- ✅ ~~LXC containers (task 13)~~ — 101 `lxc-web` 10.3.20.10, 102 `lxc-dns` 10.3.20.11, 103 `pc-a2` 10.3.10.159 by DHCP; snapshots `nginx-ok`, `dns-ok`, `dhcp-ok`.
- ✅ ~~Kali VM (task 14)~~ — `C:\VMs\kali-linux-2026.1-virtualbox-amd64`, single NIC VMnet4, 192.0.2.100/24 gw 192.0.2.1, SSH `ssh -J inet-rtr kali@192.0.2.100`; pings 8.8.8.8 and 203.0.113.20 OK, 203.0.113.30 blocked (OPNsense WAN default, expected); snapshot `kali-ready`.
- ✅ ~~ZeroTier link + week-1 milestone (WAN1)~~ — VXLAN over ZeroTier (D037, `shared/zerotier-vxlan-runbook.md`); INET-RTR ↔ FG-HQ 203.0.113.10, FG-HQ → FG-A1 203.0.113.20 and 8.8.8.8.

## 1. Finish the inter-machine link (both)
- **WAN2 test:** Niama configures FG-HQ port2 on **VMnet3**, 198.51.100.10/24; test **198.51.100.1 ↔ 198.51.100.10** (INET-RTR `ping -c3 198.51.100.10`, FG-HQ `execute ping 198.51.100.1`). vxlan20 is already in place.
- **Reboot test:** reboot INET-RTR and ZT-BRIDGE, then check without touching anything:
  `ip -br addr show ztpp6nv6bo` (10.139.151.x), `ip neigh show dev ztpp6nv6bo` (peer PERMANENT), `sudo bridge link` (vxlan10/vxlan20 in the bridges), `ping 10.139.151.x`, `ping 203.0.113.10`.
- **Snapshots `vxlan-ok`:** INET-RTR (Meriem), ZT-BRIDGE (Niama); FG-HQ `wan1-ok`.

## 2. 🔵 Niama: FW-HQ-01 cannot ping out yet
Check in this order (D030 — FG-HQ ↔ FW-HQ over the transit 10.1.0.0/29):
1. From FW-HQ-01 (*Interfaces → Diagnostics → Ping* or shell): `ping 10.1.0.1` (FG-HQ port3). Fails → transit VMnet / IP / FG-HQ port3 `allowaccess ping`.
2. FW-HQ-01 **default route** → 10.1.0.1 (*System → Gateways*: gateway on TRANSIT 10.1.0.1, marked default). `netstat -rn | grep default`.
3. FG-HQ **policy port3 → port1 with NAT** for Internet (e.g. `TRANSIT-to-WAN1-temp`, ALL, NAT on) — counts against the **3-policy licence limit**: check `show firewall policy` first and plan the 3 slots (Internet out, IPsec in/out) with Meriem.
4. FG-HQ **route back** to the internal networks (10.1.0.0/16 via the FW-HQ CARP VIP / 10.1.0.2) — counts against the **3-route limit**.
5. Remember FW-HQ outbound NAT: D030 says **no NAT** on FW-HQ for branch/cloud networks (set outbound NAT to Hybrid/Manual).

## 3. Week 2 preparation
- OPNsense IPsec to FG-HQ (HQ–Branch2, `shared/tunnel-sheets/`): agree proposals/PSK placeholder/subnets with Niama.
- FG-A1 SD-WAN (WAN1 + WAN2, SLA probes) — check the 3 policies / 3 routes licence budget first.

## Pending
- Delete the old folder `C:\Users\vPro\Documents\projet-sdwan` after a reboot (it was locked).
