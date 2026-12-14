# Decision log

Format: **ID — Date — Decision** · Context · Alternatives considered · Consequences. Newest at the bottom.

## D001 — 2026-11-21 — Split work by site across two machines
- **Context:** two members, two PCs; VMs too heavy for one machine.
- **Decision:** Machine 1 = HQ (FG-HQ-01/02 HA, SRV-AD, SRV-WAZUH *(dropped — D043)*, SRV-WEB-DMZ, PC-HQ). Machine 2 = INET router, Branch 1 (FG-A1), Branch 2 (Proxmox/OPNsense), Cloud, Kali.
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

## D009 — 2026-11-21 — Machine 1 keeps full VMs for SRV-AD and SRV-WAZUH — *SRV-WAZUH part superseded by D043 (Wazuh Cloud)*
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

## D013 — 2026-11-21 — Time: Africa/Casablanca, NTP from INET-RTR — *FortiGate timezone superseded by D018*
- **Decision:** every lab device on both machines uses timezone **Africa/Casablanca** and syncs time from **INET-RTR (chrony) at 203.0.113.1**. System language English recommended; keyboard layout free.
- **Why:** identical clocks are required to correlate IPS, firewall and Wazuh events (T6–T9) and for IPsec certificates/logs.
- **Consequences:** chrony on INET-RTR allows 203.0.113.0/24, 198.51.100.0/24 and 192.0.2.0/24 (`machine2/inet-router/chrony-lab.conf`). Firewalls (FG-HQ, FG-A1, OPNsense) and KALI query it directly. Hosts behind a firewall reach it only if a policy allows NTP (UDP 123) — see open decisions.

## D014 — 2026-11-21 — VMnet8 (NAT) subnet is local to each machine
- **Decision:** the VMware NAT network (VMnet8) does not need the same subnet on both machines (Meriem 192.168.87.0/24, Niama 192.168.159.0/24). Only **VMnet2 and VMnet3** (WAN1/WAN2, bridged by ZeroTier) must be identical on both machines.

## D015 — 2026-11-21 — VMware Workstation only offers VMnet0–VMnet19
- **Context:** on Windows, VMware Workstation only has VMnet0–VMnet19. All networks of the plan fit (VMnet1–4, VMnet10–14). Niama uses **VMnet19** instead of one planned number.
- **Niama VMnet mapping:** VMnet19 = `<role, subnet>` (to be confirmed by Niama).
- **Rule:** the VMnet *number* may differ on a machine; the subnet and role from CLAUDE.md section 4 never change. VMnet2/VMnet3 keep their numbers on both machines.

## D016 — 2026-11-21 — Lab passwords stay local — *storage location refined by D025*
- **Decision:** lab passwords are kept locally (password manager or `C:\ISO\lab-passwords.txt`), **never in Git**. A lab password must not equal the username and must not appear in the T7 wordlist (`machine2/kali/wordlists/passwords.txt`), so T7 shows detection and blocking, not a real compromise.

## D017 — 2026-11-21 — INET-RTR interface names ens33–ens36
- **Context:** Debian 13 on VMware names the adapters `ens33`–`ens36`, not `eth0`–`eth3`.
- **Decision:** `ens33` = VMnet2 = WAN1 203.0.113.1/24 · `ens34` = VMnet3 = WAN2 198.51.100.1/24 · `ens35` = VMnet4 = attacker 192.0.2.1/24 · `ens36` = VMnet8 NAT (DHCP, real Internet + SSH admin). `eth0`–`eth3` in D002/D007/D010 mean `ens33`–`ens36`. Addresses unchanged.
- **Consequences:** from day 3, 203.0.113.1 and 198.51.100.1 move to the ZeroTier bridges `br-wan1` (ens33 + ZT WAN1) and `br-wan2` (ens34 + ZT WAN2). Details: `machine2/inet-router/README.md`.

## D018 — 2026-11-21 — FortiGate timezone = UTC (supersedes D013 for FortiGates only)
- **Context:** FortiOS 7.4.13 maps Africa/Casablanca to UTC+1, while Windows and Debian use UTC+0 for Casablanca. Logs would be one hour apart.
- **Decision:** **all FortiGates** (FG-HQ-01, FG-HQ-02, FG-A1) use timezone **UTC**. Every other lab device keeps Africa/Casablanca. All devices still sync from INET-RTR (203.0.113.1).
- **Consequences:** FortiGate and Wazuh/Debian/Windows timestamps show the same clock time; correlation for T6–T9 works.

## D019 — 2026-11-21 — FortiGate auto-firmware-upgrade disabled
- **Decision:** `auto-firmware-upgrade` is disabled on all FortiGates; all stay on **FortiOS 7.4.13 build 2933** (D003).
- **Why:** an automatic upgrade could move a unit to 7.6.x (no SSL VPN tunnel mode) or split the two sides on different versions.

