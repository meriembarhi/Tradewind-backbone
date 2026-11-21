# Decision log

Format: **ID — Date — Decision** · Context · Alternatives considered · Consequences. Newest at the bottom.

## D001 — 2026-11-21 — Split work by site across two machines
- **Context:** two members, two PCs; VMs too heavy for one machine.
- **Decision:** Machine 1 = HQ (FG-HQ-01/02 HA, SRV-AD, SRV-WAZUH, SRV-WEB-DMZ, PC-HQ). Machine 2 = INET router, Branch 1 (FG-A1), Branch 2 (Proxmox/OPNsense), Cloud, Kali.
- **Consequences:** only WAN1 (VMnet2) and WAN2 (VMnet3) cross machines.

## D002 — 2026-11-21 — Inter-machine WAN transport: ZeroTier Layer-2 bridge
- **Context:** VMnet2/VMnet3 must be shared between two machines that may not be on the same LAN.
- **Decision:** ZeroTier in L2 bridge mode (Machine 1: Debian bridge VM; Machine 2: INET router bridges eth0/eth1).
- **Alternatives:** direct Ethernet cable bridged on VMnet2/VMnet3 (kept as backup).

## D003 — 2026-11-21 — FortiOS version pinned to 7.4.x
- **Context:** SSL VPN tunnel mode removed from FortiOS 7.6.3.
- **Decision:** stay on 7.4.x for all FortiGate-VMs.

## D004 — 2026-11-21 — Secrets handling
- **Decision:** no real secrets in the repo. Placeholders like `<PSK_HQ_A1_WAN1>`; real values in a local `.env` (git-ignored).

## D005 — 2026-11-21 — One parameter sheet per IPsec tunnel
- **Decision:** 5 tunnels (HQ–A1 WAN1/WAN2, HQ–B2 WAN1/WAN2, HQ–Cloud), one sheet each in `shared/tunnel-sheets/`. Both members review a sheet before configuring either end.

## D006 — 2026-11-21 — Roles: Niama = Member 1, Meriem = Member 2
- **Decision:** Niama is **Member 1** (Machine 1: HQ, HA, central security, SOC). Meriem (GitHub `meriembarhi`) is **Member 2** (Machine 2: simulated Internet, Branch 1, Branch 2, Cloud, Attacker).
- **Reason:** Machine 2 needs less disk, and Meriem's PC already has nested virtualization ready. Niama's PC has more free disk for Windows Server + Wazuh.

## D007 — 2026-11-21 — Machine 2 uses containers where possible (disk budget) — *Kali and storage parts superseded by D010*
- **Context:** Meriem's PC has about 55 GB free on C:.
- **Decision:** all addresses stay exactly as in CLAUDE.md.
  - **KALI** is a Docker container *inside the INET router VM*, on a macvlan network attached to `eth2` (VMnet4), IP `192.0.2.100`, gateway `192.0.2.1`. There is no separate Kali VM.
  - **PC-A2** is an LXC container in Proxmox on `vmbr2` (DHCP in `10.3.10.0/24`), like LXC-WEB and LXC-DNS.
  - **PC-A1** is a minimal Linux VM (Debian or Alpine, no desktop), not Windows.
  - **Docker is never installed on Windows.** Docker Desktop uses WSL2/Hyper-V and breaks nested virtualization, so Docker runs only inside Linux VMs.
  - **ISOs, images and backups go on the external disk D:**, never on C: and never in the Git repo.
- **Implementation notes** (container files later removed — see D010):
  - A macvlan container cannot reach its parent interface's own IP. So `192.0.2.1` is carried by a macvlan "shim" interface (`atk0`) on top of `eth2` instead of by `eth2` itself. The address does not change.
  - Docker runs with `"iptables": false` so it does not set the FORWARD policy to DROP and break the INET router's routing.
- **Target:** Machine 2 uses about 25–30 GB on C:.

## D008 — 2026-11-21 — Nested virtualization only on Machine 2
- **Decision:** only Machine 2 (Proxmox inside VMware) needs nested virtualization. Meriem uses a **"Lab" Windows boot entry** without the hypervisor (Method A in `docs/setup-nested-virtualization.md`). Niama (Member 1) does not need it.

## D009 — 2026-11-21 — Machine 1 keeps full VMs for SRV-AD and SRV-WAZUH
- **Decision:** SRV-AD is a full Windows Server (eval) VM. SRV-WAZUH is a full VM from the **official Wazuh OVA**. Neither is containerised.

## D010 — 2026-11-21 — Kali VM and storage on C: (supersedes D007 for Kali and storage)
- **Context:** after cleanup, Meriem has about **106 GB free on C:**. The external D: disk is not used.
- **Decision:**
  - **KALI** = Meriem's **existing Kali VM**, moved to C:, with one adapter on **VMnet4**, static IP **192.0.2.100/24**, gateway **192.0.2.1** (INET router `eth2`). **No Docker container.** This replaces the KALI part of D007.
  - **ISOs and images** go in **`C:\ISO`**, outside the Git repo. This replaces the "D:" rule of D007.
  - **Unchanged from D007:** PC-A1 stays a minimal Linux VM; PC-A2 stays an LXC in Proxmox; Docker Desktop is never installed on Windows; all addresses are as in CLAUDE.md.
