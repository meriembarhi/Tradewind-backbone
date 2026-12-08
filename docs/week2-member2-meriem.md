# Week 2 — Member 2 (Meriem) — Machine 2: WAN (IPsec spokes, SD-WAN, SLA, failover)

**Dates:** Mon 30/11 → Sun 06/12/2026.
**Goal of the week:** FG-A1 and OPNsense (branch 2) have their IPsec tunnels up to FG-HQ, FG-A1 runs SD-WAN on
WAN1 + WAN2 with SLA probes, and the failover / degradation tests are scripted.
**Week 2 milestone (specifications §11):** **T1** (all tunnels up), **T2** (cut WAN1 → failover < 5 s),
**T3** (tc netem → SD-WAN picks the SLA-compliant link). T4 (FW-HQ CARP) is Niama's.

Format of each task: **What → How → Why → Done when**. ⚠️ **JOINT** = Niama must be online at the same time
(ZT-BRIDGE + FG-HQ running) — CLAUDE.md §0.
Ask Claude: *"I'm Meriem, Member 2. Help me with task X of docs/week2-member2-meriem.md."*

**RAM budget:** INET-RTR 1 GB · FG-A1 2 GB · PC-A1 0.5 GB · PVE 6 GB ≈ 9.5 GB. Kali stays off this week.

---

## Status 2026-12-08 — week 2 done except T2/T3 (joint session J2)
| Step | State |
|---|---|
| 1 licence budget · 2 interop test · 4 HQ–A1 tunnels | ✅ (30/11) |
| Plan B branch 2 (replaces tasks 6–7, D040): B1 vmbr4 · B2 TRANSIT · B3 VPN-B2 · B4 strongSwan · B5 OPNsense NAT/route/rules · B5e tunnel file | ✅ (05/12) |
| End of week (solo): FG-A1 licence Valid + export `fg-a1-week2.md`, OPNsense backup (`C:\ISO\backups`), T2/T3 scripts in `tests/` | ✅ (05/12) |
| **B6** branch 2 tunnels on FG-HQ (`machine1/fg-hq/ipsec-hq-b2.md`) | ✅ 07/12 — T1 branch 2 (`tests/results/T1/T1-04`) |
| **5** SD-WAN on FG-A1 | ✅ 08/12 — D042 (zones, SLA on loss, 3 policies) |
| **8–9** T2 / T3 | ⏸ joint session J2 (FG-HQ on; FG-HQ SD-WAN by Niama) |
| **0** reboot test INET-RTR / ZT-BRIDGE | ✅ 07/12 (link back alone) |
| **4** T1 branch 1 final | ✅ 07/12 (`tests/results/T1/T1-01…03`) |

Meanwhile: week-3 solo tasks (Suricata on OPNsense, branch rules, cloud + WAF, T8). Plan in `docs/next-session.md`.

---

## Two constraints that drive the whole week (read first)

1. **FortiGate EVAL licence = 3 interfaces / 3 policies / 3 routes, low crypto only.**
   Phase 1 and phase 2 proposals offered: `des-*` and (phase 2) `null-*` only. FG-A1 already uses 3/3 physical
   interfaces, 1/3 policies, 1/3 routes. **Unknown:** whether IPsec tunnel interfaces count as "interfaces" → task 1.
2. **OPNsense 26.7 (FreeBSD 14) does not offer DES.** The GUI has no DES, and FreeBSD removed `des-cbc` from its
   kernel IPsec stack, so **ESP-DES is very probably impossible** on OPNsense. Candidate that may work with both
   ends: **IKE `des-sha256` (custom swanctl proposal) + ESP `null-sha256`** (integrity, no encryption).
   Unknown → task 2, *before* the HQ–Branch 2 joint session.
   - If it works: record D038 "lab crypto = des/null because of the EVAL licence; real deployment = AES-256-GCM".
     Integrity and authentication are kept; confidentiality is not (documented limitation, report + supervisor).
   - If it fails: the real fix is the **academic licence** (ask again this week); fallback to discuss with the
     supervisor.

---

## Day 1 (Mon 30/11) — Finish week 1, measure the licence, test interop

- [x] **0. Week-1 leftovers** ⚠️ **JOINT** — done 07/12 (Niama: ZT-BRIDGE + FG-HQ on)
  - WAN2 test: FG-HQ port2 on VMnet3 198.51.100.10/24 → INET-RTR `ping -c3 198.51.100.10`, FG-HQ `execute ping 198.51.100.1`.
  - Reboot test of INET-RTR and ZT-BRIDGE (commands in `docs/next-session.md` §1), then snapshots `vxlan-ok`.
  - Done when: both WANs answer after a reboot without touching anything.

