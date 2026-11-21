# Debian standard for the lab (both members)

Every Debian VM in the project follows this standard, so that Meriem's and Niama's machines behave the same way.
**Part A is identical for every Debian VM. Part B gives the network settings of each VM (they differ by role).**

Debian VMs in the project:

| VM | Owner / machine | Role |
|---|---|---|
| INET-RTR | Meriem — Machine 2 | Simulated Internet router (WAN1, WAN2, attacker, NAT, NTP) |
| PC-A1 | Meriem — Machine 2 | Test client, branch 1 |
| ZT-BRIDGE | Niama — Machine 1 | ZeroTier bridge for VMnet2 / VMnet3 |
| SRV-WEB-DMZ | Niama — Machine 1 | Web server in the HQ DMZ |
| PC-HQ (if Linux) | Niama — Machine 1 | Test client, HQ users LAN |

> Never write passwords in this file or anywhere in the repo. Each member keeps them in `C:\ISO\lab-passwords.txt` (outside Git) or a password manager.

---

## Part A — Common base (same for every Debian VM)

### A1. Image
- **Debian 13 (trixie) netinst amd64**: `debian-13.7.0-amd64-netinst.iso`, stored in `C:\ISO` (outside the repo).

### A2. VMware settings when creating the VM
- *Fichier → Nouvelle machine virtuelle → Typique* → ISO above → **Linux / Debian 13.x 64 bits** (or 12.x if 13 is not listed).
- VM name = the name in the table above (e.g. `INET-RTR`). Location: `Documents\Virtual Machines\<NAME>` (outside the repo).
- Disk: **stored as a single file**. Size and RAM: see Part B.
- *Personnaliser le matériel*: set the network cards **in the order given in Part B** (the order decides the Linux names `ens33`, `ens34`…). Remove *Carte son* and *Imprimante*.

### A3. Installer answers
Boot menu: choose **Install** (text mode). If you wait more than 20 s, speech synthesis starts: restart the VM. If *Graphical install* gives a black screen, use *Install*.

| Screen | Answer |
|---|---|
| Language | English (recommended) or Français |
| Location | other → Africa → **Morocco** (sets the time zone) |
| Locale (if asked) | en_US.UTF-8 (English) or fr_FR.UTF-8 (French) |
| Keyboard | the layout of **your own** keyboard (Français AZERTY…) |
| Primary network interface | the **NAT** card if the VM has one, otherwise the first card (it may fail to get DHCP: choose *Do not configure the network now* and continue) |
| Hostname | lowercase VM name: `inet-rtr`, `pc-a1`, `zt-bridge`, `srv-web-dmz`, `pc-hq` |
| Domain name | **empty** |
| Root password | **empty** (root disabled, the user gets `sudo`) |
| User | full name and login = the owner's first name: `meriem` or `niama` |
| User password | lab password (not equal to the login, not in the T7 wordlist), saved in `C:\ISO\lab-passwords.txt` |
| Partitioning | Guided – use entire disk → the only disk → All files in one partition → Finish → **Yes** |
| Scan another media | No |
| Mirror | France → **deb.debian.org** → proxy empty |
| Popularity contest | No |
| **Software selection** | ❌ all desktop environments (Debian desktop, GNOME…) · ✅ **SSH server** · ✅ **standard system utilities** |
| GRUB | Yes → `/dev/sda` |

### A4. After the first boot (every VM)
Log in with your user, then:

```bash
# Common tools
sudo apt update && sudo apt install -y chrony tcpdump curl

# Same time zone everywhere (Wazuh needs aligned clocks)
sudo timedatectl set-timezone Africa/Casablanca

# Check
timedatectl          # Time zone: Africa/Casablanca, NTP service: active
hostnamectl          # Static hostname = name from the table
```

**Identify the network cards** (the order in VMware gives the Linux name, check with the MAC):
```bash
ip -br link          # shows ens33, ens34… with their MAC addresses
```
Compare with VMware: VM settings → each *Carte réseau* → *Avancé…* → MAC address.

**Time synchronisation (NTP)**: every VM except INET-RTR uses the lab clock on INET-RTR (`203.0.113.1`), with the Internet pool as a fallback while the lab link is not ready:
```bash
echo -e "server 203.0.113.1 iburst prefer\npool 2.debian.pool.ntp.org iburst" | sudo tee /etc/chrony/conf.d/lab.conf
sudo systemctl restart chrony
chronyc sources      # 203.0.113.1 appears once the WAN / ZeroTier link works
```

**Administration from Windows (copy/paste works there):**
```powershell
ssh <user>@<IP of the VM>
```

