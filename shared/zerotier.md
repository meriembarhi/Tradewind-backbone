# ZeroTier — link between Machine 1 and Machine 2

| Item | Value |
|---|---|
| Organization | Tradewind (ZeroTier New Central, Personal / free plan) |
| Network name | tradewind-wan |
| **Network ID** | **88c5b1f3396b0b17** |
| Access | Private (each device must be authorised in the console) |
| IP auto-assign | Off (the lab uses the addresses of the plan) |
| Owner / admin | Meriem |

> **Update 2026-11-22 (D037):** the free plan drops 802.1Q VLAN frames, so the VLAN method below does not pass traffic.
> WAN1/WAN2 now go through **VXLAN over ZeroTier** (VXLAN 10 = WAN1, VXLAN 20 = WAN2) — runbook:
> **[`zerotier-vxlan-runbook.md`](zerotier-vxlan-runbook.md)**. The sections below are kept for history.

## Why one network with VLANs
The free plan allows only **one** network. WAN1 and WAN2 are carried on the same ZeroTier network,
separated by 802.1Q VLANs:

| VLAN | Lab network | VMware network | Subnet |
|---|---|---|---|
| 10 | WAN1 (fibre) | VMnet2 | 203.0.113.0/24 |
| 20 | WAN2 (4G) | VMnet3 | 198.51.100.0/24 |

FortiGates, OPNsense and Kali see no difference: WAN1 and WAN2 stay two separate networks with the same addresses.

## Members
| Device | Machine | Role | Bridging |
|---|---|---|---|
| INET-RTR | Machine 2 (Meriem) | bridges VLAN 10 ↔ ens33 (VMnet2) and VLAN 20 ↔ ens34 (VMnet3) | allowed |
| ZT-BRIDGE | Machine 1 (Niama) | bridges VLAN 10 ↔ VMnet2 card and VLAN 20 ↔ VMnet3 card | allowed |

## Join (on each Linux member)
```bash
curl -s https://install.zerotier.com | sudo bash
sudo zerotier-cli join 88c5b1f3396b0b17
sudo zerotier-cli info
```
Then Meriem authorises the device in the ZeroTier console and enables Ethernet bridging for it.
