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
| Region | **Sweden Central** (region allowed by the student subscription) |
| Resource group | **`rg-tradewind-cloud`** (holds every resource below) |
| VNet | **`vnet-tradewind-cloud`** — **10.10.0.0/16** |
| Subnet | **`snet-web`** — **10.10.1.0/24** |
| VM name | **VM-CLOUD-WEB** (Azure name `vm-cloud-web`), NIC `vm-cloud-web887`, NSG `vm-cloud-web-nsg`, public IP resource `vm-cloud-web-ip` |
| VM size | **Standard_B2ts_v2** (2 vCPU, 1 GB, x64). B1s not offered; B2ats_v2 failed with `AllocationFailed` (no capacity in the region) |
| Image | **Ubuntu Server 24.04 LTS** x64 Gen2, OS disk 30 GB Standard SSD (deleted with the VM) |
| Admin user | `labadmin`, **SSH key only, Ed25519** (password login disabled); private key only on Meriem's PC (`~/.ssh/`), never in Git |
| Private IP | **10.10.1.10** (static) |
| Public IP | **static, Standard SKU: 51.107.188.73** (also in `shared/tunnel-sheets/hq-cloud.md`) |
| Roles on the VM | web app + WAF (task C3) · GW-CLOUD: strongSwan `swanctl`, D039 DES, NAT-T (task 10, T5) · Wazuh agent → Wazuh Cloud (D043) |

## Web app (`cloud/webapp/`) — version v3 déployée sur VM-CLOUD-WEB (12/12)
Fichiers : `index.php` (une page PHP 8.3 + SQLite, sans framework) et `seed.sql` (12 colis fictifs, TW-1001 → TW-1012, dont des
expéditions internationales Tanger Med ↔ Espagne / Portugal / Belgique / France).

Sections de la page (v3) : barre de contact, en-tête collant avec menu, accueil avec formulaire de suivi et illustration
vectorielle (itinéraire Europe – Tanger Med – Casablanca), bandeau de chiffres, résultat de suivi (frise en 4 étapes
avec icônes SVG + détail), services (4 cartes), réseau (7 agences + carte schématique SVG), entreprise (chiffres et valeurs),
contact (bloc navy avec lien mailto), pied de page. Palette bleu marine / blanc / orange ; icônes en SVG inline (aucune
requête externe) ; responsive (ordinateur, tablette, mobile) ; animations légères désactivées si `prefers-reduced-motion`.
Le « Pourquoi nous » de la v2 est fusionné dans « Entreprise » (moins de sections, même contenu).

**État réel :** la v3 est en ligne sur http://51.107.188.73/ (remplacement de `/var/www/tradewind/index.php` ; la base
`shipments.db` et `seed.sql` ne changent pas). L'ancienne version est sauvegardée sur la VM : `/home/labadmin/index.v2.bak`.
Contrôles après déploiement : HTTP 200, frise TW-1002 à 4 étapes, TW-1012 trouvé, SQLi renvoie 12 colis, XSS présent.
Le rendu mobile n'a pas été vérifié.

### Page de démonstration phishing (`phishing-demo.php`) — MARKET, déployée (commit `9c9ef50`)
Déployée sur `/var/www/tradewind/phishing-demo.php` (md5 `02dcbb8d21ba1e4f7cbbbba361c711f2`, identique au dépôt).
Contrôles après déploiement : P1 HTTP 200 ; P2 marqueur « PHISHING SIMULATION » présent ; P3 `?next=/phishing-demo.php`
renvoie `Location: /phishing-demo.php` ; P4 XSS toujours présent ; P5 SQLi renvoie 12 colis.
Cible de l'Open Redirect (`/?next=/phishing-demo.php`). Boutique fictive **MARKET** (indépendante de Tradewind) : bandeau rouge
« PHISHING SIMULATION — EDUCATIONAL PURPOSE ONLY », en-tête (recherche locale, My Account, panier fictif), barre bordeaux,
bannière promo, roue de la fortune en SVG (6 récompenses fictives, résultat affiché dans une fenêtre), 4 produits en
illustrations SVG, panneau de confiance, barre promo, pied de page avec l'avertissement pédagogique.
Aucun formulaire, aucune requête vers un serveur, aucune ressource externe ; aucun mot de passe ni donnée bancaire collecté.
Contrôles : `php -l` OK ; visuel vérifié dans le navigateur (bureau 1280 px et mobile) sur une copie isolée de la VM ;
bouton SPIN NOW testé (résultat « You won 10% OFF! » affiché) ; panier et recherche testés. Non vérifié : tablette, autres navigateurs.

