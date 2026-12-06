#!/usr/bin/env bash
# T2 — measure the failover gap (run on PC-A1, in parallel with t2-wan1-cut.sh on INET-RTR).
# Pings an HQ address every 0.2 s with timestamps, then reports lost replies and the longest gap.
# Usage: ./t2-measure.sh [target] [seconds]      (default 10.1.0.1 60)
# Requires the route PC-A1 -> 10.1.0.0/16 through the tunnels (SD-WAN step on FG-A1).
set -u
TARGET="${1:-10.1.0.1}"
DUR="${2:-60}"
LOG="t2-$(date +%Y%m%d-%H%M%S).log"
echo "Pinging $TARGET every 0.2 s for ${DUR}s -> $LOG  (start the cut on INET-RTR now)"
ping -D -i 0.2 -w "$DUR" "$TARGET" | tee "$LOG"
echo "---- T2 result ----"
grep -o '^\[[0-9.]*\]' "$LOG" | tr -d '[]' | awk '
  NR==1 {prev=$1; first=$1; n=1; next}
  {gap=$1-prev; if (gap>max) {max=gap; at=prev}; prev=$1; n++}
  END {if (n<2) {print "not enough replies"; exit}
       printf "replies: %d\nlongest gap: %.2f s\nT2 %s (target < 5 s)\n", n, max, (max<5?"PASS":"FAIL")}'