## D020 — 2026-11-21 — FortiGate DNS 8.8.8.8 / 1.1.1.1 in cleartext
- **Context:** the default FortiGuard DNS over TLS fails without a full licence.
- **Decision:** FortiGate DNS = primary **8.8.8.8**, secondary **1.1.1.1**, `protocol cleartext`.

## D021 — 2026-11-21 — FG-A1 has 3 ports; administration through INET-RTR
- **Context:** the free licence allows 3 interfaces.
- **Decision:** FG-A1 has only port1 (VMnet2), port2 (VMnet3), port3 (VMnet14). **No port4** (admin network 10.99.0.21 stays reserved in the plan, unused while the free licence is in place). Administration by SSH through INET-RTR (`ssh fg-a1` = ProxyJump `inet-rtr`), with admin **trusthost 203.0.113.1/32**.
- **Rule:** never enable `https`/`ssh` on a WAN port without a trusthost restriction.
- **Consequences:** the "admin network → devices" flow does not apply to FG-A1 for now; if an academic licence arrives, port4 = VMnet1 / 10.99.0.21 can be added.

## D022 — 2026-11-21 — FortiGate console uses a US (QWERTY) keyboard
- **Decision:** the FortiGate VMware console uses a US layout. Switch Windows to US (Win+Space) before typing in the console, or use SSH from Windows (copy/paste, local layout).
- **Consequences:** a password typed on AZERTY in the console is stored differently from what was intended; it must be re-set with the US layout.

## D023 — 2026-11-21 — FortiGate DHCP server: vci-match disabled
- **Decision:** every FortiGate DHCP server has `vci-match disable`, otherwise only Fortinet devices get leases.

## D024 — 2026-11-21 — Debian VMs: standard user `admin` — *superseded by D027 (`labadmin`)*
- **Decision:** the standard user account on every new Debian lab VM, on both machines, is **`admin`** (with sudo, root disabled). INET-RTR keeps `meriem` (installed before this rule). If the Debian installer refuses `admin`, use `labadmin` and update this decision. Full standard: `docs/debian-standard.md`.

## D025 — 2026-11-21 — Lab passwords in C:\ISO\lab-passwords.txt (refines D016)
- **Decision:** lab passwords are stored locally in **`C:\ISO\lab-passwords.txt`** (outside Git), never in the repo — no password, hash, Fortinet account password or private key in any committed file. D016 rules still apply (not equal to the username, not in the T7 wordlist).

## D026 — 2026-11-21 — FortiGate EVAL licence "Invalid" = all forwarded traffic dropped (troubleshooting rule)
- **Context:** on FG-A1 the free EVAL licence became **"Invalid"** when it could not reach FortiGuard. In that state the FortiGate **silently drops ALL forwarded traffic**: `diagnose debug flow` stops right after "find a route", with no policy match or deny message. Local traffic (ping from the FortiGate itself) can still work, which hides the cause.
- **Decision (first check whenever forwarded traffic fails on a FortiGate):**
  1. `get system status | grep -i license` → must be **Valid**.
  2. If not: re-enter `vm-license-options`, then run `execute vm-license`; check again with `get system status`.
  3. Make sure the FortiGate can reach FortiGuard: default route via 203.0.113.1, DNS 8.8.8.8 / 1.1.1.1 cleartext (D020), INET-RTR NAT up.
- **Consequences:** applies to every FortiGate on the free licence (FG-A1, FG-HQ-01, FG-HQ-02). Before tests T1–T4 and the demo, check the licence status first. Once ZeroTier carries WAN1/WAN2, the HQ FortiGates also need Internet through INET-RTR to keep the licence valid.

## D027 — 2026-11-21 — Debian VMs: standard user `labadmin` (supersedes D024)
- **Context:** the Debian 13 installer refuses `admin` as a user name (reserved).
- **Decision:** the standard user on every new Debian lab VM, on both machines, is **`labadmin`** (with sudo, root disabled). INET-RTR keeps `meriem`. FortiGates keep their own `admin` account (not a Debian user). Full standard: `docs/debian-standard.md`.
- **Consequences:** PC-A1 uses `labadmin`; ZT-BRIDGE, SRV-WEB-DMZ and any later Debian VM/LXC follow the same rule.

## D028 — 2026-11-21 — Company = Tradewind, project = Tradewind-backbone (names only, no technical change)
- **Decision:** the fictional company is **Tradewind** (a logistics company: headquarters, branch 1, branch 2, customer web app in the cloud). It replaces "Kestrel Fret & Logistique" in the scenario. The project is called **Tradewind-backbone** (instead of "projet-sdwan").
- **Unchanged:** architecture, IP addresses, networks, VMnets, tunnels, device/VM names, hostnames, user accounts, configuration files and the PDFs in `docs/plan/`.
- **GitHub repository renamed** (2026-11-21): `meriembarhi/projet-sdwan` → **`meriembarhi/Tradewind-backbone`** (still private). The old URL redirects to the new one. Remote: `https://github.com/meriembarhi/Tradewind-backbone.git`; clone commands in the docs updated. Existing clones: `git remote set-url origin https://github.com/meriembarhi/Tradewind-backbone.git`.
- **Local folder:** each member may rename their local folder to `Tradewind-backbone` (Git does not depend on the folder name).
- **Example AD domain** in Niama's week-1 plan: `tradewind.lab` (was `siege.lab`). Final domain name chosen by Niama when she installs SRV-AD.

