# OPNsense — branch 2 firewall (Machine 2, Meriem)

OPNsense **26.7**, installed on **UFS**, as Proxmox **VM 100** inside PVE (`machine2/proxmox-lxc/README.md`).
Role: branch 2 firewall (LAN + SERVERS), IPsec peer of FG-HQ in week 2 (`shared/tunnel-sheets/`).
No secret in this folder: the root password stays in `C:\ISO\lab-passwords.txt` (D025). Set passwords over SSH / web UI, not in the console (US keymap — D035).

**Status (2026-11-22): configured and tested.** Web GUI: **https://10.99.0.31** from the ADMIN network (10.99.0.0/24, e.g. Windows host 10.99.0.1).

## VM 100
| Setting | Value |
|---|---|
| CPU | 1 vCPU, type **`x86-64-v2-AES`** (never `host` — D031) |
| RAM | 2 GB (3 GB only during the install) |
| Disk | 16 GB on `local-lvm`, boot from `scsi0` |
| ISO | removed after install |
| Start at boot | `onboot=1` (`qm set 100 --onboot 1`) |

## Interfaces (D034)
| OPNsense | vNIC | Proxmox bridge | VMware / network | Address |
|---|---|---|---|---|
| WAN | vtnet0 (net0) | vmbr1 | VMnet2 (WAN1) | **203.0.113.30/24**, gateway 203.0.113.1 |
| LAN | vtnet1 (net1) | vmbr2 | internal | **10.3.10.1/24** |
| SERVERS (was OPT1) | vtnet2 (net2) | vmbr3 | internal | **10.3.20.1/24** |
| ADMIN (was OPT2) | vtnet3 (net3) | vmbr0 | VMnet1 (admin) | **10.99.0.31/24** |

WAN2 (198.51.100.30) is not connected (open decision in `docs/decisions.md`).

## System settings
- Hostname **`opnsense`**, domain **`tradewind.lab`** (*System → Settings → General*).
- Timezone **Etc/UTC** (was Africa/Casablanca, which OPNsense applied as UTC+1 while the host is UTC+0 — changed 2026-12-09 for log correlation in Wazuh).
- NTP: server **203.0.113.1** with `iburst` (*Services → Network Time → General*) — D013.

## First GUI access — console trick
By default only LAN gets the anti-lockout rule; the GUI is blocked from ADMIN (OPT2).
1. VM 100 console → option **8 (Shell)** → `pfctl -d` (packet filter disabled temporarily).
2. From Windows open **https://10.99.0.31**, log in.
3. *Firewall → Rules → ADMIN*: add the rule below, **Apply** → applying reloads the rules and **re-enables pf**.
4. Check the GUI still opens (the new rule now carries it).

## Firewall rules
| Interface | Action | Proto | Source | Destination | Port | Description |
|---|---|---|---|---|---|---|
| ADMIN | Pass | TCP | ADMIN net | This Firewall | 443 | `ADMIN-to-OPNsense-https` (web GUI) |
| SERVERS | Pass | any | SERVERS net | any | any | **TEMPORARY** — servers outbound (apt, DNS forwarders); tighten with the flow matrix (CLAUDE.md §5) in week 3 |
| LAN | (default) | | LAN net | any | | default "allow LAN to any" rules |

## DHCP on LAN — Dnsmasq
*Services → Dnsmasq DNS & DHCP*:
- DNS function **off**: listen port **0** (DNS is served by LXC-DNS 10.3.20.11).
- DHCP range on LAN: **10.3.10.100 – 10.3.10.200**, domain **`tradewind.lab`**.
- DHCP option **6 (DNS server) = 10.3.20.11** (LXC-DNS, `machine2/branch2/lxc-dns/tradewind.conf`).
- Gateway handed out: 10.3.10.1 (interface address, default).

## Test results (2026-11-22)
| Test | Result |
|---|---|
| `ping 203.0.113.1` (INET-RTR) | ✅ |
| `ping 8.8.8.8` (Internet through INET-RTR) | ✅ |
| Web GUI `https://10.99.0.31` from ADMIN | ✅ |
| PC-A2 (LXC 103, vmbr2) gets a DHCP lease | ✅ 10.3.10.159 |
| PC-A2: `curl http://lxc-web.tradewind.lab` (DNS 10.3.20.11 + routing LAN → SERVERS) | ✅ |

