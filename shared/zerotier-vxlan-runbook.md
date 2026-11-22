# ZeroTier + VXLAN runbook — Meriem ↔ Niama (week-1 milestone)

> **Status 2026-11-22: DONE for WAN1** — INET-RTR pings FG-HQ 203.0.113.10; FG-HQ pings 203.0.113.20 (FG-A1) and 8.8.8.8 through INET-RTR.
> Still to do: WAN2 test, reboot test of both bridges, snapshots `vxlan-ok` (`docs/next-session.md`). Decision D037.

**Why:** the ZeroTier free plan has a fixed Layer-2 filter that only lets IPv4, IPv6 and ARP through.
802.1Q VLAN frames (our old VLAN 10 / VLAN 20 method, D029) are **dropped** — confirmed by tcpdump: FG-HQ's ARP for
203.0.113.1 never got an answer.
**Fix:** give each bridge a small ZeroTier IP and carry WAN1 / WAN2 inside **VXLAN** (UDP 4789).
VXLAN is plain IPv4 for ZeroTier, so the free plan lets it through.

```
FG-HQ ──── VMnet2 ── br-wan1 ─ vxlan10 ┐                         ┌ vxlan10 ─ br-wan1 ── VMnet2 ── INET-RTR 203.0.113.1
 (Niama)   VMnet3 ── br-wan2 ─ vxlan20 ┤  ZT-BRIDGE 10.139.151.2 │ vxlan20 ─ br-wan2 ── VMnet3 ── (198.51.100.1)
                                       └════ ZeroTier (IPv4) ════┘  INET-RTR 10.139.151.1   (Meriem)
```

| Item | INET-RTR (Meriem) | ZT-BRIDGE (Niama) |
|---|---|---|
| ZeroTier interface | `ztpp6nv6bo` | `ztpp6nv6bo` (same name: derived from the network ID) |
| ZeroTier IP (VXLAN endpoint) | `10.139.151.1/24` | `10.139.151.2/24` |
| ZeroTier MAC (pinned on the **other** side) | `16:94:82:c9:46:13` | `16:be:c9:2d:5c:63` |
| VXLAN 10 → | `br-wan1` (WAN1 203.0.113.0/24) | `br-wan1` |
| VXLAN 20 → | `br-wan2` (WAN2 198.51.100.0/24) | `br-wan2` |

**ARP between the ZeroTier IPs does not cross**, so each script pins the peer's MAC with `ip neigh replace` (permanent entry).
The scripts use **no `||`** (the VMware console drops `|`) — but **paste them over SSH**, not in the console.

Time: ~45 min, **both online at the same time** (call or chat open).
Nothing changes in the addressing plan: FortiGates, OPNsense and Kali see exactly the same WAN1 / WAN2.

---

## Step 0 — Start the VMs
**🟣 Meriem:** start **INET-RTR** (and FG-A1 if you want to test it too).
**🔵 Niama:** start **ZT-BRIDGE** and **FG-HQ**.