- [x] **1. FG-A1 licence budget test** — done 2026-11-30 (`machine2/fg-a1/README.md`) (solo)
  - How: snapshot FG-A1 `pre-w2`. Then try, one by one, and note the exact message:
    ```
    get system status | grep -i -E "license|eval"
    config vpn ipsec phase1-interface
        edit "TEST"
            set interface "port1"
            set ike-version 2
            set peertype any
            set net-device disable
            set proposal ?          # note the list offered
            set dhgrp ?             # note the DH groups offered
            set remote-gw 203.0.113.30
            set psksecret <PSK_TEST>
        next
    end
    config system sdwan
        set status enable           # accepted?
    end
    config router bgp
        set as 65002                # accepted? (BGP routes may not count as static routes)
    end
    ```
  - Why: if the tunnel interface is refused, the whole design (2 tunnels per spoke) changes.
  - Done when: the table "interfaces / policies / routes / proposals / DH / SD-WAN / BGP" is filled in
    `machine2/fg-a1/README.md`. Roll back: `config router bgp` → `set as 0`; keep `TEST` for task 2.

- [x] **2. Interop test FG-A1 ↔ OPNsense, on Machine 2 only** — done 2026-11-30: phase 1 OK, ESP refused by the FreeBSD kernel (D039) → plan B, option A (VPN-B2 behind OPNsense) (solo — both are on WAN1 203.0.113.0/24)
  - How (OPNsense shell, via SSH from ADMIN):
    `swanctl --list-algs` → is `DES_CBC` listed under *encryption*? Is `NULL` there?
    Then a **temporary** tunnel `TEST`: FG-A1 203.0.113.20 ↔ OPNsense 203.0.113.30, IKEv2,
    P1 `des-sha256` DH14, P2 `null-sha256` (then `des-sha256` to confirm it fails).
    On OPNsense: *VPN → IPsec → Connections* for the connection, then the custom proposals in
    `/usr/local/etc/swanctl/conf.d/` (`proposals = des-sha256-modp2048`, `esp_proposals = null-sha256`),
    `configctl ipsec restart`, `swanctl --list-sas`.
    OPNsense WAN rule: pass UDP 500 + ESP from 203.0.113.20 (temporary).
  - Why: Branch-to-branch is forbidden in the final design, but this is the only way to test interop without Niama.
  - Done when: `diagnose vpn tunnel list name TEST` shows SAs up **and** a ping crosses — or the failure is proven
    with the log lines. **Then delete `TEST` on both sides** and the temporary WAN rule. Record D038.

- [ ] **3. Fill the 5 tunnel sheets with Niama** (async, sign-off at the joint session)
  - ⚠️ The sheets are **corrupted**: fields like `hq-a1-wan1.md0` … `md6` are leftovers of a broken
    find/replace. Replace them with the values below.
  - Proposal to agree (both ends identical):

    | Field | Value |
    |---|---|
    | IKE | v2, P1 `des-sha256` (PRF sha256), DH 14, lifetime 28800 s, DPD on-idle 10 s, NAT-T off |
    | P2 FortiGate ↔ FortiGate | `des-sha256`, PFS DH 14, 3600 s, auto-negotiate on, selectors 0.0.0.0/0 (route-based) |
    | P2 FortiGate ↔ OPNsense | result of task 2 (`null-sha256` expected), VTI on OPNsense |
    | Names HQ side | `A1-WAN1`, `A1-WAN2`, `B2-WAN1`, `B2-WAN2`, `CLOUD` |
    | Names FG-A1 side | `HQ-WAN1`, `HQ-WAN2` |
    | Transit IPs (HQ .1 / spoke .2) | A1-WAN1 10.255.1.1/.2 · A1-WAN2 10.255.1.5/.6 · B2-WAN1 10.255.2.1/.2 · B2-WAN2 10.255.2.5/.6 · CLOUD 10.255.3.1/.2 |
    | PSK | `<PSK_HQ_A1_WAN1>` … real values in `C:\ISO\lab-passwords.txt` (D025) |
    | Peer ID | IP address of each WAN interface |

---

## Day 2 (Tue 01/12) — FG-A1 tunnels (spoke side)

