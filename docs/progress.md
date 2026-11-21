# Progress log

Format: one entry per completed step — **Done / Next / Blockers**. Newest first.

## Member assignment
| Machine | Sites | Member |
|---|---|---|
| Machine 1 | HQ (hub, HA, central security, SOC) | **Niama** (Member 1) |
| Machine 2 | INET, Branch 1, Branch 2, Cloud, Attacker | **Meriem** (Member 2, `meriembarhi`) |

## Step 0 — Preparation (before W1)

### Meriem — Member 2 (Machine 2)
- [x] Free disk space on C: (~100 GB free; Machine 2 needs ~50 GB — D010)
- [x] Boot into the **"Lab" Windows entry** (no hypervisor) — `docs/setup-nested-virtualization.md`, Method A
- [x] Check **VBS = 0** (`(Get-CimInstance -Namespace root\Microsoft\Windows\DeviceGuard -ClassName Win32_DeviceGuard).VirtualizationBasedSecurityStatus`) and no "hypervisor detected" in `systeminfo`
- [x] Install VMware Workstation
- [x] Download images to **`C:\ISO`** (outside the repo, D: not used — D010): FortiGate-VM 7.4.13 build 2933, Proxmox VE 9.2-1, OPNsense 26.7, Debian 13.7.0 netinst
- [ ] Move the existing **Kali VM** to C: (one adapter on VMnet4, 192.0.2.100/24, gw 192.0.2.1 — D010)
- [x] Create the Fortinet support account (university email)
- [ ] Test one FortiGate-VM and **note the trial licence limits** (interfaces, policies, routes, crypto) in `docs/decisions.md`
- [ ] Create the ZeroTier account (for the WAN1/WAN2 L2 bridge)

### Niama — Member 1 (Machine 1)
- [ ] Check RAM and about **150 GB free disk**
- [ ] Install VMware Workstation
- [ ] Download: FortiGate-VM 7.4.13 build 2933, Windows Server 2022 eval (D012), Wazuh OVA (official), Debian 13 netinst
- [ ] Create the Fortinet support account
- [ ] Test one FortiGate-VM and **note the trial licence limits** in `docs/decisions.md`
- [ ] Accept the GitHub invitation and clone the repo: `git clone https://github.com/meriembarhi/projet-sdwan.git`

## Milestones
| Week | Scope | Milestone | Status |
|---|---|---|---|
| W1 | Foundations: VMnets, FortiGates, OPNsense, Proxmox, INET router, licence check | All sites reach the INET router | In progress (Machine 2) |
| W2 | WAN: IPsec, SD-WAN + SLA, failover, HA | T1–T4 pass | Not started |
| W3 | Cloud + security: tunnel, WAF, roles/MFA, policies, IPS, AV, SSL VPN, hardening | T5, T8–T10 pass | Not started |
| W4 | SOC + deliverables: Wazuh, Kali attacks, test table, report, video (no new config) | T6–T7 pass, report delivered | Not started |

## Tests (definition of done)
| ID | Test | Status |
|---|---|---|
| T1 | All tunnels up | ☐ |
| T2 | Cut WAN1 during ping → failover < 5 s | ☐ |
| T3 | tc netem degradation → SD-WAN picks SLA-compliant link | ☐ |
| T4 | Stop FG-HQ-01 → ≤ 5 lost packets | ☐ |
| T5 | Cloud web app reachable via tunnel | ☐ |
| T6 | Nmap → IPS detection + Wazuh alert | ☐ |
| T7 | SSH brute force → Wazuh alert + source IP blocked | ☐ |
| T8 | SQL injection → blocked by WAF + logged | ☐ |
| T9 | DMZ→LAN denied + logged | ☐ |
| T10 | Read-only admin cannot change config | ☐ |

---

