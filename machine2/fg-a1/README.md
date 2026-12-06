# FG-A1 — Branch 1 FortiGate (Machine 2, Meriem)

FortiOS 7.4.13 build 2933, free EVAL licence (3 interfaces / 3 policies / 3 routes). Ports: port1 203.0.113.20 (WAN1, VMnet2), port2 198.51.100.20 (WAN2, VMnet3), port3 10.2.10.1 (LAN, VMnet14). No admin port (D021).

**Connect from Windows:** `ssh fg-a1` (user `admin`, jumps through INET-RTR with ProxyJump — FG-A1 accepts SSH only from 203.0.113.1). The `~/.ssh/config` entries are in `machine2/inet-router/README.md`.

| File | Content |
|---|---|
| [`fg-a1-week1.md`](fg-a1-week1.md) | Week 1 configuration: interfaces, route, DNS, NTP, timezone, DHCP, temporary policy, admin access, licence limits, CLI blocks, tests, rollback |
| [`ipsec-hq-a1.md`](ipsec-hq-a1.md) | Procedure for the HQ–Branch1 tunnels (joint session 2026-11-30) |
| [`fg-a1-week2.md`](fg-a1-week2.md) | Week 2 export (2026-12-05): tunnels HQ-WAN1/HQ-WAN2, addresses, policies 1–3, routing (no route to HQ yet — SD-WAN step) |

No password or full backup in this folder (D025).

## EVAL licence budget test (week 2, task 1 — 2026-11-30)
Snapshot before the test: `pre-w2`.

| Item | Result |
|---|---|
| Licence status | Valid |
| Phase 1 proposals offered | `des-md5`, `des-sha1`, `des-sha256`, `des-sha384`, `des-sha512` only (no AES, no null) → **`des-sha256`** chosen |
| DH groups offered | 1, 2, 5, 14–21, 27–32 (not restricted) → **DH 14** chosen |
| IPsec tunnel interfaces vs 3-interface limit | **Not counted**: `TEST` (port1) and `TEST2` (port2) both created without error, next to port1–3 |
| SD-WAN (`config system sdwan` / `set status enable`) | **Accepted** (default zone `virtual-wan-link` and default health checks created, no members) |
| BGP (`set as 65002`) | **Accepted**, then reset (`set as 0`) — plan B if 3 static routes are not enough |
| Factory `fortilink` address 10.255.1.1/24 | **Removed** (`set ip 0.0.0.0 0.0.0.0`): it overlapped the HQ–A1 transits 10.255.1.0/30 and 10.255.1.4/30. No DHCP server was on fortilink |

`TEST` was used for task 2, then deleted with its policies/route on 2026-11-30; `TEST2` deleted. Note: `config system sdwan` was left with
`set status enable` (no members) since this test — harmless; the SD-WAN step will configure it.
Conclusion: 2 tunnels per spoke + SD-WAN fit on FG-A1; the remaining limits are 3 policies and 3 static routes.