- [x] **4. Two tunnels FG-A1 → FG-HQ** — done 2026-11-30, both up, 5/5 pings (`machine2/fg-a1/ipsec-hq-a1.md`); policies 2/3 added on FG-A1 (needed to bring the tunnels up) ⚠️ **JOINT** (Niama configures `A1-WAN1` / `A1-WAN2` at the same time)
  - How (`ssh fg-a1`, US layout not needed over SSH):
    ```
    config vpn ipsec phase1-interface
        edit "HQ-WAN1"
            set interface "port1"
            set ike-version 2
            set peertype any
            set net-device disable
            set proposal des-sha256
            set dhgrp 14
            set remote-gw 203.0.113.10
            set psksecret <PSK_HQ_A1_WAN1>
            set dpd on-idle
            set dpd-retryinterval 10
            set nattraversal disable
            set keylife 28800
        next
        edit "HQ-WAN2"
            set interface "port2"
            set ike-version 2
            set peertype any
            set net-device disable
            set proposal des-sha256
            set dhgrp 14
            set remote-gw 198.51.100.10
            set psksecret <PSK_HQ_A1_WAN2>
            set dpd on-idle
            set dpd-retryinterval 10
            set nattraversal disable
            set keylife 28800
        next
    end
    config vpn ipsec phase2-interface
        edit "HQ-WAN1"
            set phase1name "HQ-WAN1"
            set proposal des-sha256
            set dhgrp 14
            set keylifeseconds 3600
            set auto-negotiate enable
        next
        edit "HQ-WAN2"
            set phase1name "HQ-WAN2"
            set proposal des-sha256
            set dhgrp 14
            set keylifeseconds 3600
            set auto-negotiate enable
        next
    end
    config system interface
        edit "HQ-WAN1"
            set ip 10.255.1.2 255.255.255.255
            set remote-ip 10.255.1.1 255.255.255.252
            set allowaccess ping
        next
        edit "HQ-WAN2"
            set ip 10.255.1.6 255.255.255.255
            set remote-ip 10.255.1.5 255.255.255.252
            set allowaccess ping
        next
    end
    ```
    WAN2 needs a route to reach 198.51.100.10 from port2: it is directly connected (198.51.100.0/24), so no route used.
  - Verify: `get vpn ipsec tunnel summary` · `diagnose vpn ike gateway list name HQ-WAN1` ·
    `execute ping-options source 10.255.1.2` then `execute ping 10.255.1.1` (same for WAN2 with .6 → .5).
  - Debug if it does not come up: `diagnose debug application ike -1` + `diagnose debug enable`
    (stop with `diagnose debug disable`). First check D026: licence **Valid**.
  - Done when: both tunnels up, transit pings OK → **T1 half done** (HQ–A1). Snapshot `ipsec-ok`.

---

## Day 3 (Wed 02/12) — FG-A1 SD-WAN + SLA (stays within 3 policies / 3 routes)

