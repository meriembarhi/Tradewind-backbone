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
- [x] Move the existing **Kali VM** to C: (one adapter on VMnet4, 192.0.2.100/24, gw 192.0.2.1 — D010) — done 2026-11-22
- [x] Create the Fortinet support account (university email)
- [x] Test one FortiGate-VM and **note the trial licence limits** (interfaces, policies, routes, crypto) — FG-A1: 3 interfaces / 3 policies / 3 routes, low encryption, no FortiGuard
- [x] Create the ZeroTier account (for the WAN1/WAN2 L2 bridge) — done 2026-11-21

### Niama — Member 1 (Machine 1)
- [ ] Check RAM and about **150 GB free disk**
- [ ] Install VMware Workstation
- [ ] Download: FortiGate-VM 7.4.13 build 2933, Windows Server 2022 eval (D012), Debian 13 netinst (Wazuh OVA no longer needed — D043)
- [ ] Create the Fortinet support account
- [ ] Test one FortiGate-VM and **note the trial licence limits** in `docs/decisions.md`
- [ ] Accept the GitHub invitation and clone the repo: `git clone https://github.com/meriembarhi/Tradewind-backbone.git`

## Milestones
| Week | Scope | Milestone | Status |
|---|---|---|---|
| W1 | Foundations: VMnets, FortiGates, OPNsense, Proxmox, INET router, licence check | All sites reach the INET router | ✅ Machine 2; HQ reached over WAN1 + WAN2 (07/12) |
| W2 | WAN: IPsec, SD-WAN + SLA, failover, HA | T1–T4 pass | T1 ✅ (07/12), SD-WAN FG-A1 ✅ (D042); FG-HQ SD-WAN, T2/T3 (J2), T4 open |
| W3 | Cloud + security: tunnel, WAF, roles/MFA, policies, IPS, AV, SSL VPN, hardening | T5, T8–T10 pass | In progress (Suricata B2 ✅, branch rules ▶️) |
| W4 | SOC + deliverables: Wazuh Cloud (D043), Kali attacks, test table, report, video (no new config) | T6–T7 pass, report delivered | Not started (trial start = defence − 10 days) |

## Tests (definition of done)
| ID | Test | Status |
|---|---|---|
| T1 | All tunnels up | branches ✅ 07/12 · cloud ☐ |
| T2 | Cut WAN1 during ping → failover < 5 s | ✅ 13/12 (4 s A1, 0.4 s Internet) |
| T3 | tc netem degradation → SD-WAN picks SLA-compliant link | ✅ 13/12 (validé par Niama, perte 25 %) |
| T4 | Stop FW-HQ-01 (OPNsense CARP, D030) → ≤ 5 lost packets | ☐ |
| T5 | Cloud web app reachable via tunnel | ☐ |
| T6 | Nmap → IPS detection + Wazuh Cloud alert | IPS branch 2 ✅ (D041) · Wazuh ☐ |
| T7 | SSH brute force → Wazuh Cloud alert + source IP blocked | ☐ |
| T8 | SQL injection → blocked by WAF + logged | ☐ |
| T9 | DMZ→LAN denied + logged | ☐ |
| T10 | Read-only admin cannot change config | ☐ |
| T11 (bonus) | Nomad user → WireGuard (OPNsense B2) → LXC-WEB only (D047) | ✅ 14/12 |

---

## 2026-12-14 — Meriem: T11 bonus, nomad remote-access VPN with WireGuard on OPNsense branch 2 (D047)
- **Done:** WireGuard (native in OPNsense 26.7, no plugin) configured on OPNsense branch 2. Instance `wg-nomad` (wg0, UDP 51820,
  tunnel 10.9.0.1/24), peer `kali-nomad` (AllowedIPs 10.9.0.2/32), interface `opt4` = **WG-NOMAD**. Aliases `WireGuard_Port` (51820)
  and `HTTP_HTTPS` (80, 443). Rules: WAN pass UDP any → WAN address:WireGuard_Port ("Allow WireGuard nomad VPN"), WG-NOMAD pass TCP
  any → 10.3.20.10:HTTP_HTTPS ("Allow WG nomad -> LXC-WEB only"), both logged. Client = Kali (`/etc/wireguard/wg0.conf`, chmod 600,
  AllowedIPs 10.3.20.10/32, Endpoint 203.0.113.30:51820). Keys stay on the hosts, never in the repo (D025).
- **Backup before change:** OPNsense config XML downloaded, Proxmox snapshot `pre-wireguard-20261214` of VM 100.
- **Tested (T11 ✅):** handshake on both sides; `curl -v http://10.3.20.10/` from Kali → **HTTP/1.1 200 OK** from 10.9.0.2;
  `nc -zv -w 5 10.3.20.10 22` → timeout. Live View: WGNOMAD → 10.3.20.10:80 **pass** (rule label), → :22 **block** (default deny).
  Evidence: `tests/results/T11/` (10 captures, T11-01a … T11-06).
- **Troubleshooting (for the report):**
  1. Kali `[Peer] PublicKey` first contained Kali's own key → peer ignored. Fixed with the OPNsense public key.
  2. `wg show` empty on OPNsense: the global **Enable WireGuard** toggle (VPN → WireGuard, bottom of the page) was off.
  3. Handshake OK but TCP timed out: tcpdump on wg0 showed the SYNs arriving, but the WG-NOMAD rule was missing from `pfctl -sr`.
     `/tmp/rules.debug` had `#debug:Interface opt4 not found` and the rule commented out. Cause: the assigned interface **opt4 was not
     enabled** (Interfaces → WG-NOMAD → Enable). Fixed, filter reloaded, rule loaded on wg0. Suricata and INET-RTR were ruled out first.
- **Open:** confirm Suricata re-enabled after the test (it was disabled briefly during troubleshooting).

## 2026-12-13 (J4, suite) — Meriem: T5, T6, T7 done, Wazuh agents on branch 2 and cloud
- **Done:**
  - **T5 — HQ↔Cloud IPsec tunnel ✅:** strongSwan on VM-CLOUD-WEB + FG-HQ, SA ESTABLISHED/INSTALLED. Curl and traceroute through the tunnel, nginx `access.log` confirmed (Niama and Meriem). Covers the cloud part of T1 (D046).
  - **T6 — Nmap → IPS + Wazuh ✅:** scan from Kali detected by Suricata on OPNsense branch 2 (D041), alert forwarded to Wazuh Cloud as rule **100202**. Evidence: `tests/results/T6/T6-01-kali-nmap.png`, `T6-03-wazuh-suricata-alert-b2.png`.
  - **T7 — SSH brute force → Wazuh + block ✅ (Option C, D045):** test account on VM-CLOUD-WEB, Hydra from Kali, 0 password found (expected). Wazuh rule **5763** (brute force) and rule **651** (`firewall-drop` active response) confirmed. Evidence: `tests/results/T7/T7-01-kali-hydra.png`, `T7-02-wazuh-alert-5763.png`.
  - **Wazuh Cloud agents:** LXC-DNS (group `branch2`) and VM-CLOUD-WEB (group `cloud`). Branch-2 syslog relay to LXC-DNS active. nginx and auth.log added as sources on VM-CLOUD-WEB. Screenshot: `docs/report/img/w4-05-wazuh-groups-branch2-active.png`.
  - **T1:** cloud part now covered by T5 (D046), no separate captures.
- **Checked:** T3 validated by Niama (see entry below). Captures for T6 and T7 are present in `tests/results/`.
- **Open / to do:**
  - **T7 cleanup (not done yet):** remove the `Match User testuser-t7` block from `sshd_config` on VM-CLOUD-WEB, restart sshd, delete `testuser-t7`. Until then password login is enabled for that one account.
  - **T5 privacy:** the `swanctl --list-sas` capture shows the home public IP. No blurred copy is in the repo, and no `tests/results/T5/` folder exists yet. Blur it before committing, then add it there.
  - **T3 evidence location:** there is no `tests/results/T3/` folder. The T3 captures are in `docs/report/img/` (`w3-t3-00-baseline-tc-noqueue.png`, `T3-01-health-check-avant.png`, `w3-46-inet-rtr-netem-loss.png`). Decide whether to move them.
  - T4 and T8 unchanged.

