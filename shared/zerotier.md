# ZeroTier — link between Machine 1 and Machine 2

**Status 2026-11-22: WAN1 works between the two machines** (week-1 milestone): INET-RTR ↔ FG-HQ 203.0.113.10,
FG-HQ → FG-A1 203.0.113.20 and 8.8.8.8. Method: **VXLAN over ZeroTier** (D037, replaces the VLAN method of D029).
Step-by-step: **[`zerotier-vxlan-runbook.md`](zerotier-vxlan-runbook.md)**.

| Item | Value |
|---|---|
| Organization | Tradewind (ZeroTier New Central, Personal / free plan) |
| Network name | tradewind-wan |
| **Network ID** | **88c5b1f3396b0b17** |
| Access | Private (each device must be authorised in the console) |
| IP auto-assign / Managed IPs | Off / none — the ZeroTier IPs below are set by `zt-bridge.sh` |
| Owner / admin | Meriem |

## How WAN1 and WAN2 cross
The free plan allows only **one** network and its Layer-2 filter only passes IPv4, IPv6 and ARP:
**802.1Q VLAN frames are dropped** (tcpdump: FG-HQ's ARP for 203.0.113.1 never got an answer). So each bridge gets a
ZeroTier IP and WAN1 / WAN2 travel inside **VXLAN** (UDP 4789), which is plain IPv4 for ZeroTier.

| VXLAN | Bridge | Lab network | VMware network | Subnet |
|---|---|---|---|---|
| `vxlan10` (id 10) | `br-wan1` | WAN1 (fibre) | VMnet2 | 203.0.113.0/24 |
| `vxlan20` (id 20) | `br-wan2` | WAN2 (4G) | VMnet3 | 198.51.100.0/24 |

FortiGates, OPNsense and Kali see no difference: WAN1 and WAN2 stay two separate networks with the plan's addresses.
10.139.151.0/24 exists only on the ZeroTier interfaces (VXLAN endpoints), never in the lab.

## Members
| Device | Machine | ZeroTier interface | ZeroTier IP | ZeroTier MAC | Bridges | Script |
|---|---|---|---|---|---|---|
| INET-RTR | Machine 2 (Meriem) | `ztpp6nv6bo` | 10.139.151.1/24 | `16:94:82:c9:46:13` | vxlan10 + ens33 → br-wan1 (203.0.113.1); vxlan20 + ens34 → br-wan2 (198.51.100.1) | `machine2/inet-router/zt-bridge.sh` |
| ZT-BRIDGE | Machine 1 (Niama) | `ztpp6nv6bo` | 10.139.151.2/24 | `16:be:c9:2d:5c:63` | vxlan10 + ens33 → br-wan1; vxlan20 + ens34 → br-wan2 (no IP) | `machine1/zerotier-bridge/zt-bridge.sh` |

- **ARP between the ZeroTier IPs does not cross**, so each script pins the peer's MAC: INET-RTR
  `ip neigh replace 10.139.151.2 lladdr 16:be:c9:2d:5c:63 dev ztpp6nv6bo`; ZT-BRIDGE
  `ip neigh replace 10.139.151.1 lladdr 16:94:82:c9:46:13 dev ztpp6nv6bo`. If ZeroTier is reinstalled (new identity → new MAC), update the other side.
- The scripts contain **no `||`** (the VMware console drops `|`); paste them **over SSH**.
- Both members have the `local.conf` interface blacklist (`br-wan`, `ens33`, `ens34`, `zt`…) so ZeroTier never uses its own bridges (no loop).

## Join (on each Linux member)
```bash
curl -s https://install.zerotier.com | sudo bash
sudo zerotier-cli join 88c5b1f3396b0b17
sudo zerotier-cli info
```
Then Meriem authorises the device in the ZeroTier console (no Managed IP). Then the runbook, steps 1–4.

## Verify
```bash
ping -c 3 10.139.151.2          # from INET-RTR (10.139.151.1 from ZT-BRIDGE)
ip neigh show dev ztpp6nv6bo    # peer ... PERMANENT
sudo bridge link                # ens33 + vxlan10 -> br-wan1 ; ens34 + vxlan20 -> br-wan2
ping -c 3 203.0.113.10          # from INET-RTR: FG-HQ across the link
```

## History
D029 (2026-11-21) carried WAN1/WAN2 as 802.1Q VLAN 10/20 on `ztpp6nv6bo.10` / `.20`. It never passed traffic on the free
plan; replaced by VXLAN (D037) on 2026-11-22. The old scripts remain as `zt-bridge.sh.vlan-bak` on both VMs and in Git history.

## Reboot test — passed 2026-12-07
Both bridge VMs rebooted at the same time: the link came back alone (ZeroTier ONLINE, ZeroTier IPs, VXLAN, bridges, FG-HQ reachable on
WAN1 and WAN2, tunnels re-established). Measured ZeroTier RTT INET-RTR ↔ ZT-BRIDGE: 470–1000 ms (check `zerotier-cli peers`: DIRECT/RELAY).
Known dependency: ZT-BRIDGE needs an address from VMware NAT/DHCP (VMnet8 192.168.159.0/24) on Niama's PC — if `ens35` shows 169.254.x,
restart the "VMware DHCP Service" and "VMware NAT Service" on her Windows (Troubleshooting 44).

