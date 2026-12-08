#!/usr/bin/env bash
# T3 — degrade WAN1 towards HQ without cutting it (run on INET-RTR), then always restore.
# Default: 20 % loss (+ small delay) -> above the SLA of D042 (loss <= 5 %); lab latency is too unstable to test on delay.
# Usage: sudo ./t3-netem.sh [seconds] [delay_ms] [jitter_ms] [loss_%]     (default 60 50 10 20)
# Expected: on FG-A1 `diagnose sys sdwan health-check` shows HQ-WAN1 out of SLA and
#           `diagnose sys sdwan service` selects HQ-WAN2; traffic returns to WAN1 after restore.
set -u
IF="${IF:-vxlan10}"
DUR="${1:-60}"; DELAY="${2:-50}"; JITTER="${3:-10}"; LOSS="${4:-20}"
restore() { tc qdisc del dev "$IF" root 2>/dev/null; echo "$(date +%T.%3N) WAN1 back to normal on $IF"; }
trap restore EXIT INT TERM
tc qdisc del dev "$IF" root 2>/dev/null
echo "$(date +%T.%3N) DEGRADE WAN1 on $IF: delay ${DELAY}ms ±${JITTER}ms, loss ${LOSS}% for ${DUR}s"
tc qdisc add dev "$IF" root netem delay "${DELAY}ms" "${JITTER}ms" loss "${LOSS}%"
tc qdisc show dev "$IF"
sleep "$DUR"
