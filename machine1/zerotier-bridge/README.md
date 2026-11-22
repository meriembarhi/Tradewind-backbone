# ZT-BRIDGE — Niama's ZeroTier bridge (Machine 1)

**Goal:** extend Niama's **VMnet2 (WAN1)** and **VMnet3 (WAN2)** to Meriem's machine over the Internet, as if a cable
linked the two PCs. After this, FG-HQ (203.0.113.10) can reach Meriem's router INET-RTR (203.0.113.1) and FG-A1 (203.0.113.20).

**Status 2026-11-22: done for WAN1** — week-1 milestone reached (INET-RTR ↔ FG-HQ, FG-HQ → FG-A1 and 8.8.8.8).

**How it works:** one ZeroTier network (`tradewind-wan`, ID **88c5b1f3396b0b17**) carries both WAN links inside
**VXLAN** (D037): **vxlan10 = WAN1** (→ `br-wan1`), **vxlan20 = WAN2** (→ `br-wan2`), UDP 4789 between the ZeroTier IPs
**10.139.151.2** (ZT-BRIDGE) and **10.139.151.1** (INET-RTR). The free plan drops 802.1Q VLAN frames, so the first
VLAN 10/20 method (D029) never passed traffic. ZT-BRIDGE is a pure Layer-2 "switch extension": **no IP on WAN1/WAN2**.
Joint session with Meriem: **[`shared/zerotier-vxlan-runbook.md`](../../shared/zerotier-vxlan-runbook.md)**.

Time needed: ~45 min. Commands are pasted over SSH from Windows (copy/paste works there).

> If Niama uses other VMnet numbers for WAN1/WAN2 (VMware on Windows only has VMnet0–VMnet19), replace
> "VMnet2" / "VMnet3" below by **her** WAN1 / WAN2 VMnets. The subnets must be 203.0.113.0/24 and 198.51.100.0/24.

---

## 1. Check the VMware networks (Virtual Network Editor)
| VMnet | Subnet | Type | Host adapter | DHCP |
|---|---|---|---|---|
| VMnet2 (WAN1) | 203.0.113.0 / 255.255.255.0 | Host-only | **unticked** | **unticked** |
| VMnet3 (WAN2) | 198.51.100.0 / 255.255.255.0 | Host-only | **unticked** | **unticked** |
| VMnet8 (NAT) | any (192.168.159.0) | NAT | ticked | ticked |

## 2. Create the VM `ZT-BRIDGE`
*Fichier → Nouvelle machine virtuelle → Typique* → ISO `debian-13.7.0-amd64-netinst.iso` → Linux / Debian 13.x 64 bits
→ name `ZT-BRIDGE` → disk **8 Go** (single file) → *Personnaliser le matériel*:
- Memory **1024 Mo** (can go down to 512 Mo after install), 1 processor
- Network cards **in this order**:
  1. **Carte réseau** → Personnalisé → **VMnet2** (WAN1)
  2. **Carte réseau 2** → Personnalisé → **VMnet3** (WAN2)
  3. **Carte réseau 3** → **NAT** (Internet for ZeroTier + SSH from Windows)
- Remove *Carte son* and *Imprimante*.

## 3. Install Debian (follow `docs/debian-standard.md`)
- Boot menu: **Install** (text mode), quickly (before 20 s).
- Primary network interface: choose the **last** card (**ens35** = NAT; the only one with DHCP).
- Hostname `zt-bridge`, domain empty, root password **empty**, user **`labadmin`** + lab password.
- Partitioning: guided, whole disk, all in one partition. Mirror: France → deb.debian.org. Popcon: No.
- Software: ❌ desktop, ✅ **SSH server**, ✅ standard system utilities. GRUB: Yes → `/dev/sda`.

## 4. First login and SSH from Windows
In the VMware console, log in as `labadmin`, then:
```bash
ip -br addr
```
Note the address of **ens35** (192.168.159.x). From Windows PowerShell:
```powershell
ssh labadmin@192.168.159.x
```