### A5. Rules
- Configuration files that matter are copied into the repo (`machine1/<vm>/` or `machine2/<vm>/`), **without passwords**.
- Take a **snapshot** when the VM works ("base-ok"), and before any risky change. Keep 1–2 snapshots per VM.
- Network config is done in `/etc/network/interfaces` (Debian's default with the netinst image). Apply with `sudo systemctl restart networking` or a reboot.

---

## Part B — Settings per VM

### B1. INET-RTR (Meriem, Machine 2) — simulated Internet
- 1 vCPU · 1 GB RAM · 10 GB disk
- Cards, in this order: **VMnet2, VMnet3, VMnet4, NAT**

| Linux name | VMware network | Role | Address |
|---|---|---|---|
| ens33 | VMnet2 | WAN1 | 203.0.113.1/24 |
| ens34 | VMnet3 | WAN2 | 198.51.100.1/24 |
| ens35 | VMnet4 | Attacker network | 192.0.2.1/24 |
| ens36 | VMnet8 (NAT) | Real Internet + SSH from Windows | DHCP |

Extra on this VM only: `nftables` (NAT masquerade out of ens36), `net.ipv4.ip_forward=1`, chrony **server** for the lab (`allow 203.0.113.0/24`, `198.51.100.0/24`, `192.0.2.0/24`). Full files in `machine2/inet-router/`.
Later (ZeroTier, day 3): bridges `br-wan1` (ens33 + ZeroTier WAN1) and `br-wan2` (ens34 + ZeroTier WAN2) take over 203.0.113.1 and 198.51.100.1.

### B2. PC-A1 (Meriem, Machine 2) — branch 1 client
- 1 vCPU · 512 MB RAM · 5 GB disk
- Card: **VMnet14** only → `ens33`, **DHCP** from FG-A1 (10.2.10.100–200, gateway 10.2.10.1)

```
auto ens33
iface ens33 inet dhcp
```
During install there is no DHCP yet: choose *Do not configure the network now*; install packages once FG-A1 is up (or add a temporary NAT card for the install, then remove it).

### B3. ZT-BRIDGE (Niama, Machine 1) — ZeroTier bridge
- 1 vCPU · 512 MB RAM · 8 GB disk
- Cards, in this order: **VMnet2, VMnet3, NAT**

| Linux name | VMware network | Role | Address |
|---|---|---|---|
| ens33 | VMnet2 | WAN1 (bridged to ZeroTier WAN1) | **none** |
| ens34 | VMnet3 | WAN2 (bridged to ZeroTier WAN2) | **none** |
| ens35 | VMnet8 (NAT) | Internet for ZeroTier + SSH from Windows | DHCP |

Bridges `br-wan1` = ens33 + ZeroTier WAN1, `br-wan2` = ens34 + ZeroTier WAN2, **without IP** (pure Layer-2 extension). Meriem gives the ZeroTier network IDs and authorises the VM. Config files in `machine1/zerotier-bridge/`.
NTP: this VM has no address on WAN1, so it keeps the Internet pool only (no `203.0.113.1` line).

### B4. SRV-WEB-DMZ (Niama, Machine 1) — DMZ web server
- 1 vCPU · 1 GB RAM · 10 GB disk
- Card: **VMnet12** only (or Niama's mapped VMnet for the DMZ) → `ens33`

```
auto ens33
iface ens33 inet static
    address 10.1.30.10/24
    gateway 10.1.30.1
    dns-nameservers 10.1.20.10
```
Extra: `sudo apt install -y nginx`. No Internet until FG-HQ-01 routes the DMZ (for the install: temporary NAT card, then remove it).

### B5. PC-HQ (Niama, Machine 1, if Linux) — HQ client
- 1 vCPU · 1 GB RAM · 8 GB disk
- Card: **VMnet10** only (or Niama's mapped VMnet for the users LAN) → `ens33`, **DHCP** from SRV-AD through the FortiGate relay (10.1.10.100–200, gateway 10.1.10.1, DNS 10.1.20.10)

```
auto ens33
iface ens33 inet dhcp
```

---

## Quick checklist for any new Debian VM
- [ ] Created from `debian-13.7.0-amd64-netinst.iso`, cards in the order of Part B
- [ ] Hostname, user and no desktop as in A3; root password empty
- [ ] `chrony tcpdump curl` installed, time zone Africa/Casablanca
- [ ] Cards identified with `ip -br link` + MAC
- [ ] Network config from Part B applied and tested (`ip -br addr`, `ping` gateway)
- [ ] NTP configured (A4)
- [ ] Config copied to the repo (no passwords), password saved in `C:\ISO\lab-passwords.txt`
- [ ] Snapshot "base-ok"