## D029 — 2026-11-21 — One ZeroTier network with VLANs for WAN1/WAN2 (refines D002)
- **Context:** the free ZeroTier plan allows only **one** network; D002 needed two L2 links (WAN1, WAN2) between the machines.
- **Decision:** one private network **`tradewind-wan`** (ID `88c5b1f3396b0b17`, owner Meriem, auto-assign IPs off). WAN1 and WAN2 are separated by 802.1Q VLANs: **VLAN 10 = WAN1** (VMnet2, 203.0.113.0/24), **VLAN 20 = WAN2** (VMnet3, 198.51.100.0/24). Each bridging member (INET-RTR, ZT-BRIDGE) is authorised with *Allow Ethernet Bridging* and has no ZeroTier IP. Details: `shared/zerotier.md`.
- **Implementation:** on each Linux member, `zt-bridge.sh` (+ `zt-bridge.service`) creates `<zt-if>.10` / `<zt-if>.20` and adds them to `br-wan1` / `br-wan2` with the VMnet2/VMnet3 adapters. INET-RTR keeps 203.0.113.1 / 198.51.100.1 on the bridges; ZT-BRIDGE has no IP on them.
- **Consequences:** addresses unchanged; FortiGates, OPNsense and Kali see two separate WAN networks as before. The network ID is not a secret (private network, every device must be authorised).

## D030 — 2026-11-21 — Two-tier HQ: FortiGate edge FG-HQ + OPNsense HA pair FW-HQ-01/02 (replaces the FortiGate HA cluster)
- **Context:** the free FortiGate licence allows **3 interfaces, 3 policies, 3 routes** and one licence per account. The plan's FG-HQ-01 needed 7 interfaces, and FortiGate HA (FGCP) needs two licensed FortiGates — impossible. Niama has already built a two-tier HQ (`machine1/fg-hq/fg-hq.conf`, `machine1/fw-hq-01/config.xml`); we keep it instead of redoing it.
- **Decision:**
  - **FG-HQ** (FortiGate-VM 7.4.13, edge, single unit, 3 interfaces): port1 **203.0.113.10/24** (WAN1, VMnet2), port2 **198.51.100.10/24** (WAN2, VMnet3), port3 **10.1.0.1/29** (TRANSIT). Roles: IPsec hub, SD-WAN, Internet edge, VIP to the DMZ, SSL VPN.
  - **FW-HQ-01 / FW-HQ-02** (OPNsense, active/passive with **CARP + pfsync**): internal firewall for USERS (VMnet10), SERVERS (VMnet11), DMZ (VMnet12), PFSYNC (VMnet13), ADMIN (VMnet1), TRANSIT. Roles: inter-zone policies (default deny), DHCP relay for the users LAN to SRV-AD, Suricata IDS/IPS.
  - **New network — HQ transit 10.1.0.0/29**: FG-HQ .1, FW-HQ-01 .2, FW-HQ-02 .3 (proposed), CARP VIP .4 (proposed). VMnet to confirm by Niama (probably VMnet19 — D015).
  - **Unchanged addresses for clients and servers:** the zone gateways **10.1.10.1, 10.1.20.1, 10.1.30.1** become CARP VIPs on FW-HQ; node addresses .2 (FW-HQ-01) and .3 (FW-HQ-02) proposed. PFSYNC on **172.16.255.0/29** (VMnet13): FW-HQ-01 .1, FW-HQ-02 .2. Admin: FW-HQ-01 **10.99.0.11**, FW-HQ-02 **10.99.0.12**.
  - **Tunnels, SD-WAN, branch and cloud addressing unchanged** (FG-HQ keeps the hub WAN addresses).
- **Tests:** **T4** = power off **FW-HQ-01** during a ping → FW-HQ-02 takes over, ≤ 5 lost packets. **T6** = Suricata on FW-HQ detects the Nmap scan of the DMZ (FortiGate IPS on FG-HQ only if FortiGuard signatures become available). T9/T10 checked on FW-HQ (and FG-HQ for admin roles).
- **Routing:** FG-HQ routes 10.1.0.0/16 and 10.99.0.0/24 to the FW-HQ CARP VIP; FW-HQ has a default route to 10.1.0.1 and **no NAT** for branch/cloud networks. FG-HQ route/policy budget (3 + 3) to be worked out in week 2.
- **Required fixes on FG-HQ (not a redo):** remove the factory `fortilink` address **10.255.1.1/24** (it overlaps the HQ–Branch1 transit 10.255.1.0/30); timezone **UTC** (D018, currently US/Pacific); re-export the config cleanly (`config system console` → `set output standard`) and run the disk check reported at boot. Remove the VMware files committed at the repo root.
- **Consequences:** the specification's "FortiGate HA cluster at HQ" becomes OPNsense HA — **supervisor approval needed**; if an academic licence arrives, FortiGate HA can be reconsidered. `Architecture_SDWAN.pdf` regenerated as **v2** (21/11/2026) from `docs/plan/src/Architecture_SDWAN.html` (also shows D017, D021, D028, D029); the original v1 stays in Git history (`git show b5186a2:docs/plan/Architecture_SDWAN.pdf`). Meriem's Machine 2 configs are not affected.