## Snapshots (Proxmox)
| Name | Content |
|---|---|
| `base-ok` | install + interfaces + GUI rule + NTP |
| `branch2-ok` | + SERVERS temp rule + Dnsmasq DHCP (branch 2 working) |

## Verify
- Console shell: `ifconfig vtnet0 vtnet1 vtnet2 vtnet3` → the 4 addresses above; `netstat -rn | grep default` → 203.0.113.1.
- `pfctl -s info | head -1` → `Status: Enabled`; `pfctl -s rules | grep 443` → the ADMIN rule.
- *Services → Network Time → Status*: 203.0.113.1 selected.
- *Services → Dnsmasq DNS & DHCP → Leases*: PC-A2 10.3.10.159.
- From INET-RTR: `ping -c3 203.0.113.30`.

## Rollback
- Proxmox: `qm rollback 100 branch2-ok` (or `base-ok`).
- Locked out of the GUI: console option 8 → `pfctl -d`, fix the rule in the GUI, **Apply** (re-enables pf).

## Plan B — VPN-B2 (D039 / D040, 2026-12-05)
OPNsense cannot carry the HQ–Branch2 IPsec: its FreeBSD kernel refuses ESP-DES/NULL, the only ciphers of the FortiGate
EVAL licence. The tunnels end on **VPN-B2** (Proxmox VM 104, Debian + strongSwan) behind OPNsense. Report text:
`docs/report/plan-b-vpn-b2.md`.

| Setting | Where | Value |
|---|---|---|
| Bogons | Interfaces → [WAN] | *Block bogon networks* + *Block private networks* unchecked (D038) |
| TRANSIT interface | Interfaces → [TRANSIT] (vtnet4 = Proxmox `net4` on **vmbr4**, id `opt3`) | 10.3.0.1/29, IPv4 gateway rules **Disabled** |
| Aliases | Firewall → Aliases | `FG_HQ_WAN` (Host(s)) = 203.0.113.10, 198.51.100.10 · `VPNB2_OUT_PORTS` (Port(s)) = 53, 80, 123, 443 |
| Rule ADMIN | Firewall → Rules → ADMIN | pass TCP ADMIN net → 10.3.0.2 port 22 (SSH to VPN-B2) |
| Destination NAT | Firewall → NAT → Destination NAT | WAN UDP 500 and UDP 4500, source **FG_HQ_WAN** → 10.3.0.2 (same port), firewall rule **Pass**, log |
| Source NAT | Firewall → NAT → Source NAT, mode **Hybrid** | manual rule: WAN, UDP, source 10.3.0.2/32 → WAN address, **static-port**, log |
| Gateway + route | System → Gateways / Routes | `GW_VPNB2` 10.3.0.2 on TRANSIT (not upstream, monitored — online); route 10.1.0.0/16 via `GW_VPNB2` (`netstat -rn`: `10.1.0.0/16 10.3.0.2 UGS vtnet4`) |
| Rules LAN | Firewall → Rules → LAN | default "allow LAN to any" (IPv4/IPv6) kept → LAN → HQ allowed; **replace with the flow matrix in week 3** |
| Rules TRANSIT | Firewall → Rules → TRANSIT | R1 pass UDP 10.3.0.2 → FG_HQ_WAN (tunnels, log) · R2 pass TCP/UDP 10.3.0.2 → any port VPNB2_OUT_PORTS (updates) · R3 pass ICMP 10.1.0.0/16 → 10.3.0.0/16 (HQ ping for T1, log) · R4 pass ICMP echo request 10.3.0.2 → TRANSIT address (diagnostic) · TEMP "TRANSIT net → any" (VPN-B2 install) **disabled** |

Everything else entering TRANSIT is blocked: HQ cannot open connections to branch 2 except ping; replies to
connections opened by the branch come back through pf state.
Tested 2026-12-05 after disabling TEMP: VPN-B2 `ping 10.3.0.1` 3/3 (R4), `apt update` OK (R2), `GW_VPNB2` online.

The 30/11 interop test: TEMP WAN rules removed on 05/12; the leftover `/usr/local/etc/swanctl/conf.d/test-a1.conf` (test PSK, cause of the
"manual overwrites" banner) was only deleted on **2026-12-06**.

