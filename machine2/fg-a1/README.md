# FG-A1 — Branch 1 FortiGate (Machine 2, Meriem)

FortiOS 7.4.13 build 2933, free EVAL licence (3 interfaces / 3 policies / 3 routes). Ports: port1 203.0.113.20 (WAN1, VMnet2), port2 198.51.100.20 (WAN2, VMnet3), port3 10.2.10.1 (LAN, VMnet14). No admin port (D021).

**Connect from Windows:** `ssh fg-a1` (user `admin`, jumps through INET-RTR with ProxyJump — FG-A1 accepts SSH only from 203.0.113.1). The `~/.ssh/config` entries are in `machine2/inet-router/README.md`.

| File | Content |
|---|---|
| [`fg-a1-week1.md`](fg-a1-week1.md) | Week 1 configuration: interfaces, route, DNS, NTP, timezone, DHCP, temporary policy, admin access, licence limits, CLI blocks, tests, rollback |

No password or full backup in this folder (D025).
