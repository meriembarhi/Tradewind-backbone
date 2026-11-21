# Debian standard for the lab (common to both members)

Every Debian VM in the project, on Meriem's machine and on Niama's machine, follows these rules.
Settings that depend on a VM's role (network cards, IP addresses, RAM, disk) are **not** here: they are in each member's plan and in `machine1/` or `machine2/`.

> Never write passwords in this file or anywhere in the repo. Each member keeps them in `C:\ISO\lab-passwords.txt` (outside Git) or a password manager.

---

## 1. Image
- **Debian 13 (trixie) netinst amd64**: `debian-13.7.0-amd64-netinst.iso`, stored in `C:\ISO` (outside the repo).

## 2. Creating the VM in VMware
- *Fichier → Nouvelle machine virtuelle → Typique* → the ISO above → **Linux / Debian 13.x 64 bits** (or 12.x if 13 is not listed).
- VM name = the device name from the plan in capitals (e.g. `INET-RTR`, `SRV-WEB-DMZ`).
- Location: `Documents\Virtual Machines\<NAME>` (outside the repo).
- Disk **stored as a single file**.
- *Personnaliser le matériel*: remove *Carte son* and *Imprimante*. Add the network cards **in the order given by the plan** (the order decides the Linux names `ens33`, `ens34`…).

## 3. Installer answers
Boot menu: choose **Install** (text mode).
- If you wait more than 20 s, speech synthesis starts: restart the VM.
- If *Graphical install* gives a black screen, use *Install*.

| Screen | Answer |
|---|---|
| Language | English (recommended) or Français |
| Location | other → Africa → **Morocco** (sets the time zone) |
| Locale (if asked) | en_US.UTF-8 (English) or fr_FR.UTF-8 (French) |
| Keyboard | the layout of **your own** keyboard |
| Hostname | device name in lowercase (e.g. `inet-rtr`, `srv-web-dmz`) |
| Domain name | **empty** |
| Root password | **empty** (root disabled, the user gets `sudo`) |
| User | full name and login = **`labadmin`** (same neutral admin account on every lab VM, both machines; the Debian installer refuses `admin`) |
| User password | lab password: not equal to the login, not in the T7 wordlist; saved in `C:\ISO\lab-passwords.txt` |
| Partitioning | Guided – use entire disk → the only disk → All files in one partition → Finish → **Yes** |
| Scan another media | No |
| Mirror | France → **deb.debian.org** → proxy empty |
| Popularity contest | No |
| **Software selection** | ❌ all desktop environments · ✅ **SSH server** · ✅ **standard system utilities** |
| GRUB | Yes → `/dev/sda` |

## 4. After the first boot
```bash
# Common tools
sudo apt update && sudo apt install -y chrony tcpdump curl

# Same time zone everywhere (Wazuh needs aligned clocks)
sudo timedatectl set-timezone Africa/Casablanca

# Checks
timedatectl          # Time zone: Africa/Casablanca, NTP service: active
hostnamectl          # Static hostname = device name in lowercase
ip -br link          # network cards (ens33, ens34…) with their MAC addresses
```
Match each card with VMware: VM settings → *Carte réseau* → *Avancé…* → MAC address.

## 5. Time (NTP)
- Every lab device uses the **Africa/Casablanca** time zone.
- The lab clock is **INET-RTR at `203.0.113.1`**. Every Debian VM that can reach it uses it, with the Internet pool as a fallback:
```bash
echo -e "server 203.0.113.1 iburst prefer\npool 2.debian.pool.ntp.org iburst" | sudo tee /etc/chrony/conf.d/lab.conf
sudo systemctl restart chrony
chronyc sources
```

## 6. Network configuration method
- Debian's default file: `/etc/network/interfaces` (the netinst image uses ifupdown).
- Apply changes with `sudo systemctl restart networking` or a reboot.
- Check with `ip -br addr` and a `ping` to the gateway.

## 7. Administration
- From Windows PowerShell (copy/paste works there): `ssh labadmin@<IP of the VM>`.
- Exception: INET-RTR was installed before this rule with the user `meriem` (kept as is).
- Never enable password SSH access on an address reachable from Kali unless the test requires it.

## 8. Rules
- Configuration files that matter are copied into the repo (`machine1/<vm>/` or `machine2/<vm>/`), **without passwords**.
- **Snapshot** when the VM works ("base-ok") and before any risky change; keep 1–2 snapshots per VM.
- Language of the system: English recommended (error messages are easier to search).

---

## Checklist for any new Debian VM
- [ ] Created from `debian-13.7.0-amd64-netinst.iso`, sound card and printer removed, cards in the plan's order
- [ ] Hostname = device name in lowercase, user = `labadmin`, root password empty, no desktop, SSH server
- [ ] `chrony tcpdump curl` installed, time zone Africa/Casablanca
- [ ] Cards identified with `ip -br link` + MAC
- [ ] NTP configured (section 5)
- [ ] Config copied to the repo (no passwords), password saved in `C:\ISO\lab-passwords.txt`
- [ ] Snapshot "base-ok"