## Suricata IDS/IPS (week 3 C5, 2026-12-06 — D041)
| Item | Where | Value |
|---|---|---|
| Resources | Proxmox `qm set 100` | 2 cores, 3 GB (was 1 / 2 GB); snapshot `pre-suricata` |
| Offloading | Interfaces → Settings | Hardware CRC, TSO, LRO disabled (ticked); VLAN filtering default (no VLANs) |
| Settings | Services → Intrusion Detection → Administration → Settings | Enabled; Capture mode **Netmap (IPS)**; interfaces **WAN, LAN, SERVERS, TRANSIT**; promiscuous off; pattern matcher default; HOME_NET 192.168/16, 10/8, 172.16/12 + **203.0.113.30/32**; syslog alerts + eve syslog on; rotate weekly, keep 4 |
| Rulesets | Download | ET Open emerging-**scan, exploit, web_server, sql, attack_response, dos** (downloaded 2026-12-06 13:37) |
| Rules | Rules | 320 ET SCAN rules enabled and set to **drop** (manual adjustments) |
| Policy | Policy | `IPS: drop scan/exploit/sql/web_server (D041)`: rulesets exploit/scan/sql/web_server, action Alert → **Drop** |

Tests 2026-12-06: Kali `nmap -sS -Pn -p 1-200 203.0.113.30` → sid 2009582 *allowed* (IDS phase), then **blocked** (51 entries, WAN);
GW_VPNB2 online throughout. Evidence: `docs/report/img/w3-0*-suricata-*.png`, `w3-09-kali-nmap-after-ips.png`, `w3-10-suricata-scan-blocked.png`.
Notes: "flowbit … is checked but not set" warnings are harmless (rule pairs split across rulesets not enabled);
"syslog output deprecated" is a Suricata notice. **OPNsense IPsec service disabled on 2026-12-06** (VPN → IPsec → Connections → Enable IPsec unticked; no connection defined;
snapshot `pre-ipsec-off`): tunnels end on VPN-B2 (D040), the Destination NAT sends UDP 500/4500 to 10.3.0.2 before charon. Hardening (ES9).

## Branch 2 flow-matrix rules (week 3 task 4 — LAN 06/12, SERVERS 08/12; defaults/TEMP still to disable)
Snapshot `pre-rules` (VM 100). Aliases: `B2_LAN` 10.3.10.0/24 · `B2_SERVERS` 10.3.20.0/24 · `HQ_NETS` 10.1.0.0/16 · `BRANCH1` 10.2.0.0/16 ·
`RFC1918` 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16 · ports `WEB` 80, 443 · `AD_PORTS` 53, 88, 389, 445, 464.

LAN rules (OPNsense 26.7 Firewall → Rules, interface LAN, IPv4, source B2_LAN, source port any, log on):
| # | Action | Proto | Destination | Port | Description |
|---|---|---|---|---|---|
| 1 | Block | any | BRANCH1 | any | LAN-to-BRANCH1-deny |
| 2 | Pass | TCP/UDP | 10.3.20.11/32 | 53 | LAN-to-DNS |
| 3 | Pass | TCP | 10.3.20.10/32 | WEB | LAN-to-WEB-local |
| 4 | Pass | TCP/UDP | 10.1.20.0/24 | AD_PORTS | LAN-to-HQ-AD |
| 5 | Pass | TCP | 10.1.20.0/24 | WEB | LAN-to-HQ-apps — **disabled 08/12** (D043: no web app left in 10.1.20.0/24) |
| 6 | Pass | ICMP | HQ_NETS | — | LAN-to-HQ-ping (T1) |
| 7 | Pass | TCP | ! RFC1918 | WEB | LAN-to-Internet-web |
| 8 | Pass | ICMP | LAN address | — | LAN-ping-gateway |
Still active (to disable at step 5): "Default allow LAN to any" (IPv4 + IPv6), floating "TEMP servers outbound",
WAN "TEMP test IPsec A1 – IKE / NAT-T / ESP" (leftovers of the 30/11 test).
📸 `docs/report/img/w3-12-opnsense-rules-lan.png`.

