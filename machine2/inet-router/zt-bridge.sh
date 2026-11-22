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
