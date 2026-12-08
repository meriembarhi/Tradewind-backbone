# Week 2 — Member 1 (Niama) — Machine 1: HQ hub (IPsec, SD-WAN, routing, HA)

**Dates:** Mon 30/11 → Sun 06/12/2026 (catch-up continues in week 3 — see status).
**Goal of the week:** FG-HQ is the IPsec hub for both branches on WAN1 + WAN2, routes between allowed networks, runs
SD-WAN/SLA on the HQ side, and the HQ internal firewall pair FW-HQ-01/02 fails over with CARP (T4).
**Week 2 milestone (specification §11):** T1 (all tunnels up) · T2/T3 (with Meriem) · **T4** (stop FW-HQ-01 → ≤ 5 lost packets).
Design reminders: **D030** two-tier HQ (FG-HQ edge 3 ports + FW-HQ OPNsense CARP) · **D037** VXLAN over ZeroTier ·
**D039/D040** branch 2 tunnels end on **VPN-B2** (strongSwan) behind OPNsense 203.0.113.30, NAT-T on ·
FortiGate EVAL licence = 3 interfaces / 3 policies / 3 routes, DES only, no FortiGuard (tunnel interfaces not counted).
Overview: `docs/plan/plan-4-weeks.md`.

Format: **What → How → Why → Done when → 📸 Evidence**. ⚠️ **JOINT** = Meriem online (INET-RTR + FG-A1/OPNsense running).
Ask Claude: *"I'm Niama, Member 1. Help me with task X of docs/week2-member1-niama.md."* Push this file with your ticks.

---

## Status (updated 08/12 from the joint session of 07/12 — **Niama: correct the statuses you know**)
| Task | State |
|---|---|
| 1 Week-1 leftovers (WAN2, FW-HQ-01 Internet, reboot test) | ✅ WAN1 + WAN2 reachable and reboot test passed (07/12); FW-HQ-01 Internet to confirm |
| 2 HQ–Branch 1 tunnels `A1-WAN1` / `A1-WAN2` | ✅ 30/11 (joint, 5/5 pings each) |
| 3 HQ routing FG-HQ ↔ FW-HQ (transit 10.1.0.0/29) | to confirm |
| 4 HQ–Branch 2 tunnels `B2-WAN1` / `B2-WAN2` (B6) | ✅ 07/12 (B2-WAN1 established via NAT-T, PSKs rotated; WAN2 failover tested in T2) |
| 5 SD-WAN on FG-HQ | ⏸ J2 — FG-A1 side done 08/12 (D042): use the same thresholds |
| 6 FW-HQ-02 + CARP HA + T4 | to confirm |
| 7 T2/T3 control role | ⏸ J2 |
| 8 End of week exports | to confirm |

---

## Day 1 (Mon 30/11) — Finish week 1

