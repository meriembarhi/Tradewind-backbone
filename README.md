# Tradewind-backbone — Secure hybrid SD-WAN lab

Project (2 members, 4 weeks): a virtual lab for **Tradewind**, a fictional logistics company with one headquarters (HQ), two branches and a customer web app in a public cloud, linked by a resilient, secure and monitored hybrid WAN.

- **WAN:** IPsec hub-and-spoke (HQ = hub), FortiGate SD-WAN on 2 WAN links with SLA probes and automatic failover; two-tier HQ: FortiGate edge FG-HQ + OPNsense active/passive pair FW-HQ-01/02 (decision D030).
- **Multi-vendor:** OPNsense (+ Suricata) on Proxmox at Branch 2, IPsec interoperable with FortiGate.
- **Cloud:** free-tier VM linked to HQ by IPsec, web app behind a WAF (Nginx + ModSecurity + OWASP CRS).
- **Security:** zones with default-deny, IPS, AV, web filtering, SSL VPN, admin/read-only roles + MFA, hardening.
- **SOC:** Wazuh (agents + syslog); attacks from Kali (Nmap, Hydra, sqlmap) must be detected.
- **Done = tests T1–T10** (tunnels up, failover < 5 s, HA ≤ 5 lost packets, WAF, IPS, Wazuh detection, …).

Platforms: VMware Workstation + Proxmox VE, FortiGate-VM (FortiOS 7.4.x), OPNsense, Wazuh, Kali, Windows Server 2022, Debian 13. The two machines share only WAN1/WAN2, extended with ZeroTier (L2 bridge).

Full specification and rules: [CLAUDE.md](CLAUDE.md).

## Team

| Member | Machine | Scope |
|---|---|---|
| **Member 1 — Niama** | Machine 1 | HQ: FortiGate edge FG-HQ + OPNsense HA pair FW-HQ-01/02, central security, SOC (Wazuh) |
| **Member 2 — Meriem** ([@meriembarhi](https://github.com/meriembarhi)) | Machine 2 | Simulated Internet, Branch 1, Branch 2 (Proxmox/OPNsense), Cloud, Attacker (KALI VM) |

## Repo layout

```
machine1/   HQ — fg-hq/ srv-ad/ srv-wazuh/ srv-web-dmz/ zerotier-bridge/   (Member 1 — Niama)
machine2/   inet-router/ fg-a1/ opnsense/ proxmox-lxc/ kali/   (Member 2 — Meriem)
cloud/      VPC, VM, WAF, tunnel
shared/     tunnel-sheets/ — one parameter sheet per IPsec tunnel
tests/      T1..T10 scripts, results, screenshots
docs/       plan/, progress.md, decisions.md, report/, diagrams/
```

## Project plan (`docs/plan/`)

| File | Content |
|---|---|
| [Architecture_SDWAN.pdf](docs/plan/Architecture_SDWAN.pdf) | Architecture overview, IPsec/SD-WAN, HA & security, SOC, addressing plan — **v2.1** (two-tier HQ D030, ZeroTier VXLAN D037, ens33–ens36). Source: [`docs/plan/src/Architecture_SDWAN.html`](docs/plan/src/Architecture_SDWAN.html); v1 in Git history (`b5186a2`) |
| [Cahier_des_charges_SDWAN.docx](docs/plan/Cahier_des_charges_SDWAN.docx) | Requirements specification (cahier des charges) |
| [Repartition_projet_SDWAN_2_machines.pdf](docs/plan/Repartition_projet_SDWAN_2_machines.pdf) | Full plan: work split, logical steps, remote work (ZeroTier), coordination, tests, risks |

## Guides

| File | Content |
|---|---|
| [docs/setup-nested-virtualization.md](docs/setup-nested-virtualization.md) | Enable nested virtualization on Windows ("Lab" boot entry without Hyper-V) for Proxmox inside VMware — Machine 2 only |
| [docs/debian-standard.md](docs/debian-standard.md) | Common install standard for every Debian 13 VM (user `labadmin`, time zone, NTP, checklist) — both machines |
## Secrets

Never commit real secrets. Use placeholders such as `<PSK_HQ_A1_WAN1>`; real values live in a local `.env` (git-ignored).