SERVERS rules (08/12; alias `WAZUH_PORTS` 1514, 1515; all logged):
| # | Action | Proto | Source | Destination | Port | Description |
|---|---|---|---|---|---|---|
| S1 | Pass | TCP/UDP | 10.3.20.11/32 | ! RFC1918 | 53 | SERVERS-DNS-upstream |
| S2 | Pass | TCP | B2_SERVERS | ! RFC1918 | WEB | SERVERS-to-Internet-updates |
| S3 | Pass | TCP | B2_SERVERS | ! RFC1918 | WAZUH_PORTS | SERVERS-to-WAZUH-cloud (agents → Wazuh Cloud, D043) |
No NTP rule: the LXCs use the Proxmox host clock. OPNsense → LXC-DNS syslog relay (UDP 514) is firewall-originated, no rule needed.
📸 `docs/report/img/w3-13-opnsense-rules-servers.png`.
**Step 5 done 2026-12-08:** disabled "Default allow LAN to any" (IPv4 + IPv6), floating "TEMP servers outbound", WAN "TEMP test IPsec A1" ×3 and LAN-to-HQ-apps.
📸 `docs/report/img/w3-14a-opnsense-rules-before.png`, `w3-14b/c/d-opnsense-rules-after*.png`. **Step 6 tests ✅ 2026-12-09** (PC-A2 10.3.10.159): rules 2, 3, 7, 8 pass; rule 1 blocks 10.2.10.1; SSH 10.3.20.10:22 and SMTP 1.1.1.1:25 time out (implicit deny).
Live View filter `10.3.10` shows the rule names. 📸 `w3-15-pc-a2-flow-tests.png`, `w3-16-opnsense-live-view-lan.png`.

## WireGuard nomad VPN (bonus T11, 2026-12-14 — D047)
Native in OPNsense 26.7 (no plugin). Keys are generated in the GUI and **never** copied into the repo (D025).
| Item | Value |
|---|---|
| Global toggle | VPN → WireGuard → **Enable WireGuard** (bottom of the page) — must be on |
| Instance | `wg-nomad`, listen UDP 51820, tunnel address 10.9.0.1/24, device wg0, peer `kali-nomad` |
| Peer | `kali-nomad`, AllowedIPs 10.9.0.2/32, no endpoint (the client connects in) |
| Interface | `opt4` = **WG-NOMAD** (wg0), **Enable** checked, IPv4/IPv6 type None |
| Aliases | `WireGuard_Port` = 51820 · `HTTP_HTTPS` = 80, 443 |
| WAN rule | Pass UDP, any → WAN address : WireGuard_Port, log — "Allow WireGuard nomad VPN" |
| WG-NOMAD rule | Pass TCP IPv4, any → 10.3.20.10 : HTTP_HTTPS, log — "Allow WG nomad -> LXC-WEB only" (rest = default deny) |
Client (Kali) `/etc/wireguard/wg0.conf`, chmod 600 — placeholders only:
```
[Interface]
PrivateKey = <KALI_PRIVATE_KEY>
Address = 10.9.0.2/24

[Peer]
PublicKey = <OPNSENSE_WG_NOMAD_PUBLIC_KEY>
Endpoint = 203.0.113.30:51820
AllowedIPs = 10.3.20.10/32
PersistentKeepalive = 25
```
Verify: `wg show` (OPNsense shell and Kali), `pfctl -sr | grep wg0` (two pass lines to 10.3.20.10), Live View filter `10.9.0.2`.
Pitfall: if the WG-NOMAD interface is not enabled, `/tmp/rules.debug` shows `#debug:Interface opt4 not found` and the rule is never loaded.
Backup: snapshot `pre-wireguard-20261214` (VM 100) + config XML. Evidence: `tests/results/T11/`.

## Next
B5e ✅ · B6 ✅ (07/12) · Suricata ✅ (D041) · LAN + SERVERS rules ✅ → step 5 ✅ (08/12) → step 6 tests ✅ (09/12) → remote logging to LXC-DNS configured 09/12 (*System → Settings → Logging → Remote*: UDP(4) 10.3.20.11:514, filter + suricata, BSD format) — **not sending yet** (Troubleshooting 51) → week 4:
(filter + suricata) to the relay LXC-DNS 10.3.20.11 UDP 514 (D043, `docs/plan/wazuh-cloud.md` §6).
