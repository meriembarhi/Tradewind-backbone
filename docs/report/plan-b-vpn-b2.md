# Plan B — passerelle VPN-B2 pour l'agence 2 (explications pour le rapport)

> Rédigé le 05/12/2026 (Meriem). Décisions liées : D038 (bogons), D039 (constat DES), D040 (plan B retenu).
> Aucun secret dans ce fichier (D025).

## 1. Le problème

- La licence d'évaluation permanente de FortiGate-VM n'autorise qu'un chiffrement faible : en phase 1 et en phase 2,
  seules les propositions **DES** (`des-md5` … `des-sha512`) et, en phase 2, **NULL** sont proposées.
- Test du 30/11/2026 (tunnel temporaire FG-A1 ↔ OPNsense) :
  - la **phase 1 (IKE)** fonctionne : strongSwan (le logiciel IPsec d'OPNsense) accepte
    `DES_CBC / HMAC_SHA2_256_128 / PRF_HMAC_SHA2_256 / MODP_2048`, et l'authentification par PSK réussit ;
  - la **phase 2 (ESP)** échoue : le **noyau FreeBSD** d'OPNsense refuse d'installer une association de sécurité
    en DES ou en NULL (`unable to add SAD entry … Invalid argument (22)`), FreeBSD ayant retiré ces algorithmes.
- Conséquence : avec la licence d'évaluation, **aucun tunnel FortiGate ↔ OPNsense ne peut transporter de trafic**.
  Le tunnel siège ↔ agence 1 (FortiGate ↔ FortiGate) n'est pas concerné.

L'IPsec fonctionne sur deux étages, ce qui explique le résultat :

| Étage | Rôle | Sur OPNsense | Sur VPN-B2 |
|---|---|---|---|
| strongSwan (`charon`) | négocie le tunnel (IKE), vérifie la PSK | DES accepté | DES accepté |
| Noyau du système | chiffre / déchiffre chaque paquet (ESP) | **DES refusé** (FreeBSD) | **DES accepté** (Linux) |

## 2. La solution retenue

On ajoute **VPN-B2**, une petite VM Debian 13 + strongSwan dans le Proxmox de l'agence 2. Le noyau Linux accepte
encore DES (test du 05/12/2026 : `ip xfrm state add … enc 'cbc(des)' auth-trunc 'hmac(sha256)' … 128` accepté).
VPN-B2 termine les tunnels `B2-WAN1` / `B2-WAN2` avec FG-HQ.

**OPNsense garde tous ses rôles** ; VPN-B2 ne fait que chiffrer et déchiffrer (un « concentrateur VPN ») :

| Rôle à l'agence 2 | Équipement |
|---|---|
| Pare-feu WAN (tout bloqué par défaut) | OPNsense |
| Passerelle et segmentation LAN 10.3.10.0/24, SERVERS 10.3.20.0/24 | OPNsense |
| DHCP, NAT vers Internet | OPNsense |
| Filtrage du trafic venant du siège (matrice de flux) | OPNsense |
| IDS/IPS Suricata (semaine 3) | OPNsense |
| Chiffrement IPsec avec FG-HQ | **VPN-B2** |

### Placement : derrière OPNsense, sur un transit dédié

```
FG-HQ ══ tunnel IPsec (NAT-T) ══> 203.0.113.30 OPNsense ── TRANSIT 10.3.0.0/29 (vmbr4) ── VPN-B2 10.3.0.2
                                       │ 10.3.0.1
                         LAN 10.3.10.0/24 · SERVERS 10.3.20.0/24  (filtrés par OPNsense)
```

| Élément | Adresse | Réseau |
|---|---|---|
| OPNsense WAN | 203.0.113.30 | vmbr1 (WAN1) |
| OPNsense TRANSIT (vtnet4, opt3) | 10.3.0.1/29 | vmbr4 |
| VPN-B2 (VM 104, `ens18`) | 10.3.0.2/29, passerelle 10.3.0.1 | vmbr4 |
| Transit du tunnel B2-WAN1 / B2-WAN2 | 10.255.2.1 ↔ .2 / 10.255.2.5 ↔ .6 | dans le tunnel |

Pourquoi **derrière** OPNsense plutôt qu'à côté sur le WAN :
- OPNsense reste le **seul point d'entrée** de l'agence (une seule adresse publique, 203.0.113.30) ;
- VPN-B2 n'est **pas exposée** à Internet ; seuls les paquets IKE venant de FG-HQ lui sont transmis ;
- les fiches de tunnel ne changent pas (pair = 203.0.113.30), il faut seulement activer le NAT-T.

Pourquoi un **réseau de transit dédié** (vmbr4) plutôt que mettre VPN-B2 dans SERVERS :
- sinon le routage serait **asymétrique** (aller VPN-B2 → serveur en direct, retour serveur → OPNsense → VPN-B2) et
  OPNsense ne verrait qu'une moitié des échanges ;
- séparation en zones (ES1) : VPN-B2 reçoit du trafic d'Internet, elle a sa propre zone ;
- même architecture qu'au siège (transit FG-HQ ↔ FW-HQ 10.1.0.0/29, D030).

Pourquoi un **/29** : 6 adresses utilisables pour 2 équipements (le plus petit réseau qui suffit, avec une marge).

## 3. Le trajet des paquets

**Agence 2 → siège** (ex. PC-A2 10.3.10.159 → SRV-AD 10.1.20.10) :
1. PC-A2 envoie le paquet en clair à sa passerelle OPNsense ;
2. OPNsense le **filtre** (règles LAN), voit la route 10.1.0.0/16 → 10.3.0.2 et l'envoie sur TRANSIT ;
3. VPN-B2 le **chiffre** (ESP en DES, encapsulé dans UDP 4500 = NAT-T) ;
4. OPNsense fait le **NAT de source** (10.3.0.2 → 203.0.113.30, port conservé) et l'envoie sur le WAN ;
5. INET-RTR → FG-HQ, qui déchiffre et remet le paquet au siège.

**Siège → agence 2** :
1. FG-HQ chiffre et envoie vers 203.0.113.30, UDP 500 / 4500 ;
2. OPNsense **redirige** (NAT de destination) vers 10.3.0.2 ;
3. VPN-B2 **déchiffre** et renvoie le paquet en clair vers sa passerelle 10.3.0.1 ;
4. OPNsense le **filtre** (règles TRANSIT) et le remet au LAN.

OPNsense voit donc chaque paquet **deux fois** : en clair (filtrage, inspection) et chiffré (NAT, redirection).
Le trafic Internet de l'agence 2 ne passe **pas** par VPN-B2 : seule la destination 10.1.0.0/16 est routée vers elle.

## 4. La configuration d'OPNsense (étape B5)

| Réglage | Menu | Valeur | Pourquoi |
|---|---|---|---|
| Interface TRANSIT | Interfaces → [TRANSIT] | vtnet4, 10.3.0.1/29, **sans passerelle** | lien vers VPN-B2 ; pas une sortie Internet |
| Bogons | Interfaces → [WAN] | *Block bogon networks* décoché (D038) | 203.0.113.0/24 et 198.51.100.0/24 sont des plages de documentation, classées « bogons » |
| Redirection IKE | Firewall → NAT → Destination NAT | WAN, UDP 500, source FG-HQ → 10.3.0.2:500, *Firewall rule: Pass* | FG-HQ ouvre le tunnel vers 203.0.113.30, OPNsense le transmet à VPN-B2 |
| Redirection NAT-T | idem | WAN, UDP 4500, source FG-HQ → 10.3.0.2:4500, *Pass* | l'ESP voyage dans UDP 4500 à cause du NAT |
| NAT de source à port fixe | Firewall → NAT → Source NAT (mode **Hybrid**) | WAN, UDP, source 10.3.0.2/32 → WAN address, **static-port** | voir ci-dessous |
| Passerelle | System → Gateways | `GW_VPNB2` = 10.3.0.2 sur TRANSIT, **non upstream** | une route pointe toujours vers une passerelle |
| Route | System → Routes | 10.1.0.0/16 via `GW_VPNB2` | le trafic vers le siège prend le chemin de VPN-B2 |
| Règles | Firewall → Rules → LAN / TRANSIT | selon la matrice de flux (semaine 3) | OPNsense filtre tout ce qui entre et sort du tunnel |

**Le port fixe (static port).** Quand VPN-B2 envoie vers FG-HQ, OPNsense remplace l'adresse privée 10.3.0.2 par
203.0.113.30 et, par défaut, change aussi le **port source au hasard** (PAT, mesure de sécurité). FG-HQ verrait alors
son pair sur un port inattendu et le tunnel deviendrait instable (chute au renouvellement des clés). La règle manuelle
garde les ports 500 / 4500 d'origine, **uniquement pour VPN-B2**. Le mode **Hybrid** permet d'ajouter cette règle tout
en gardant les règles automatiques pour le reste de l'agence (le mode *Manual* les supprimerait).

**Limitation de la source à FG-HQ** dans les redirections : seul le siège peut ouvrir un tunnel vers l'agence 2 ;
un scanner (Kali) ne peut pas atteindre strongSwan (durcissement).

## 5. La configuration de VPN-B2 (étapes B3–B4)

- VM 104 `vpn-b2`, Debian 13 minimal (sans interface graphique, 1,1 Go utilisés), 1 vCPU type `x86-64-v2-AES` (D031),
  512 Mo de RAM, disque 4 Go, une carte sur vmbr4, démarrage automatique avec Proxmox, snapshot `base-ok`.
- Utilisateur `labadmin` (D027), root désactivé ; SSH depuis le réseau d'admin uniquement
  (route Windows `10.3.0.0/29 via 10.99.0.31` + règle OPNsense ADMIN → 10.3.0.2 TCP 22).
- `net.ipv4.ip_forward = 1` (`/etc/sysctl.d/99-vpn-b2.conf`) : VPN-B2 relaie les paquets entre le tunnel et OPNsense.
- strongSwan : paquets `strongswan-swanctl` + `charon-systemd`, configuration au format `swanctl`
  (`/etc/swanctl/conf.d/`), même format que sur OPNsense.

## 6. Sécurité et inspection (IPS)

- Un IPS ne lit pas le contenu d'un paquet chiffré : **on inspecte au point de déchiffrement**.
- Sur OPNsense : Suricata en mode **IPS sur LAN et TRANSIT** (trafic en clair, y compris ce qui sort du tunnel) et en
  mode **IDS sur le WAN** (on n'y voit que les en-têtes IKE / ESP : utile pour les scans et les attaques contre IKE).
- Le plan B ne fait rien perdre : le trafic déchiffré par VPN-B2 repasse par OPNsense.
- Un tunnel IPsec protège le trafic **entre** les sites, pas **contre** ce qu'il transporte : un attaquant au siège
  peut attaquer l'agence à travers le tunnel, d'où le filtrage et l'inspection en sortie de tunnel.

## 7. Limites (à citer dans le rapport)

- **Chiffrement faible** : DES, imposé par la licence d'évaluation. En production : AES-256-GCM (licence complète ou
  académique), et OPNsense terminerait lui-même le tunnel.
- **Écart au cahier des charges** : le tunnel ne se termine pas sur OPNsense (validation de l'encadrant demandée).
- **Point unique de défaillance** : si VPN-B2 tombe, l'agence 2 perd le siège (mais garde Internet). En production :
  deux passerelles, ou OPNsense seul.
- **Retour arrière** si la licence académique arrive : éteindre VPN-B2, retirer redirections / route / passerelle,
  configurer l'IPsec dans OPNsense en AES. Le LAN, les règles et Suricata ne changent pas.
