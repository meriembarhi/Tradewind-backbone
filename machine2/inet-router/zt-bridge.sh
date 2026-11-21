#!/bin/sh
# /usr/local/sbin/zt-bridge.sh — INET-RTR (chmod +x)
# Status: APPLIED and TESTED (2026-11-21, W1 day 3 — ZeroTier tradewind-wan, decision D029). Copied from INET-RTR.
# ztpp6nv6bo = Linux name of the ZeroTier interface for network 88c5b1f3396b0b17
# Attach ZeroTier VLAN 10 -> br-wan1 (WAN1) and VLAN 20 -> br-wan2 (WAN2)
ZT=ztpp6nv6bo
for i in $(seq 1 30); do ip link show "$ZT" >/dev/null 2>&1 && break; sleep 2; done
ip link set "$ZT" up
ip link show "$ZT.10" >/dev/null 2>&1 || ip link add link "$ZT" name "$ZT.10" type vlan id 10
ip link show "$ZT.20" >/dev/null 2>&1 || ip link add link "$ZT" name "$ZT.20" type vlan id 20
ip link set "$ZT.10" master br-wan1 up
ip link set "$ZT.20" master br-wan2 up