## D031 — 2026-11-22 — Nested VMs in Proxmox: CPU type x86-64-v2-AES, never "host"
- **Context:** the first OPNsense VM (VM 100) used `--cpu host` and crashed the whole Proxmox VM ("the CPU has been disabled by the guest OS") under nested virtualization (VMware → Proxmox → guest).
- **Decision:** every VM created inside Proxmox uses CPU type **`x86-64-v2-AES`**, never `host`.
- **Consequences:** VM 100 (OPNsense) recreated with `x86-64-v2-AES`. LXC containers are not affected (they share the Proxmox kernel).

## D032 — 2026-11-22 — PVE VM sized 10 GB RAM / 4 vCPU
- **Context:** the plan's 6 GB / 2 vCPU was not enough for the OPNsense install under nested virtualization.
- **Decision:** VMware VM `PVE` = **10 GB RAM, 4 vCPU** (VT-x/EPT ticked), 40 GB disk.
- **Consequences:** less RAM left on Machine 2 for the other VMs; power off unused VMs during tests.

## D033 — 2026-11-22 — Proxmox uses the no-subscription repository
- **Decision:** `pve-enterprise` and Ceph enterprise repositories disabled, `pve-no-subscription` enabled (lab, zero budget, no paid subscription).
- **Consequences:** updates work without a licence key; the "no valid subscription" banner in the web UI is expected and harmless.

## D034 — 2026-11-22 — OPNsense (branch 2) interface mapping; GUI only from the admin network
- **Decision:**
  | OPNsense | vNIC | Proxmox bridge | Address |
  |---|---|---|---|
  | WAN | vtnet0 (net0) | vmbr1 (VMnet2, WAN1) | 203.0.113.30/24, gw 203.0.113.1 |
  | LAN | vtnet1 (net1) | vmbr2 | 10.3.10.1/24 (DHCP .100–.200) |
  | OPT1 → **SERVERS** | vtnet2 (net2) | vmbr3 | 10.3.20.1/24 |
  | OPT2 → **ADMIN** | vtnet3 (net3) | vmbr0 (VMnet1) | 10.99.0.31/24 |
- The web GUI is allowed **only from the admin network 10.99.0.0/24** (pass rule on ADMIN to This Firewall TCP 443), never from WAN.
- **Consequences:** WAN2 (198.51.100.30) is still not connected (open decision below).

## D035 — 2026-11-22 — US (QWERTY) consoles for FortiGate, Proxmox and OPNsense (extends D022)
- **Decision:** the consoles of FortiGate, Proxmox and OPNsense use a US keymap. A password typed there on an AZERTY keyboard may be stored with swapped letters (a/q, z/w, m, digits). Prefer setting passwords over **SSH or the web UI** (local layout, copy/paste), or switch Windows to US (Win+Space) before typing in a console.
- **Consequences:** if a login fails after a console password change, retry with the AZERTY↔QWERTY swapped letters, then re-set the password over SSH / web UI.

## D036 — 2026-11-22 — PVE VM resized after a second crash (supersedes D032)
- **Context:** PVE crashed again around 13:53 ("the CPU has been disabled by the guest OS", silent triple fault, nothing in `journalctl -b -2`) although OPNsense already used `x86-64-v2-AES` (D031). Proxmox only used ~3.9 GB of its 10 GB.
- **Decision:** VMware VM `PVE` = **6 GB RAM**, **1 socket × 4 cores** (was 4 sockets × 1 core), **USB controller removed**; VT-x/EPT on, performance counters and IOMMU off.
- **Consequences:** if it crashes again, go down to **2 cores** and note what was running. `apparmor="DENIED"` lines for `dhclient` on `ens37` are unrelated noise.