## 2026-12-13 — Meriem: rate limiting and fail2ban versioned (cloud/waf/ratelimit/)
- **Done:** configuration running on VM-CLOUD-WEB exported (read only, nothing changed on the VM) to `cloud/waf/ratelimit/`:
  `nginx.conf` (`limit_req_zone waf:10m rate=10r/s`), `tradewind` (site with `limit_req zone=waf burst=20 nodelay`), and
  `defaults-debian.conf` (fail2ban, `[sshd]` jail enabled, bantime 600 s, maxretry 5 by default, nftables ban action).
- **Correction:** there is no `/etc/fail2ban/jail.local` on the VM; the sshd jail comes from `jail.d/defaults-debian.conf`.
- **Checked:** no password, key, token or IP address in the exported files.
- **Not done:** captures `w3-31`, `w3-32`, `w3-33` are not in `docs/report/img/` yet; the report must not cite them until they are added.

## 2026-12-13 — Meriem: T2 done (SD-WAN failover), T3 done (validated by Niama)
- **T3 — TERMINÉ** : validé par Niama. Perte de 25 % appliquée sur WAN1 (tc netem sur `vxlan10`). Captures de départ : `w3-t3-00-baseline-tc-noqueue.png`, `T3-01-health-check-avant.png`, `w3-46-inet-rtr-netem-loss.png`. Les captures de fin de test restent à référencer dans le rapport.
- **T2 — SD-WAN failover WAN1 → WAN2 : TERMINÉ.** Basculement en **4 s** côté A1 (FG-A1) et **0.4 s** côté Internet (ping depuis PC-A1 pendant la coupure de WAN1 via `tests/t2-wan1-cut.sh`). Preuve des deux côtés : captures `w3-46` à `w3-48` (baseline, coupure, retour) et `T2-sdwan-service4-niama.png` / `T2-healthcheck-niama.png` (côté Niama).
- **Correctif :** la sonde `SLA_HQ` doit utiliser `set source "10.2.10.1"` sur FG-A1 (D042, mise à jour ajoutée).
- **T3 — Dégradation WAN1 (SLA) : EN COURS.** Perte de 25 % appliquée avec tc netem sur `vxlan10` (INET-RTR), en test avec Niama. Captures de départ : `w3-t3-00-baseline-tc-noqueue.png`, `T3-01-health-check-avant.png`, `w3-46-inet-rtr-netem-loss.png`.
- **Écart à noter :** D042 et le script `tests/t3-netem.sh` utilisent 20 % comme valeur par défaut ; le test a été fait à 25 %. Le rapport doit indiquer la valeur réellement appliquée.
- **Next:** référencer les captures de fin de test T3 dans le rapport ; T4 (arrêt de FW-HQ-01) reste à faire.

## 2026-12-12 (suite 4) — Phishing demo page MARKET deployed (commit 9c9ef50)
- **Done:** `cloud/webapp/phishing-demo.php` commité (`9c9ef50`) et déployé sur VM-CLOUD-WEB (md5 `02dcbb8d…`, identique au dépôt).
- **Checked:** P1 200 ; P2 « PHISHING SIMULATION » ; P3 redirection Open Redirect vers `/phishing-demo.php` ; P4 XSS présent ; P5 SQLi 12 colis.
- **Not done:** vraies photos produits (aucune disponible) ; WAF (C3) non commencé.

## 2026-12-12 (suite 3) — Phishing demo page refonte MARKET (local, not deployed at the time)
- **Done:** `cloud/webapp/phishing-demo.php` refait sous l'identité MARKET (fictive) : bandeau pédagogique, en-tête, nav bordeaux,
  bannière promo, roue de la fortune SVG (SPIN NOW), 4 produits en SVG, panneau de confiance, barre promo, pied de page.
  Open Redirect inchangé (`index.php?next=/phishing-demo.php`). Plugin `frontend-design` installé (portée utilisateur).
- **Tested:** `php -l` OK ; navigateur bureau et mobile sur copie isolée (preview tunnel, arrêtée ensuite) : pas de débordement
  horizontal après correctif ; SPIN NOW → résultat affiché ; ajout au panier et recherche fonctionnels.
- **Not done:** déploiement (non demandé dans la mission), commit (non demandé), vérification tablette et autres navigateurs.
- **Limite :** pas de vraies photos (aucune dans le repo, pas de téléchargement fiable) → illustrations SVG intégrées.

## 2026-12-12 (suite 2) — Web platform v3 deployed on VM-CLOUD-WEB
- **Done:** v3 de `cloud/webapp/index.php` déployée (demande explicite « on déploie ») après prévisualisation via tunnel SSH
  sur une copie isolée. Ancienne version sauvegardée : `/home/labadmin/index.v2.bak` sur la VM. Base et seed inchangés.
- **Checked:** HTTP 200 en local VM et depuis Windows (`http://51.107.188.73/`), frise TW-1002 à 4 étapes, TW-1012 trouvé,
  SQLi renvoie 12 colis, XSS présent. Rendu mobile non vérifié.
