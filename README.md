# Tradewind-backbone — Secure hybrid SD-WAN lab

Project (2 members, 4 weeks): a virtual lab for **Tradewind**, a fictional logistics company with one headquarters (HQ), two branches and a customer web app in a public cloud, linked by a resilient, secure and monitored hybrid WAN.

- **WAN:** IPsec hub-and-spoke (HQ = hub), FortiGate SD-WAN on 2 WAN links with SLA probes and automatic failover; two-tier HQ: FortiGate edge FG-HQ + OPNsense active/passive pair FW-HQ-01/02 (decision D030).
- **Multi-vendor:** OPNsense (+ Suricata) on Proxmox at Branch 2. The FortiGate EVAL licence only allows DES, which OPNsense's kernel refuses, so the HQ–Branch 2 IPsec ends on **VPN-B2** (Debian + strongSwan) behind OPNsense (D039, D040).
- **Cloud:** free-tier VM linked to HQ by IPsec, web app behind a WAF (Nginx + ModSecurity + OWASP CRS).
- **Security:** zones with default-deny, IPS, AV, web filtering, SSL VPN, admin/read-only roles + MFA, hardening.
- **SOC:** Wazuh Cloud (managed, D043 — agents over the Internet + one syslog relay per site); attacks from Kali (Nmap, Hydra, sqlmap) must be detected.
- **Done = tests T1–T10** (tunnels up, failover < 5 s, HA ≤ 5 lost packets, WAF, IPS, Wazuh detection, …).

Platforms: VMware Workstation + Proxmox VE, FortiGate-VM (FortiOS 7.4.x), OPNsense, Wazuh Cloud (D043), Kali, Windows Server 2022, Debian 13. The two machines share only WAN1/WAN2, extended with ZeroTier (VXLAN 10 / 20, D037).

Full specification and rules: [CLAUDE.md](CLAUDE.md).

## Team

| Member | Machine | Scope |
|---|---|---|
| **Member 1 — Niama** | Machine 1 | HQ: FortiGate edge FG-HQ + OPNsense HA pair FW-HQ-01/02, central security, SOC owner (Wazuh Cloud, D043) |
| **Member 2 — Meriem** ([@meriembarhi](https://github.com/meriembarhi)) | Machine 2 | Simulated Internet, Branch 1, Branch 2 (Proxmox: OPNsense + VPN-B2), Cloud, Attacker (KALI VM) |

## Repo layout

```
machine1/   HQ — fg-hq/ srv-ad/ srv-wazuh/ (obsolete, D043) srv-web-dmz/ zerotier-bridge/   (Member 1 — Niama)
machine2/   inet-router/ fg-a1/ opnsense/ proxmox-lxc/ kali/   (Member 2 — Meriem)
cloud/      Azure VNet, VM (web app + WAF + GW-CLOUD), tunnel — D044
shared/     tunnel-sheets/ — one parameter sheet per IPsec tunnel
tests/      T1..T10 scripts, results, screenshots
docs/       plan/, progress.md, decisions.md, report/, diagrams/
```

## Project plan (`docs/plan/`)

| File | Content |
|---|---|
| [Architecture_SDWAN.pdf](docs/plan/Architecture_SDWAN.pdf) | Architecture overview, IPsec/SD-WAN, HA & security, SOC, addressing plan — **v2.4** (two-tier HQ D030, ZeroTier VXLAN D037, branch 2 VPN-B2 D040, Wazuh Cloud D043, Azure cloud D044). Source: [`docs/plan/src/Architecture_SDWAN.html`](docs/plan/src/Architecture_SDWAN.html); v1 in Git history (`b5186a2`) |
| [Cahier_des_charges_SDWAN.docx](docs/plan/Cahier_des_charges_SDWAN.docx) | Requirements specification (cahier des charges) |
| [plan-4-weeks.md](docs/plan/plan-4-weeks.md) | **Current 4-week plan** (updated 2026-12-08, aligned with D030–D043): overview by member, joint sessions, test ownership and status, deliverables, risks |
| [Repartition_projet_SDWAN_2_machines.pdf](docs/plan/Repartition_projet_SDWAN_2_machines.pdf) | Kickoff split (20/11, historical — superseded by `plan-4-weeks.md`): logical steps, remote work, coordination |

**Detailed weekly plans** (What → How → Why → Done when → Evidence):

| Week | Niama (Member 1, Machine 1) | Meriem (Member 2, Machine 2) |
|---|---|---|
| W1 21/11–29/11 | [week1-member1-niama.md](docs/week1-member1-niama.md) | [week1-member2-meriem.md](docs/week1-member2-meriem.md) |
| W2 30/11–06/12 | [week2-member1-niama.md](docs/week2-member1-niama.md) | [week2-member2-meriem.md](docs/week2-member2-meriem.md) |
| W3 07/12–13/12 | [week3-member1-niama.md](docs/week3-member1-niama.md) | [week3-member2-meriem.md](docs/week3-member2-meriem.md) |
| W4 14/12–20/12 | [week4-member1-niama.md](docs/week4-member1-niama.md) | [week4-member2-meriem.md](docs/week4-member2-meriem.md) |

## Guides

| File | Content |
|---|---|
| [docs/setup-nested-virtualization.md](docs/setup-nested-virtualization.md) | Enable nested virtualization on Windows ("Lab" boot entry without Hyper-V) for Proxmox inside VMware — Machine 2 only |
| [docs/debian-standard.md](docs/debian-standard.md) | Common install standard for every Debian 13 VM (user `labadmin`, time zone, NTP, checklist) — both machines |
## Working routine (both members)
- **Start of session:** `git pull` (get the other member's changes).
- **During:** every change (architecture, addressing, config, decision) is written to the repo the same day —
  `docs/progress.md`, `docs/decisions.md`, `CLAUDE.md` (sections 3–5), the device folder, `shared/tunnel-sheets/`.
- **End of session:** `powershell -ExecutionPolicy Bypass -File .\scripts\git-sync.ps1 -Message "..."` (blocks secrets, then commit + pull + push).
- Shared report (Claude doc): https://claude.ai/artifact/FeL5oA5DYDxyM8uVcmEras — report material also in `docs/report/`.

## Secrets

Never commit real secrets. Use placeholders such as `<PSK_HQ_A1_WAN1>`; real values live outside the repo in `C:\ISO\lab-passwords.txt` (D025). `scripts/git-sync.ps1` refuses to push a PSK or password.
