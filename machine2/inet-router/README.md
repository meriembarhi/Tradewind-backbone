# INET-RTR — simulated Internet router (Machine 2, Meriem)

Debian 13 (trixie), no desktop. 1 vCPU, 1 GB RAM, 10 GB disk. SSH server; admin user `labadmin` with sudo (renamed from `meriem` on 2026-12-06, same UID 1000, home `/home/labadmin`); root login disabled.
Timezone `Africa/Casablanca`. Packages: `nftables`, `chrony`, `tcpdump`, `bridge-utils`, `zerotier-one` (`iproute2` provides `tc netem`).
No secret in this folder: passwords are kept locally, never in Git (decision D016).

## Interface mapping (VMware adapter order → Linux name)

| VMware adapter | Linux | VMnet | Role | Address |
|---|---|---|---|---|
| 1 | `ens33` | VMnet2 | WAN1 "fibre" — port of `br-wan1` | no IP (since day 3) |
| 2 | `ens34` | VMnet3 | WAN2 "4G" — port of `br-wan2` | no IP (since day 3) |
| 3 | `ens35` | VMnet4 | Attacker network (KALI 192.0.2.100) | 192.0.2.1/24 |
| 4 | `ens36` | VMnet8 (NAT) | Real Internet + SSH admin from the Windows host | DHCP (192.168.87.129 today) |

Bridges (since W1 day 3; VXLAN since 2026-11-22, decision D037 — `shared/zerotier.md`, `shared/zerotier-vxlan-runbook.md`):

| Bridge | Ports | Address |
|---|---|---|
| `br-wan1` | `ens33` + `vxlan10` (VXLAN id 10 over ZeroTier `tradewind-wan`) | **203.0.113.1/24** |
| `br-wan2` | `ens34` + `vxlan20` (VXLAN id 20 over ZeroTier `tradewind-wan`) | **198.51.100.1/24** |
| — | `ztpp6nv6bo` (ZeroTier) | **10.139.151.1/24** (VXLAN endpoint; peer ZT-BRIDGE 10.139.151.2, MAC pinned) |

The plan (CLAUDE.md, decisions D002/D007/D010, scenario) first called these `eth0`–`eth3`: `eth0` = `ens33`, `eth1` = `ens34`, `eth2` = `ens35`, `eth3` = `ens36` (decision D017).

