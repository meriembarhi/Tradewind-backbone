# ZeroTier + VXLAN runbook — Meriem ↔ Niama (week-1 milestone)

**Why:** the ZeroTier free plan has a fixed Layer-2 filter that only lets IPv4, IPv6 and ARP through.
802.1Q VLAN frames (our old VLAN 10 / VLAN 20 method) are **dropped**, so nothing crossed.
**Fix:** give each bridge a small ZeroTier IP and carry WAN1 / WAN2 inside **VXLAN** (UDP 4789).
VXLAN is plain IPv4 for ZeroTier, so the free plan lets it through.

```
FG-HQ-01 ── VMnet2 ── br-wan1 ─ vxlan10 ┐                         ┌ vxlan10 ─ br-wan1 ── VMnet2 ── INET-RTR 203.0.113.1
 (Niama)    VMnet3 ── br-wan2 ─ vxlan20 ┤  ZT-BRIDGE 10.139.151.2 │ vxlan20 ─ br-wan2 ── VMnet3 ── (198.51.100.1)
                                        └════ ZeroTier (IPv4) ════┘  INET-RTR 10.139.151.1   (Meriem)
```

| Item | INET-RTR (Meriem) | ZT-BRIDGE (Niama) |
|---|---|---|
| ZeroTier interface | `ztpp6nv6bo` | her own `zt…` name (`sudo zerotier-cli listnetworks`) |
| ZeroTier IP (VXLAN endpoint) | `10.139.151.1/24` | `10.139.151.2/24` |
| VXLAN 10 → | `br-wan1` (WAN1 203.0.113.0/24) | `br-wan1` |
| VXLAN 20 → | `br-wan2` (WAN2 198.51.100.0/24) | `br-wan2` |

Time: ~45 min, **both online at the same time** (call or chat open).
Nothing changes in the addressing plan: FortiGates, OPNsense and Kali see exactly the same WAN1 / WAN2.

---

## Step 0 — Start the VMs
**🟣 Meriem:** start **INET-RTR** (and FG-A1 if you want to test it too).
**🔵 Niama:** start **ZT-BRIDGE** and **FG-HQ-01**.