## D037 — 2026-11-22 — WAN1/WAN2 over VXLAN over ZeroTier (replaces the VLAN method of D029)
- **Context:** the ZeroTier free plan only lets IPv4, IPv6 and ARP through; 802.1Q VLAN frames are dropped, so the VLAN 10/20 bridges of D029 carried nothing.
- **Decision:** keep the single network `tradewind-wan`; give each bridge a ZeroTier IP (INET-RTR **10.139.151.1/24**, ZT-BRIDGE **10.139.151.2/24**) and carry WAN1 in **VXLAN 10** (→ `br-wan1`) and WAN2 in **VXLAN 20** (→ `br-wan2`), UDP 4789. Runbook: `shared/zerotier-vxlan-runbook.md`.
- **Implementation (2026-11-22, tested — WAN1 milestone reached):** both sides use `ztpp6nv6bo`; ARP between the ZeroTier IPs does not cross, so each `zt-bridge.sh` pins the peer MAC (`ip neigh replace`: ZT-BRIDGE `16:be:c9:2d:5c:63`, INET-RTR `16:94:82:c9:46:13`); scripts written without `||` (the VMware console drops `|`) and pasted over SSH. Files: `machine2/inet-router/zt-bridge.sh`, `machine1/zerotier-bridge/zt-bridge.sh`.
- **Consequences:** lab addressing unchanged. Old VLAN script kept as `zt-bridge.sh.vlan-bak` on both VMs. 10.139.151.0/24 exists only on the ZeroTier interfaces. A ZeroTier reinstall changes the MAC → update `PEER_MAC` on the other side.

## D038 — 2026-11-30 — OPNsense WAN: "Block bogon networks" disabled
- **Context:** the lab WAN ranges 203.0.113.0/24 (WAN1) and 198.51.100.0/24 (WAN2) are RFC 5737 documentation ranges, listed in OPNsense's bogon table. The default WAN option *Block bogon networks* adds a `block drop in quick … from <bogons>` rule that runs before any user pass rule: FG-A1's IKE packets were dropped (pflog rule 68). It also explains why Kali could not ping 203.0.113.30 in week 1.
- **Decision:** on OPNsense (branch 2), *Interfaces → [WAN]*: **Block bogon networks** and **Block private networks** unchecked. WAN stays default-deny; only explicit pass rules open it.
- **Consequences:** needed for every IPsec peer (FG-HQ 203.0.113.10 / 198.51.100.10). Same rule for FW-HQ-01/02 if they ever receive traffic from these ranges on a bogon-filtered interface. Check: `pfctl -sr | grep -i bogon` shows nothing for vtnet0.

## D039 — 2026-11-30 — FortiGate EVAL ↔ OPNsense: IPsec phase 2 impossible (finding, decision pending)
- **Context (test of 2026-11-30, FG-A1 ↔ OPNsense 26.7, temporary tunnel):** the FortiGate EVAL licence offers only `des-*` (phase 1) and `des-*` / `null-*` (phase 2). OPNsense's strongSwan 6.0.7 accepts DES for IKE: **phase 1 + PSK authentication work** (`DES_CBC/HMAC_SHA2_256_128/PRF_HMAC_SHA2_256/MODP_2048`). But the **FreeBSD kernel refuses ESP-NULL and ESP-DES** (`unable to add SAD entry … Invalid argument (22)`), so no CHILD_SA can be installed.
- **Consequence:** with the EVAL licence, the HQ–Branch2 tunnels (FG-HQ ↔ OPNsense) cannot carry traffic. HQ–Branch1 (FortiGate ↔ FortiGate) is not affected; HQ–Cloud should work if GW-CLOUD is a Linux strongSwan (Linux kernel still accepts DES / NULL) — to verify.
- **Options:** (A) academic/full FortiGate licence → AES on both ends (preferred, follows the specification); (B) small Debian VM with strongSwan in Proxmox as the branch-2 VPN gateway behind OPNsense (OPNsense stays the branch firewall) — needs supervisor approval; (C) wait.
- **Decision:** pending (team + supervisor). Lab crypto with the EVAL licence is weak by construction (DES or no encryption): to be stated in the report; a real deployment uses AES-256-GCM.

## D040 — 2026-12-05 — Plan B for branch 2: VPN-B2 (Debian + strongSwan) behind OPNsense (option A of D039)
- **Context:** D039 — the FortiGate EVAL licence only offers DES/NULL and OPNsense's FreeBSD kernel refuses ESP-DES/NULL. Test 2026-12-05: the Linux kernel of a Debian 13 VM accepts an ESP SA `cbc(des)` + `hmac(sha256)` (`ip xfrm state add` OK).
- **Decision:** a small VM **VPN-B2** (Proxmox VM 104, Debian 13, strongSwan `swanctl`) terminates the HQ–Branch2 tunnels. It sits **behind OPNsense** on a dedicated transit **10.3.0.0/29** (`vmbr4`): OPNsense TRANSIT (vtnet4/opt3) **10.3.0.1**, VPN-B2 **10.3.0.2** (gw 10.3.0.1). OPNsense keeps every other role (WAN firewall, LAN/SERVERS gateway, DHCP, NAT, filtering of decrypted traffic, Suricata).
  - OPNsense: Destination NAT WAN UDP 500 and 4500 from FG-HQ → 10.3.0.2 (associated pass rules); Source NAT mode **Hybrid** + manual rule WAN UDP src 10.3.0.2/32 → WAN address with **static-port**; gateway `GW_VPNB2` 10.3.0.2 (not upstream); route 10.1.0.0/16 via `GW_VPNB2`.
  - FG-HQ: tunnels `B2-WAN1` (→ 203.0.113.30 via port1) / `B2-WAN2` (→ 203.0.113.30 via port2) with **NAT-T enabled**; peer address unchanged (203.0.113.30).
  - Admin access: SSH to 10.3.0.2 only from 10.99.0.0/24 (Windows route 10.3.0.0/29 via 10.99.0.31 + OPNsense ADMIN rule TCP 22).
