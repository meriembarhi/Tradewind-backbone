# Operational scenario — Tradewind

> Report chapter. Every IP address, subnet, interface, hostname, port and test ID below comes from
> `CLAUDE.md` and `Architecture_SDWAN.pdf`. The company, people, departments and times are fictional.
> Values the specification does not define are shown as `<PLACEHOLDER>` instead of being invented.

---

## 1. Company & operational context

**Tradewind** is a mid-sized logistics company (freight forwarding, ≈ 180 staff). It runs road and sea
shipments for industrial customers and sells a customer-facing **shipment-tracking portal**.

| Site | Business role | Network |
|---|---|---|
| **Siège (Site 1)** — head office | Management, finance, HR, IT and the in-house **SOC** | `10.1.x.x` — Machine 1 (Membre 1) |
| **Agence 1 (Site 2)** — port warehouse | Dispatch, customs desk, forklift scanners | `10.2.10.0/24` — VMware, Machine 2 (Membre 2) |
| **Agence 2 (Site 3)** — regional depot | Fleet management, local web catalogue, local DNS | `10.3.x.x` — Proxmox, Machine 2 (Membre 2) |
| **Cloud Public (Site 10)** | Customer shipment-tracking portal | `10.10.1.0/24` in VPC `10.10.0.0/16` |

### 1.1 How the network is built

- **Siège** runs on Machine 1:
  - A two-tier HQ (decision D030): the hub FortiGate **`FG-HQ`** at the edge (WAN1 `203.0.113.10`, WAN2 `198.51.100.10`, transit `10.1.0.1/29`) runs IPsec and SD-WAN. Behind it, the OPNsense pair **`FW-HQ-01`** (active) / **`FW-HQ-02`** (passive) filters the internal zones; CARP and pfsync run on `172.16.255.0/29`, `VMnet13`. The two tiers meet on the transit `10.1.0.0/29`.
  - The user LAN `10.1.10.0/24` (`VMnet10`), where `PC-HQ` gets an address from the DHCP range `.100–.200`.
  - The server zone `10.1.20.0/24` (`VMnet11`): `SRV-AD` `10.1.20.10` (AD/DNS/DHCP) and `SRV-WAZUH` `10.1.20.20` (SIEM).
  - The DMZ `10.1.30.0/24` (`VMnet12`), which holds the public corporate website on `SRV-WEB-DMZ` `10.1.30.10`.
  - A small **Debian ZeroTier bridge VM**. It extends `VMnet2` (WAN1) and `VMnet3` (WAN2) to Machine 2.
- **Machine 2** holds everything else:
  - The **Linux Internet router**: `ens33` `203.0.113.1` (WAN1 fibre, `VMnet2`), `ens34` `198.51.100.1` (WAN2 4G, `VMnet3`), `ens35` `192.0.2.1` (attacker segment, `VMnet4`) and `ens36` (NAT to the real Internet).
  - The two agences.
  - `KALI` `192.0.2.100`.
  - Cloud management.
- **Agence 1:**
  - `FG-A1` uses WAN1 `203.0.113.20` and WAN2 `198.51.100.20`. Its LAN gateway is `10.2.10.1` and its optional admin address is `10.99.0.21`.
  - `PC-A1` gets `10.2.10.100` by DHCP.
- **Agence 2:**
  - Proxmox host `PVE` `10.99.0.30`.
  - `OPNsense` with WAN `203.0.113.30` / `198.51.100.30` and admin `10.99.0.31`. It runs **Suricata**.
  - User LAN `10.3.10.0/24` (`vmbr2`): `PC-A2` gets `10.3.10.100`.
  - Server zone `10.3.20.0/24` (`vmbr3`): `LXC-WEB` `10.3.20.10` and `LXC-DNS` `10.3.20.11`. `LXC-DNS` carries a Wazuh agent.
