# PVE — Proxmox VE for branch 2 (Machine 2, Meriem)

Proxmox VE 9.2 running as a VMware VM (nested virtualization — `docs/setup-nested-virtualization.md`).
It hosts the branch 2 firewall (OPNsense, VM 100 — `machine2/opnsense/README.md`) and the LXC containers lxc-web, lxc-dns and pc-a2 (CT 101–103).
No secret in this folder: the root password stays in `C:\ISO\lab-passwords.txt` (D025).

## VMware VM `PVE`
| Setting | Value |
|---|---|
| CPU | **1 socket × 4 cores** (D036), *Virtualize Intel VT-x/EPT or AMD-V/RVI* ticked; performance counters and IOMMU **off** |
| RAM | **6 GB** (D036 — Proxmox only uses ~3.9 GB; was 10 GB in D032) |
| USB | controller **removed** (D036) |
| Disk | 40 GB |
| CD drive | Proxmox ISO **disconnected** after install |
| NIC 1 | VMnet1 (admin) → `nic0` |
| NIC 2 | VMnet2 (WAN1) → `nic1` |
| NIC 3 | NAT (VMnet8, Internet for apt) → `ens37` (name not pinned) |

Versions (2026-11-22): pve-manager **9.2.32**, kernel **7.0.14-30-pve**.

## Bridges
| Bridge | Port | Role | Address |
|---|---|---|---|
| `vmbr0` | `nic0` (VMnet1) | Admin 10.99.0.0/24 | **10.99.0.30/24** (Proxmox host) |
| `vmbr1` | `nic1` (VMnet2) | WAN1 for OPNsense | no IP |
| `vmbr2` | none (internal) | Branch 2 LAN 10.3.10.0/24 | no IP |
| `vmbr3` | none (internal) | Branch 2 servers 10.3.20.0/24 | no IP |
| — | `ens37` (NAT) | Internet for Proxmox updates | DHCP 192.168.87.130, default via 192.168.87.2 |

`vmbr0` has **no gateway** (the old `gateway 10.99.0.1` was removed: the Windows host is not a router). The default route comes from `ens37` DHCP.

## `/etc/network/interfaces` (expected content — no secret)
Backups on the VM: `/etc/network/interfaces.bak`, `/etc/network/interfaces.bak2`.
Compare with `cat /etc/network/interfaces` on PVE and replace this block with the real file if they differ.
```
auto lo
iface lo inet loopback

iface nic0 inet manual

iface nic1 inet manual

# Internet (VMware NAT) for apt
auto ens37
iface ens37 inet dhcp

# Admin (VMnet1)
auto vmbr0
iface vmbr0 inet static
    address 10.99.0.30/24
    bridge-ports nic0
    bridge-stp off
    bridge-fd 0

# WAN1 (VMnet2) for OPNsense - no IP
auto vmbr1
iface vmbr1 inet manual
    bridge-ports nic1
    bridge-stp off
    bridge-fd 0

# Branch 2 LAN 10.3.10.0/24 - internal, no IP
auto vmbr2
iface vmbr2 inet manual
    bridge-ports none
    bridge-stp off
    bridge-fd 0

# Branch 2 servers 10.3.20.0/24 - internal, no IP
auto vmbr3
iface vmbr3 inet manual
    bridge-ports none
    bridge-stp off
    bridge-fd 0

source /etc/network/interfaces.d/*
```
Apply: `ifreload -a`. Rollback: `cp /etc/network/interfaces.bak2 /etc/network/interfaces && ifreload -a`.

## Repositories (D033)
`pve-enterprise` and Ceph enterprise disabled (*Datacenter → PVE → Updates → Repositories → Disable*), **`pve-no-subscription`** added, then:
```bash
apt update && apt full-upgrade -y && reboot
```

## How to connect
- Web UI: **https://10.99.0.30:8006**, user `root`, realm **Linux PAM (`root@pam`)**.
- SSH from Windows: `ssh root@10.99.0.30`.
- Type passwords over SSH / web UI, not in the VMware console (US keymap — D035).

## VM 100 — OPNsense (final parameters)
Never use `--cpu host` in this nested lab (D031): it crashed the whole PVE VM.
```bash
# Upload the ISO first (web UI: local -> ISO Images -> Upload). Adjust the ISO file name if different.
qm create 100 --name OPNsense --ostype other \
  --cpu x86-64-v2-AES --sockets 1 --cores 1 --memory 3072 \
  --scsihw virtio-scsi-single --scsi0 local-lvm:16 \
  --ide2 local:iso/OPNsense-26.7-dvd-amd64.iso,media=cdrom \
  --boot 'order=ide2;scsi0' \
  --net0 virtio,bridge=vmbr1 --net1 virtio,bridge=vmbr2 \
  --net2 virtio,bridge=vmbr3 --net3 virtio,bridge=vmbr0
qm start 100
# After the install (UFS): 2 GB RAM, remove the ISO, boot from the disk
qm shutdown 100
qm set 100 --memory 2048 --ide2 none,media=cdrom --boot order=scsi0
qm start 100
```
Verify: `qm config 100` → `cpu: x86-64-v2-AES`, `cores: 2`, `memory: 3072` (raised from 1 core / 2 GB on 2026-12-06 for Suricata; snapshot `pre-suricata` taken before; PVE has 4 vCPU, 9.7 GB RAM), `boot: order=scsi0`, net0–net3 on vmbr1/vmbr2/vmbr3/vmbr0.