- **Alternatives:** VPN-B2 directly on WAN1 with its own public IP (simpler, no NAT, but exposed and OPNsense no longer the single entry point); LXC instead of VM (fragile IPsec in a container); academic licence (preferred long term — still requested).
- **Consequences:** HQ–Branch2 tunnel sheets need NAT-T on. Single point of failure for HQ–Branch2 (Internet unaffected). Deviation from the specification (tunnel not terminated on OPNsense) → supervisor approval. Full explanation for the report: `docs/report/plan-b-vpn-b2.md`. Rollback if a full licence arrives: power off VPN-B2, remove NAT/route/gateway, configure IPsec on OPNsense with AES.

## D041 — 2026-12-06 — Suricata on OPNsense: netmap IPS on 4 interfaces, IDS phase then drop by ruleset
- **Context:** week 3 C5 (ES3, T6). The plan said "IPS on LAN + TRANSIT, IDS on WAN", but on OPNsense the capture mode
  (Netmap IPS / PCAP IDS) is **global** for all selected interfaces: block or alert is decided per rule (policies), not per interface.
- **Decision:** OPNsense 26.7, VM 100 raised to 2 cores / 3 GB (snapshot `pre-suricata`). Hardware CRC/TSO/LRO offload disabled
  (prerequisite for netmap). Suricata **Capture mode = Netmap (IPS)** on **WAN, LAN, SERVERS, TRANSIT** (not ADMIN);
  syslog + eve syslog output on (for Wazuh, week 4). **HOME_NET** = RFC1918 + **203.0.113.30/32** (branch 2 public IP, otherwise an
  attack on it is "external → external" and ET rules ignore it). Rulesets ET Open: scan, exploit, web_server, sql, attack_response, dos.
  - Phase 1 (IDS): every rule on *alert*; the 320 ET SCAN rules enabled (most Nmap rules are disabled by default).
  - Phase 2 (IPS): policy `IPS: drop scan/exploit/sql/web_server (D041)` (rulesets exploit/scan/sql/web_server, action alert → **drop**);
    ET SCAN rules also set to drop on the Rules tab, because manual per-rule changes (rule adjustments) override policies.
    attack_response and dos stay on alert (false-positive risk).
- **Result (2026-12-06):** Nmap SYN scan from Kali 192.0.2.100 → 203.0.113.30: sid 2009582 "ET SCAN NMAP -sS window 1024" first
  *allowed* (IDS), then **blocked** on WAN (51 probes); Kali sees 200 filtered ports. GW_VPNB2 stays online (tunnel path not affected).
- **Limits:** ET rules target EXTERNAL → HOME; internal attacks (PC-A2 → LXC-WEB SQL injection) are not detected by default —
  SQL injection is tested from outside in T8 (WAF). Encrypted ESP is not inspected on WAN; decrypted traffic is seen on TRANSIT.
- **Rollback:** Settings → untick Enabled → Apply, or snapshot `pre-suricata`.

## D042 — 2026-12-08 — FG-A1 SD-WAN: zones, SLA on packet loss, tunnel WAN1 preferred
- **Context:** the WAN between the two machines crosses the Internet between two homes (ZeroTier): tunnel RTT 240–1240 ms,
  very unstable, 0 % loss. The planned SLA (latency 150 ms) would mark every link out of SLA permanently and T3 could not show anything.
- **Decision (FG-A1):** zones **ZN-INET** (members 1 port1 gw 203.0.113.1, 2 port2 gw 198.51.100.1) and **ZN-VPN** (3 HQ-WAN1, 4 HQ-WAN2).
  Health checks (names without "-", FortiOS refuses it): **SLA_INET** ping 8.8.8.8 members 1 2; **SLA_HQ** ping 10.1.0.1 members 3 4;
  interval 2000 ms, probe-timeout 2000 ms, failtime 2 (dead in ~4 s, < 5 s for T2), recoverytime 3;
  SLA: **packet loss ≤ 5 %** (the reliable criterion), latency ≤ 2000 ms, jitter ≤ 1000 ms.
  Routes (2/3): default → ZN-INET; 10.1.0.0/16 → ZN-VPN. Rule 1 `A1-to-HQ` mode sla, SLA_HQ, priority members 3 then 4.
  Policies (3/3): `A1-to-Internet` port3 → ZN-INET (HTTP/HTTPS/DNS/PING, NAT, replaces `LAN-to-WAN-temp`),
  `A1-to-HQ` port3 → ZN-VPN, `HQ-to-A1` ZN-VPN → port3 (no NAT, all logged).
- **Consequence:** T3 degrades WAN1 with **loss** (20 %) instead of delay (`tests/t3-netem.sh`). Report: SLA chosen on loss because the lab
  WAN latency is not representative.
