# Next session — Meriem (Machine 2)

Updated 2026-11-22. Do the steps in this order. Snapshot before each risky change.

## 1. OPNsense: GUI access, interface names, time (finish task 12)
- Console option 8 → `pfctl -d`; open **https://10.99.0.31** from Windows.
- *Firewall → Rules → OPT2*: pass TCP from OPT2 net to This Firewall port 443 (`ADMIN-to-OPNsense-https`); re-enable the filter and check the GUI still opens.
- Rename OPT1 → **SERVERS**, OPT2 → **ADMIN**.
- Timezone **Africa/Casablanca**, NTP server **203.0.113.1**.
- Snapshot (see the list below). Details: `machine2/opnsense/README.md`.

## 2. 👥 With Niama: ZeroTier filter check + VXLAN over ZeroTier (task 7)
- **Confirm the filter:** on INET-RTR `sudo tcpdump -eni ztpp6nv6bo vlan` while ZT-BRIDGE pings through VLAN 10. If no 802.1Q frames arrive on the other side, the free plan's *Layer 2 Protocol Filter* drops them.
- **Fix: VXLAN over ZeroTier** (ordinary UDP between the two ZeroTier members, so the filter does not apply):
  - In ZeroTier Central give managed IPs: **INET-RTR 10.139.151.1**, **ZT-BRIDGE 10.139.151.2** (on the ZeroTier interface only; lab addresses unchanged).
  - INET-RTR (ZT-BRIDGE is the mirror, with `local`/`remote` swapped):
    ```bash
    ip link add vxlan10 type vxlan id 10 local 10.139.151.1 remote 10.139.151.2 dstport 4789 dev ztpp6nv6bo
    ip link add vxlan20 type vxlan id 20 local 10.139.151.1 remote 10.139.151.2 dstport 4789 dev ztpp6nv6bo
    ip link set vxlan10 master br-wan1 up
    ip link set vxlan20 master br-wan2 up
    ```
    and remove the `ztpp6nv6bo.10` / `.20` VLAN ports from the bridges (update `zt-bridge.sh`).
- **Test:** INET-RTR `ping 203.0.113.10` ↔ FG-HQ `execute ping 203.0.113.1`; then WAN2 (198.51.100.1 ↔ 198.51.100.10).
- Record the change as a decision (refines D029) and save the new files in `machine2/inet-router/` and `machine1/zerotier-bridge/`.

## 3. LXC containers (task 13)
- Download a Debian template in Proxmox (*local → CT Templates → Templates*).
- `LXC-WEB` 10.3.20.10/24, gw 10.3.20.1, on vmbr3, nginx.
- `LXC-DNS` 10.3.20.11/24, gw 10.3.20.1, on vmbr3 (bind9 or unbound; Wazuh agent later).
- `PC-A2` on vmbr2, DHCP from OPNsense (10.3.10.1xx).
- 1 vCPU, 256–512 MB, 2–4 GB each.

## 4. Kali VM (task 14)
- Move the existing Kali VM to C: ("I moved it"), one adapter on **VMnet4** only.
- Static **192.0.2.100/24**, gateway **192.0.2.1**.
- Check `nmap`, `hydra`, `sqlmap`; snapshot "kali-lab-ok".

## Snapshots to take
| VM | Where | Snapshot name | When |
|---|---|---|---|
| PVE | VMware | **opnsense-installed** | now (before step 1) |
| OPNsense VM 100 | Proxmox (`qm snapshot 100 base-ok`) | **base-ok** | after step 1 |
