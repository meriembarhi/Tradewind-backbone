# OPNsense — branch 2 firewall (Machine 2, Meriem)

OPNsense **26.7**, installed on **UFS**, as Proxmox **VM 100** inside PVE (`machine2/proxmox-lxc/README.md`).
Role: branch 2 firewall (LAN + SERVERS), IPsec peer of FG-HQ in week 2 (`shared/tunnel-sheets/`).
No secret in this folder: the root password stays in `C:\ISO\lab-passwords.txt` (D025). Set passwords over SSH / web UI, not in the console (US keymap — D035).

## VM 100
| Setting | Value |
|---|---|
| CPU | 1 vCPU, type **`x86-64-v2-AES`** (never `host` — D031) |
| RAM | 2 GB (3 GB only during the install) |
| Disk | 16 GB on `local-lvm`, boot from `scsi0` |
| ISO | removed after install |

## Interfaces (D034)
| OPNsense | vNIC | Proxmox bridge | VMware / network | Address |
|---|---|---|---|---|
| WAN | vtnet0 (net0) | vmbr1 | VMnet2 (WAN1) | **203.0.113.30/24**, gateway 203.0.113.1, DNS 8.8.8.8 |
| LAN | vtnet1 (net1) | vmbr2 | internal | **10.3.10.1/24**, DHCP 10.3.10.100–200 |
| OPT1 → SERVERS | vtnet2 (net2) | vmbr3 | internal | **10.3.20.1/24** |
| OPT2 → ADMIN | vtnet3 (net3) | vmbr0 | VMnet1 (admin) | **10.99.0.31/24** |

WAN2 (198.51.100.30) is not connected (open decision in `docs/decisions.md`).

## Test results (2026-11-22)
| Test | Result |
|---|---|
| Console menu 7 → `ping 203.0.113.1` (INET-RTR) | ✅ |
| `ping 8.8.8.8` (Internet through INET-RTR) | ✅ |
| Web GUI `https://10.99.0.31` | ☐ not yet (blocked by the default rules on OPT2) |

## Next steps (task 12 remainder)
1. **Open the GUI from the admin network.** On the console, option **8 (Shell)**: `pfctl -d` (disables the packet filter temporarily).
   From Windows (VMnet1 host adapter 10.99.0.1) open **https://10.99.0.31**.
2. *Firewall → Rules → OPT2*: add **Pass, TCP, source OPT2 net, destination This Firewall, port 443 (HTTPS)**, description `ADMIN-to-OPNsense-https`. Apply.
   Then re-enable the filter (*Firewall* reload, or `pfctl -e` in the shell) and check the GUI still opens.
3. *Interfaces → [OPT1]*: description **SERVERS**; *Interfaces → [OPT2]*: description **ADMIN**.
4. *System → Settings → General*: timezone **Africa/Casablanca**. *Services → Network Time → General*: server **203.0.113.1** only (D013).
5. Proxmox snapshot **`base-ok`** of VM 100: `qm snapshot 100 base-ok`.

## Verify
- Console shell: `ifconfig vtnet0 vtnet1 vtnet2 vtnet3` → the 4 addresses above; `netstat -rn | grep default` → 203.0.113.1.
- `pfctl -s rules | grep 443` → the ADMIN pass rule (after step 2).
- *Services → Network Time → Status*: 203.0.113.1 selected.
- From INET-RTR: `ping -c3 203.0.113.30`.

## Rollback
- Proxmox: `qm rollback 100 base-ok` (once the snapshot exists).
- Locked out of the GUI: console option 8 → `pfctl -d`, fix the rule, then `pfctl -e`.