## Verify PVE
```bash
egrep -c '(vmx|svm)' /proc/cpuinfo   # > 0 (nested virtualization visible)
ip -br a                               # vmbr0 10.99.0.30/24, ens37 192.168.87.x
ip route                               # default via 192.168.87.2 dev ens37
brctl show                             # vmbr0 nic0, vmbr1 nic1, vmbr2/vmbr3 + tap100i* when VM 100 runs
pveversion                             # pve-manager/9.2.32
```

## LXC containers (task 13 — done 2026-11-22)
Debian 13 template.
| CT | Hostname | Bridge | Address | Role | Snapshot |
|---|---|---|---|---|---|
| 101 | `lxc-web` | vmbr3 | 10.3.20.10/24, gw 10.3.20.1 | nginx (Tradewind page), `nesting=1` | `nginx-ok` |
| 102 | `lxc-dns` | vmbr3 | 10.3.20.11/24, gw 10.3.20.1 | dnsmasq — `machine2/branch2/lxc-dns/tradewind.conf` | `dns-ok` |
| 103 | `pc-a2` | vmbr2 | DHCP from OPNsense (10.3.10.159) | branch 2 test user | `dhcp-ok` |

Test ✅ from PC-A2: `curl http://lxc-web.tradewind.lab`.

## VM 104 — VPN-B2 (plan B, D040, 2026-12-05)
| Item | Value |
|---|---|
| Create | `qm create 104 --name vpn-b2 --memory 1024 --cores 1 --cpu x86-64-v2-AES --ostype l26 --scsihw virtio-scsi-single --scsi0 local-lvm:4 --net0 virtio,bridge=vmbr4 --ide2 local:iso/debian-13.7.0-amd64-netinst.iso,media=cdrom` |
| After install | `qm set 104 --ide2 none --memory 512 --onboot 1` |
| OS | Debian 13 minimal (SSH server + standard utilities, 1.1 GB used), user `labadmin`, root disabled |
| Network | `ens18` 10.3.0.2/29, gw 10.3.0.1 (OPNsense TRANSIT), DNS 8.8.8.8 |
| IPsec | `strongswan-swanctl` + `charon-systemd`; kernel accepts ESP `cbc(des)` + `hmac(sha256)` (tested); `net.ipv4.ip_forward = 1` in `/etc/sysctl.d/99-vpn-b2.conf` |
| Admin | `ssh labadmin@10.3.0.2` from Windows (route `10.3.0.0/29 via 10.99.0.31` + OPNsense ADMIN rule) |
| Snapshot | `base-ok` |

## Bridges
`vmbr0` admin (nic0, 10.99.0.30) · `vmbr1` WAN1 (nic1) · `vmbr2` branch 2 LAN · `vmbr3` branch 2 servers ·
**`vmbr4` transit OPNsense ↔ VPN-B2 (no port, no IP, 2026-12-05)** — backup `/etc/network/interfaces.bak-vmbr4`.

## Storage
Thin pool `pve/data` 10.4 GB, ~40 % used (2026-11-22), 49.65 % on 2026-12-05 before VPN-B2 — keep under 75 %; ~4.8 GB free in the VG kept in reserve. Check: `lvs`, `vgs`.

## Snapshots
- VMware snapshot of PVE: **"opnsense-installed"**.
- Proxmox snapshots: VM 100 `base-ok`, `branch2-ok`, `pre-transit`; VM 104 `base-ok`; CT 101 `nginx-ok`; CT 102 `dns-ok`; CT 103 `dhcp-ok`.

## 2026-12-08 — storage: thin pool cleaned and enlarged
After a freeze of the PVE VM (07/12 evening, hard power-off from Windows) all guests restarted fine. The thin pool `pve/data`
(10.43 GB, overcommitted: guests see 31 GB) was at **75.9 %** — a full thin pool freezes or corrupts the guests.
- Snapshots pruned (kept one per guest): OPNsense `pre-rules`, VPN-B2 `b6-ok`, LXC-DNS `dns-ok2`, LXC-WEB `nginx-ok`, PC-A2 `dhcp-ok`
  (deleted 100: pre-transit, pre-suricata, pre-ipsec-off, branch2-ok, base-ok · 104: base-ok, pre-b6 · 102: dns-ok) → 71.3 %.
- Pool enlarged with the free VG space: `lvextend -L +4G pve/data` → **14.43 GB, 51.6 %** (VG free ≈ 0.9 GB left).
- Rule: check `lvs | grep "data "` before any snapshot, stay under 80 %; prune old snapshots at the end of each week.