- **Cloud:** `GW-CLOUD` `10.10.1.4` terminates the IPsec tunnel to HQ. `VM-CLOUD-WEB` `10.10.1.10` hosts the tracking portal behind **Nginx + ModSecurity + OWASP CRS**.
- **Administration** runs only from `10.99.0.0/24` (`VMnet1` host-only, `10.99.0.1`). The HQ firewalls are reached on `10.99.0.11` (`FW-HQ-01`) and `10.99.0.12` (`FW-HQ-02`); `FG-HQ` is reached through them over the transit `10.1.0.0/29`.

### 1.2 IPsec hub-and-spoke

| Tunnel | Transit WAN1 | Transit WAN2 | Protected networks |
|---|---|---|---|
| Siège ↔ Agence 1 (`FG-HQ` ↔ `FG-A1`) | `10.255.1.0/30` | `10.255.1.4/30` | `10.1.10.0/24`, `10.1.20.0/24` ↔ `10.2.10.0/24` |
| Siège ↔ Agence 2 (`FG-HQ` ↔ `OPNsense`) | `10.255.2.0/30` | `10.255.2.4/30` | `10.1.10.0/24`, `10.1.20.0/24` ↔ `10.3.10.0/24`, `10.3.20.0/24` |
| Siège ↔ Cloud (`FG-HQ` ↔ `GW-CLOUD`) | `10.255.3.0/30` (one tunnel, via the real Internet) | — | `10.1.20.0/24` ↔ `10.10.1.0/24` |

There is **no branch-to-branch tunnel**. All inter-site traffic passes through the Siège and is filtered there.

### 1.3 Daily workflows that depend on the network

| Workflow | Path | Why it matters |
|---|---|---|
| **VoIP** — dispatchers at Agence 1 call the Siège planning desk all day | `PC-A1` softphone → `FG-A1` → IPsec → `FG-HQ` → `10.1.10.0/24` | Sensitive to jitter and loss. SD-WAN keeps it on the best-performing link. |
| **Web / business apps** — customs forms, ERP web front, Internet browsing | Branches → HQ servers over IPsec; LAN → Internet | Bulk traffic, spread over both links |
| **AD / DNS logons** | `PC-A1`, `PC-A2`, `PC-HQ` → `SRV-AD` `10.1.20.10` | No logon, no work: the first thing users notice |
| **Customer tracking portal** | Internet → `VM-CLOUD-WEB` `10.10.1.10` (WAF in front) | The portal faces customers and is exposed to the Internet |
| **SOC monitoring** | Firewalls → `SRV-WAZUH` syslog UDP 514; agents → `SRV-WAZUH` TCP 1514/1515 | The SOC analyst's single view of the whole estate |

### 1.4 Default-deny flow matrix (anything not listed is denied)

| Source | Destination | Service | Decision |
|---|---|---|---|
| LAN utilisateurs | Internet | HTTP, HTTPS, DNS (filtered) + IPS/AV/web filter | ALLOWED |
| LAN utilisateurs | Serveurs siège | DNS, AD, file sharing | ALLOWED |
| Agences | Serveurs siège | AD + apps via IPsec | ALLOWED |
| Internet | DMZ (`SRV-WEB-DMZ`) | HTTP, HTTPS via VIP | ALLOWED |
| Serveurs / agents (incl. `LXC-DNS`, `VM-CLOUD-WEB` via IPsec) | `SRV-WAZUH` `10.1.20.20` | TCP 1514/1515 | ALLOWED |
| Firewalls (FortiGate, OPNsense) | `SRV-WAZUH` | syslog UDP 514 | ALLOWED |
| Réseau admin `10.99.0.0/24` | Équipements | HTTPS, SSH | ALLOWED |
| `KALI` `192.0.2.100` | DMZ and public IPs | test scenarios only, logged | ALLOWED (tests) |
| Agence | Autre agence | all | **DENIED** |
| DMZ | LAN and servers | all | **DENIED** (T9) |
| Everything else | everything | all | **DENIED** |

