# INET-RTR — simulated Internet router (Machine 2, Meriem)

Debian 13 (trixie), no desktop. 1 vCPU, 1 GB RAM, 10 GB disk. SSH server; admin user `meriem` with sudo; root login disabled.
Timezone `Africa/Casablanca`. Packages: `nftables`, `chrony`, `tcpdump` (`iproute2` provides `tc netem`).
No secret in this folder: passwords are kept locally, never in Git (decision D016).

## Interface mapping (VMware adapter order → Linux name)

| VMware adapter | Linux | VMnet | Role | Address |
|---|---|---|---|---|
| 1 | `ens33` | VMnet2 | WAN1 "fibre" | 203.0.113.1/24 |
| 2 | `ens34` | VMnet3 | WAN2 "4G" | 198.51.100.1/24 |
| 3 | `ens35` | VMnet4 | Attacker network (KALI 192.0.2.100) | 192.0.2.1/24 |
| 4 | `ens36` | VMnet8 (NAT) | Real Internet + SSH admin from the Windows host | DHCP (192.168.87.129 today) |

The plan (CLAUDE.md, decisions D002/D007/D010, scenario) first called these `eth0`–`eth3`: `eth0` = `ens33`, `eth1` = `ens34`, `eth2` = `ens35`, `eth3` = `ens36` (decision D017).

## Admin access (SSH key)
- Windows host → INET-RTR with an **ed25519 SSH key** (`ssh-keygen -t ed25519` on Windows; public key in `~/.ssh/authorized_keys` of `meriem` on INET-RTR). The private key stays in `C:\Users\<you>\.ssh\` — **never in the repo** (`.gitignore` excludes `*.key`/`*.pem`; D025).
- Shortcuts in `C:\Users\<you>\.ssh\config` (no secret in it):
  ```
  Host inet-rtr
      HostName 192.168.87.129
      User meriem
      IdentityFile ~/.ssh/id_ed25519

  Host fg-a1
      HostName 203.0.113.20
      User admin
      ProxyJump inet-rtr
  ```
- Use: `ssh inet-rtr` (router) and `ssh fg-a1` (FG-A1 through the router; FG-A1 trusts only 203.0.113.1 — D021).
- `192.168.87.129` is a VMware NAT DHCP lease: if it changes, check `ip -br a` on the console and update `HostName`.

## Files

All files below are **applied and tested** on INET-RTR (2026-11-21, after a reboot; snapshot **"base-ok"**).

| File | Goes to | Purpose | Status |
|---|---|---|---|
| [`interfaces`](interfaces) | `/etc/network/interfaces` | Static IPs on ens33/ens34/ens35, DHCP on ens36 | ✅ Applied + tested |
| [`99-router.conf`](99-router.conf) | `/etc/sysctl.d/99-router.conf` | `net.ipv4.ip_forward=1` (the VM routes between networks) | ✅ Applied + tested |
| [`nftables.conf`](nftables.conf) | `/etc/nftables.conf` | NAT: masquerade out of `ens36` so lab addresses reach the real Internet | ✅ Applied + tested |
| [`chrony-lab.conf`](chrony-lab.conf) | `/etc/chrony/conf.d/lab.conf` | NTP server for the lab (203.0.113.0/24, 198.51.100.0/24, 192.0.2.0/24) — decision D013 | ✅ Applied + tested (stratum 3, synchronised) |

Test results (2026-11-21): the 4 addresses up after reboot, `ip_forward = 1`, masquerade rule loaded, Internet + DNS OK, chrony synchronised and serving the lab (FG-A1 synchronised to it, offset ~9 ms).

## Rebuild from these files (only if the VM is lost — take a snapshot first)

Copy the files to the VM (from the repo folder on Windows):
```powershell
scp machine2/inet-router/99-router.conf machine2/inet-router/nftables.conf machine2/inet-router/chrony-lab.conf inet-rtr:~
```
Then on INET-RTR:
```bash
sudo cp ~/99-router.conf /etc/sysctl.d/99-router.conf && sudo sysctl --system
sudo cp ~/nftables.conf /etc/nftables.conf && sudo nft -c -f /etc/nftables.conf && sudo systemctl enable --now nftables && sudo systemctl restart nftables
sudo cp ~/chrony-lab.conf /etc/chrony/conf.d/lab.conf && sudo systemctl restart chrony
sudo reboot
```

## Verify (after the reboot)
```bash
ip -br a                         # ens33 203.0.113.1/24, ens34 198.51.100.1/24, ens35 192.0.2.1/24, ens36 192.168.87.x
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
- Or revert to the snapshot "base-ok".

## Note for later — day 3 (ZeroTier, task 7)
The ZeroTier L2 bridges will take over the WAN addresses:
- `br-wan1` = `ens33` + ZeroTier WAN1 interface → **203.0.113.1/24** moves from `ens33` to `br-wan1`
- `br-wan2` = `ens34` + ZeroTier WAN2 interface → **198.51.100.1/24** moves from `ens34` to `br-wan2`

`ens33`/`ens34` then become bridge ports without an IP (`iface ens33 inet manual`). `ens35` and `ens36` do not change.
`tc netem` for tests T2/T3 is then applied on the WAN1 path (`ens33` or `br-wan1`, to be decided when the bridge is built).
The optional KALI egress rule in `nftables.conf` (`iifname "ens35" oifname "ens36" drop`) can be enabled once Kali's tools are installed.