- **Cleanup:** serveur de prévisualisation et tunnel arrêtés, dossier `/tmp/tw-preview` supprimé.
- **Next:** validation visuelle sur mobile ; ensuite C3 WAF (snapshot Azure à faire par l'utilisateur avant ModSecurity).

## 2026-12-12 (suite) — Web platform v3 (design refonte, local only, not deployed)
- **Done:** v2 déployée sur VM-CLOUD-WEB le 12/12 (INSTALL_OK, 12 colis, SQLi et XSS présents, HTTP 200). Puis refonte v3 de
  `cloud/webapp/index.php` : icônes SVG inline, illustrations SVG (accueil, réseau), palette navy/blanc/orange, sections
  consolidées (Pourquoi nous fusionné dans Entreprise), contact en bloc navy. Routes SQLi `?ref=` et XSS `?msg=` inchangées.
- **Tested:** `php -l` OK et contrôles HTTP sur copie isolée de la VM (base de test, serveur temporaire arrêté, fichiers supprimés).
  Rendu navigateur et mobile non vérifiés.
- **Not done:** déploiement de la v3 (demandé « ne rien déployer » pour cette étape), ModSecurity/CRS (C3), snapshot Azure.
- **Next:** validation de la v3, puis déploiement et contrôle du site réel ; ensuite C3 WAF pour la SQLi.

## 2026-12-12 — Web platform (cloud C3 prep, local only, not deployed)
- **Done:** `cloud/webapp/index.php` refondu (design bleu/blanc/orange, responsive, sections accueil / suivi / services /
  à propos / pourquoi / agences / contact / footer) ; `cloud/webapp/seed.sql` enrichi à 12 colis internationaux.
  Deux points vulnérables isolés pour T8 : SQLi `?ref=` (`track_shipments()`) et XSS `?msg=` (`unsafe_notice()`, alerte
  inoffensive). Path Traversal exclu (choix validé).
- **Tested:** `php -l` OK sur une copie en `/tmp` de la VM, base de test 12 colis, suivi 4 étapes, colis TW-1006→1012 trouvés,
  SQLi renvoie 12 colis, XSS présent, pas de notice sans `?msg=`. Serveur de test et fichiers supprimés après contrôle.
- **Not done:** déploiement sur VM-CLOUD-WEB (décidé dans le brief : pas de déploiement pour l'instant), ModSecurity/CRS (C3),
  snapshot Azure avant WAF.
- **Next:** validation de la page, puis déploiement et contrôle du site réel ; ensuite C3 WAF pour la SQLi.

## 2026-12-11 — Meriem (solo day): branch 2 syslog relay validated with Suricata
- **Done:** LXC-DNS relay checked after start-up: rsyslog active, UDP 514 listening, `/var/log/remote/10.3.20.1.log` filled
  (62 `filterlog` lines) → the 09/12 blocker (OPNsense sending nothing) is gone. Noise seen: Windows host 10.99.0.1 broadcast
  UDP 57621 (Spotify LAN discovery) blocked on ADMIN (vtnet3); NTP 203.0.113.30 → 203.0.113.1 passed.
- **T6 chain, branch-2 part:** Kali `sudo nmap -sS -Pn -p 1-200 203.0.113.30` (11:33 UTC) → Suricata `[Drop] ET SCAN NMAP -sS`
  (sid 2009582, action blocked, src 192.0.2.100) → syslog → LXC-DNS relay file. Evidence `docs/report/img/w4-06c-relay-suricata-lines.png`.
- **Found:** LXC-DNS shows file times one hour ahead of OPNsense/UTC log times (display timezone) → check `timedatectl` before Wazuh.
- **Docs:** repo aligned on **D044** (cloud = Microsoft Azure, Azure for Students; one VM VM-CLOUD-WEB 10.10.1.10 = GW-CLOUD; VNet
  `vnet-tradewind-cloud` 10.10.0.0/16, NSG) — `cloud/README.md` created, architecture PDF **v2.4**, scenario, week plans, next-session.
- **Next:** Wazuh agent on LXC-DNS reads `/var/log/remote/*.log` (needs the Wazuh Cloud values from Niama); cloud C1–C4 today.

## 2026-12-11 (afternoon) — Meriem: cloud C2 done — Azure VNet + VM-CLOUD-WEB (D044)
- **Done:** resource group `rg-tradewind-cloud`, region **Sweden Central**; VNet `vnet-tradewind-cloud` 10.10.0.0/16, subnet `snet-web`
  10.10.1.0/24 (Bastion/Azure Firewall/DDoS off). VM `vm-cloud-web`: Ubuntu 24.04 LTS x64, **Standard_B2ts_v2** (B1s not offered,
  B2ats_v2 → `AllocationFailed`, redeployed with B2ts_v2), Standard SSD 30 GB, user `labadmin`, **SSH key Ed25519 only**.
  NIC private IP set **static 10.10.1.10**; public IP **51.107.188.73** (static, Standard). NSG `vm-cloud-web-nsg` inbound:
  100 `Allow-SSH-admin` TCP 22 from the home IP, 110 `Allow-HTTP-HTTPS` TCP 80/443 any, 120 `Allow-IPsec-HQ` UDP 500/4500 from the
  home IP, then Azure `DenyAllInBound`. SSH from Windows OK (key ACL restricted with `icacls`); VM checks: eth0 10.10.1.10/24, gw
  10.10.1.1, Etc/UTC synchronised, egress IP 51.107.188.73. Evidence `docs/report/img/w3-17a…g-*.png`.
- **Next:** `apt full-upgrade`, then C3 web app + WAF (Nginx + ModSecurity + OWASP CRS), C4 T8 from Kali.

## 2026-12-09 (morning, 2) — Meriem: OPNsense timezone + branch 2 syslog relay prepared (Wazuh Cloud, D043)
- **Done:** OPNsense timezone Africa/Casablanca (+1 h vs host) → **Etc/UTC**; PVE/LXC clock checked (UTC, synchronised).
  LXC-DNS: `gnupg curl rsyslog` installed, Wazuh APT repo + signing key added (agent NOT installed — tomorrow with the trial values),
  rsyslog relay `/etc/rsyslog.d/10-tradewind-relay.conf` (UDP 514, only 10.3.20.1, one file per source in `/var/log/remote/`) +
  logrotate (daily, 7) — copies in `machine2/branch2/lxc-dns/`. OPNsense *System → Settings → Logging → Remote*: UDP(4) 10.3.20.11:514,
  "Relay LXC-DNS -> Wazuh Cloud (D043)". Evidence `docs/report/img/w4-06a-relay-lxcdns-listening.png`, `w4-06b-opnsense-remote-logging.png`.
- **Blocker:** nothing arrives on the relay (`tcpdump -ni eth0 udp port 514` on LXC-DNS: 0 packets) → OPNsense is not sending.
  To check: Apply on the Logging page, destination fields (Applications filter + suricata, Levels ≥ info), then tcpdump again (Troubleshooting 51).
- **Next:** fix the sender; INET-RTR / FG-A1 time check; Wazuh Cloud trial **10/12** with Niama (agent on LXC-DNS).

## 2026-12-09 — Meriem: branch 2 rules, step 6 tests passed
- **Done:** from PC-A2 (10.3.10.159): ✅ DNS lxc-web (rule 2), ✅ curl http lxc-web 200 (rule 3), ✅ curl https debian.org 200 (rule 7),
  ✅ ping gateway (rule 8); ❌ ping 10.2.10.1 blocked (rule 1 `LAN-to-BRANCH1-deny`), ❌ `nc 10.3.20.10 22` and ❌ `nc 1.1.1.1 25`
  timed out (implicit deny). Live View (filter `10.3.10`) shows the rule names. Evidence `docs/report/img/w3-15-pc-a2-flow-tests.png`,
  `w3-16-opnsense-live-view-lan.png`.
- **Found:** OPNsense clock/timezone shows one hour ahead of the host (07:4x vs 06:4x) → fix before sending logs to Wazuh.
- **Next:** OPNsense timezone; LXC-DNS relay prep for Wazuh Cloud (trial 10/12); OPNsense remote logging → LXC-DNS.

## 2026-12-08 (night) — Meriem + Niama (J2 started): FG-A1 SD-WAN members fixed, tunnels still down
- **Done:** Niama started ZT-BRIDGE + FG-HQ; INET-RTR pings FG-HQ on WAN1 and WAN2. Tunnels HQ-WAN1/HQ-WAN2 down (selectors 1/0);
  IKE debug: "no policy configured". Cause: SD-WAN members 3/4 had lost `set interface` → re-set `HQ-WAN1` / `HQ-WAN2` (Troubleshooting 50).
  SLA_INET alive (port1/port2 ~28 ms, 0 %).
- **Next:** `get vpn ipsec tunnel summary` on FG-A1; if still 1/0 → IKE debug; FG-HQ side (`get vpn ipsec tunnel summary`,
  `diagnose vpn ike gateway list`, ping allowed on port3 10.1.0.1); then SD-WAN on FG-HQ → T2/T3 → T4.
- **Blockers:** SLA_HQ dead, route 10.1.0.0/16 not installed yet.

## 2026-12-08 (evening) — Meriem: branch 2 rules, step 5 (defaults/TEMP disabled)
- **Done:** OPNsense Firewall → Rules: disabled "Default allow LAN to any" (IPv4 + IPv6), floating "TEMP servers outbound",
  WAN "TEMP test IPsec A1 – IKE / NAT-T / ESP" and **LAN-to-HQ-apps** (rule 5: after D043 no web application is left in
  10.1.20.0/24 — SRV-WAZUH removed — so the flow is closed, least privilege). Evidence: `docs/report/img/w3-14a…d-opnsense-rules-*.png`.
- **Checked:** Apply done, GUI still reachable from ADMIN, GW_VPNB2 online.
- **Next:** step 6 tests from PC-A2/LXC-WEB; joint steps with Niama (FG-HQ SD-WAN → T2/T3 → T4).
- **Blockers:** none.

## 2026-12-08 — Meriem (repo-wide alignment with D040–D043 and the real state)
- **Statuses brought up to date** everywhere: J1 done 07/12 (reboot test, T1 both branches, B6), SD-WAN FG-A1 done (D042),
  branch-2 SERVERS rules S1–S3 done (screenshot `w3-13-opnsense-rules-servers.png`; S2 = WEB only, LXCs use the host clock) —
  `plan-4-weeks.md`, week 2/3 plans of both members, milestones/tests tables here, tunnel sheets, VPN-B2/OPNsense/INET-RTR READMEs,
  screenshot checklist, `next-session.md` (rewritten: step 5 rules → cloud → defence date; J2 = FG-HQ SD-WAN + T2/T3).
- **Contradictions removed:** SLA 150 ms / loss 2 % → D042 values (tests/README T3, week-2 FG-HQ SD-WAN task, A1 tunnel sheets,
  diagram p.2); netem on `ens33` → `vxlan10`; OPNsense WAN2 / IPsec on OPNsense → single WAN + VPN-B2 (D040); T5 tested from SRV-AD
  only (selectors 10.1.20.0/24); cloud decision = D044; week-3 screenshot names renumbered (w3-13 taken).
- `shared/tunnel-sheets/hq-cloud.md` repaired (broken placeholders) and pre-filled with decided values (strongSwan GW-CLOUD, DES, NAT-T).
- `docs/report/scenario-operationnel.md` aligned (VPN-B2, VXLAN, D042 SD-WAN, Wazuh Cloud + relays, D016 wordlist).
- Week-1 SRV-WAZUH task and OVA download marked dropped (D043); open decisions list refreshed in `decisions.md`.
- Shared report doc "Rapport de projet — Tradewind-backbone" updated: ch. 9 SOC → Wazuh Cloud (D043, agents out over the
  Internet TCP 1514/1515, one syslog relay per site, trial = defence − 10 days), flow matrix and HQ/cloud rows without SRV-WAZUH,
  ch. 4 SD-WAN FG-A1 done (D042), tests table (T1 07/12 A1 + B2-WAN1, T3 = 20 % loss vs SLA ≤ 5 %, T6/T7 Wazuh Cloud),
  difficulties (+ OVA → D043, latency SLA → D042), limits (+ Wazuh Cloud dependency).
- `docs/plan/Architecture_SDWAN.pdf` regenerated (**v2.3**, 5 pages; VMnet19 marked confirmed, page-1 bullet shortened).
- `docs/plan/Cahier_des_charges_SDWAN.docx` → **v2.0** (layout kept): OPNsense HA behind FG-HQ instead of a FortiGate cluster,
  VPN-B2, ZeroTier/VXLAN, transits 10.1.0.0/29 + 10.3.0.0/29, ens33–ens36, SLA on loss (D042), Wazuh Cloud + relays (D043),
  flow matrix, VM sizing (two PCs), tests T3/T4/T6/T7, risks (ZeroTier, Wazuh trial), version history row.
  Open in it: HQ relay IP, cloud provider (D044), GW-CLOUD public IP, names on the cover page.

## 2026-12-08 — Meriem (D043: SOC moves to Wazuh Cloud — documentation)
- **Done:** D043 applied across the repo. SRV-WAZUH / 10.1.20.20 removed from the design (CLAUDE.md §1–5, D001/D009 marked
  superseded, `machine1/srv-wazuh/README.md` = obsolete). Flow matrix: agents → **Wazuh Cloud over the Internet TCP 1514/1515**;
  firewalls → **local syslog relay of their site UDP 514** (branch 2 = LXC-DNS 10.3.20.11, HQ = to decide).
- New runbook `docs/plan/wazuh-cloud.md` (why, trial timeline = **<DEFENCE_DATE> − 10 days**, account, firewall rules, agents,
  rsyslog relays, T6/T7/T8 use cases, troubleshooting).
- Plans: `plan-4-weeks.md` (J0 trial start, J5 = enroll agents + relays, T6–T8 ownership, 3 new risks); week 3 (FW-HQ rules S2/D3/T3,
  OPNsense **S3 = B2_SERVERS → ! RFC1918 TCP WAZUH_PORTS**, `SERVERS-to-WAZUH-cloud`; cloud provider decision renumbered **D044**);
  week 4 Wazuh tasks rewritten day by day for both members (Niama = environment, HQ relay/agents, alert views, T7 active response;
  Meriem = branch-2 relay + agents, VM-CLOUD-WEB agent, Kali attacks). `tests/README.md`: T6/T7/T8 expected results + evidence names.
- Architecture source `docs/plan/src/Architecture_SDWAN.html` → **v2.3** (Wazuh Cloud box, relays, flow matrix, SOC page);
  PDF not regenerated yet. Scenario (`docs/report/scenario-operationnel.md`), README, OPNsense README, Niama checklist: D043 notes.
- **Open:** defence date (→ trial start date), HQ relay host (`<HQ_RELAY_IP>`), whether Wazuh Cloud allows editing the manager
  configuration (T7 active response), FG-HQ egress policy id for TCP 1514/1515, FG-A1 syslog via the tunnel (optional), T7 target.
- **Next:** fix the defence date with the supervisor → compute J0; prepare the relays and rules before starting the trial.

## 2026-12-08 — Meriem
- PVE VM froze on 07/12 evening (console black, no power-off from VMware) → hard stop from Windows. Restart OK: OPNsense, VPN-B2,
  LXC 101–103 running; previous-boot journal has no error. Thin pool `pve/data` was 75.9 % → snapshots pruned (71.3 %) and pool
  enlarged +4 GB (14.43 GB, 51.6 %). Details `machine2/proxmox-lxc/README.md`.
- Still open: SD-WAN FG-A1 step 3 (health-check names cannot contain "-": `SLA_INET`/`SLA_HQ`); FG-A1 has **no policy/route** until
  SD-WAN steps 4–6 are done (PC-A1 offline meanwhile).
- **SD-WAN FG-A1 configured (D042):** zones ZN-INET/ZN-VPN, SLA_INET/SLA_HQ (loss ≤ 5 %), routes to zones, rule A1-to-HQ (HQ-WAN1 then
  HQ-WAN2), 3 policies on zones (`LAN-to-WAN-temp` replaced by web/DNS/ping only). SLA_INET alive on port1/port2 (37 ms, 0 %).
  Tunnel members dead because Niama's side is off → HQ route installs by itself when FG-HQ is back. Next with Niama: PC-A1 → 10.1.0.1,
  FG-HQ SD-WAN, T2/T3. Lesson: health-check names cannot contain "-"; members 3/4 had to be re-added.
- PC-A1 (10.2.10.100) after SD-WAN: ping gateway 10.2.10.1 OK, ping 8.8.8.8 OK → Internet of branch 1 via ZN-INET + policy A1-to-Internet (NAT) validated.

## 2026-12-07 — Meriem + Niama (joint session J1)
- **Link Machine 1 ↔ Machine 2 down at start:** INET-RTR "Destination Host Unreachable" to 203.0.113.10/198.51.100.10; ZeroTier peer of
  ZT-BRIDGE (b5a214afd2) at -1/RELAY, ZT-BRIDGE `zerotier-cli info` OFFLINE. Cause: ZT-BRIDGE NAT card `ens35` had 169.254.x (VMware DHCP
  on Niama's Windows not answering after her reboot/hypervisor change). Fix: restart VMware DHCP + NAT services → ens35 192.168.159.132
  (VMnet8 192.168.159.0/24) → ZeroTier ONLINE → VXLAN up, FG-HQ reachable on WAN1 and WAN2.
- **T1 branch 1 validated:** HQ-WAN1/HQ-WAN2 established (IKEv2 des-sha256, DPD ok). Pings through the tunnels first failed
  (`enc:pkts=0`): FG-A1 tunnel interfaces had **lost `set ip`/`remote-ip`/`allowaccess`** (probably during the 05/12 licence tests).
  Restored 10.255.1.2/.6 (remote .1/.5) + allowaccess ping on FG-A1 (and FG-HQ side checked by Niama). Result: 5/5 on each tunnel,
  `get vpn ipsec tunnel summary` rx = tx (WAN1 25/25, WAN2 15/15), 0 errors. Evidence `tests/results/T1/T1-01…03` (session keys redacted).
- ⚠️ Tunnel RTT 240–1240 ms (ZeroTier path between the two homes) — above the 150 ms SLA planned for SD-WAN: thresholds must be measured
  and adapted before T3 (check `zerotier-cli peers`: DIRECT vs RELAY).
- **B6 done — T1 branch 2 validated:** Niama created `B2-WAN1`/`B2-WAN2` on FG-HQ (`machine1/fg-hq/ipsec-hq-b2.md`, NAT-T, selectors
  10.1.0.0/16 ↔ 10.3.0.0/16, policies 1/2 extended, `B2-NETS`). **PSKs rotated** (old values not available): new HQ–B2 PSKs set on both
  ends (VPN-B2 `hq.conf` rewritten + `swanctl --load-all`), stored only in `C:\ISO\lab-passwords.txt`. VPN-B2 `swanctl --list-sas`:
  `hq` ESTABLISHED (203.0.113.30@10.3.0.2[4500] ↔ 203.0.113.10[4500]), `hq-nets` INSTALLED, TUNNEL-in-UDP, ESP DES_CBC/HMAC_SHA2_256,
  5 packets in/out; `ping -I 10.3.0.2 10.1.0.1` 3/3 (RTT 375–764 ms). Evidence `tests/results/T1/T1-04-vpnb2-sas-ping.png`.
- **Reboot test passed (week-1 leftover):** `sudo reboot` of INET-RTR and ZT-BRIDGE at the same time → without any manual action:
  ZeroTier ONLINE, 10.139.151.1/.2, vxlan10/20 + br-wan1/2 UP, INET-RTR ↔ ZT-BRIDGE and FG-HQ (WAN1 + WAN2) answer. ZeroTier RTT itself
  470–1000 ms (path between the two homes) → SD-WAN SLA thresholds must be based on measurements. Snapshots `reboot-ok` to take.
- INET-RTR: `~/.ssh` was group-writable (drwxrwxr-x) → sshd ignored the key (password asked) → `chmod 700 ~/.ssh`.

## 2026-12-05 — Meriem: plan B for branch 2 (D040), steps B1–B5 done
No password in the repo (D025). Explanations for the report: `docs/report/plan-b-vpn-b2.md`.
- **Done:**
  - B1 ✅ Proxmox bridge **vmbr4** (no ports, no IP) — transit 10.3.0.0/29. Backup `/etc/network/interfaces.bak-vmbr4`.
  - B2 ✅ OPNsense `net4` on vmbr4 → **vtnet4 / opt3 "TRANSIT" 10.3.0.1/29**, no gateway, bogons/private unblocked. Proxmox snapshot `pre-transit`. Temporary TRANSIT rule "TEMP install VPN-B2" (pass TRANSIT net → any) — to tighten.
  - B3 ✅ VM 104 **vpn-b2** (Debian 13 minimal, 1 vCPU x86-64-v2-AES, 512 MB, 4 GB, onboot) — `ens18` 10.3.0.2/29 gw 10.3.0.1; ping OPNsense + 8.8.8.8 OK; 1.1 GB used; user `labadmin`. Snapshot `base-ok`. Thin pool `pve/data` 49.65 % before VPN-B2.
  - Admin SSH to VPN-B2 from Windows: `route -p add 10.3.0.0 mask 255.255.255.248 10.99.0.31` + OPNsense ADMIN rule TCP 22 → 10.3.0.2.
  - B4 ✅ strongSwan (`strongswan-swanctl`, `charon-systemd`) active; `swanctl --list-algs` has DES_CBC / NULL / MODP_2048; **kernel accepts ESP `cbc(des)` + `hmac(sha256)`** (test SA added then deleted) → plan B validated; `net.ipv4.ip_forward = 1` (`/etc/sysctl.d/99-vpn-b2.conf`).
  - B5a ✅ OPNsense Destination NAT: WAN UDP 500 and 4500 from 203.0.113.10 → 10.3.0.2 (firewall rule Pass).
  - B5b ✅ Source NAT mode Hybrid + manual rule WAN UDP src 10.3.0.2/32 → WAN address, static-port, log.
  - B5c ✅ gateway `GW_VPNB2` 10.3.0.2 on TRANSIT (not upstream, monitored — online after page reload); route 10.1.0.0/16 via `GW_VPNB2` (`netstat -rn`: `10.1.0.0/16 10.3.0.2 UGS vtnet4`).
  - B5d ✅ aliases `FG_HQ_WAN` (203.0.113.10, 198.51.100.10 — checked with `pfctl -t FG_HQ_WAN -T show`) and `VPNB2_OUT_PORTS` (53, 80, 123, 443); both Destination NAT rules now use FG_HQ_WAN (WAN1 + WAN2 tunnels). LAN: default allow kept (week 3). TRANSIT: R1 UDP 10.3.0.2 → FG_HQ_WAN · R2 TCP/UDP 10.3.0.2 → any VPNB2_OUT_PORTS · R3 ICMP 10.1.0.0/16 → 10.3.0.0/16 · R4 ICMP echo 10.3.0.2 → TRANSIT address · TEMP disabled. Tests: VPN-B2 ping 10.3.0.1 3/3, `apt update` OK.
  - B5e ✅ strongSwan connection `hq` on VPN-B2 (`/etc/swanctl/conf.d/hq.conf`, chmod 600; copy without secrets `machine2/branch2/vpn-b2/hq.conf`): IKEv2 des-sha256-modp2048, local id 203.0.113.30, remotes 203.0.113.10 then 198.51.100.10, child 10.3.0.0/16 ↔ 10.1.0.0/16, DPD 10 s restart, start_action start — loaded (2 secrets). New PSKs B2-WAN1/B2-WAN2 in `C:\ISO\lab-passwords.txt`. Tunnel sheets `hq-b2-wan1.md` / `hq-b2-wan2.md` filled (branch side); Niama's sheet `machine1/fg-hq/ipsec-hq-b2.md` (NAT-T on, explicit selectors, extend policies 1/2, routing options).
  - FG-A1 end-of-week check: licence **Valid**; week-2 config exported to `machine2/fg-a1/fg-a1-week2.md` (PSKs as placeholders). Finding: no route 10.1.0.0/16 on FG-A1 yet (only the default route) → LAN ↔ HQ traffic will use the tunnels only after the SD-WAN step.
  - OPNsense configuration backup downloaded to `C:\ISO\backups\` (outside the repo: contains password hashes, D025).
  - Test scripts ready (run in the joint session): `tests/t2-wan1-cut.sh`, `tests/t3-netem.sh` (INET-RTR, netem on vxlan10, always restored), `tests/t2-measure.sh` (PC-A1, longest ping gap → PASS < 5 s), `tests/README.md` (procedures, results table). **Week-2 solo tasks all done.**
  - Report evidence: jury screenshot list `docs/report/screenshots-checklist.md` (solo 1–6, joint T1); screenshot rule added (Claude says when to capture). Screenshot 1 (FG-A1 licence) taken; 3–6 next session.
  - Niama's PC: Windows hypervisor/VBS blocked VMware; fix given (hypervisorlaunchtype Off on `{current}`, Memory Integrity off).

## 2026-12-06 — Meriem
- Jury screenshots weeks 1–2 taken (`docs/report/img/`): w1-01 FG-A1 licence, w2-02 Destination NAT → VPN-B2,
  w2-03 Source NAT + w2-03b static-port detail, w2-04 GW_VPNB2 online (RTT 0.7 ms, 0 % loss), w2-04b route 10.1.0.0/16 via GW_VPNB2,
  w2-05 VPN-B2 `swanctl --list-conns` (hq, hq-nets 10.3.0.0/16 ↔ 10.1.0.0/16). w2-01 (DES refused log) not captured yet (log may have rotated).
- OPNsense: NAT rule descriptions corrected from D039 to **D040** (Destination NAT ×2, Source NAT), applied.
- Note: strongSwan 6 shows `dpd_action = restart` as "dpd action is start" (same behaviour).
- INET-RTR: admin account `meriem` renamed `labadmin` (same UID 1000, home moved); all Debian VMs now use `labadmin` (D027).
- Week 3 **C5 Suricata** started: PVE had 5.6 GB available, 4 vCPU → OPNsense VM 100 raised to **2 cores / 3 GB**
  (`qm set 100 --memory 3072 --cores 2`), snapshot `pre-suricata` taken before.
- **C5 Suricata done (D041):** offloading already disabled; Netmap IPS on WAN/LAN/SERVERS/TRANSIT; ET Open scan/exploit/web_server/sql/
  attack_response/dos; 320 ET SCAN rules enabled; HOME_NET + 203.0.113.30/32; IDS test: Nmap from Kali → sid 2009582 *allowed*;
  IPS policy (exploit/scan/sql/web_server → drop) + ET SCAN set to drop → same scan **blocked** on WAN (51 entries), Kali 200 filtered ports.
  GW_VPNB2 online throughout. Screenshots w3-03 … w3-10 in `docs/report/img/` (annotated).
- **LXC-DNS fixed:** dnsmasq had failed at boot (`unknown interface eth0`: `interface=eth0` + `bind-interfaces`, veth not yet up). `bind-interfaces` → `bind-dynamic`; active after `pct reboot 102`; PC-A2 resolves `lxc-web.tradewind.lab` → 10.3.20.10. Repo copy `machine2/branch2/lxc-dns/tradewind.conf` synced (was missing interface/domain lines).
- **OPNsense IPsec service disabled** (unused since D040, hardening); leftover `/usr/local/etc/swanctl/conf.d/test-a1.conf` from the 30/11 test (test PSK) deleted → "manual overwrites" banner gone. Snapshot `pre-ipsec-off`.
- **Branch 2 rules (task 4) started:** snapshot `pre-rules`, 7 aliases, 8 LAN rules (block BRANCH1, DNS, local web, HQ AD/apps/ping, Internet web, ping gw), all logged. Defaults still active until the SERVERS rules exist (step 5). Mistakes fixed on the way: source port set instead of destination port, rules without interface saved as floating, a leftover block B2_LAN → any. Found 3 WAN "TEMP test IPsec A1" rules still enabled (to disable).
- testmynids.org is now a parked domain (no `uid=0(root)` test page) — do not use it.
- **Plans aligned with D030–D041:** new `docs/plan/plan-4-weeks.md` (current overview, replaces the 20/11 split PDF), and the
  missing weekly plans `week2/3/4-member1-niama.md`, `week3/4-member2-meriem.md` (Niama's statuses "to confirm" by her).
  README links all 8 weekly plans.
  - Docs: architecture **v2.2** (`docs/plan/Architecture_SDWAN.pdf` + HTML source: VPN-B2, transit vmbr4 10.3.0.0/29, HQ–B2 tunnels with NAT-T), README (routine pull / git-sync, plan B), CLAUDE.md (addressing, VM list, documentation rule), `machine2/opnsense/README.md`, `machine2/proxmox-lxc/README.md` (VM 104, vmbr4), report doc + `docs/report/plan-b-vpn-b2.md`.
- **Next:** B6 with Niama (FG-HQ B2-WAN1/B2-WAN2, NAT-T, policies 1/2 extended, route 10.3.0.0/16); previously: strongSwan connection file for B2-WAN1/B2-WAN2; B6 with Niama (FG-HQ side, NAT-T on).
- **Blockers:** none on Machine 2. Boot into the "Lab" Windows entry is required (VT-x/EPT error seen when booting normal Windows).

## 2026-11-30 (evening, both) — HQ–Branch1 IPsec tunnels up on WAN1 and WAN2 (week 2, task 4)
No password in the repo (D025): PSKs in `C:\ISO\lab-passwords.txt`.
- **Done:**
  - WAN2 link checked: FG-A1 ↔ FG-HQ 198.51.100.10 answers (week-1 leftover closed for WAN2).
  - Factory `fortilink` address 10.255.1.1/24 removed on FG-HQ (same fix as FG-A1).
  - Tunnels `HQ-WAN1`/`HQ-WAN2` (FG-A1) ↔ `A1-WAN1`/`A1-WAN2` (FG-HQ): IKEv2, des-sha256, DH 14, route-based, transits 10.255.1.0/30 and 10.255.1.4/30. `selectors 1/1` on both; 5/5 pings through each tunnel. Sheets `shared/tunnel-sheets/hq-a1-wan1.md` / `hq-a1-wan2.md` filled.
  - Policies needed to bring a route-based tunnel up (`no policy configured` otherwise): FG-A1 2 `A1-to-HQ` + 3 `HQ-to-A1`; FG-HQ 1 `HQ-to-A1` + 2 `A1-to-HQ` (A1-LAN 10.2.10.0/24 ↔ HQ-NETS 10.1.0.0/16). Licence use: FG-A1 policies 3/3, routes 1/3; FG-HQ policies 2/3.
  - PSK mismatch fixed: the PSK typed in the VMware console (AZERTY) was stored differently → re-entered by copy-paste over SSH (D022/D035).
- **Next:** snapshots `ipsec-ok` (FG-A1, FG-HQ); day 3 SD-WAN on FG-A1 — policies 2/3 must be deleted before HQ-WAN1/HQ-WAN2 join zone `ZN-VPN`, then recreated on the zone; routes to HQ (10.1.0.0/16) on FG-A1 and to 10.2.10.0/24 on FG-HQ; plan B for branch 2 (VPN-B2, option A behind OPNsense).
- **Blockers:** HQ routing to FW-HQ (internal networks) still to confirm by Niama before PC-A1 ↔ HQ tests.

## 2026-11-30 — Meriem: week 2 started — FG-A1 licence budget (task 1) + FortiGate ↔ OPNsense interop test (task 2)
Plan: `docs/week2-member2-meriem.md`. No password in the repo (D025).
- **Done:**
  - Task 1 ✅ FG-A1 licence budget (details in `machine2/fg-a1/README.md`): phase 1 proposals **des-* only**, DH groups **not restricted** (DH 14 chosen), **IPsec tunnel interfaces do not count** against the 3-interface limit (2 test tunnels created), **SD-WAN and BGP accepted**. Factory `fortilink` address 10.255.1.1/24 removed on FG-A1 (overlapped the HQ–A1 transits). Snapshot `pre-w2`.
  - Task 2 ✅ (result negative) temporary tunnel FG-A1 ↔ OPNsense (branch 2) on WAN1:
    - OPNsense dropped all IKE packets: WAN option **Block bogon networks** blocks 203.0.113.0/24 and 198.51.100.0/24 (RFC 5737 documentation ranges) before any pass rule → disabled (D038).
    - **Phase 1 works**: `IKE:DES_CBC/HMAC_SHA2_256_128/PRF_HMAC_SHA2_256/MODP_2048`, PSK auth OK (strongSwan 6.0.7 on OPNsense 26.7, custom `swanctl` file because the GUI has no DES).
    - **Phase 2 impossible**: ESP `NULL/HMAC_SHA2_256` and `DES_CBC/HMAC_SHA2_256` are negotiated but the FreeBSD kernel refuses to install them (`unable to add SAD entry … Invalid argument (22)`) → `NO_PROP` (D039).
- **Next:** clean up the test (FG-A1 TEST tunnel, policies 2–3, route 2; OPNsense `test-a1.conf` and the 4 `TEMP test IPsec A1` rules); team decision on branch 2 (academic licence and/or Linux strongSwan gateway, D039); HQ–A1 tunnels with Niama (task 4).
- **Blockers:** HQ–Branch2 IPsec cannot carry traffic with the FortiGate EVAL licence (D039). Week-1 leftovers (WAN2 test, reboot test) still need Niama.

## 2026-11-22 (afternoon session, both) — ZeroTier link done with VXLAN · week-1 milestone reached for WAN1
No password in the repo (D025). Architecture unchanged (D030: FG-HQ edge + FW-HQ-01/02).
- **Done:**
  - **ZeroTier link (Meriem task 7, Niama task 9) ✅ with VXLAN over ZeroTier** (D037). The 802.1Q VLAN method (D029) was confirmed dead by tcpdump: FG-HQ's ARP for 203.0.113.1 never got an answer.
    - Both sides use interface `ztpp6nv6bo`. ZeroTier IPs: INET-RTR **10.139.151.1/24**, ZT-BRIDGE **10.139.151.2/24**. `vxlan10` (id 10) → `br-wan1`, `vxlan20` (id 20) → `br-wan2`, UDP 4789, remote = peer ZeroTier IP.
    - ARP between the ZeroTier IPs does not cross → each `zt-bridge.sh` pins the peer MAC (`ip neigh replace`): INET-RTR → ZT-BRIDGE `16:be:c9:2d:5c:63`; ZT-BRIDGE → INET-RTR `16:94:82:c9:46:13`.
    - Scripts without `||` (the VMware console drops `|`); pasted over SSH. Files: `machine2/inet-router/zt-bridge.sh`, `machine1/zerotier-bridge/zt-bridge.sh` (same as `shared/zerotier-vxlan-runbook.md` steps 2–3).
  - **Week-1 milestone reached for WAN1** (Meriem task 15, Niama task 16): INET-RTR pings **FG-HQ 203.0.113.10** ✅; FG-HQ pings **FG-A1 203.0.113.20** ✅ and **8.8.8.8** via INET-RTR ✅.
- **Next:** WAN2 test (198.51.100.1 ↔ 198.51.100.10); reboot test of INET-RTR and ZT-BRIDGE; snapshots `vxlan-ok`; FW-HQ-01 Internet access (details in `docs/next-session.md`).
- **Blockers:** FW-HQ-01 cannot ping out yet; FG-HQ licence budget (3 policies / 3 routes) for the port3 → port1 NAT policy.

## 2026-11-22 (late) — Meriem: PVE crash #2, PVE resized; VXLAN runbook ready
No password in the repo (D025).
- **Incident:** PVE crashed again around **13:53** ("the CPU has been disabled by the guest OS" — silent triple fault, nothing in `journalctl -b -2`). OPNsense (VM 100) was already on CPU type `x86-64-v2-AES` (D031), so that was not the cause.
- **Done (VMware settings of PVE, D036):** memory **10 GB → 6 GB** (Proxmox only used ~3.9 GB); processors **4 sockets × 1 core → 1 socket × 4 cores**; **USB controller removed**. VT-x/EPT stays **on**; performance counters and IOMMU stay **off**.
  - If it crashes again: go down to **2 cores** and note what was running at the time (which VMs/CTs, what was being done).
  - `apparmor="DENIED"` messages for `dhclient` on `ens37` in the PVE journal are **harmless noise** (not related to the crash).
- **Done:** `shared/zerotier-vxlan-runbook.md` — WAN1/WAN2 over **VXLAN over ZeroTier** (vxlan10 → br-wan1, vxlan20 → br-wan2, endpoints INET-RTR 10.139.151.1 / ZT-BRIDGE 10.139.151.2), replaces the VLAN method blocked by the free plan (D037). Linked from `shared/zerotier.md` and `machine1/zerotier-bridge/README.md`.
- **Next:** the VXLAN session with Niama (runbook steps 0 → 7), week-1 milestone **203.0.113.1 ↔ 203.0.113.10**.
- **Blockers:** PVE stability under nested virtualization (watch after the resize).

## 2026-11-22 (evening) — Meriem: Kali VM ready (task 14) — week 1 done except the inter-machine link
No password in the repo (D025).
- **Done:**
  - Task 14 ✅ **KALI** (VMware): copied from D: to `C:\VMs\kali-linux-2026.1-virtualbox-amd64` (VirtualBox image converted), 2 GB RAM, 2 vCPU, **single NIC on VMnet4** (NAT adapter and USB removed).
    - NetworkManager profile `lab`: **192.0.2.100/24**, gw **192.0.2.1**, DNS 8.8.8.8, autoconnect.
    - `open-vm-tools-desktop` installed (clipboard), Docker disabled, SSH enabled — from Windows: `ssh -J inet-rtr kali@192.0.2.100` (or `ssh kali` with the Host entry in `machine2/inet-router/README.md`).
    - Snapshot `kali-ready`.
  - Tests from Kali: `ping 8.8.8.8` ✅ (ttl=127, through INET-RTR); FG-A1 `203.0.113.20` ✅ answers; OPNsense WAN `203.0.113.30` ❌ no answer — **expected** (default WAN block on OPNsense).
- **Status:** Meriem's week 1 is **complete except the inter-machine link** (VXLAN over ZeroTier with Niama) and the **203.0.113.1 ↔ 203.0.113.10** milestone.
- **Next:** VXLAN over ZeroTier with Niama (`docs/next-session.md`), then week 2 preparation.
- **Blockers:** ZeroTier free plan drops 802.1Q frames (VXLAN fix to test with Niama).

## 2026-11-22 (afternoon) — Meriem: branch 2 finished (OPNsense configured, LXC-WEB, LXC-DNS, PC-A2)
No password in the repo (D025).
- **Done:**
  - Task 12 ✅ **OPNsense (VM 100)**: vtnet0 = WAN (vmbr1), vtnet1 = LAN (vmbr2) 10.3.10.1, vtnet2 = **SERVERS** (vmbr3) 10.3.20.1, vtnet3 = **ADMIN** (vmbr0) 10.99.0.31 — OPT1 renamed SERVERS, OPT2 renamed ADMIN (D034).
    - Hostname `opnsense.tradewind.lab`, timezone Africa/Casablanca, NTP 203.0.113.1 `iburst`.
    - Rules: ADMIN — pass TCP 443 to This Firewall (web GUI); SERVERS — pass any outbound (**TEMPORARY**, to tighten with the flow matrix in week 3).
    - DHCP via **Dnsmasq** (DNS function off: port 0) on LAN 10.3.10.100–200, domain `tradewind.lab`, option 6 (DNS) = **10.3.20.11** (LXC-DNS).
    - `onboot=1` (starts with Proxmox). Proxmox snapshots `base-ok`, `branch2-ok`.
  - Task 13 ✅ **LXC containers** (Debian 13):
    - **LXC 101 `lxc-web`** 10.3.20.10 on vmbr3, `nesting=1`, nginx with a Tradewind page. Snapshot `nginx-ok`.
    - **LXC 102 `lxc-dns`** 10.3.20.11 on vmbr3, dnsmasq: `/etc/dnsmasq.d/tradewind.conf` (forwarders 8.8.8.8 / 1.1.1.1, host records `lxc-web.tradewind.lab` / `lxc-dns.tradewind.lab`, query log in `/var/log/dnsmasq.log`) — copy in `machine2/branch2/lxc-dns/`. Later: `server=/tradewind.lab/10.1.20.10` once the HQ tunnel is up. Snapshot `dns-ok`.
    - **LXC 103 `pc-a2`** on vmbr2, DHCP → **10.3.10.159**. Test ✅ `curl http://lxc-web.tradewind.lab` from PC-A2 (DHCP + DNS + routing through OPNsense). Snapshot `dhcp-ok`.
  - Storage: thin pool `pve/data` 10.4 GB, ~40 % used; ~4.8 GB free in the VG kept in reserve.
  - Note: FortiGates display UTC (D018), Debian machines Africa/Casablanca (+01) — same clock, different display; **team decision pending** (keep or align for log correlation in Wazuh).
- **Next (rest of week 1):** Kali VM on VMnet4, 192.0.2.100/24 gw 192.0.2.1 (task 14); ZeroTier link with Niama (VXLAN over ZeroTier plan — `docs/next-session.md` step 2).
- **Blockers:** ZeroTier free plan's Layer 2 Protocol Filter (VXLAN fix to test with Niama).

## 2026-11-22 (morning) — Meriem: Proxmox online + bridges, OPNsense installed
Tasks refer to `docs/week1-member2-meriem.md`. No password in the repo (D025).
- **Done:**
  - Task 11 ✅ **Proxmox VE** (VMware VM `PVE`): 10 GB RAM, 4 vCPU with *Virtualize Intel VT-x/EPT*, 40 GB disk (D032); Proxmox ISO disconnected from the VMware CD drive.
    - Internet: 3rd VMware NIC on NAT = `ens37` (name not pinned), DHCP **192.168.87.130**, default via 192.168.87.2. The useless `gateway 10.99.0.1` was removed from `vmbr0`. Backups on the VM: `/etc/network/interfaces.bak`, `interfaces.bak2`.
    - Repositories: `pve-enterprise` and Ceph enterprise disabled, `pve-no-subscription` added (D033); `apt full-upgrade` done (pve-manager 9.2.32, kernel 7.0.14-30-pve, rebooted).
    - Bridges: `vmbr0` = `nic0` (VMnet1, admin **10.99.0.30/24**); `vmbr1` = `nic1` (VMnet2, WAN1, no IP); `vmbr2` = internal (branch 2 LAN 10.3.10.0/24, no IP); `vmbr3` = internal (branch 2 servers 10.3.20.0/24, no IP).
    - Admin access: web UI `https://10.99.0.30:8006` (`root@pam`) and `ssh root@10.99.0.30` from Windows. Details: `machine2/proxmox-lxc/README.md`.
  - Task 12 🔄 **OPNsense 26.7** installed (UFS) as Proxmox **VM 100**: 1 vCPU, CPU type `x86-64-v2-AES` (D031), 2 GB RAM (3 GB only during the install), 16 GB disk on `local-lvm`, boot from `scsi0`, ISO removed.
    - NICs (D034): `net0` vtnet0 = vmbr1 = **WAN 203.0.113.30/24**, gateway 203.0.113.1, DNS 8.8.8.8; `net1` vtnet1 = vmbr2 = **LAN 10.3.10.1/24**, DHCP 10.3.10.100–200; `net2` vtnet2 = vmbr3 = **OPT1 (SERVERS) 10.3.20.1/24**; `net3` vtnet3 = vmbr0 = **OPT2 (ADMIN) 10.99.0.31/24**.
    - Tested: ping 203.0.113.1 and 8.8.8.8 from OPNsense OK → branch 2 reaches the Internet through INET-RTR. Details: `machine2/opnsense/README.md`.
  - **Incident:** the first OPNsense VM used `--cpu host` and crashed the whole Proxmox VM ("the CPU has been disabled by the guest OS") under nested virtualization (VMware → Proxmox → OPNsense). Fixed by recreating VM 100 with CPU type `x86-64-v2-AES` and giving PVE 10 GB / 4 vCPU (D031, D032).
- **Next:** OPNsense web GUI from the admin network (temporary `pfctl -d`, then a pass rule on OPT2: TCP from OPT2 net to This Firewall port 443), rename OPT1 → SERVERS and OPT2 → ADMIN, timezone Africa/Casablanca and NTP 203.0.113.1; then the LXC containers (task 13). Order and snapshots: `docs/next-session.md`.
- **Blockers:** ZeroTier (task 7) still blocked by the free plan's **Layer 2 Protocol Filter**; planned fix = VXLAN over ZeroTier, to do with Niama.

## 2026-11-21 — HQ design: two-tier HQ adopted (D030)
- **Done:** Niama's HQ build (commit `c04963a`) kept instead of redone: **FG-HQ** (FortiGate edge, 3 interfaces: WAN1 203.0.113.10, WAN2 198.51.100.10, transit 10.1.0.1/29) + **FW-HQ-01/02** (OPNsense, CARP + pfsync) for the internal zones. D030 recorded; CLAUDE.md, README, tunnel sheets, scenario (T4 HA story, T6, T9, T10) and Niama's week-1 plan updated. No address of Machine 2, tunnels or branches changed.
- **Architecture PDF v2:** `docs/plan/Architecture_SDWAN.pdf` regenerated from the new HTML source `docs/plan/src/Architecture_SDWAN.html` (5 pages, French). v1 in Git history.
- **Next (Niama):** on FG-HQ remove the `fortilink` IP 10.255.1.1/24 (overlaps HQ–Branch1 transit 10.255.1.0/30), timezone UTC, disk check, clean config export; confirm the transit VMnet (VMnet19?) and FW-HQ-02 / CARP addresses; remove the VMware files committed at the repo root.
- **Blockers:** supervisor approval of OPNsense HA instead of FortiGate HA (requirements); FG-HQ route/policy budget (3 + 3) for week 2.

## 2026-11-21 (W1 day 3) — Meriem: ZeroTier link, INET-RTR side done (task 7)
- **Done:**
  - Task 3 ✅ ZeroTier account (organization Tradewind, free plan).
  - Task 7 ✅ **Meriem side**: one ZeroTier network **`tradewind-wan`** (ID `88c5b1f3396b0b17`, private, no auto-assign IPs) carrying **VLAN 10 = WAN1** and **VLAN 20 = WAN2** (D029, `shared/zerotier.md`). INET-RTR joined, authorised, Ethernet bridging allowed. `br-wan1` = ens33 + `ztpp6nv6bo.10` with 203.0.113.1/24, `br-wan2` = ens34 + `ztpp6nv6bo.20` with 198.51.100.1/24, both UP and forwarding; `zt-bridge.service` active. Config saved in `machine2/inet-router/` (`interfaces`, `zt-bridge.sh`, `zt-bridge.service`).
  - Niama's guide written: `machine1/zerotier-bridge/README.md` (ZT-BRIDGE VM, same VLAN bridges, no IP).
- **Next:** Niama builds ZT-BRIDGE and sends her ZeroTier address → Meriem authorises it + *Allow Ethernet Bridging*; joint test FG-HQ-01 ↔ 203.0.113.1 / 203.0.113.20 (task 7 done when it answers — W1 milestone for WAN1). Then tasks 11–16.
- **Blockers:** none on Machine 2; waiting for ZT-BRIDGE on Machine 1.

## 2026-11-21 (night) — Meriem: PC-A1 done, licence troubleshooting
- **Done:**
  - Task 10 ✅ PC-A1: Debian 13, 1 vCPU, 8 GB disk, one NIC on VMnet14 only, user `labadmin` (D027). DHCP lease **10.2.10.101** from FG-A1, SSH active, Internet via FG-A1 (`LAN-to-WAN-temp`) then INET-RTR. NTP: 203.0.113.1 selected; timezone Africa/Casablanca; console keyboard switched to US.
  - FG-A1 EVAL licence went **"Invalid"** (could not reach FortiGuard) and silently dropped all forwarded traffic; fixed by re-entering `vm-license-options` and running `execute vm-license` (D026).
- **Next this week:** task 3 (ZeroTier account), task 7 (ZeroTier with Niama), tasks 11–16 (Proxmox, OPNsense, LXC, Kali VM, milestone, end of week).
- **Blockers:** free licence limits (3 policies / 3 routes) for week 2; the licence must reach FortiGuard to stay valid (D026).

## 2026-11-21 (evening) — Meriem: INET-RTR done, FG-A1 configured · Niama: FG-HQ-01 imported
Tasks refer to the week-1 plans. No password in the repo (D025).

### Meriem — Member 2 (Machine 2)
- **Done:**
  - Task 6 ✅ INET-RTR finished and tested after reboot: `ens33` 203.0.113.1/24 (VMnet2), `ens34` 198.51.100.1/24 (VMnet3), `ens35` 192.0.2.1/24 (VMnet4), `ens36` DHCP 192.168.87.129 (VMnet8 NAT). `ip_forward=1`, nftables masquerade on `ens36`, chrony serves the lab (stratum 3, synchronised). Internet + DNS OK. Snapshot "base-ok". Files: `machine2/inet-router/`.
  - Admin access: SSH key (ed25519) from the Windows host to INET-RTR; `~/.ssh/config` shortcuts `inet-rtr` (192.168.87.129, user `meriem`) and `fg-a1` (203.0.113.20, user `admin`, ProxyJump `inet-rtr`).
  - Task 8 ✅ FG-A1 imported from `FortiGate-VM64.ovf` (FortiOS 7.4.13 build 2933), 1 vCPU, 2 GB, exactly 3 NICs: port1 = VMnet2, port2 = VMnet3, port3 = VMnet14 (NICs 4–10 removed: licence limit, D021). Free permanent EVAL licence activated with Meriem's Fortinet account: Model EVAL, 1 CPU, 2 GB, max 3 interfaces / 3 policies / 3 routes, low encryption only, no FortiGuard.
  - Task 9 ✅ FG-A1 configured (details and CLI: `machine2/fg-a1/fg-a1-week1.md`): port1 203.0.113.20/24 (ping ssh), port2 198.51.100.20/24 (ping), port3 10.2.10.1/24 (ping); default route via 203.0.113.1 on port1; DNS 8.8.8.8 / 1.1.1.1 cleartext (D020); auto-firmware-upgrade disabled (D019); timezone UTC (D018); NTP 203.0.113.1 (synchronised, offset ~9 ms); admintimeout 30; DHCP on port3 10.2.10.100–200 with vci-match disabled (D023); policy 1 `LAN-to-WAN-temp` (port3 → port1, ALL, NAT — temporary, replaced in week 3); admin trusthost 203.0.113.1/32 (D021). Tested: ping 203.0.113.1, 198.51.100.1, 8.8.8.8, google.com. Snapshot "base-ok". Licence use: 3/3 interfaces, 1/3 policies, 1/3 routes.
  - Task 10 🔄 PC-A1 being installed (finished later the same day — see the "night" entry).
- **Next this week:** finish task 10; task 3 (ZeroTier account); task 7 (ZeroTier with Niama); tasks 11–16 (Proxmox, OPNsense, LXC, Kali VM, milestone, end of week).
- **Blockers:** free licence = 3 policies / 3 routes — SD-WAN and IPsec in week 2 need more (academic licence requested).

### Niama — Member 1 (Machine 1) — what we know
- VMware NAT (VMnet8) = 192.168.159.0/24 (D014). One planned network is on **VMnet19** (VMware on Windows only has VMnet0–VMnet19); mapping to be confirmed by Niama (D015).
- FG-HQ-01 imported; port1 temporarily on VMnet8 NAT (DHCP 192.168.159.130) to activate the licence; DNS fixed (8.8.8.8 / 1.1.1.1, cleartext — D020).
- Her admin password was typed on an AZERTY keyboard in the FortiGate console → it must be **re-set with a US keyboard layout** so it is stored as typed (D022).
- **Next:** activate the licence with **her own** Fortinet account; disable auto-firmware-upgrade (D019); timezone UTC (D018); move port1 back to VMnet2 with 203.0.113.10/24, default route via 203.0.113.1, `allowaccess ping` only on port1; NTP 203.0.113.1 once ZeroTier works.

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