### 1.5 The people in the story (all fictional)

- **Niama** — network engineer, owns Machine 1 (Membre 1): Siège, HA, SOC.
- **Meriem** — network engineer, owns Machine 2 (Membre 2): Internet router, agences, cloud and the red-team `KALI` VM.
- **Sofia** — SOC analyst on the Wazuh dashboard.
- **Marc** — dispatcher at Agence 1 (VoIP user).
- **Claire** — the finance controller, travelling for work (SSL VPN user).
- **Hugo** — an external auditor who has a read-only admin account.

---

## 2. A day in the life — chronological timeline

> All timestamps belong to one demo day. Each event names the `T` test it proves.

### 07:45 — Morning health check (**T1**)

Before staff arrive, Niama runs the morning checklist from the admin network:

```
# FG-HQ (edge), from 10.99.0.0/24 through FW-HQ
get vpn ipsec tunnel summary
diagnose sys sdwan health-check
# FW-HQ-01 (OPNsense): Interfaces → Virtual IPs → Status — CARP MASTER on FW-HQ-01, BACKUP on FW-HQ-02
```

All **five tunnels** show `up`:
- HQ–A1 on `10.255.1.0/30` and `10.255.1.4/30`
- HQ–A2 on `10.255.2.0/30` and `10.255.2.4/30`
- HQ–Cloud on `10.255.3.0/30`

On Machine 2, Meriem confirms the other ends:
- `FG-A1`: `get vpn ipsec tunnel summary`.
- `OPNsense`: VPN → IPsec → Status Overview shows both phase-1 and phase-2 entries established.
- `GW-CLOUD`: its tunnel status shows `10.255.3.0/30` up.

The HQ–Cloud tunnel takes the longest path:
1. `FG-HQ` WAN1 `203.0.113.10` over `VMnet2`.
2. ZeroTier bridge to Machine 2.
3. Linux router `ens33` → `ens36` NAT.
4. The real Internet.
5. `GW-CLOUD`.

Because the tunnel crosses NAT, NAT-T (UDP 4500) carries it.

### 08:30 — Normal operations

- **Logons:** `PC-A2` (`10.3.10.100`) logs on to `SRV-AD` `10.1.20.10`. The traffic goes `OPNsense` → WAN1 tunnel `10.255.2.0/30` → `FG-HQ` → transit `10.1.0.0/29` → `FW-HQ-01` → SERVERS. The policy is `A2-to-HQSRV-ad`.
- **Browsing:** `PC-HQ` (`10.1.10.100`) browses the Internet via `FW-HQ-01` → `FG-HQ` `port1`. IPS, AV and web filtering inspect the traffic. A gambling category is blocked by the web filter and logged.
- **VoIP:** Marc at Agence 1 starts his first call to the planning desk at the Siège. `FG-A1`'s SD-WAN rule for VoIP chooses the member with the best SLA (lowest latency/jitter/loss). This is the **WAN1 tunnel** (`10.255.1.0/30`).
- **Web traffic:** customs forms and other web traffic from `10.2.10.0/24` are **spread across both tunnels**.
- **SOC feeds** reach `SRV-WAZUH` `10.1.20.20`:
  - **Syslog UDP 514** from `FG-HQ`, `FW-HQ-01/02`, `FG-A1` and `OPNsense` (Suricata EVE alerts included).
  - **Agents on TCP 1514/1515** from `SRV-AD`, `SRV-WEB-DMZ`, `LXC-DNS` (via IPsec) and `VM-CLOUD-WEB` (via the cloud tunnel `10.255.3.0/30`).

### 10:05 — The fibre goes bad: link degradation (**T3**)

A fibre provider has trouble in the region. Meriem simulates it on the Linux Internet router, on the WAN1 side:

