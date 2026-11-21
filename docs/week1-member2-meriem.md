# Week 1 — Member 2 (Meriem) — Machine 2: Internet, Branch 1, Branch 2, Attacker

**Goal of the week:** the simulated Internet works, branch 1 (FG-A1) and branch 2 (OPNsense on Proxmox) are
installed with their addresses, the Kali VM is on the attacker network, and everything can ping FG-HQ-01 (203.0.113.10)
on Niama's machine through ZeroTier.
**Week 1 milestone (specifications §11):** *all sites communicate with the Internet router* — and the router is yours,
so **build it first**: everyone depends on it.

Format of each task: **What → How → Why → Done when**.
Tick the boxes as you go and push this file to Git at the end of each day.
Ask Claude Code for the detailed commands of any step: *"I'm Meriem, Member 2. Help me with task X of docs/week1-member2-meriem.md."*

**Disk:** ~106 GB free on C: after cleanup; Machine 2 needs ≈ 50 GB including the Kali VM. ISOs in `C:\ISO`. The external D: disk is not used (decision D010).
**RAM budget:** INET router 1 GB · FG-A1 2 GB · PC-A1 0.5 GB · Proxmox 6 GB ≈ **9.5 GB**, plus Kali VM ≈ 2 GB (only switch it on for tests).

---

## Day 1 — Prepare the PC and the accounts

Images go in **`C:\ISO`** (outside the Git repo).

- [x] **1. Free disk space on C: (target ≥ 40 GB free)** — done 2026-11-21: ~100 GB free
  - How: Settings → System → Storage → Temporary files; delete old VMs you won't use (old ABbank lab, old pfSense); admin PowerShell: `Dism /Online /Cleanup-Image /StartComponentCleanup`. Check with `Get-PSDrive C`.
  - Why: your VMs plus 1–2 snapshots each need ~30 GB; a full disk corrupts VMs.

- [x] **2. Boot into the "Lab" entry and check nested virtualization** — done: "Windows - Lab EVE-NG", VBS = 0
  - How: restart, choose *Windows - Lab EVE-NG / Lab VMware*. In PowerShell:
    `(Get-CimInstance -Namespace root\Microsoft\Windows\DeviceGuard -ClassName Win32_DeviceGuard).VirtualizationBasedSecurityStatus` → must be **0**. Full guide: `docs/setup-nested-virtualization.md`.
  - Why: Proxmox (branch 2) is a hypervisor inside VMware; it only works if Windows' own hypervisor is off.

- [ ] **3. Accounts** — Fortinet ✅ (university email) · ZeroTier ☐
  - How: Fortinet support account (support.fortinet.com) and a ZeroTier account (my.zerotier.com).
  - Why: Fortinet = FortiGate image + licence for FG-A1. ZeroTier = the link between your machine and Niama's.

- [x] **4. Download the images to C:\ISO** — done: FortiGate 7.4.13 b2933 (.ovf), Debian 13.7.0 netinst, Proxmox VE 9.2-1, OPNsense 26.7
  - FortiGate-VM **7.4.13** for VMware: **`FGT_VM64-v7.4.13.M-build2933-FORTINET.out.ovf.zip`** ("New deployment of FortiGate for VMware", Fortinet portal → Support → **VM Images** → FortiGate → VMware ESXi). Same file as Niama. Not the `FFW_` files (FortiFirewall) nor the `.out` "Upgrade" files. Unzip it in `C:\ISO\FortiGate-7.4.13`.
  - Debian 13 netinst (router, PC-A1) · Proxmox VE ISO · OPNsense ISO (amd64, dvd)
  - Why 7.4: SSL VPN (EF10, on FG-HQ) is removed in 7.6.3+ and 8.0; both FortiGates stay on the same version for IPsec / SD-WAN.
  - Kali: no download — you reuse your **existing Kali VM** (task 14, decision D010).

---

## Day 2 — VMware networks + the Internet router (top priority)

