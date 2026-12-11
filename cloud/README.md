# Cloud — VM-CLOUD-WEB on Microsoft Azure (Machine 2, Meriem)

Decision **D044** (2026-12-11): the cloud site of Tradewind is **one Azure VM** that carries the customer web app, the WAF
(Nginx + ModSecurity + OWASP CRS) **and** the GW-CLOUD role (strongSwan, HQ–Cloud IPsec tunnel). Google Cloud was tried first,
then abandoned. There is no separate GW-CLOUD VM (the old 10.10.1.4 is gone).

No secret in this folder (D025): no subscription ID, no tenant ID, no account e-mail, no SSH private key, no PSK.
The PSK of the HQ–Cloud tunnel is given to Niama privately and kept in `C:\ISO\lab-passwords.txt`.

## Resources
| Item | Value |
|---|---|
| Provider | Microsoft Azure — subscription **Azure for Students** |
| Region | **France Central** (or the region the subscription allows) — region used: ____ |
| Resource group | **`rg-tradewind-cloud`** (holds every resource below) |
| VNet | **`vnet-tradewind-cloud`** — **10.10.0.0/16** |
| Subnet | **`snet-web`** — **10.10.1.0/24** |
| VM name | **VM-CLOUD-WEB** |
| VM size | small B-series — size used: ____ |
| Image | Debian 12/13 or Ubuntu 24.04 — image used: ____ |
| Admin user | `labadmin`, **SSH key only** (password login disabled) |
| Private IP | **10.10.1.10** (static) |
| Public IP | **static**, `<CLOUD_PUBLIC_IP>` = ____ (fill in after creation; also in `shared/tunnel-sheets/hq-cloud.md`) |
| Roles on the VM | web app + WAF (task C3) · GW-CLOUD: strongSwan `swanctl`, D039 DES, NAT-T (task 10, T5) · Wazuh agent → Wazuh Cloud (D043) |

## NSG (network security group) — inbound rules
| Priority | Name | Protocol / port | Source | Why |
|---|---|---|---|---|
| 100 | `SSH-from-admin` | TCP 22 | **Meriem's public IP only** (`<ADMIN_PUBLIC_IP>/32`) | administration |
| 110 | `HTTP-HTTPS` | TCP 80, 443 | any | web app + WAF; T8 from Kali through INET-RTR's NAT |
| 120 | `IKE-NAT-T` | UDP 500, 4500 | any (or the home public IP) | HQ–Cloud tunnel from FG-HQ (NAT-T, D044) |
| default | — | everything else | — | denied (Azure default rules) |

Outbound: Azure default (allowed to the Internet) — needed for `apt` and for the Wazuh agent (TCP 1514/1515, D043).
Gateway and web app are the same VM, so **no IP forwarding and no Azure route table** are needed.

## Verify
```bash
# from Windows (key in C:\Users\<you>\.ssh\)
ssh labadmin@<CLOUD_PUBLIC_IP>
# on the VM
ip -br addr                        # eth0 10.10.1.10/24
timedatectl                        # Africa/Casablanca
# from INET-RTR
curl -s -o /dev/null -w "%{http_code}\n" http://<CLOUD_PUBLIC_IP>/
```
📸 `docs/report/img/w3-17-cloud-vpc-vm.png`: resource group overview + VM overview (private IP 10.10.1.10, public IP) — no
subscription ID visible (crop or blur it).

## Delete everything after the defence (Fri 18/12/2026)
Deleting the resource group deletes every resource in it (VM, OS disk, NIC, public IP, NSG, VNet).
1. Keep the evidence first: screenshots in `docs/report/img/` / `tests/results/T5`, `tests/results/T8`; WAF config in `cloud/waf/`.
2. Wazuh: stop the agent on the VM (`sudo systemctl disable --now wazuh-agent`).
3. Azure portal → **Resource groups** → `rg-tradewind-cloud` → **Delete resource group** → type the name → **Delete**.
   Or Azure CLI: `az group delete --name rg-tradewind-cloud --yes`
4. Check: **All resources** shows nothing from the project (also look for a leftover `NetworkWatcherRG`, created automatically
   by Azure; delete it if it is empty).
5. Note the deletion date in `docs/progress.md`. 📸 empty resource list.