```bash
# Internet router (Machine 2) — degrade WAN1 only
tc qdisc add dev ens33 root netem delay 180ms 40ms loss 4%
tc qdisc show dev ens33
```

- **Detection:** `FG-A1`'s SLA probes run through each tunnel toward the Siège. Latency, jitter and loss on the WAN1 member climb past the VoIP SLA thresholds.
- **Steering:**
  - VoIP: the SD-WAN rule moves Marc's next call packets to the **WAN2 tunnel** (`10.255.1.4/30`), which is still within the SLA.
  - Web: keeps using both members but weights away from the degraded one. Users only see slightly slower page loads.
- **Proof:**
  ```
  # FG-A1
  diagnose sys sdwan health-check      # WAN1 member: SLA failed; WAN2: SLA met
  diagnose sys sdwan service           # VoIP rule: preferred member = WAN2 tunnel
  ```
- Marc's call keeps going without a break.
- At 10:20 Meriem removes the degradation (`tc qdisc del dev ens33 root`). SLA recovers and VoIP moves back to WAN1.

### 11:10 — Fibre cut: SD-WAN failover (**T2**)

A digger cuts the fibre. Meriem brings WAN1 down on the router (`ip link set ens33 down`). Meanwhile Marc is on a call and a continuous ping runs from `PC-A1` `10.2.10.100` to `SRV-AD` `10.1.20.10`.

- The SLA probes on the WAN1 tunnel stop getting answers. After the configured fail count (sub-second interval × a few failures), `FG-A1` marks the member **dead**.
- All rules move to the **WAN2 tunnel** `10.255.1.4/30`. The routes over the dead member are withdrawn. On the hub, `FG-HQ` does the same for its WAN1 members.
- **Measured:** the ping shows **under 5 seconds** of loss, which meets the T2 target. Marc hears a short glitch, and his call carries on over the 4G link.
- **Agence 2 behaves the same way:** `OPNsense`'s WAN1 tunnel `10.255.2.0/30` drops, and traffic continues over `10.255.2.4/30` (WAN2 `198.51.100.30`).
- **Wazuh:** `SRV-WAZUH` receives FortiGate SD-WAN member-state syslog events. Sofia sees the "member dead / member alive" events on her timeline.
- At 11:25 WAN1 is restored (`ip link set ens33 up`). Traffic returns to the fibre once the member is alive again.

### 13:30 — HQ firewall failure: HA switchover (**T4**)

During lunch, `FW-HQ-01` (active internal firewall) has a hardware fault. Niama simulates it by **powering off the `FW-HQ-01` VM**, after taking a snapshot. At the same moment a continuous ping runs from `PC-HQ` `10.1.10.100` to `PC-A1` `10.2.10.100` across the tunnels.

1. `FW-HQ-02` stops receiving CARP advertisements on `172.16.255.0/29` (`VMnet13`).
2. `FW-HQ-02` becomes CARP **MASTER** and takes over the virtual gateways `10.1.10.1`, `10.1.20.1`, `10.1.30.1` and the transit VIP toward `FG-HQ`.
3. Because states were synchronised by pfsync, existing sessions continue; `FG-HQ` and the IPsec tunnels are not touched.

**Measured:** **≤ 5 lost packets** in the ping (T4). Niama checks from the admin network on `10.99.0.12` (`FW-HQ-02`): *Interfaces → Virtual IPs → Status* shows every CARP VIP as **MASTER**; on `FG-HQ`, `get vpn ipsec tunnel summary` shows all tunnels still up.

When `FW-HQ-01` is powered back on, it returns as BACKUP or takes MASTER back depending on its CARP skew, which is recorded in `docs/decisions.md`.

### 14:15 — Customer portal check (**T5**)

A customer calls to say the tracking portal is slow. Niama checks the private path first by opening, from `SRV-AD` `10.1.20.10`, the portal on `VM-CLOUD-WEB` `10.10.1.10` through the HQ–Cloud tunnel `10.255.3.0/30`.