## 2026-11-21 — Meriem, week 1: Machine 2 networks, INET-RTR install, new decisions
Tasks refer to `docs/week1-member2-meriem.md`.
- **Done:**
  - Task 1 ✅ old VMs deleted (ABbank-DC01, ABbank-WS01, pfSense ×2); ~100 GB free on C:. Wazuh-SIEM (22.5 GB, old project) is still on C: and is not used by the lab.
  - Task 2 ✅ "Windows - Lab EVE-NG" boot entry; VBS status = 0.
  - Task 3 🟡 Fortinet account created (university email). ZeroTier account still to create.
  - Task 4 ✅ images in `C:\ISO` (outside the repo): FortiGate-VM 7.4.13 build 2933 (unzipped `.ovf`), Debian 13.7.0 netinst, Proxmox VE 9.2-1, OPNsense 26.7 dvd amd64.
  - Task 5 ✅ VMware networks on Machine 2: VMnet1 host-only 10.99.0.0/24 (host adapter on, DHCP off); VMnet2 203.0.113.0/24, VMnet3 198.51.100.0/24, VMnet4 192.0.2.0/24, VMnet14 10.2.10.0/24 (host-only, no host adapter, DHCP off); VMnet8 NAT 192.168.87.0/24 unchanged (D014).
  - Task 6 🔄 INET-RTR installed: Debian 13, 1 vCPU, 1 GB RAM, 10 GB, no desktop, SSH server, user `meriem` with sudo, root disabled; `nftables`, `chrony`, `tcpdump` installed; timezone Africa/Casablanca; `/etc/network/interfaces` written (ens33–ens36, D017). Config saved in `machine2/inet-router/` (no secrets).
  - Decisions D011–D017 recorded (Debian 13, Windows Server 2022, time/NTP, VMnet8, VMnet0–19, lab passwords, interface names).
- **Next:** task 6 remainder — IP forwarding (`99-router.conf`), NAT (`nftables.conf`), chrony server (`chrony-lab.conf`), reboot, tests (`ping 1.1.1.1`, `ip -br a`), snapshot "inet-rtr-ok". Then create the ZeroTier account (task 3) and move the Kali VM (task 14).
- **Blockers:** FortiGate licence limits (academic licence requested); Niama to confirm her VMnet19 mapping (D015).

## 2026-11-21 — Kali VM and storage on C: (D010)
- **Done:** D010 recorded (Kali = existing Kali VM on VMnet4, no Docker container; ISOs in `C:\ISO`; D: not used). CLAUDE.md section 3, Meriem's week-1 plan (task 14) and Step 0 updated; `machine2/inet-router/kali/docker-compose.yml` removed.
- **Next:** Step 0 checklists; move the Kali VM and set 192.0.2.100/24.
- **Blockers:** FortiGate licence limits (academic licence requested).

## 2026-11-21 — Roles and Machine 2 container decisions
- **Done:** roles recorded (Niama = Member 1, Meriem = Member 2); container choices for Machine 2 (KALI in Docker on the INET router, PC-A2 as LXC, PC-A1 minimal Linux); nested-virtualization guide added; `machine2/inet-router/kali/` created; CLAUDE.md section 3 updated; scenario roles swapped to match.
- **Next:** Step 0 checklists for both members.
- **Blockers:** Niama has not yet been invited as a GitHub collaborator; FortiGate academic licence pending.

## 2026-11-21 — Report: operational scenario
- **Done:** `docs/report/scenario-operationnel.md`: company context, a timeline covering T1–T10 with MITRE mappings, and a verification checklist.
- **Next:** decide the scenario placeholders (cloud public IP, T7 SSH test path, SSL VPN port/pool); confirm the T10 scope.
- **Blockers:** none.

## 2026-11-21 — Repo scaffolding
- **Done:** repo folder structure (machine1/, machine2/, cloud/, shared/, tests/, docs/), `.gitignore` (excludes `.env`), `docs/progress.md`, `docs/decisions.md`, empty tunnel parameter sheets in `shared/tunnel-sheets/`.
- **Next:** agree with teammate who is Member 1 / Member 2; `git init` + shared remote; fill IKE/IPsec proposals in tunnel sheets together; start W1 foundations.
- **Blockers:** member assignment pending; FortiGate academic licence pending (trial limits).