Both connect by SSH from PowerShell (copy-paste works):
- 🟣 `ssh inet-rtr`
- 🔵 `ssh labadmin@192.168.159.x` (ZT-BRIDGE's ens35 address)

---

## Step 1 — Check that ZeroTier itself is up (both)
**🟣 Meriem and 🔵 Niama:**
```bash
sudo zerotier-cli info
sudo zerotier-cli listnetworks
ip link show ztpp6nv6bo
```
Expected: `info` → `ONLINE`; `listnetworks` → `88c5b1f3396b0b17 tradewind-wan … OK PRIVATE ztpp6nv6bo`;
`ip link` shows the interface MAC (`link/ether …`) — it must match the table above.

**🟣 Meriem**, in ZeroTier Central (network `tradewind-wan` → Members): check that **INET-RTR** and **ZT-BRIDGE** are
**Authorized**, with **no Managed IP**. (Allow Ethernet Bridging can stay on; it doesn't hurt.)

---

## Step 2 — Bridge script on INET-RTR
**🟣 Meriem** (on INET-RTR, over SSH). Same content as `machine2/inet-router/zt-bridge.sh`:
```bash
sudo cp /usr/local/sbin/zt-bridge.sh /usr/local/sbin/zt-bridge.sh.vlan-bak
sudo tee /usr/local/sbin/zt-bridge.sh > /dev/null <<'EOF'
#!/bin/sh
# /usr/local/sbin/zt-bridge.sh — INET-RTR (Machine 2)
# WAN1/WAN2 over ZeroTier with VXLAN (D037): the free plan drops 802.1Q VLAN frames.
# vxlan10 (id 10) -> br-wan1 (WAN1), vxlan20 (id 20) -> br-wan2 (WAN2), UDP 4789.
# No "||" on purpose (the VMware console drops "|"); paste it over SSH anyway.
ZT=ztpp6nv6bo
LOCAL=10.139.151.1
REMOTE=10.139.151.2
# ZT-BRIDGE's ZeroTier MAC: ARP between the ZeroTier IPs does not cross, so it is pinned
PEER_MAC=16:be:c9:2d:5c:63

# wait up to 60 s for the ZeroTier interface
i=0
while [ "$i" -lt 30 ]; do
    if ip link show "$ZT" >/dev/null 2>&1; then break; fi
    i=$((i + 1))
    sleep 2
done

ip link set "$ZT" up
ip addr replace "$LOCAL/24" dev "$ZT"
ip neigh replace "$REMOTE" lladdr "$PEER_MAC" dev "$ZT"

# remove the old VLAN subinterfaces (VLAN method, D029)
ip link del "$ZT.10" 2>/dev/null
ip link del "$ZT.20" 2>/dev/null

# one VXLAN tunnel per WAN
if ! ip link show vxlan10 >/dev/null 2>&1; then
    ip link add vxlan10 type vxlan id 10 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
fi
if ! ip link show vxlan20 >/dev/null 2>&1; then
    ip link add vxlan20 type vxlan id 20 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
fi
ip link set vxlan10 master br-wan1 up
ip link set vxlan20 master br-wan2 up
ip link set br-wan1 up
ip link set br-wan2 up
EOF
sudo systemctl restart zt-bridge
ip -br addr show ztpp6nv6bo
ip neigh show dev ztpp6nv6bo
sudo bridge link
```
Expected: `ztpp6nv6bo … 10.139.151.1/24`; `10.139.151.2 lladdr 16:be:c9:2d:5c:63 PERMANENT`;
`bridge link` shows **ens33 + vxlan10 → br-wan1** and **ens34 + vxlan20 → br-wan2** (no more `ztpp6nv6bo.10` / `.20`).

---

## Step 3 — Bridge script on ZT-BRIDGE
**🔵 Niama** (on ZT-BRIDGE, over SSH). Same content as `machine1/zerotier-bridge/zt-bridge.sh`:
```bash
sudo cp /usr/local/sbin/zt-bridge.sh /usr/local/sbin/zt-bridge.sh.vlan-bak
sudo tee /usr/local/sbin/zt-bridge.sh > /dev/null <<'EOF'
#!/bin/sh
# /usr/local/sbin/zt-bridge.sh — ZT-BRIDGE (Machine 1)
# WAN1/WAN2 over ZeroTier with VXLAN (D037): the free plan drops 802.1Q VLAN frames.
# vxlan10 (id 10) -> br-wan1 (WAN1), vxlan20 (id 20) -> br-wan2 (WAN2), UDP 4789.
# No "||" on purpose (the VMware console drops "|"); paste it over SSH anyway.
ZT=ztpp6nv6bo
LOCAL=10.139.151.2
REMOTE=10.139.151.1
# INET-RTR's ZeroTier MAC: ARP between the ZeroTier IPs does not cross, so it is pinned
PEER_MAC=16:94:82:c9:46:13

# wait up to 60 s for the ZeroTier interface
i=0
while [ "$i" -lt 30 ]; do
    if ip link show "$ZT" >/dev/null 2>&1; then break; fi
    i=$((i + 1))
    sleep 2
done

ip link set "$ZT" up
ip addr replace "$LOCAL/24" dev "$ZT"
ip neigh replace "$REMOTE" lladdr "$PEER_MAC" dev "$ZT"

# remove the old VLAN subinterfaces (VLAN method, D029)
ip link del "$ZT.10" 2>/dev/null
ip link del "$ZT.20" 2>/dev/null

# one VXLAN tunnel per WAN
if ! ip link show vxlan10 >/dev/null 2>&1; then
    ip link add vxlan10 type vxlan id 10 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
fi
if ! ip link show vxlan20 >/dev/null 2>&1; then
    ip link add vxlan20 type vxlan id 20 local "$LOCAL" remote "$REMOTE" dstport 4789 dev "$ZT"
fi
ip link set vxlan10 master br-wan1 up
ip link set vxlan20 master br-wan2 up
ip link set br-wan1 up
ip link set br-wan2 up
EOF
sudo systemctl restart zt-bridge
ip -br addr show
ip neigh show dev ztpp6nv6bo
sudo bridge link
```
Expected: `ztpp6nv6bo` has **10.139.151.2/24**; `10.139.151.1 lladdr 16:94:82:c9:46:13 PERMANENT`;
**ens33 + vxlan10 → br-wan1**, **ens34 + vxlan20 → br-wan2**. `br-wan1` / `br-wan2` still have **no** IP (pure Layer 2).

---

## Step 4 — Test the ZeroTier layer (IP between the two bridges)
**🟣 Meriem:** `ping -c 4 10.139.151.2` — **🔵 Niama:** `ping -c 4 10.139.151.1`

✅ Both answer → go to step 5.
❌ No answer → **stop here**: check `ip neigh show dev ztpp6nv6bo` (peer MAC pinned and correct?), then both run
`sudo zerotier-cli peers` (the other side must appear, DIRECT or RELAY, latency not -1).

---

## Step 5 — Put FG-HQ on WAN1
**🔵 Niama**, in VMware: FG-HQ → *VM → Settings* → **Network Adapter 1** → *Custom* → **VMnet2** (WAN1). OK.

Then in the **VMware console** of FG-HQ (not SSH: port1 is about to change and you may lose that session).
FortiGate console = US keyboard layout (D022).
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
(Hardening, week 3: reduce port1 `allowaccess` to `ping` — admin goes through FW-HQ, D030.)
Check:
```
show system interface port1
get router info routing-table all
get system status | grep -i license
```
Expected: port1 = 203.0.113.10/24, a default route via 203.0.113.1, licence **Valid**.

---

## Step 6 — Week-1 milestone test 🎯 (✅ passed 2026-11-22 for WAN1)
**🔵 Niama** (FG-HQ):
```
execute ping 203.0.113.1
execute ping 203.0.113.20
execute ping 8.8.8.8
```
**🟣 Meriem** (INET-RTR): `ping -c 4 203.0.113.10`

✅ All answer → **WAN1 works between the two machines.** 🎉

If it fails, watch the tunnel while the other one pings:
- `sudo tcpdump -ni ztpp6nv6bo udp port 4789` (VXLAN packets arriving?)
- `sudo tcpdump -ni br-wan1 arp or icmp` (does FG-HQ's ARP reach the bridge?)

---

## Step 7 — Save
- **🟣 Meriem:** snapshot INET-RTR `vxlan-ok`.
- **🔵 Niama:** snapshots ZT-BRIDGE `vxlan-ok` and FG-HQ `wan1-ok`.
- Reboot test: reboot INET-RTR and ZT-BRIDGE, then repeat steps 4 and 6 (the service must rebuild everything alone).

WAN2 (198.51.100.10 ↔ 198.51.100.1) works the same way once FG-HQ port2 is configured on VMnet3 — vxlan20 is already in place.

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
| Step 4 fails, `ip neigh` shows `FAILED` / `INCOMPLETE` | Peer MAC not pinned or wrong: compare with `ip link show ztpp6nv6bo` on the other side, fix `PEER_MAC`, restart `zt-bridge` |
| Step 4 fails, neighbour OK | ZeroTier link itself: member not authorised, or peers stuck in RELAY with latency -1 (check `local.conf` blacklist on both sides, then `sudo systemctl restart zerotier-one` and `zt-bridge`) |
| `zt-bridge` service failed | Interface name / script pasted in the VMware console (lost `|` characters) — paste over SSH |
| Step 4 OK, step 6 fails, no packets in `tcpdump udp port 4789` | `vxlan10` not in `br-wan1` (`sudo bridge link`) or wrong `REMOTE` address |
| VXLAN packets seen but no ping | FG-HQ port1 not on VMnet2, wrong IP/mask, or licence **Invalid** (D026) |
| Small pings OK, web/SSH hangs | MTU: lower `vxlan10` MTU with `sudo ip link set vxlan10 mtu 1400` on both sides |
| MAC changed after a ZeroTier reinstall | The ZeroTier MAC depends on the node identity: update `PEER_MAC` on the other side |