Check the card mapping (the order must match step 2):
```bash
ip -br link
```
Compare the MACs with VMware (VM settings → each card → *Avancé…*). Expected:
**ens33 = VMnet2 (WAN1)**, **ens34 = VMnet3 (WAN2)**, **ens35 = NAT**.
If the names differ, use the real names in steps 7 and 8.

## 5. Common base (debian-standard)
```bash
sudo apt update && sudo apt install -y chrony tcpdump curl bridge-utils
sudo timedatectl set-timezone Africa/Casablanca
timedatectl
```
(NTP: this VM has no address on WAN1, so it keeps Debian's Internet time servers — nothing else to do.)

## 6. Install ZeroTier and join the network
```bash
curl -s https://install.zerotier.com | sudo bash
sudo zerotier-cli join 88c5b1f3396b0b17
sudo zerotier-cli info
```
`join` must answer `200 join OK`. `info` shows the **ZeroTier address** of ZT-BRIDGE (10 characters, e.g. `200 info a1b2c3d4e5 … ONLINE`).

➡ **Send this 10-character address to Meriem.** In the ZeroTier console she will, for this device:
- **Authorize** it and name it `ZT-BRIDGE`
- turn on **Do NOT Auto-Assign IPs** and **Allow Ethernet Bridging** (Advanced Settings)
- delete any address in **Managed IPs**

Then check (wait ~30 s after Meriem's changes):
```bash
sudo zerotier-cli listnetworks
```
Expected: `88c5b1f3396b0b17 tradewind-wan … OK PRIVATE zt<xxxxxxxx> -`
The last column must be **`-`** (no managed IP). The interface is **`ztpp6nv6bo`** (same name as on INET-RTR: it is derived from the network ID).

## 6b. Forbid ZeroTier from using the lab cards (IMPORTANT)
Without this, ZeroTier tries to reach the Internet **through its own bridges** (br-wan1/br-wan2), which creates a loop:
the link stays in RELAY with latency -1 and nothing passes.
```bash
sudo tee /var/lib/zerotier-one/local.conf > /dev/null <<'EOF'
{
  "settings": {
    "interfacePrefixBlacklist": ["br-wan", "ens33", "ens34", "zt"]
  }
}
EOF
sudo systemctl restart zerotier-one
```
(If ZT-BRIDGE is already set up: also run `sudo systemctl restart zt-bridge` after a 10 s pause, then `sudo bridge link`.)

## 7. Network configuration (bridges without IP)
```bash
sudo tee /etc/network/interfaces > /dev/null <<'EOF'
source /etc/network/interfaces.d/*
auto lo
iface lo inet loopback

# WAN1 - VMnet2 (port of br-wan1)
auto ens33
iface ens33 inet manual

# WAN2 - VMnet3 (port of br-wan2)
auto ens34
iface ens34 inet manual

# WAN1 bridge = ens33 + vxlan10 (added by zt-bridge.sh; no IP: pure Layer 2)
auto br-wan1
iface br-wan1 inet manual
    bridge_ports ens33
    bridge_stp off
    bridge_fd 0

# WAN2 bridge = ens34 + vxlan20 (added by zt-bridge.sh; no IP: pure Layer 2)
auto br-wan2
iface br-wan2 inet manual
    bridge_ports ens34
    bridge_stp off
    bridge_fd 0

# Internet (VMnet8 NAT) - ZeroTier + SSH from Windows
auto ens35
iface ens35 inet dhcp
EOF
cat /etc/network/interfaces
```

## 8. VXLAN script that plugs WAN1/WAN2 into the bridges at every boot
Paste **over SSH** (the VMware console drops `|`). The script is **`machine1/zerotier-bridge/zt-bridge.sh`** in the repo
(identical to step 3 of the runbook): ZeroTier IP 10.139.151.2/24 on `ztpp6nv6bo`, INET-RTR's MAC
`16:94:82:c9:46:13` pinned with `ip neigh replace` (ARP between the ZeroTier IPs does not cross), `vxlan10` → `br-wan1`,
`vxlan20` → `br-wan2`.
```bash
sudo cp /usr/local/sbin/zt-bridge.sh /usr/local/sbin/zt-bridge.sh.vlan-bak 2>/dev/null
# paste the "sudo tee /usr/local/sbin/zt-bridge.sh ... EOF" block of runbook step 3, then:
sudo chmod +x /usr/local/sbin/zt-bridge.sh

sudo tee /etc/systemd/system/zt-bridge.service > /dev/null <<'EOF'
[Unit]
Description=Bridge ZeroTier VXLAN to br-wan1 / br-wan2
After=zerotier-one.service networking.service
Wants=zerotier-one.service

[Service]
Type=oneshot
RemainAfterExit=yes
ExecStart=/usr/local/sbin/zt-bridge.sh

[Install]
WantedBy=multi-user.target
EOF
sudo systemctl daemon-reload
sudo systemctl enable zt-bridge.service
sudo systemctl restart zt-bridge
```
Take a VMware **snapshot** `before-reboot` now.

## 9. Reboot and check ZT-BRIDGE
```bash
sudo reboot
```
Reconnect (`ssh labadmin@192.168.159.x`), then:
```bash
ip -br addr
sudo bridge link
systemctl status zt-bridge --no-pager
```
Expected:
- `br-wan1` and `br-wan2` **UP**, **without** IPv4 address; `ens35` has its 192.168.159.x address
- `ip -br addr show ztpp6nv6bo` → **10.139.151.2/24**; `ip neigh show dev ztpp6nv6bo` → `10.139.151.1 lladdr 16:94:82:c9:46:13 PERMANENT`
- `ping -c 3 10.139.151.1` answers (INET-RTR over ZeroTier)
- `sudo bridge link`: `ens33` and `vxlan10` → **master br-wan1**; `ens34` and `vxlan20` → **master br-wan2**, all `forwarding`
- `zt-bridge.service`: `active (exited)`, `status=0/SUCCESS`

## 10. 👥 Test with Meriem (both machines on)
On **FG-HQ** (port1 on VMnet2 with 203.0.113.10/24, licence Valid):
```
execute ping 203.0.113.1      (Meriem's INET-RTR)
execute ping 203.0.113.20     (Meriem's FG-A1)
execute ping 8.8.8.8          (Internet through INET-RTR)
```
On Meriem's INET-RTR: `ping -c 3 203.0.113.10`.
WAN2 (198.51.100.10 ↔ 198.51.100.1) is tested the same way once port2 of FG-HQ is configured.

✅ **Passed 2026-11-22 for WAN1** (week-1 milestone). Still to do: WAN2 test, reboot test of ZT-BRIDGE, snapshot `vxlan-ok`
(and FG-HQ `wan1-ok`).

## Troubleshooting
| Symptom | Check |
|---|---|
| `listnetworks` shows `ACCESS_DENIED` | Meriem has not authorised ZT-BRIDGE yet |
| `listnetworks` shows an IP in the last column | Meriem: delete it in *Managed IPs*, keep *Do NOT Auto-Assign IPs* on (the script sets 10.139.151.2) |
| `ping 10.139.151.1` fails, `ip neigh` shows `FAILED`/`INCOMPLETE` | INET-RTR's MAC not pinned or wrong — compare with `ip link show ztpp6nv6bo` on INET-RTR, fix `PEER_MAC`, `sudo systemctl restart zt-bridge` |
| `ping 10.139.151.1` OK but FG-HQ pings nothing | `sudo bridge link` (vxlan10 in br-wan1?) · `sudo tcpdump -ni ztpp6nv6bo udp port 4789` · FG-HQ port1 really on **VMnet2**? |
| FG-HQ pings nothing at all | `get system status \| grep -i license` must be **Valid** (D026) |
| `zt-bridge.service` failed | script pasted in the VMware console (lost `\|` characters) — paste it over SSH |
| `zerotier-cli peers` shows INET-RTR as RELAY with latency -1 | step 6b missing (ZeroTier loop through the bridges) on one of the two sides |