- [x] **5. SD-WAN zones, members, SLA, rules** — done 08/12 with the thresholds of **D042** (the values below are the original draft; D042 wins) (solo once day 2 is done; HQ must stay up)
  - Licence budget after this task: **routes 2/3, policies 3/3**.
  - Step 1 — free port1 (an SD-WAN member cannot be referenced elsewhere). SSH stays up (INET-RTR is directly connected):
    ```
    config firewall policy
        delete 1
    end
    config router static
        delete 1
    end
    ```
  - Step 2 — SD-WAN:
    ```
    config firewall address
        edit "HQ-NETS"
            set subnet 10.1.0.0 255.255.0.0
        next
        edit "A1-LAN"
            set subnet 10.2.10.0 255.255.255.0
        next
    end
    config system sdwan
        set status enable
        config zone
            edit "ZN-INET"
            next
            edit "ZN-VPN"
            next
        end
        config members
            edit 1
                set interface "port1"
                set zone "ZN-INET"
                set gateway 203.0.113.1
            next
            edit 2
                set interface "port2"
                set zone "ZN-INET"
                set gateway 198.51.100.1
            next
            edit 3
                set interface "HQ-WAN1"
                set zone "ZN-VPN"
            next
            edit 4
                set interface "HQ-WAN2"
                set zone "ZN-VPN"
            next
        end
        config health-check
            edit "SLA-INET"
                set server "8.8.8.8"
                set protocol ping
                set interval 500
                set failtime 3
                set recoverytime 5
                set members 1 2
                config sla
                    edit 1
                        set latency-threshold 150
                        set jitter-threshold 30
                        set packetloss-threshold 2
                    next
                end
            next
            edit "SLA-HQ"
                set server "10.1.0.1"
                set protocol ping
                set interval 500
                set failtime 3
                set recoverytime 5
                set members 3 4
                config sla
                    edit 1
                        set latency-threshold 150
                        set jitter-threshold 30
                        set packetloss-threshold 2
                    next
                end
            next
        end
        config service
            edit 1
                set name "VOIP-TO-HQ"
                set mode sla
                set dst "HQ-NETS"
                set protocol 17
                set start-port 5060
                set end-port 5061
                config sla
                    edit "SLA-HQ"
                        set id 1
                    next
                end
                set priority-members 3 4
            next
            edit 2
                set name "DATA-TO-HQ"
                set mode sla
                set dst "HQ-NETS"
                config sla
                    edit "SLA-HQ"
                        set id 1
                    next
                end
                set priority-members 3 4
            next
            edit 3
                set name "WEB-INTERNET"
                set mode sla
                set dst "all"
                config sla
                    edit "SLA-INET"
                        set id 1
                    next
                end
                set priority-members 1 2
            next
        end
    end
    ```
    Failover detection = 3 × 500 ms = **1.5 s** (< 5 s for T2).
    If `SLA-HQ` stays dead: FG-HQ must answer pings on 10.1.0.1 coming from the tunnels (ask Niama), or use
    `set server "10.1.20.10"` (SRV-AD, once FW-HQ routes).
  - Step 3 — routes (2/3) and policies (3/3):
    ```
    config router static
        edit 1
            set sdwan-zone "ZN-INET"
        next
        edit 2
            set dst 10.1.0.0 255.255.0.0
            set sdwan-zone "ZN-VPN"
        next
    end
    config firewall policy
        edit 1
            set name "LAN-to-INET"
            set srcintf "port3"
            set dstintf "ZN-INET"
            set srcaddr "A1-LAN"
            set dstaddr "all"
            set action accept
            set schedule "always"
            set service "HTTP" "HTTPS" "DNS" "PING"
            set nat enable
            set logtraffic all
        next
        edit 2
            set name "LAN-to-HQ"
            set srcintf "port3"
            set dstintf "ZN-VPN"
            set srcaddr "A1-LAN"
            set dstaddr "HQ-NETS"
            set action accept
            set schedule "always"
            set service "ALL"
            set logtraffic all
        next
        edit 3
            set name "HQ-to-LAN"
            set srcintf "ZN-VPN"
            set dstintf "port3"
            set srcaddr "HQ-NETS"
            set dstaddr "A1-LAN"
            set action accept
            set schedule "always"
            set service "ALL"
            set logtraffic all
        next
    end
    ```
    Policy 2/3 services are tightened in week 3 (flow matrix §5). Policy 1 follows the matrix already.
  - Verify: `diagnose sys sdwan health-check` · `diagnose sys sdwan member` · `diagnose sys sdwan service` ·
    from PC-A1: `ping 10.1.0.1`, `curl -I https://www.google.com`.
  - Done when: both SLAs alive, PC-A1 reaches Internet and HQ. Export `show full-configuration` of
    `system sdwan` → `machine2/fg-a1/fg-a1-week2.md`. Snapshot `sdwan-ok`.

---

## Day 4 (Thu 03/12) — Branch 2: OPNsense ↔ FG-HQ

- [x] **6. Decide WAN2 for branch 2** — superseded: branch 2 keeps one WAN (203.0.113.30); B2-WAN2 = towards FG-HQ port2 (D040)
  - Proposal: branch 2 keeps **one WAN** (203.0.113.30); `B2-WAN2` = OPNsense WAN → FG-HQ **port2**
    198.51.100.10 (routed by INET-RTR). HQ's WAN redundancy is still tested; no new NIC/bridge on PVE (stability, D036).
- [x] **7. Tunnel B2-WAN1 (then B2-WAN2)** — **superseded by plan B (D040)**: the OPNsense/VTI method below was impossible (D039);
  done instead with VPN-B2 + B6 on 07/12. Kept for history only.
  - How: crypto from task 2. OPNsense *VPN → IPsec → Connections*: local 203.0.113.30, remote 203.0.113.10, PSK,
    child with **VTI** (reqid 1, local 10.255.2.2, remote 10.255.2.1, selectors 0.0.0.0/0).
    *Interfaces → Assignments*: assign `ipsec1`, enable. *System → Gateways*: `GW_HQ_WAN1` 10.255.2.1 (monitor it).
    *System → Routes*: 10.1.0.0/16 via `GW_HQ_WAN1`. *Firewall → Rules → IPsec*: pass from 10.1.0.0/16 to
    10.3.0.0/16 (week-3 matrix will tighten it). WAN rule: UDP 500 (+ UDP 4500 / ESP) from 203.0.113.10 and 198.51.100.10.
  - Verify: `swanctl --list-sas`, `ping -S 10.255.2.2 10.255.2.1` (OPNsense shell), PC-A2 → `ping 10.1.0.1`.
  - Failover B2: first step = static route on the WAN1 tunnel only. Automatic failover between the two VTIs
    (FRR/BGP plugin) only if time allows — not required for T1.
  - Done when: B2 tunnel(s) up → **T1 complete** with HQ–A1. Proxmox snapshot `ipsec-ok` of VM 100.

