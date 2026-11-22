# PVE — Proxmox VE for branch 2 (Machine 2, Meriem)

Proxmox VE 9.2 running as a VMware VM (nested virtualization — `docs/setup-nested-virtualization.md`).
It hosts the branch 2 firewall (OPNsense, VM 100 — `machine2/opnsense/README.md`) and, from task 13, the LXC containers.
No secret in this folder: the root password stays in `C:\ISO\lab-passwords.txt` (D025).

## VMware VM `PVE`
| Setting | Value |
|---|---|
| CPU | **4 vCPU**, *Virtualize Intel VT-x/EPT or AMD-V/RVI* ticked |
| RAM | **10 GB** (D032 — 6 GB / 2 vCPU was not enough for the OPNsense install) |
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
Verify: `qm config 100` → `cpu: x86-64-v2-AES`, `cores: 1`, `memory: 2048`, `boot: order=scsi0`, net0–net3 on vmbr1/vmbr2/vmbr3/vmbr0.

## Verify PVE
```bash
egrep -c '(vmx|svm)' /proc/cpuinfo   # > 0 (nested virtualization visible)
ip -br a                               # vmbr0 10.99.0.30/24, ens37 192.168.87.x
ip route                               # default via 192.168.87.2 dev ens37
brctl show                             # vmbr0 nic0, vmbr1 nic1, vmbr2/vmbr3 + tap100i* when VM 100 runs
pveversion                             # pve-manager/9.2.32
```

## Snapshots
- VMware snapshot of PVE: **"opnsense-installed"**.
- Proxmox snapshot of VM 100: **"base-ok"** (`qm snapshot 100 base-ok`) once the GUI, interface names and NTP are set.

## Next — LXC containers (task 13)
Debian template, `LXC-WEB` 10.3.20.10/24 gw 10.3.20.1 (nginx) and `LXC-DNS` 10.3.20.11/24 gw 10.3.20.1 on **vmbr3**; `PC-A2` on **vmbr2** (DHCP from OPNsense). 1 vCPU, 256–512 MB, 2–4 GB each.