## Admin access (SSH key)
- Windows host → INET-RTR with an **ed25519 SSH key** (`ssh-keygen -t ed25519` on Windows; public key in `~/.ssh/authorized_keys` of `labadmin` on INET-RTR). The private key stays in `C:\Users\<you>\.ssh\` — **never in the repo** (`.gitignore` excludes `*.key`/`*.pem`; D025).
- Shortcuts in `C:\Users\<you>\.ssh\config` (no secret in it):
  ```
  Host inet-rtr
      HostName 192.168.87.129
      User labadmin
      IdentityFile ~/.ssh/id_ed25519

  Host fg-a1
      HostName 203.0.113.20
      User admin
      ProxyJump inet-rtr

  Host kali
      HostName 192.0.2.100
      User kali
      ProxyJump inet-rtr
  ```
- Use: `ssh inet-rtr` (router), `ssh fg-a1` (FG-A1 through the router; FG-A1 trusts only 203.0.113.1 — D021) and `ssh kali` (KALI on VMnet4 through the router; same as `ssh -J inet-rtr kali@192.0.2.100`).
- Optional, no password prompt for Kali: `type $env:USERPROFILE\.ssh\id_ed25519.pub | ssh kali "mkdir -p ~/.ssh && cat >> ~/.ssh/authorized_keys"` (public key only).
- `192.168.87.129` is a VMware NAT DHCP lease: if it changes, check `ip -br a` on the console and update `HostName`.

## Files

All files below are **applied and tested** on INET-RTR (2026-11-21). Base files after a reboot (snapshot **"base-ok"**); ZeroTier files on W1 day 3.

| File | Goes to | Purpose | Status |
|---|---|---|---|
| [`interfaces`](interfaces) | `/etc/network/interfaces` | WAN IPs on `br-wan1`/`br-wan2` (ens33/ens34 = bridge ports), 192.0.2.1 on ens35, DHCP on ens36 | ✅ Applied + tested (ZeroTier version) |
| [`zt-bridge.sh`](zt-bridge.sh) | `/usr/local/sbin/zt-bridge.sh` (`chmod +x`) | Sets 10.139.151.1 on `ztpp6nv6bo`, pins ZT-BRIDGE's MAC, creates `vxlan10` / `vxlan20` and plugs them into `br-wan1` / `br-wan2` (VXLAN version, D037; no `\|\|`) | ✅ Applied + tested 2026-11-22 (reboot test pending) |
| [`zt-bridge.service`](zt-bridge.service) | `/etc/systemd/system/zt-bridge.service` | Runs `zt-bridge.sh` at boot after `zerotier-one` and `networking` | ✅ Enabled, `active` |
| [`99-router.conf`](99-router.conf) | `/etc/sysctl.d/99-router.conf` | `net.ipv4.ip_forward=1` (the VM routes between networks) | ✅ Applied + tested |
| [`nftables.conf`](nftables.conf) | `/etc/nftables.conf` | NAT: masquerade out of `ens36` so lab addresses reach the real Internet | ✅ Applied + tested |
| [`chrony-lab.conf`](chrony-lab.conf) | `/etc/chrony/conf.d/lab.conf` | NTP server for the lab (203.0.113.0/24, 198.51.100.0/24, 192.0.2.0/24) — decision D013 | ✅ Applied + tested (stratum 3, synchronised) |

ZeroTier state (2026-11-22, VXLAN): `ztpp6nv6bo` 10.139.151.1/24, `10.139.151.2 lladdr 16:be:c9:2d:5c:63 PERMANENT`; `bridge link` shows `ens33` + `vxlan10` → `br-wan1`, `ens34` + `vxlan20` → `br-wan2`; **INET-RTR pings FG-HQ 203.0.113.10** (week-1 milestone, WAN1). The live script on the VM is the same logic written with `||`; the repo version (no `||`) is the one to paste from now on.

Test results (2026-11-21, before ZeroTier): the 4 addresses up after reboot, `ip_forward = 1`, masquerade rule loaded, Internet + DNS OK, chrony synchronised and serving the lab (FG-A1 synchronised to it, offset ~9 ms).

## Rebuild from these files (only if the VM is lost — take a snapshot first)

Copy the files to the VM (from the repo folder on Windows):
```powershell
scp machine2/inet-router/interfaces machine2/inet-router/99-router.conf machine2/inet-router/nftables.conf machine2/inet-router/chrony-lab.conf machine2/inet-router/zt-bridge.sh machine2/inet-router/zt-bridge.service inet-rtr:~
```
Then on INET-RTR:
```bash
sudo cp ~/99-router.conf /etc/sysctl.d/99-router.conf && sudo sysctl --system
sudo cp ~/nftables.conf /etc/nftables.conf && sudo nft -c -f /etc/nftables.conf && sudo systemctl enable --now nftables && sudo systemctl restart nftables
sudo cp ~/chrony-lab.conf /etc/chrony/conf.d/lab.conf && sudo systemctl restart chrony
# ZeroTier (shared/zerotier.md): install, join 88c5b1f3396b0b17, Meriem authorises + Allow Ethernet Bridging
sudo apt install -y bridge-utils
curl -s https://install.zerotier.com | sudo bash && sudo zerotier-cli join 88c5b1f3396b0b17
sudo cp ~/interfaces /etc/network/interfaces
sudo install -m 755 ~/zt-bridge.sh /usr/local/sbin/zt-bridge.sh
sudo cp ~/zt-bridge.service /etc/systemd/system/ && sudo systemctl daemon-reload && sudo systemctl enable zt-bridge.service
sudo reboot
```

## Verify (after the reboot)
```bash
ip -br a                         # br-wan1 203.0.113.1/24, br-wan2 198.51.100.1/24, ens35 192.0.2.1/24, ens36 192.168.87.x
sudo bridge link                 # ens33 + vxlan10 -> br-wan1 ; ens34 + vxlan20 -> br-wan2 ; forwarding
ip neigh show dev ztpp6nv6bo     # 10.139.151.2 lladdr 16:be:c9:2d:5c:63 PERMANENT
ping -c3 10.139.151.2            # ZT-BRIDGE over ZeroTier ; then ping -c3 203.0.113.10 (FG-HQ)
systemctl status zt-bridge --no-pager   # active (exited)
sudo zerotier-cli listnetworks   # 88c5b1f3396b0b17 tradewind-wan ... OK PRIVATE ztpp6nv6bo -
ip route                         # default via 192.168.87.2 dev ens36 (VMware NAT gateway)
sysctl net.ipv4.ip_forward       # = 1
sudo nft list ruleset            # table ip nat ... oifname "ens36" masquerade
ping -c3 1.1.1.1 && ping -c3 deb.debian.org
chronyc sources -v               # at least one '^*' source
ss -ulnp | grep ':123'           # chronyd listening on UDP 123
timedatectl                      # Time zone: Africa/Casablanca
```
Later, from a lab device (e.g. KALI 192.0.2.100): `ping 192.0.2.1`, `ping 1.1.1.1` (goes through the NAT), and on the router `sudo chronyc clients` lists the devices using it.
Then take the snapshot **"base-ok"**.

## Rollback
- Forwarding: `sudo rm /etc/sysctl.d/99-router.conf && sudo sysctl -w net.ipv4.ip_forward=0`
- NAT: `sudo nft flush ruleset && sudo systemctl disable nftables`
- NTP server: `sudo rm /etc/chrony/conf.d/lab.conf && sudo systemctl restart chrony`
- ZeroTier bridges: `sudo systemctl disable zt-bridge`, restore the previous `interfaces` (`git show b6d9668:machine2/inet-router/interfaces`), reboot
- Or revert to the snapshot "base-ok".

## Notes
- ZeroTier (task 7) is done: one network `tradewind-wan` (88c5b1f3396b0b17), WAN1 in `vxlan10`, WAN2 in `vxlan20` (D037 — the VLAN method of D029 is dropped by the free plan). Niama's side: `machine1/zerotier-bridge/README.md`.
- `tc netem` for tests T2/T3: applied on **`vxlan10`** (WAN1 between the machines is bridged, not routed) — scripts `tests/t2-wan1-cut.sh`, `tests/t3-netem.sh` (20 % loss, D042).
- The optional KALI egress rule in `nftables.conf` (`iifname "ens35" oifname "ens36" drop`) can be enabled once Kali's tools are installed.