```bash
curl -I http://10.10.1.10        # HTTP 200 through the tunnel
```

```
# FG-HQ
diagnose vpn tunnel list name <HQ-CLOUD-TUNNEL>
```

The second command shows the encrypt/decrypt counters going up. The portal works, so the slowness is on the customer's side.

### 14:40 — Compromised DMZ server tries to go deeper (**T9**)

A content editor uploaded a vulnerable plugin to the corporate website. In the scenario, an intruder now has a shell on `SRV-WEB-DMZ` `10.1.30.10`. From there the intruder tries to reach internal systems:

```bash
# from SRV-WEB-DMZ (10.1.30.10)
nc -zv 10.1.20.10 445     # SMB to SRV-AD
nc -zv 10.1.20.10 389     # LDAP to SRV-AD
ping 10.1.10.100          # PC-HQ
```

- **Result:** every attempt is **denied** on `FW-HQ-01` by the explicit rule `DMZ-to-LAN-deny` / `DMZ-to-SERVERS-deny`, which has logging enabled.
- `SRV-WEB-DMZ`'s Wazuh agent still talks to `SRV-WAZUH` `10.1.20.20` on TCP 1514/1515. A narrow policy placed *above* the deny allows this: `DMZ-to-SRV-WAZUH-wazuhagent`.
- **SOC view:** Sofia sees the `FW-HQ` deny logs (via syslog UDP 514) correlated in Wazuh. She opens an incident, and the DMZ host is isolated for rebuild.
- **MITRE ATT&CK:** T1046 Network Service Discovery and an attempted T1021 Remote Services (lateral movement). Both are stopped by segmentation.

The same afternoon a branch user tries to open a file share on Agence 2's server, `PC-A1` `10.2.10.100` → `LXC-WEB` `10.3.20.10`. The traffic reaches the hub, where the **Agence → Autre agence: DENIED** rule drops it and logs it.

### 15:30 — Remote access and admin accounts (**T10**)

- **SSL VPN (remote user):**
  - Claire is at a customer site and connects with FortiClient to the HQ SSL VPN on WAN1 `203.0.113.10` (port `<SSLVPN_PORT>`).
  - She logs in with her AD account plus a **MFA** token code. She gets an address from the tunnel pool `<SSLVPN_POOL>`.
  - She can reach only what her group allows: the finance share on `SRV-AD` `10.1.20.10`, via the policy `SSLVPN-to-HQSRV-files`.
  - When she tries to reach the DMZ or an agence network, the default-deny drops the traffic and logs it.
- **Read-only admin:**
  - Hugo, the auditor, logs in to `FW-HQ-01` from the admin network `10.99.0.0/24` on `https://10.99.0.11` (and to `FG-HQ` through it), using his **read-only** profile plus MFA.
  - He can read policies and logs. When he tries to edit a firewall policy or run `config system interface` in the CLI, he is **refused** for lack of permission.
- **Hardening checks:**
  - Telnet and HTTP admin are disabled.
  - An admin login attempt from `PC-HQ` `10.1.10.100` (outside `10.99.0.0/24`) is rejected by the trusted-host restriction.

```
# FG-HQ
get system admin                 # roles: super_admin vs read-only profile, two-factor enabled
diagnose vpn ssl list            # Claire's active SSL VPN session
```

### 16:00 — Red-team exercise from `KALI` `192.0.2.100`

Management has ordered a quarterly attack simulation. Meriem launches it from `KALI` on `VMnet4`, whose gateway is `192.0.2.1` (Linux router `ens35`). Sofia watches the Wazuh dashboard live.

#### Attack 1 — Reconnaissance scan (**T6**)

```bash
nmap -sS -sV -T4 203.0.113.10     # HQ public WAN1 address (VIP to the DMZ web server)
```