- [x] **5. Create the virtual networks** (VMware → Edit → Virtual Network Editor, as administrator) — done

  | VMnet | Use | Type | DHCP | Host adapter |
  |---|---|---|---|---|
  | VMnet1 | Administration 10.99.0.0/24 | Host-only | **Off** | **On**, host IP 10.99.0.1 |
  | VMnet2 | WAN1 203.0.113.0/24 | Host-only | Off | **Off** |
  | VMnet3 | WAN2 198.51.100.0/24 | Host-only | Off | Off |
  | VMnet4 | Attacker 192.0.2.0/24 | Host-only | Off | Off |
  | VMnet14 | Branch 1 LAN 10.2.10.0/24 | Host-only | Off | Off |

  - VMnet8 (NAT) stays as VMware created it (192.168.87.0/24 on this PC; it may differ on Niama's PC — D014).
  - VMware Workstation only offers VMnet0–VMnet19 (D015); all numbers above fit.
  - Why: each VMnet is a virtual switch. DHCP is off because your devices give the addresses. The host adapter is only on VMnet1 so your PC administers devices without being inside the other networks.

- [ ] **6. Install INET-RTR (Debian 13, no desktop)** — 🔄 installed; forwarding, NAT, chrony server, tests, snapshot remaining
  - How: 1 vCPU, 1 GB RAM, 10 GB disk, 4 adapters in this order (Debian names them **ens33–ens36**, D017): ens33 = VMnet2, ens34 = VMnet3, ens35 = VMnet4, ens36 = **NAT** (VMnet8).
    Static addresses: ens33 **203.0.113.1/24**, ens34 **198.51.100.1/24**, ens35 **192.0.2.1/24**, ens36 = DHCP.
    Enable routing (`net.ipv4.ip_forward=1`) and NAT out of ens36 with nftables (masquerade). Install `chrony` and make it the **lab NTP server** (D013), timezone `Africa/Casablanca`; `iproute2` (tc netem) is included.
    Files and apply/verify/rollback steps: `machine2/inet-router/README.md`.
  - Why: this VM *is* the Internet of the lab: it links WAN1, WAN2 and the attacker network, and gives real Internet access (needed for FortiGate licence activation and the cloud tunnel). Later you'll inject latency/loss here with `tc netem` (tests T2, T3).
  - Done when: from the router, `ping 1.1.1.1` works and `ip a` shows the 4 addresses. Save the config files to `machine2/inet-router/`.

---

## Day 3 — ZeroTier link + FG-A1

- [ ] **7. 👥 ZeroTier between the two machines**
  - How: in ZeroTier Central create **2 networks** (WAN1, WAN2), disable *Auto-Assign IPs*. On INET-RTR install ZeroTier and join both. Authorise the members and tick **Allow Ethernet Bridging** for INET-RTR and Niama's bridge VM. On INET-RTR create `br-wan1` = ens33 + ZeroTier WAN1 interface (the IP **203.0.113.1** moves to `br-wan1`) and `br-wan2` = ens34 + ZeroTier WAN2 interface (IP **198.51.100.1**). Share the network IDs with Niama.
  - Why: ZeroTier carries Ethernet (Layer 2), so VMnet2/VMnet3 on both PCs behave like one switch over the Internet. The addressing plan stays identical.
  - Done when: **FG-HQ-01 (203.0.113.10) answers your router's ping** — test together.

- [ ] **8. Import and license FG-A1**
  - How: open the FortiGate `.ovf`, name `FG-A1`, 1 vCPU, 2 GB. Adapters: port1 = VMnet2, port2 = VMnet3, port3 = VMnet14, port4 = VMnet1. Log in (`admin`, empty password → new password), activate the licence (it reaches the Internet through your router), run `get system status`.
  - Why: the licence is one per Fortinet account and very limited — note exactly what it allows in `docs/decisions.md` (interfaces, policies, SD-WAN, VPN). This decides whether the project needs an academic licence.

- [ ] **9. Configure FG-A1**
  - How (CLI, extract):
    ```
    config system global
        set hostname FG-A1
    end
    config system interface
        edit port1
            set ip 203.0.113.20 255.255.255.0
            set allowaccess ping
        next
        edit port2
            set ip 198.51.100.20 255.255.255.0
            set allowaccess ping
        next
        edit port3
            set ip 10.2.10.1 255.255.255.0
            set allowaccess ping
        next
        edit port4
            set ip 10.99.0.21 255.255.255.0
            set allowaccess ping https ssh
        next
    end
    config router static
        edit 1
            set gateway 203.0.113.1
            set device port1
        next
    end
    config system dhcp server
        edit 1
            set interface port3
            set default-gateway 10.2.10.1
            set netmask 255.255.255.0
            set dns-service default
            config ip-range
                edit 1
                    set start-ip 10.2.10.100
                    set end-ip 10.2.10.200
                next
            end
        next
    end
    ```
  - Why: addresses from §8.2; the branch has its own DHCP (EF11); admin only on the admin network (ES9). SD-WAN with the 2 links comes in week 2.
  - Done when: `https://10.99.0.21` opens from your PC; config saved in `machine2/fg-a1/`.

- [ ] **10. PC-A1 (minimal Linux)**
  - How: Debian 13 netinst without desktop, 1 vCPU, 512 MB, 5 GB, adapter on VMnet14, DHCP, timezone Africa/Casablanca. Add one temporary policy on FG-A1: port3 → port1, NAT on, to test Internet access.
  - Why: a test user for branch 1, without the 20 GB of a Windows VM.
  - Done when: PC-A1 gets 10.2.10.1xx and pings 10.2.10.1 and 203.0.113.1.

---

## Day 4 — Proxmox + OPNsense (branch 2)

- [ ] **11. Proxmox VM**
  - How: VM `PVE`, 2 vCPU, 6 GB RAM, 40 GB thin disk, **Processors → tick "Virtualize Intel VT-x/EPT or AMD-V/RVI"**. Adapters: VMnet1 (management) and VMnet2 (WAN for OPNsense). Install Proxmox, management IP **10.99.0.30/24**.
    In Proxmox create the bridges: `vmbr0` = management (VMnet1), `vmbr1` = WAN (VMnet2 adapter), `vmbr2` = LAN 10.3.10.0/24 (no physical port), `vmbr3` = SERVERS 10.3.20.0/24 (no physical port).
    Check inside Proxmox: `egrep -c '(vmx|svm)' /proc/cpuinfo` > 0.
  - Why: branch 2 shows a second virtualization platform and a second firewall vendor. vmbr2/vmbr3 are internal switches that only exist inside Proxmox.
  - Done when: the Proxmox web UI opens at `https://10.99.0.30:8006`.

- [ ] **12. OPNsense VM inside Proxmox**
  - How: upload the OPNsense ISO to Proxmox, VM with 1 vCPU, 2 GB, 16 GB, network cards on vmbr1, vmbr2, vmbr3, vmbr0. Assign: WAN = **203.0.113.30/24** (gateway 203.0.113.1), LAN = **10.3.10.1/24**, SERVERS = **10.3.20.1/24**, ADMIN = **10.99.0.31/24**. DHCP on LAN: .100 to .200.
  - Why: OPNsense is the branch 2 firewall; in week 2 it builds an IPsec tunnel with a FortiGate (multi-vendor interoperability, §2.2).
  - Done when: the OPNsense web UI opens at `https://10.99.0.31` and OPNsense pings 203.0.113.1.

---

## Day 5 — LXC containers, Kali VM, milestone

- [ ] **13. LXC containers in Proxmox**
  - How: download a Debian template in Proxmox, create `LXC-WEB` (10.3.20.10/24, gw 10.3.20.1, nginx), `LXC-DNS` (10.3.20.11/24, gw 10.3.20.1, a DNS server such as `bind9` or `unbound`), `PC-A2` (on vmbr2, DHCP). 1 vCPU, 256–512 MB, 2–4 GB each.
  - Why: containers share the Proxmox kernel → very light (§3: "VM and LXC containers"). LXC-DNS will also host a Wazuh agent later.
  - Done when: PC-A2 gets 10.3.10.1xx; LXC-WEB answers `curl http://10.3.20.10` from PC-A2 (after an OPNsense rule).

- [ ] **14. Configure the Kali VM (attacker)**
  - How: shut down your existing Kali VM and move its folder to C: (VMware → File → Open the `.vmx` from the new place, answer **"I moved it"** so it keeps its MAC addresses). Settings: **one network adapter only, on VMnet4** (remove any NAT/bridged adapter so it can't reach your real network). 2 GB RAM is enough. In Kali, set a static address on that adapter (NetworkManager or `/etc/network/interfaces`): IP **192.0.2.100/24**, gateway **192.0.2.1**, DNS 192.0.2.1 or none. Check `nmap`, `hydra` and `sqlmap` are installed (`sudo apt install nmap hydra sqlmap` while the router gives Internet access). Snapshot it ("kali-lab-ok").
  - Why: the attacker must sit at its planned address on its own network (VMnet4 → INET-RTR `ens35`), outside every site, so the T6–T8 attacks cross the firewalls like a real Internet attacker. One adapter on VMnet4 only keeps the attack tools inside the isolated lab.
  - Done when: from Kali, `ip -br addr` shows 192.0.2.100/24, `ip route` shows `default via 192.0.2.1`, and `ping 192.0.2.1` works.
  - Note: the small test wordlist for Hydra (test T7) is in the repo at `machine2/kali/wordlists/passwords.txt`. Copy it to Kali before T7 (no real passwords in it).

- [ ] **15. 👥 Milestone test with Niama**
  - From INET-RTR: `ping 203.0.113.10` (FG-HQ-01), `ping 203.0.113.20` (FG-A1), `ping 203.0.113.30` (OPNsense).
  - From FG-A1: `execute ping 203.0.113.10`.
  - Done when: all answer. Write the result in `docs/progress.md`.

- [ ] **16. End of week**
  - Snapshot each VM ("week1-ok") — keep only 1–2 snapshots per VM for disk space. Export configs to `machine2/`, update `docs/progress.md`, push.

---

## Concepts to learn this week (≈ 1 h/day, ask Claude Code to explain with your own addresses)
- Linux networking: `ip addr`, `ip route`, IP forwarding, NAT (nftables masquerade)
- Bridges (Linux `br-*`, Proxmox `vmbr*`) and why ZeroTier is Layer 2
- FortiGate basics: interfaces, `allowaccess`, static routes, DHCP server, policies
- Hypervisors, nested virtualization, VMs vs containers (LXC)
- OPNsense basics: interfaces, gateways, rules
