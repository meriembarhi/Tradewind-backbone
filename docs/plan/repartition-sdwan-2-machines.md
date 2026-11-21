# Répartition du projet SD-WAN entre 2 membres et 2 machines

Source unique : *Cahier des charges — Infrastructure hybride SD-WAN sécurisée (FortiGate HA, OPNsense, Proxmox, Cloud, Wazuh)*, v1.0, novembre 2026, 4 semaines.

## 1. Principe du découpage
Découpage **par site** (§4 du cahier des charges) : chaque machine héberge des sites complets. Seuls les réseaux WAN simulés (VMnet2 et VMnet3, §8.1) sont partagés entre les deux machines.

| | Machine 1 — Membre 1 | Machine 2 — Membre 2 |
|---|---|---|
| Sites | **Siège** (hub SD-WAN, sécurité centrale, SOC) | **Internet simulé, Agence 1, Agence 2, Cloud, Attaquant** |
| VM (§10.1) | FG-HQ-01, FG-HQ-02, SRV-AD, SRV-WAZUH, SRV-WEB-DMZ, PC-HQ | Routeur Internet, FG-A1, PC-A1, Proxmox (OPNsense, LXC-WEB, LXC-DNS, PC-A2), Kali |
| RAM (§10.1) | ≈ 13,5 Go | ≈ 12 Go |
| Réseaux locaux | VMnet10, 11, 12, 13 (heartbeat HA), VMnet1 (admin) | VMnet4, VMnet14, vmbr2, vmbr3, VMnet1 (admin) |
| Réseaux partagés | VMnet2 (WAN1), VMnet3 (WAN2) | VMnet2 (WAN1), VMnet3 (WAN2) |

## 2. Liaison entre les deux machines
- ZeroTier en mode pont (Layer 2) pour prolonger VMnet2 et VMnet3 par Internet, chacun chez soi.
- Secours : câble Ethernet, VMnet2 et VMnet3 en mode pont sur cette carte.
- Test de départ : FG-HQ-01 (203.0.113.10) ↔ routeur (203.0.113.1) ↔ FG-A1 (203.0.113.20).

## 3. Membre 1 — Siège
**Semaine 1 – Fondations**
- [ ] VMnet10, 11, 12, 13 ; adressage §8.2 sur FG-HQ-01 et FG-HQ-02 (port1 à port7)
- [ ] Vérifier que la licence FortiGate permet la HA et le SD-WAN
- [ ] SRV-AD : AD, DNS, DHCP (EF11)
- [ ] SRV-WEB-DMZ, PC-HQ, SRV-WAZUH
- [ ] Schéma d'architecture et plan d'adressage final

**Semaine 2 – WAN**
- [ ] Côté hub des tunnels IPsec Siège–Agence 1 et Siège–Agence 2, sur WAN1 et WAN2 (EF1)
- [ ] Zone SD-WAN, sondes SLA, règles VoIP / web, basculement (EF2 à EF5)
- [ ] Cluster HA actif/passif et test de bascule (EF6)
- [ ] Routage entre LAN autorisés (EF7)

**Semaine 3 – Sécurité**
- [ ] Segmentation en zones (ES1) et politiques selon la matrice de flux (ES2)
- [ ] IPS, antivirus, filtrage web (ES3, ES4)
- [ ] Adresse virtuelle vers la DMZ, VPN SSL (EF10)
- [ ] Profils administrateur / lecture seule, MFA (ES8)
- [ ] Durcissement, sauvegarde des configurations (ES9)
- [ ] Côté hub du tunnel Siège–Cloud

**Semaine 4 – SOC et livrables**
- [ ] Agents Wazuh sur les serveurs du siège, syslog des FortiGate (ES5)
- [ ] Alertes Wazuh pour les attaques Kali (ES6), blocage de l'adresse source (T7)
- [ ] Matrice de flux finale, configurations exportées

## 4. Membre 2 — Internet, agences, cloud, attaquant
**Semaine 1 – Fondations**
- [ ] Routeur Internet Linux : eth0 à eth3
- [ ] FG-A1 et PC-A1 ; vérifier aussi la licence FortiGate
- [ ] Proxmox (virtualisation imbriquée, mode promiscuous), vmbr2 et vmbr3
- [ ] OPNsense, LXC-WEB, LXC-DNS, PC-A2 ; DHCP et DNS de l'agence 2 (EF8, EF11)
- [ ] Kali (192.0.2.100)

**Semaine 2 – WAN**
- [ ] FG-A1 : deux liens WAN en zone SD-WAN, sondes SLA, côté spoke du tunnel (EF1 à EF5)
- [ ] OPNsense : tunnel IPsec interopérable avec FortiGate
- [ ] Scénarios de dégradation avec tc netem

**Semaine 3 – Cloud et sécurité**
- [ ] Compte cloud gratuit et alerte de budget
- [ ] VPC 10.10.0.0/16, VM-CLOUD-WEB, GW-CLOUD, tunnel vers le siège (EF9)
- [ ] WAF ModSecurity + OWASP CRS sur Nginx (ES7)
- [ ] Suricata sur OPNsense (ES3)

**Semaine 4 – Attaques et livrables**
- [ ] Agents Wazuh sur LXC-DNS et la VM cloud (ES5)
- [ ] Attaques depuis Kali : Nmap, brute force SSH (Hydra), injection SQL (sqlmap)
- [ ] Cartographie MITRE ATT&CK (ES10, bonus)
- [ ] Suppression des ressources cloud après la démonstration

## 5. Tests
| Test | Responsable | Contrôle |
|---|---|---|
| T1 tunnels IPsec up | Membres 1 et 2 | — |
| T2 coupure WAN1, bascule < 5 s | Membre 2 | Membre 1 |
| T3 dégradation tc netem | Membre 2 | Membre 1 |
| T4 arrêt du FortiGate principal, ≤ 5 paquets perdus | Membre 1 | Membre 2 |
| T5 accès appli cloud via tunnel | Membre 2 | Membre 1 |
| T6 scan Nmap → IPS + alerte Wazuh | Membre 2 (attaque) | Membre 1 (alerte) |
| T7 brute force SSH → alerte + blocage | Membre 2 (attaque) | Membre 1 (alerte) |
| T8 injection SQL bloquée par le WAF | Membre 2 | Membre 1 (journal) |
| T9 flux DMZ → LAN refusé | Membre 1 | Membre 2 |
| T10 admin lecture seule | Membre 1 | Membre 2 |

## 6. Livrables
| Livrable | Responsable |
|---|---|
| Schéma d'architecture, plan d'adressage final | Membre 1 |
| Matrice de flux finale | Membre 1 |
| Configurations exportées | Chacun pour ses équipements |
| Tableau de tests | Membre 2, complété par Membre 1 |
| Cartographie MITRE ATT&CK | Membre 2 |
| Rapport | Chacun ses chapitres |
| Vidéo, présentation de soutenance | Ensemble |

## 7. Dépendances
- Semaine 4 : aucune nouvelle configuration.
- Snapshots et exports réguliers.
- Liaison et routeur Internet (Machine 2, sem. 1) → tous les tests WAN du siège.
- Licence FortiGate validée (sem. 1) → SD-WAN et HA ; sinon licence éducative.
- SRV-WAZUH (Membre 1) → agents de Membre 2.
- Tunnels : Membre 1 configure le hub, Membre 2 les spokes, en même temps.