| Step | What happens |
|---|---|
| Detection | **Suricata** on `FW-HQ-01` flags the scan of the DMZ behind the VIP (Nmap signatures, port-scan rules); the FortiGate IPS on `FG-HQ` adds its own events if FortiGuard signatures are available (D030). Each event is logged. |
| Transport | The IPS log goes over syslog UDP 514 → `SRV-WAZUH` `10.1.20.20` |
| Alert | Wazuh decoders (Suricata / FortiGate) and rules raise an IPS alert with source `192.0.2.100` |
| Result | Run 5 times: **5/5 detected (100%)** |
| MITRE ATT&CK | **T1595.001** Active Scanning: Scanning IP Blocks · **T1046** Network Service Discovery |

#### Attack 2 — SSH brute force with Hydra (**T7**)

The test-only policy `KALI-to-DMZ-ssh-test` exposes SSH on `SRV-WEB-DMZ` `10.1.30.10` to the source `192.0.2.100` alone. Every hit on it is logged.

```bash
hydra -l admin -P /usr/share/wordlists/rockyou.txt ssh://<DMZ_SSH_TEST_TARGET> -t 4
```

| Step | What happens |
|---|---|
| Detection | `sshd` on `SRV-WEB-DMZ` logs repeated authentication failures. Its **Wazuh agent** (TCP 1514) forwards them. |
| Alert | Wazuh correlates the failures into an **SSH brute-force** alert (sshd brute-force rule family) |
| Response | Wazuh **active response** (`firewall-drop`) blocks `192.0.2.100` on the host for the configured time. Hydra's connections now time out. |
| Result | Alert raised and **source IP blocked** |
| MITRE ATT&CK | **T1110.001** Brute Force: Password Guessing |

#### Attack 3 — SQL injection against the customer portal (**T8**)

```bash
sqlmap -u "http://<CLOUD_PUBLIC_IP>/track?id=1" --batch --level 2
```

`KALI` reaches the portal through the Linux router `ens36` NAT and the real Internet. The portal's public endpoint `<CLOUD_PUBLIC_IP>` is served by `VM-CLOUD-WEB` `10.10.1.10`.

| Step | What happens |
|---|---|
| Detection | **ModSecurity + OWASP CRS** on `VM-CLOUD-WEB` match the SQL injection payloads (CRS SQLi rules, 942xxx family). The inbound anomaly score goes over the threshold. |
| Action | Nginx returns **403 Forbidden**. The application never receives the query. |
| Logging | The ModSecurity audit log is collected by the Wazuh agent on `VM-CLOUD-WEB`. It goes through the HQ–Cloud tunnel `10.255.3.0/30` to `SRV-WAZUH` on TCP 1514, where a WAF alert is raised. |
| Result | **Blocked and logged.** sqlmap reports that the parameters do not seem injectable or that it is being filtered by a WAF/IPS. |
| MITRE ATT&CK | **T1190** Exploit Public-Facing Application |

#### Agence 2 view

During the exercise Meriem also scans Agence 2's WAN address `203.0.113.30`. **Suricata** on `OPNsense` raises scan alerts, which reach Wazuh over syslog UDP 514. Every site is covered by the same SOC view.

### 17:00 — SOC wrap-up

Sofia exports the day's incidents from Wazuh: SD-WAN member events, the HA switchover, the DMZ denials, the SSL VPN logins and the three red-team detections. These become the evidence in `tests/` (screenshots and logs per test ID).

The team records the results in `docs/progress.md` and opens a decision entry for any threshold that needs tuning.

---

## 3. End-to-end verification checklist (T1–T10)