- [ ] **1. Week-1 leftovers** ⚠️ JOINT for the WAN tests
  - WAN2: FG-HQ port2 198.51.100.10/24 on VMnet3 → `execute ping 198.51.100.1`; Meriem pings 198.51.100.10 from INET-RTR.
  - FW-HQ-01 Internet access through FG-HQ (default route via 10.1.0.1, FG-HQ NAT policy transit → WAN).
  - Reboot test: reboot ZT-BRIDGE (and INET-RTR on Meriem's side) → WAN1/WAN2 come back without touching anything.
    Snapshots `vxlan-ok`.
  - Licence check on FG-HQ (D026): `get system status | grep -i -E "license|eval"`.
  - Done when: both WANs answer after a reboot; FW-HQ-01 reaches 8.8.8.8.

## Day 2 (Tue 01/12) — HQ–Branch 1 tunnels ✅

- [x] **2. `A1-WAN1` / `A1-WAN2` on FG-HQ** — ✅ 2026-11-30 with Meriem (`machine1/fg-hq/ipsec-hq-a1.md`,
  sheets `shared/tunnel-sheets/hq-a1-wan1.md`, `hq-a1-wan2.md`). Transit 10.255.1.1/.5; selectors 10.1.0.0/16 ↔ 10.2.10.0/24.
  - Remaining: export the tunnel config (PSK as `<PSK_HQ_A1_WAN1/2>`) to `machine1/fg-hq/`.

## Day 3 (Wed 02/12) — HQ routing (EF7)

- [ ] **3. FG-HQ ↔ FW-HQ routing over the transit 10.1.0.0/29 (D030)**
  - FW-HQ-01/02: default route → **10.1.0.1** (FG-HQ). Gateways of the HQ zones are the CARP VIPs 10.1.10.1, 10.1.20.1, 10.1.30.1.
  - FG-HQ (3-route budget, proposal from `week2-member2-meriem.md`):
    `0.0.0.0/0` → SD-WAN zone ZN-INET · `10.1.0.0/16` → port3 gateway **10.1.0.4** (FW-HQ transit VIP) ·
    `10.0.0.0/12` → ZN-VPN (covers 10.2/16, 10.3/16 and 10.10/16; the /16 is more specific so HQ traffic stays local).
  - FG-HQ policies (3-policy budget): port3 → ZN-INET (NAT, web) · port3 → ZN-VPN (no NAT) · ZN-VPN → port3 (no NAT).
    Branch → branch is **not** allowed (no policy ZN-VPN → ZN-VPN) — flow matrix.
  - Why: EF7 — routing only between allowed LANs; no NAT between HQ and branches/cloud (§5).
  - Done when: PC-A1 ↔ SRV-AD (10.1.20.10) ping both ways once the SD-WAN routes are in place;
    `get router info routing-table all` shows the 3 routes. 📸 routing table.

## Day 4 (Thu 03/12) — HQ–Branch 2 tunnels (B6) ⚠️ JOINT

- [x] **4. `B2-WAN1` / `B2-WAN2` on FG-HQ** — done 07/12 — follow `machine1/fg-hq/ipsec-hq-b2.md` exactly
  - Peer **203.0.113.30** (OPNsense WAN, forwards UDP 500/4500 to VPN-B2 10.3.0.2); **NAT-T enable**; proposals DES
    as on the sheet; local id = the FG-HQ WAN IP; phase 2 src 10.1.0.0/16, dst 10.3.0.0/16; address object `B2-NETS`;
    extend the existing policies with `append` (no new policy). PSKs come privately from Meriem (never in Git).
  - Meriem watches OPNsense Live View + VPN-B2 `sudo swanctl --list-sas 2>&1 | grep -v plugin`.
  - Done when: `diagnose vpn ike gateway list` shows B2-WAN1 established; VPN-B2 shows `hq-nets` INSTALLED; ping
    SRV-AD ↔ PC-A2 (10.3.10.159). Then B2-WAN2 (strongSwan fails over to 198.51.100.10). **T1 branch 2** ✅. 📸 `tests/results/T1/`.

## Day 5 (Fri 04/12) — SD-WAN on the hub ⚠️ JOINT (with Meriem's FG-A1 SD-WAN)

- [ ] **5. SD-WAN on FG-HQ (EF2–EF5)**
  - Zones `ZN-INET` (port1, port2) and `ZN-VPN` (A1-WAN1, A1-WAN2, B2-WAN1, B2-WAN2); health checks:
    `SLA_INET` (8.8.8.8), `SLA_A1` (ping 10.2.10.1 over A1-WAN1/A1-WAN2) and `SLA_B2` (ping 10.3.0.2 over B2-WAN1/B2-WAN2,
    source 10.1.0.1 so it matches the B2 selectors 10.1.0.0/16 ↔ 10.3.0.0/16). **Names with `_`, never `-`** (FortiOS refuses it).
    Thresholds = **D042** (same as FG-A1): interval 2000 ms, probe-timeout 2000 ms, failtime 2, recoverytime 3,
    **loss ≤ 5 %**, latency ≤ 2000 ms, jitter ≤ 1000 ms — the ZeroTier latency (240–1240 ms) makes a 150 ms SLA impossible.
  - Rules: web/Internet → best quality on ZN-INET; branch traffic → `lowest cost (SLA)` with WAN1 preferred; a "VoIP" rule
    (UDP 5060/RTP range) → lowest latency (EF4, documented even without real VoIP traffic).
  - Done when: `diagnose sys sdwan health-check` shows all members alive; `diagnose sys sdwan service` lists the rules.
    📸 both outputs.

## Day 6 (Sat 05/12) — HQ high availability (EF6, T4)

- [ ] **6. FW-HQ-02 + CARP + pfsync (D030)**
  - FW-HQ-02 = clone of FW-HQ-01's design: same interfaces, node addresses .3 (FW-HQ-01 = .2), transit 10.1.0.3, pfsync
    172.16.255.2 on VMnet13 (isolated), admin 10.99.0.12.
  - FW-HQ-01: **System → High Availability → Settings**: sync interface PFSYNC, peer 172.16.255.2, sync config to backup.
    **Interfaces → Virtual IPs**: CARP VIPs 10.1.10.1, 10.1.20.1, 10.1.30.1 and transit **10.1.0.4** (same VHID/password on
    both nodes, advskew 0 on master, 100 on backup).
  - Outbound/inbound rules and DHCP relay use the VIPs.
  - **T4**: PC-HQ `ping -i 0.2 10.1.20.10` (or Meriem from PC-A1 through the tunnel) → power off FW-HQ-01 → count lost
    replies (≤ 5) → power it on (preempt back). 📸 `tests/results/T4/` (CARP status both nodes + ping output).
  - Done when: T4 ≤ 5 lost packets; CARP status MASTER/BACKUP correct after recovery.

## Day 7 (Sun 06/12) — T2/T3 control + end of week

- [ ] **7. T2/T3 (Meriem runs, Niama checks)** — FG-HQ side: `diagnose sys sdwan health-check` during the cut/degradation;
  confirm the switch to WAN2 and the return. Procedure: `tests/README.md`.
- [ ] **8. End of week**
  - Exports without secrets in `machine1/fg-hq/` (full config with PSKs replaced), FW-HQ XML backups **outside Git**.
  - Snapshots `w2-final`. Update `docs/progress.md` (Niama entry), tick this file, push (`git pull` first).

---

## FG-HQ licence budget (decide with Meriem, record as a decision)
| Resource | Used by | Count |
|---|---|---|
| Interfaces (3) | port1 WAN1, port2 WAN2, port3 transit | 3/3 (tunnels not counted) |
| Routes (3) | default → ZN-INET · 10.1.0.0/16 → 10.1.0.4 · 10.0.0.0/12 → ZN-VPN | 3/3 |
| Policies (3) | transit → INET (NAT) · transit → VPN · VPN → transit | 3/3 — **week 3 needs more** (DMZ VIP, SSL VPN): academic licence, or move them to FW-HQ |

## Concepts to learn this week
IPsec hub-and-spoke · NAT-T (why branch 2 needs it) · SD-WAN zones/members/health checks/rules · route specificity
(/16 vs /12) · CARP (VHID, advskew, preempt) · pfsync · why HA heartbeat stays on one machine.