- **Consequences:**
  - Without Docker on the INET router, the D007 implementation notes (`atk0` macvlan shim, Docker `"iptables": false`) no longer apply: `192.0.2.1` stays directly on `eth2`.
  - `machine2/inet-router/kali/docker-compose.yml` is removed.
  - Machine 2 disk use is now about 50 GB on C:.

## D011 — 2026-11-21 — Debian 13 (trixie) for every Debian VM
- **Context:** Debian 13 is the current stable release.
- **Decision:** Debian 13 (trixie) replaces Debian 12 everywhere in the docs (INET-RTR, PC-A1, SRV-WEB-DMZ, ZeroTier bridge VM, LXC templates where available). Image in use on Machine 2: Debian 13.7.0 netinst.

## D012 — 2026-11-21 — SRV-AD = Windows Server 2022 Standard Evaluation
- **Decision:** Niama's SRV-AD runs **Windows Server 2022 Standard Evaluation (Desktop Experience)**, **3 GB RAM** (4 GB if Machine 1 allows it). Addresses unchanged (10.1.20.10).
- **Consequences:** the 180-day evaluation covers the 4-week project.

## D013 — 2026-11-21 — Time: Africa/Casablanca, NTP from INET-RTR
- **Decision:** every lab device on both machines uses timezone **Africa/Casablanca** and syncs time from **INET-RTR (chrony) at 203.0.113.1**. System language English recommended; keyboard layout free.
- **Why:** identical clocks are required to correlate IPS, firewall and Wazuh events (T6–T9) and for IPsec certificates/logs.
- **Consequences:** chrony on INET-RTR allows 203.0.113.0/24, 198.51.100.0/24 and 192.0.2.0/24 (`machine2/inet-router/chrony-lab.conf`). Firewalls (FG-HQ, FG-A1, OPNsense) and KALI query it directly. Hosts behind a firewall reach it only if a policy allows NTP (UDP 123) — see open decisions.

## D014 — 2026-11-21 — VMnet8 (NAT) subnet is local to each machine
- **Decision:** the VMware NAT network (VMnet8) does not need the same subnet on both machines (Meriem 192.168.87.0/24, Niama 192.168.159.0/24). Only **VMnet2 and VMnet3** (WAN1/WAN2, bridged by ZeroTier) must be identical on both machines.

## D015 — 2026-11-21 — VMware Workstation only offers VMnet0–VMnet19
- **Context:** on Windows, VMware Workstation only has VMnet0–VMnet19. All networks of the plan fit (VMnet1–4, VMnet10–14). Niama uses **VMnet19** instead of one planned number.
- **Niama VMnet mapping:** VMnet19 = `<role, subnet>` (to be confirmed by Niama).
- **Rule:** the VMnet *number* may differ on a machine; the subnet and role from CLAUDE.md section 4 never change. VMnet2/VMnet3 keep their numbers on both machines.

## D016 — 2026-11-21 — Lab passwords stay local
- **Decision:** lab passwords are kept locally (password manager or `C:\ISO\lab-passwords.txt`), **never in Git**. A lab password must not equal the username and must not appear in the T7 wordlist (`machine2/kali/wordlists/passwords.txt`), so T7 shows detection and blocking, not a real compromise.

## D017 — 2026-11-21 — INET-RTR interface names ens33–ens36
- **Context:** Debian 13 on VMware names the adapters `ens33`–`ens36`, not `eth0`–`eth3`.
- **Decision:** `ens33` = VMnet2 = WAN1 203.0.113.1/24 · `ens34` = VMnet3 = WAN2 198.51.100.1/24 · `ens35` = VMnet4 = attacker 192.0.2.1/24 · `ens36` = VMnet8 NAT (DHCP, real Internet + SSH admin). `eth0`–`eth3` in D002/D007/D010 mean `ens33`–`ens36`. Addresses unchanged.
- **Consequences:** from day 3, 203.0.113.1 and 198.51.100.1 move to the ZeroTier bridges `br-wan1` (ens33 + ZT WAN1) and `br-wan2` (ens34 + ZT WAN2). Details: `machine2/inet-router/README.md`.

## Open decisions
- IKE version, proposals (encryption/hash/DH), lifetimes — must fit trial-licence crypto limits and be supported by OPNsense and the cloud gateway.
- HQ–Cloud tunnel: which HQ WAN (WAN1 or WAN2) and the GW-CLOUD public IP / cloud provider.
- OPNsense WAN2 (198.51.100.30): use it or not (needed for HQ–B2 WAN2 tunnel). The architecture PDF and the scenario use it.
- T10 scope: CLAUDE.md and the PDF say "read-only admin cannot change config (+ MFA)"; the scenario brief also linked SSL VPN to T10. The scenario currently covers both under T10.
- T7 target path: how KALI reaches SSH on SRV-WEB-DMZ (test-only policy `KALI-to-DMZ-ssh-test`, source 192.0.2.100 only).
- SSL VPN port and client pool.
- NTP for hosts behind the firewalls (D013): either add a flow "servers/devices → 203.0.113.1 UDP 123" (not in the CLAUDE.md section 5 matrix today), or let them sync from their gateway firewall / SRV-AD (domain time) which syncs from INET-RTR.
- Niama's VMnet19 role and subnet (D015).
