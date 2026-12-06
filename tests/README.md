# Tests

| Test | Scripts | Where | Needs |
|---|---|---|---|
| **T2** cut WAN1 → failover < 5 s | `t2-wan1-cut.sh` (INET-RTR) + `t2-measure.sh` (PC-A1) | Machine 2 | FG-HQ up, SD-WAN on FG-A1 (route 10.1.0.0/16 via ZN-VPN) |
| **T3** degrade WAN1 → SD-WAN picks the SLA-compliant link | `t3-netem.sh` (INET-RTR) | Machine 2 | idem |

Both INET-RTR scripts act on `vxlan10` (WAN1 between the two machines): WAN1 traffic between FG-A1 and FG-HQ is
**bridged** through INET-RTR (`br-wan1`), not routed, so the degradation is applied on the bridge port, not on `br-wan1`.
They always remove the netem qdisc at the end (trap on EXIT / Ctrl+C). Manual cleanup if needed:
`sudo tc qdisc del dev vxlan10 root` · check: `tc qdisc show dev vxlan10`.
Side effect: branch 2 (VPN-B2) also loses WAN1 towards FG-HQ → it should fail over to 198.51.100.10 (WAN2 of FG-HQ).

## T2 procedure (joint session)
1. Copy the scripts: `scp tests/t2-wan1-cut.sh tests/t3-netem.sh inet-rtr:~` and `scp tests/t2-measure.sh labadmin@10.2.10.101:~`, then `chmod +x` them.
2. PC-A1: `./t2-measure.sh 10.1.0.1 60`
3. Within ~10 s, INET-RTR: `sudo ./t2-wan1-cut.sh 30`
4. FG-A1 during the cut: `diagnose sys sdwan health-check` (HQ-WAN1 dead) and `diagnose sys sdwan service` (HQ-WAN2 selected).
5. Read "longest gap" at the end of t2-measure → T2 PASS if < 5 s. Screenshot + log in `tests/results/`.

## T3 procedure (joint session)
1. FG-A1: `diagnose sys sdwan health-check` (both links in SLA).
2. INET-RTR: `sudo ./t3-netem.sh 60`
3. FG-A1 after ~5 s: HQ-WAN1 out of SLA (latency > 150 ms or loss > 2 %), `diagnose sys sdwan service` → HQ-WAN2.
4. After the restore: traffic back on HQ-WAN1. Screenshots in `tests/results/`.

## Evidence (screenshots for the report)
Take them **during** the test; each one shows the device prompt, the command, its output and the time.
Store them in `tests/results/<test>/`, named `T2-03-fga1-sdwan-service-during.png`. Blur any password/PSK (D025).

| Test | Screenshots to take |
|---|---|
| T1 | per tunnel: `diagnose vpn ike gateway list` (phase 1 up), `diagnose vpn tunnel list` (phase 2 + counters), ping PC-A1 → HQ; strongSwan `swanctl --list-sas` for branch 2 |
| T2 | before: `diagnose sys sdwan health-check` (both alive) · during: cut script output + health-check (WAN1 dead) + `diagnose sys sdwan service` (WAN2) · after: t2-measure result (longest gap, PASS) |
| T3 | before: health-check in SLA · during: netem script output + health-check (WAN1 out of SLA) + service (WAN2) · after: back to WAN1 |

## Results
| Test | Date | Result | Evidence |
|---|---|---|---|
| T1 (branch 1) | 2026-11-30 | HQ-WAN1 / HQ-WAN2 up, 5/5 pings each | `shared/tunnel-sheets/hq-a1-wan1.md`, `hq-a1-wan2.md` |
