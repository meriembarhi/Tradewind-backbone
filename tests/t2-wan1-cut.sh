#!/usr/bin/env bash
# T2 — cut WAN1 towards HQ for N seconds (run on INET-RTR).
# Drops 100 % of the packets leaving vxlan10 (Machine 2 -> Machine 1 on WAN1), then always restores it.
# Usage: sudo ./t2-wan1-cut.sh [seconds]      (default 30)
# Pair with ./t2-measure.sh running on PC-A1. Expected: FG-A1 moves to HQ-WAN2, ping gap < 5 s.
set -u
IF="${IF:-vxlan10}"
DUR="${1:-30}"
restore() { tc qdisc del dev "$IF" root 2>/dev/null; echo "$(date +%T.%3N) WAN1 restored on $IF"; }
trap restore EXIT INT TERM
tc qdisc del dev "$IF" root 2>/dev/null
echo "$(date +%T.%3N) CUT WAN1: netem loss 100% on $IF for ${DUR}s"
tc qdisc add dev "$IF" root netem loss 100%
tc qdisc show dev "$IF"
sleep "$DUR"