| ID | Source → Target | Action | Expected behaviour | Observed in scenario |
|---|---|---|---|---|
| **T1** | `FG-HQ` ↔ `FG-A1`, `OPNsense`, `GW-CLOUD` | `get vpn ipsec tunnel summary` + peer status | All tunnels up: `10.255.1.0/30`, `10.255.1.4/30`, `10.255.2.0/30`, `10.255.2.4/30`, `10.255.3.0/30` | 5/5 up at 07:45 |
| **T2** | `PC-A1` `10.2.10.100` → `SRV-AD` `10.1.20.10` (continuous ping) | WAN1 down on router `ens33` (`203.0.113.1`) | SD-WAN moves to the WAN2 tunnel `10.255.1.4/30` in **< 5 s** | Loss < 5 s; call continued on WAN2 |
| **T3** | Router `ens33` (WAN1, `VMnet2`) | `tc netem` delay/jitter/loss | SLA failed on WAN1 → VoIP moved to the SLA-compliant WAN2 member | VoIP moved to `10.255.1.4/30`; moved back after `tc qdisc del` |
| **T4** | `PC-HQ` `10.1.10.100` → `PC-A1` `10.2.10.100` (continuous ping) | Power off `FW-HQ-01` | `FW-HQ-02` becomes CARP MASTER (pfsync `172.16.255.0/29`); **≤ 5 lost packets** | ≤ 5 lost; tunnels stayed up; checked on `10.99.0.12` |
| **T5** | `SRV-AD` `10.1.20.10` → `VM-CLOUD-WEB` `10.10.1.10` | `curl` through tunnel `10.255.3.0/30` | Portal reachable through IPsec | HTTP 200; tunnel counters going up |
| **T6** | `KALI` `192.0.2.100` → `203.0.113.10` (VIP to DMZ) | `nmap -sS -sV` | Suricata on `FW-HQ` (+ FortiGate IPS if available) detects → syslog UDP 514 → Wazuh alert, **100%** | 5/5 runs detected · MITRE T1595.001 / T1046 |
| **T7** | `KALI` `192.0.2.100` → `SRV-WEB-DMZ` `10.1.30.10` (SSH, test policy) | `hydra` SSH brute force | Wazuh agent reports failures → alert → **source IP blocked** | Alert + `firewall-drop` on `192.0.2.100` · MITRE T1110.001 |
| **T8** | `KALI` `192.0.2.100` → `VM-CLOUD-WEB` `10.10.1.10` (public endpoint) | `sqlmap` | ModSecurity OWASP CRS blocks (403) → logged → Wazuh via tunnel | Blocked + logged · MITRE T1190 |
| **T9** | `SRV-WEB-DMZ` `10.1.30.10` → `SRV-AD` `10.1.20.10` / `PC-HQ` `10.1.10.100`; also `PC-A1` → `LXC-WEB` `10.3.20.10` | SMB/LDAP/ICMP attempts | **Denied and logged** (DMZ → LAN/servers; Agence → autre agence) | All denied; logs in Wazuh · MITRE T1046 / T1021 stopped |
| **T10** | Remote user → `203.0.113.10` (SSL VPN on `FG-HQ`); auditor → `10.99.0.11` (`FW-HQ-01`, read-only) | SSL VPN login + MFA; read-only admin tries to change config | VPN user reaches only allowed resources; **read-only admin cannot change config**; admin login only from `10.99.0.0/24` | VPN session OK with MFA; config edit refused; login from `10.1.10.100` rejected |

### Values not fixed by the specification (to decide and record in `docs/decisions.md`)

| Placeholder | Used in | Note |
|---|---|---|
| `<CLOUD_PUBLIC_IP>` | T8 | Public IP of the cloud web endpoint, assigned by the provider |
| `<DMZ_SSH_TEST_TARGET>` | T7 | How Kali reaches SSH on `SRV-WEB-DMZ` (VIP on `203.0.113.10` or another test path) |
| `<SSLVPN_PORT>`, `<SSLVPN_POOL>` | T10 | SSL VPN listening port and client address pool |
| `<HQ-CLOUD-TUNNEL>` | T5 | Phase-1 name of the HQ–Cloud tunnel on `FG-HQ` |