- **Rollback:** snapshot `pre-sdwan` (FG-A1).
- **Update 2026-12-13 (health-check fix):** the SLA_HQ probe must use the LAN address of FG-A1 as source, otherwise the probe
  is sent from the wrong address and never reaches 10.1.0.1. Applied on FG-A1: `set source "10.2.10.1"` in the `SLA_HQ` health-check.
  Verify with `diagnose sys sdwan health-check`. Config shared by Niama (T2 proof on both sides).

## D043 — 2026-12-08 — SOC: Wazuh Cloud (managed, 14-day trial) instead of the SRV-WAZUH OVA
- **Context:** on Niama's PC the Wazuh OVA never kept indexer, manager and dashboard running at the same time (resources).
  Alternatives considered: fix the OVA (8 GB / indexer heap 1 GB), manager-only install, OVA on Machine 2, Wazuh Cloud.
- **Decision:** **Wazuh Cloud** (wazuh.com/cloud, profile Small, nearest region). Free **14-day** trial, no credit card; an agent must be
  enrolled within 4 days; the environment is **deleted at expiry** unless billing is added → start the trial so that it covers the
  rehearsal (12/12) **and the defence day (Fri 18/12/2026)** → trial start **Thu 10/12**, expiry 24/12. Credentials only in `C:\ISO\lab-passwords.txt`.
- **Architecture changes:** agents (LXC-DNS, VM-CLOUD-WEB, SRV-AD, SRV-WEB-DMZ…) connect **outbound over the Internet** to the cloud
  environment (TCP 1514/1515), not to 10.1.20.20 through the tunnels. Firewall syslog (OPNsense + Suricata, FG-HQ, FW-HQ, FG-A1) is not
  sent straight to the cloud: a **local Linux relay per site** (rsyslog UDP 514 → file → `<localfile>` of its agent). Active response
  (T7) unchanged: executed by the agent. Flow matrix: "agents → Wazuh" becomes "agents → Internet TCP 1514/1515".
- **Limits (report):** logs leave the lab over the Internet (lab data only); dependency on the trial window and on Internet on demo day.
- SRV-WAZUH VM (10.1.20.20) no longer needed. The cloud provider choice for the web app becomes **D044**.

## D044 — 2026-12-11 — Cloud: Microsoft Azure (Azure for Students), one VM for the web app, WAF and GW-CLOUD
- **Context:** the cloud part (EF9, ES7, T5, T8) needs a public VM, zero budget, ready before the rehearsal (12/12) and the defence (18/12).
  Candidates: Oracle Cloud Always Free (2 VMs, sign-up often refused or slow), Google Cloud (1 e2-micro always free), AWS/Azure.
- **History (11/12):** Google Cloud (one e2-micro in a US region, VPC 10.10.0.0/16) was chosen first, tried, then **abandoned** the same day.
- **Decision:** **Microsoft Azure**, subscription **Azure for Students**. Resource group **`rg-tradewind-cloud`**, region **Sweden Central**
  (allowed by the student subscription), VNet **`vnet-tradewind-cloud` 10.10.0.0/16**, subnet **`snet-web` 10.10.1.0/24**, one Linux VM
  **VM-CLOUD-WEB**, private IP **10.10.1.10** (static). The same VM runs the web app, Nginx + ModSecurity + OWASP CRS (WAF) **and**
  strongSwan (**GW-CLOUD role**, HQ–Cloud tunnel, D039 DES, NAT-T) — no separate GW-CLOUD VM (the former 10.10.1.4 is dropped), no Azure
  route table entry needed.
- **NSG:** inbound TCP 22 from Meriem's public IP only, TCP 80/443 from anywhere, UDP 500/4500 for the tunnel.
- **Consequences:** `shared/tunnel-sheets/hq-cloud.md`: GW-CLOUD = VM-CLOUD-WEB (10.10.1.10), selectors 10.1.20.0/24 ↔ 10.10.1.0/24.
  Niama needs no Azure account: Meriem gives her the VM public IP (tunnel sheet) and the PSK (privately). The VM's Wazuh agent goes
  straight to Wazuh Cloud (D043). Details and deletion procedure: `cloud/README.md`.
- **Limits (report):** one VM = gateway and application on the same host (no separation); delete the resource group after the defence.

## D045 — 2026-12-13 — T7 target: dedicated test account on VM-CLOUD-WEB (Option C)
- **Context:** T7 was planned against SRV-WEB-DMZ (test policy `KALI-to-DMZ-ssh-test`). That is not feasible with the FortiGate
  trial licence (3 policies) and the flow matrix (section 5 of `CLAUDE.md`).
- **Decision:** a dedicated test account `testuser-t7` on VM-CLOUD-WEB. Password authentication is allowed **only** for this account
  (`Match User testuser-t7` block in `sshd_config`). `labadmin` stays key-only. Hydra runs from Kali against that account and must find
  no password. The account password stays local only (D025), never in the repo.
