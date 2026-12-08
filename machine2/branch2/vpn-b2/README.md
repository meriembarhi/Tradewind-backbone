# VPN-B2 — branch 2 IPsec gateway (plan B, D040)

Proxmox VM 104, Debian 13 + strongSwan, 10.3.0.2/29 (gw 10.3.0.1 = OPNsense TRANSIT). Terminates the HQ–Branch2
IPsec tunnels because OPNsense's FreeBSD kernel refuses ESP-DES (D039). Full explanation: `docs/report/plan-b-vpn-b2.md`.

| File | Content |
|---|---|
| [`hq.conf`](hq.conf) | `/etc/swanctl/conf.d/hq.conf` without secrets (PSK placeholders) |

## State (2026-12-05)
- strongSwan `strongswan-swanctl` + `charon-systemd`, service `strongswan` active; kernel accepts ESP `cbc(des)` + `hmac(sha256)`.
- `net.ipv4.ip_forward = 1` (`/etc/sysctl.d/99-vpn-b2.conf`).
- Connection `hq` loaded (B5e): IKEv2 des-sha256-modp2048, local id 203.0.113.30, remotes 203.0.113.10 then 198.51.100.10,
  child `hq-nets` 10.3.0.0/16 ↔ 10.1.0.0/16, DPD 10 s restart, start_action start. Tunnel **up since 07/12** (B6, see below).

## Useful commands
```
sudo -v                                            # type the sudo password first (else a pasted heredoc is swallowed)
sudo swanctl --load-all 2>&1 | grep -v plugin      # "plugin ... failed to load" lines are harmless swanctl noise
sudo swanctl --list-conns 2>&1 | grep -v plugin
sudo swanctl --list-sas 2>&1 | grep -v plugin      # tunnel state (ESTABLISHED / INSTALLED)
sudo journalctl -u strongswan -f                   # live log
sudo ip xfrm state ; sudo ip xfrm policy           # kernel SAs and policies
```

## Notes
- Two tunnels on FG-HQ (B2-WAN1 on port1, B2-WAN2 on port2), one strongSwan connection with two remote addresses:
  WAN1 is tried first; on DPD failure strongSwan restarts towards the next address.
- If FG-HQ brings both tunnels up, both CHILD_SAs share the same selectors; the newest is used outbound, FG-HQ accepts both.

## 2026-12-07 — tunnel up with FG-HQ (B6)
`/etc/swanctl/conf.d/hq.conf` rewritten with **new PSKs** (rotation, same structure as `hq.conf` in this folder — placeholders only here),
`sudo swanctl --load-all`. Result: `hq` ESTABLISHED via NAT-T 4500, `hq-nets` INSTALLED. Snapshot `pre-b6` taken before.
Check: `sudo swanctl --list-sas 2>&1 | grep -v plugin` · live log `sudo journalctl -u strongswan -f`.