Both connect by SSH from PowerShell (copy-paste works):
- 🟣 `ssh inet-rtr`
- 🔵 `ssh labadmin@192.168.159.x` (ZT-BRIDGE's ens35 address)

---

## Step 1 — Check that ZeroTier itself is up (both)
**🟣 Meriem and 🔵 Niama:**
```bash
sudo zerotier-cli info
sudo zerotier-cli listnetworks
```
Expected: `info` → `ONLINE`; `listnetworks` → `88c5b1f3396b0b17 tradewind-wan … OK PRIVATE zt…`.

**🔵 Niama:** tell Meriem your **interface name** (`zt…`, 2nd-to-last column).

**🟣 Meriem**, in ZeroTier Central (network `tradewind-wan` → Members): check that **INET-RTR** and **ZT-BRIDGE** are
**Authorized**, with **no Managed IP**. (Allow Ethernet Bridging can stay on; it doesn't hurt.)

---

## Step 2 — Replace the bridge script on INET-RTR
**🟣 Meriem** (on INET-RTR):
```bash
sudo cp /usr/local/sbin/zt-bridge.sh /usr/local/sbin/zt-bridge.sh.vlan-bak
sudo tee /usr/local/sbin/zt-bridge.sh > /dev/null <<'EOF'
#!/bin/sh
# WAN1/WAN2 over ZeroTier with VXLAN (free plan drops 802.1Q VLAN frames)
ZT=ztpp6nv6bo
LOCAL=10.139.151.1
REMOTE=10.139.151.2
for i in $(seq 1 30); do ip link show "$ZT" >/dev/null 2>&1 && break; sleep 2; done
ip link set "$ZT" up
ip addr replace "$LOCAL/24" dev "$ZT"
# remove the old VLAN subinterfaces (VLAN method)
ip link del "$ZT.10" 2>/dev/null
ip link del "$ZT.20" 2>/dev/null
# one VXLAN tunnel per WAN
ip link show vxlan10 >/dev/null 2>&1 || ip link add vxlan10 type vxlan id 10 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
ip link show vxlan20 >/dev/null 2>&1 || ip link add vxlan20 type vxlan id 20 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
ip link set vxlan10 master br-wan1 up
ip link set vxlan20 master br-wan2 up
EOF
sudo systemctl restart zt-bridge
ip -br addr show ztpp6nv6bo
sudo bridge link
```
Expected: `ztpp6nv6bo … 10.139.151.1/24`; `bridge link` shows **ens33 + vxlan10 → br-wan1** and **ens34 + vxlan20 → br-wan2**
(no more `ztpp6nv6bo.10` / `.20`).

---

## Step 3 — Replace the bridge script on ZT-BRIDGE
**🔵 Niama** (on ZT-BRIDGE). ⚠️ Replace `ztXXXXXXXX` with **your** interface name from step 1:
```bash
sudo cp /usr/local/sbin/zt-bridge.sh /usr/local/sbin/zt-bridge.sh.vlan-bak
sudo tee /usr/local/sbin/zt-bridge.sh > /dev/null <<'EOF'
#!/bin/sh
# WAN1/WAN2 over ZeroTier with VXLAN (free plan drops 802.1Q VLAN frames)
ZT=ztXXXXXXXX
LOCAL=10.139.151.2
REMOTE=10.139.151.1
for i in $(seq 1 30); do ip link show "$ZT" >/dev/null 2>&1 && break; sleep 2; done
ip link set "$ZT" up
ip addr replace "$LOCAL/24" dev "$ZT"
ip link del "$ZT.10" 2>/dev/null
ip link del "$ZT.20" 2>/dev/null
ip link show vxlan10 >/dev/null 2>&1 || ip link add vxlan10 type vxlan id 10 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
ip link show vxlan20 >/dev/null 2>&1 || ip link add vxlan20 type vxlan id 20 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
ip link set vxlan10 master br-wan1 up
ip link set vxlan20 master br-wan2 up
ip link set br-wan1 up
ip link set br-wan2 up
EOF
sudo systemctl restart zt-bridge
ip -br addr show
sudo bridge link
```
Expected: your `zt…` has **10.139.151.2/24**; **ens33 + vxlan10 → br-wan1**, **ens34 + vxlan20 → br-wan2**.
`br-wan1` / `br-wan2` still have **no** IP (that's normal: pure Layer 2).

---

## Step 4 — Test the ZeroTier layer (IP between the two bridges)
**🟣 Meriem:**
```bash
ping -c 4 10.139.151.2
```
**🔵 Niama:**
```bash
ping -c 4 10.139.151.1
```
✅ Both answer → go to step 5.
❌ No answer → **stop here**, both run `sudo zerotier-cli peers` and compare (the other side must appear, DIRECT or RELAY,
latency not -1). Send screenshots of `peers` and `listnetworks`.

---

## Step 5 — Put FG-HQ-01 on WAN1
**🔵 Niama**, in VMware: FG-HQ-01 → *VM → Settings* → **Network Adapter 1** → *Custom* → **VMnet2** (WAN1). OK.

Then in the **VMware console** of FG-HQ-01 (not SSH: port1 is about to change and you may lose that session).
FortiGate console = US keyboard layout.
```
config system interface
    edit port1
        set mode static
        set ip 203.0.113.10 255.255.255.0
        set allowaccess ping https ssh
    next
end
config router static
    edit 1
        set gateway 203.0.113.1
        set device port1
    next
end
config system dns
    set primary 8.8.8.8
end
```
Check:
```
show system interface port1
get router info routing-table all
get system status | grep -i license
```
Expected: port1 = 203.0.113.10/24, a default route via 203.0.113.1, licence **Valid**.

---

## Step 6 — Week-1 milestone test 🎯
**🔵 Niama** (FG-HQ-01):
```
execute ping 203.0.113.1
execute ping 203.0.113.20
execute ping 8.8.8.8
```
**🟣 Meriem** (INET-RTR):
```bash
ping -c 4 203.0.113.10
```
✅ All answer → **WAN1 works between the two machines.** 🎉

If it fails, watch the tunnel while the other one pings:
- **🟣 Meriem:** `sudo tcpdump -ni ztpp6nv6bo udp port 4789` (VXLAN packets arriving?)
- **🟣 Meriem:** `sudo tcpdump -ni br-wan1 arp or icmp` (does FG-HQ-01's ARP reach the bridge?)
- **🔵 Niama:** same commands with her `zt…` name.

---

## Step 7 — Save
- **🟣 Meriem:** snapshot INET-RTR `vxlan-ok`.
- **🔵 Niama:** snapshots ZT-BRIDGE `vxlan-ok` and FG-HQ-01 `wan1-ok`.
- Each one updates the repo through Claude Code (`docs/progress.md`, `shared/zerotier.md`, `machine1/zerotier-bridge/README.md`).

WAN2 (198.51.100.10 ↔ 198.51.100.1) works the same way later, once FG-HQ-01 port2 is configured on VMnet3 — vxlan20 is already in place.

---

## Rollback (back to the old VLAN script)
On the side that has a problem:
```bash
sudo ip link del vxlan10; sudo ip link del vxlan20
sudo cp /usr/local/sbin/zt-bridge.sh.vlan-bak /usr/local/sbin/zt-bridge.sh
sudo systemctl restart zt-bridge
```

## Troubleshooting
| Symptom | Likely cause / check |
|---|---|
| Step 4 fails | ZeroTier link itself: member not authorised, or peers stuck in RELAY with latency -1 (check `local.conf` blacklist on both sides, then `sudo systemctl restart zerotier-one` and `zt-bridge`) |
| `zt-bridge` service failed | Wrong `ZT=` name in the script |
| Step 4 OK, step 6 fails, no packets in `tcpdump udp port 4789` | `vxlan10` not in `br-wan1` (`sudo bridge link`) or wrong `REMOTE` address |
| VXLAN packets seen but no ping | FG-HQ-01 port1 not on VMnet2, wrong IP/mask, or licence **Invalid** |
| Small pings OK, web/SSH hangs | MTU: lower `vxlan10` MTU with `sudo ip link set vxlan10 mtu 1400` on both sides |