**Deux points volontairement vulnérables (test T8), isolés dans des fonctions dédiées :**
| Attaque | Paramètre | Fonction | Payload de démonstration |
|---|---|---|---|
| SQL Injection | `?ref=` | `track_shipments()` | `?ref=x' OR '1'='1` (liste les 12 colis) |
| XSS réfléchi | `?msg=` | `unsafe_notice()` | `?msg=<script>alert(1)</script>` (alerte inoffensive, aucun cookie) |

Le Path Traversal n'est pas inclus (choix validé). Le WAF (ModSecurity + CRS) n'est pas encore configuré : C3 est une étape séparée.

Tests réalisés en local sur une copie isolée de la VM (serveur PHP temporaire, base de test supprimée) :
syntaxe PHP valide ; 12 colis en base ; suivi TW-1002 affiche 4 étapes ; TW-1006 à TW-1012 trouvés ; SQLi renvoie 12 colis ;
XSS présent dans la page ; aucune notice sans `?msg=`. **Non encore fait :** déploiement de la v3 sur la VM et contrôle sur le site réel.
Contrôle v3 (même méthode, copie isolée, serveur temporaire supprimé ensuite) : `php -l` OK ; `?ref=TW-1002` 4 étapes ; `?ref=TW-1012` trouvé ;
SQLi renvoie 12 colis ; `?msg=<script>alert(1)</script>` présent non échappé ; HTTP 200.
Non vérifié : rendu visuel réel (navigateur) et mobile.

## NSG (network security group) — inbound rules
| Priority | Name | Protocol / port | Source | Why |
|---|---|---|---|---|
| 100 | `Allow-SSH-admin` | TCP 22 | **Meriem's home public IP only** (`<ADMIN_PUBLIC_IP>`) | administration (ES9) |
| 110 | `Allow-HTTP-HTTPS` | TCP 80, 443 | any | web app + WAF; T8 from Kali through INET-RTR's NAT |
| 120 | `Allow-IPsec-HQ` | UDP 500, 4500 | **Meriem's home public IP only** — FG-HQ reaches the Internet through INET-RTR on Machine 2, so the cloud sees the same IP | HQ–Cloud tunnel (NAT-T, D044) |
| default | — | everything else | — | denied (Azure default rules) |

Outbound: Azure default (allowed to the Internet) — needed for `apt` and for the Wazuh agent (TCP 1514/1515, D043).
Gateway and web app are the same VM, so **no IP forwarding and no Azure route table** are needed.

## Verify
```bash
# from Windows (key in C:\Users\<you>\.ssh\)
ssh -i ~/.ssh/vm-cloud-web_key.pem labadmin@51.107.188.73
# on the VM
ip -br addr                        # eth0 10.10.1.10/24
timedatectl                        # Etc/UTC, synchronised (kept in UTC like OPNsense/FortiGates)
# from INET-RTR
curl -s -o /dev/null -w "%{http_code}\n" http://51.107.188.73/
```
📸 Evidence (11/12): `w3-17a-azure-vnet-addressing.png`, `w3-17b-azure-vnet-review.png`, `w3-17c-azure-vm-review.png`,
`w3-17d-azure-vm-deployed.png`, `w3-17e-azure-static-private-ip.png`, `w3-17f-azure-nsg-inbound-rules.png` (admin IP blurred),
`w3-17g-vm-cloud-web-ssh.png` (eth0 10.10.1.10/24, gw 10.10.1.1, UTC, egress 51.107.188.73).

## Delete everything after the defence (Fri 18/12/2026)
Deleting the resource group deletes every resource in it (VM, OS disk, NIC, public IP, NSG, VNet).
1. Keep the evidence first: screenshots in `docs/report/img/` / `tests/results/T5`, `tests/results/T8`; WAF config in `cloud/waf/`.
2. Wazuh: stop the agent on the VM (`sudo systemctl disable --now wazuh-agent`).
3. Azure portal → **Resource groups** → `rg-tradewind-cloud` → **Delete resource group** → type the name → **Delete**.
   Or Azure CLI: `az group delete --name rg-tradewind-cloud --yes`
4. Check: **All resources** shows nothing from the project (also look for a leftover `NetworkWatcherRG`, created automatically
   by Azure; delete it if it is empty).
5. Note the deletion date in `docs/progress.md`. 📸 empty resource list.