- **Consequences:** password authentication is enabled on VM-CLOUD-WEB for one account until the cleanup is done. Cleanup = remove the
  `Match` block, restart sshd, delete `testuser-t7`. Expected detections: Wazuh rule 5763 (brute force) and rule 651 (`firewall-drop`
  active response).
- **Rollback:** same as the cleanup above.

## D046 — 2026-12-13 — T1 scope: the cloud tunnel is proven by T5
- **Context:** T1 = all tunnels up. Branch 1 and branch 2 were proven on 07/12. The HQ–Cloud tunnel was planned as a separate T1 check.
- **Decision:** the cloud part of T1 is proven by T5 (IPsec ESTABLISHED on VM-CLOUD-WEB and FG-HQ, plus traffic through it). No separate
  T1 captures for the cloud.
- **Consequences:** `tests/results/T1/` keeps the branch evidence only.

## D047 — 2026-12-14 — Bonus: nomad remote-access VPN with WireGuard on OPNsense branch 2 (T11)
- **Context:** the specification asks for remote access for mobile users (SSL VPN). It is not possible on the FortiGate trial licence
  (no SSL VPN in practice, 3-policy cap). The W4 plan says "no new network/security configuration"; this is an explicit exception,
  chosen by Meriem on 14/12 to cover the gap.
- **Decision:** WireGuard remote-access VPN on OPNsense branch 2 (native in 26.7). Server 10.9.0.1/24 on wg0 (interface WG-NOMAD),
  UDP 51820 on WAN 203.0.113.30. One peer: the nomad user at 10.9.0.2/32. Least privilege: the WG-NOMAD interface only allows TCP
  80/443 to LXC-WEB 10.3.20.10; everything else hits the default deny.
- **Client = Kali (192.0.2.100):** it is the only host on the Internet side. The report states that access depends on the WireGuard
  key pair, not on the OS: Kali plays an authorised nomad user here, separate from its attacker role in T6–T8. PC-A2 was rejected
  (already inside B2_LAN, so it proves nothing); a new LXC was rejected (only ~7 GB free on PVE local-lvm).
- **Not SSL VPN:** WireGuard is a layer-3 VPN (Curve25519, ChaCha20-Poly1305, BLAKE2s), not TLS. The report presents it as a functional
  substitute for the SSL VPN requirement, with that difference stated.
- **Secrets:** private keys only on OPNsense and in Kali `/etc/wireguard/wg0.conf` (600). Never in the repo or screenshots (D025).
- **Rollback:** disable the instance and the global "Enable WireGuard" toggle, delete the two rules, unassign opt4; or roll back to the
  Proxmox snapshot `pre-wireguard-20261214` of VM 100.

## Open decisions (updated 2026-12-11)
- ~~Defence date~~ → **Fri 18/12/2026** (given 08/12); Wazuh Cloud trial starts **Thu 10/12** (D043).
- **HQ syslog relay host** (D043): small Debian VM in SERVERS (recommended) or SRV-WEB-DMZ — Niama.
- Wazuh Cloud trial: can the manager configuration be edited (T7 active response)? If not → fail2ban fallback, documented.
- FG-A1 syslog → HQ relay through the tunnel (optional, D043) — to test in a joint session.
- ~~D044 — cloud provider~~ → Microsoft Azure (Azure for Students), one VM VM-CLOUD-WEB 10.10.1.10 = GW-CLOUD (D044, 11/12). Still open: which HQ WAN carries the HQ–Cloud tunnel (sheet `shared/tunnel-sheets/hq-cloud.md`).
- T10 scope: CLAUDE.md and the PDF say "read-only admin cannot change config (+ MFA)"; the scenario brief also linked SSL VPN to T10. The scenario currently covers both under T10.
- T7 target path: how KALI reaches SSH on SRV-WEB-DMZ (test-only policy `KALI-to-DMZ-ssh-test`, source 192.0.2.100 only).
- ~~SSL VPN port and client pool~~ → replaced by the WireGuard nomad VPN on OPNsense branch 2 (D047): UDP 51820, pool 10.9.0.0/24.
- NTP for hosts behind the firewalls (D013): either add a flow "servers/devices → 203.0.113.1 UDP 123" (not in the CLAUDE.md section 5 matrix today), or let them sync from their gateway firewall / SRV-AD (domain time) which syncs from INET-RTR. (FG-A1 already serves NTP to its DHCP clients with `ntp-service local`.)
- Resolved since: IKE proposals = IKEv2 `des-sha256` DH 14 (tunnel sheets, EVAL licence); OPNsense WAN2 not used — branch 2 keeps one WAN
  203.0.113.30, B2-WAN2 goes to FG-HQ port2 (D040); FG-A1 `LAN-to-WAN-temp` replaced (D042); HQ transit = VMnet19 (Niama's checklist).
- D030 details to confirm with Niama: FW-HQ-02 and CARP VIP addresses (transit .3/.4, zones .2/.3), FG-HQ route/policy budget, supervisor approval of OPNsense HA instead of FortiGate HA.