---

## Day 5 (Fri 04/12) — Tests T2 / T3, scripts, documentation

- [ ] **8. T2 — cut WAN1 during a ping** ⚠️ **JOINT** (HQ tunnels must be up)
  - ⚠️ FG-A1 ↔ FG-HQ traffic on WAN1 is **bridged** through INET-RTR (`br-wan1`), not routed: cut and degrade
    on the **bridge ports**, not on `br-wan1`.
  - How: PC-A1 `ping -i 0.2 10.1.0.1 | while read l; do echo "$(date +%T.%N) $l"; done`, then on INET-RTR:
    `sudo tc qdisc add dev vxlan10 root netem loss 100%` (cut WAN1 towards HQ) → count lost replies →
    `sudo tc qdisc del dev vxlan10 root`.
  - Done when: lost time < 5 s, FG-A1 shows `HQ-WAN1` dead / `HQ-WAN2` selected. Script `tests/t2-wan1-cut.sh`.
- [ ] **9. T3 — degradation with tc netem**
  - How (D042: SLA on loss): `sudo ./t3-netem.sh 60` = `netem delay 50ms 10ms loss 20%` on `vxlan10` (WAN1 still up but out of SLA)
    → `diagnose sys sdwan health-check` shows WAN1 out of SLA → `diagnose sys sdwan service` picks HQ-WAN2.
    Remove: `sudo tc qdisc del dev vxlan10 root`.
  - Done when: traffic moves to WAN2 and comes back after recovery. Script `tests/t3-netem.sh`, screenshots in `tests/`.
- [ ] **10. End of week**
  - Licence check on FG-A1 (D026), `execute backup config` → export to `machine2/fg-a1/` (no secrets: PSK
    replaced by placeholders), OPNsense config export (*System → Configuration → Backups*) **without** saving
    it in Git if it contains the PSK.
  - `docs/progress.md` (done / next / blockers), `docs/decisions.md` (D038 crypto, D039 B2 WAN2, D040 FG-A1
    licence budget), tunnel sheets signed, `docs/next-session.md` for week 3 (cloud + WAF + Suricata).

---

## Joint sessions this week (book them with Niama now)
| When | Task | Niama needs |
|---|---|---|
| Mon | 0 — WAN2 + reboot test | ZT-BRIDGE, FG-HQ port2 |
| Tue | 4 — HQ–A1 tunnels | FG-HQ `A1-WAN1/A1-WAN2`, policies + route back on FG-HQ |
| Thu | 7 — HQ–B2 tunnels | FG-HQ `B2-WAN1/B2-WAN2` |
| Fri | 8–9 — T2/T3 + cross-check | FG-HQ up, she checks the results (control role) |

## Niama's licence budget on FG-HQ (to discuss Tuesday)
FG-HQ has 4 tunnels this week (5 with the cloud in week 3) and the same 3 policies / 3 routes. One option:
- Routes: `0.0.0.0/0` → ZN-INET · `10.1.0.0/16` → port3 (FW-HQ VIP 10.1.0.4) · `10.0.0.0/12` → ZN-VPN
  (covers 10.2, 10.3 and later 10.10; the /16 is more specific so HQ stays local), with SD-WAN rules choosing
  the A1 or B2 tunnels by destination.
- Policies: port3 → ZN-INET (NAT) · port3 → ZN-VPN · ZN-VPN → port3.
- **Week 3 conflict:** the DMZ VIP and SSL VPN need more policies → academic licence or BGP/merged policies.

## Concepts to learn this week (≈ 1 h/day, ask Claude to explain with your addresses)
IKEv2 exchanges (IKE_SA_INIT, IKE_AUTH) · route-based vs policy-based IPsec · VTI · SD-WAN members/zones/
health checks/rules · SLA (latency, jitter, loss) · why ESP-null keeps integrity but not confidentiality ·
tc netem.
