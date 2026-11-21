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

## Open decisions
- Member 1 / Member 2 assignment.
- IKE version, proposals (encryption/hash/DH), lifetimes — must fit trial-licence crypto limits and be supported by OPNsense and the cloud gateway.
- HQ–Cloud tunnel: which HQ WAN (WAN1 or WAN2) and the GW-CLOUD public IP / cloud provider.
- OPNsense WAN2 (198.51.100.30): use it or not (needed for HQ–B2 WAN2 tunnel). The architecture PDF and the scenario use it.
- T10 scope: CLAUDE.md and the PDF say "read-only admin cannot change config (+ MFA)"; the scenario brief also linked SSL VPN to T10. The scenario currently covers both under T10.
- T7 target path: how KALI reaches SSH on SRV-WEB-DMZ (test-only policy `KALI-to-DMZ-ssh-test`, source 192.0.2.100 only).
- SSL VPN port and client pool.
