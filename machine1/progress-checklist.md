# Machine 1 : fiche d'avancement (semaine 1)

Projet : infrastructure hybride multi-sites sécurisée (SD-WAN FortiGate + OPNsense, HA, SOC)
Responsable : Niama (Membre 1) · Périmètre : siège (FG-HQ, FW-HQ-01/02, SRV-AD, DMZ, PC-HQ) et Proxmox

Légende : ✅ terminé · ⏸ reporté · ⬜ à faire

---

## Réalisé

| # | Tâche | Résultat |
|---|---|---|
| 1 | Vérifier le PC | ✅ |
| 2 | Installer les outils | ✅ |
| 3 | Créer les comptes (FortiCare, ZeroTier) | ✅ |
| 4 | Télécharger les images | ✅ Proxmox VE 9.3-1 (SHA256 vérifié) |
| 5 | Créer les VMnet | ✅ |
| 6 | Importer FG-HQ | ✅ |
| 7 | Activer l'essai FortiGate | ✅ |
| 8 | Barrière G1 | ✅ Essai validé, limites documentées |
| 9 | Configurer FG-HQ | ✅ |
| 10 | FW-HQ-01 | ✅ |
| 11 | Interfaces FW-HQ-01 | ✅ Export assaini + snapshot `fw-hq-01-base` |
| 12 | ZT-BRIDGE | ✅ Pont fonctionnel (tests de bout en bout à consigner avec la tâche 19) |
| 13 | SRV-AD | ✅ Domaine `siege.lab` (SIEGE), 10.1.20.10 |
| 14 | DHCP + relais DHCP | ✅ Étendue USERS 10.1.10.100-200 sur SRV-AD, relais OPNsense |
| 16 | SRV-WEB-DMZ et PC-HQ | ✅ SRV-WEB-DMZ 10.1.30.10 (nginx), PC-HQ en DHCP |
| 17 | Règles temporaires | ✅ `TEMP-S1`, route et politiques temporaires FG-HQ, pings FG-HQ ↔ PC-HQ |
| 18 | FW-HQ-02 | ✅ Cloné, PFSYNC validé dans les deux sens, export assaini + snapshot `fw-hq-02-base` |
| 20 | Virtualisation imbriquée | ✅ VM PVE démarre avec VT-x/EPT |
| 21 | Installer Proxmox | ✅ `pve.siege.lab`, 10.99.0.30/24, interface `https://10.99.0.30:8006` |
| 22 | Premier LXC | ✅ LXC-WEB (Debian, 512 Mo, nginx) |

## Reste à faire

| # | Tâche | Contenu |
|---|---|---|
| 19 | Jalon avec Meriem | Depuis FG-HQ : ping `203.0.113.1`, `203.0.113.20` (et `.30` si FW-A2 existe) ; noter les résultats |
| 23 | Fin de semaine | Snapshots `week1-ok` de chaque VM, export de FG-HQ et du pont ZT-BRIDGE dans `machine1/`, `docs/tests.md`, schéma, commit et push Git |

## Reporté

| # | Tâche | Raison |
|---|---|---|
| 15 | SRV-WAZUH | Services Wazuh en timeout au démarrage → **abandonné (D043, 08/12)** : SOC sur Wazuh Cloud, voir `docs/plan/wazuh-cloud.md` |

---

## Écarts par rapport au plan d'origine

| Sujet | Plan | Réalité | Conséquence |
|---|---|---|---|
| Réseau de transit | VMnet20 (10.1.0.0/29) | **VMnet19** (VMware Workstation n'accepte que VMnet0 à VMnet19) | Lire VMnet19 partout où le plan dit VMnet20 ; adresses IP inchangées |
| Chiffrement IPsec de l'essai FortiGate | AES-256, SHA-256, DH 14 | Seulement **DES-SHA256** (et variantes DES) | Limite de labo documentée ; limite de 3 interfaces, politiques et routes confirmée |
| Ordre des cartes OPNsense | NIC1 à NIC6 dans l'ordre | em0 = ADMIN (VMnet1), em1 = USERS (VMnet10), em2 = TRANSIT (VMnet19), em3 = SERVERS (VMnet11), em4 = DMZ (VMnet12), em5 = PFSYNC (VMnet13) | Vérifier par les adresses MAC avant chaque assignation ; FW-HQ-02, cloné, a la même correspondance |
| ZeroTier (ZT-BRIDGE) | 2 réseaux ZeroTier, un pont par réseau | 1 seul réseau `tradewind-wan`, WAN1 et WAN2 séparés par VLAN 10 et VLAN 20 | Suivre le guide de Meriem ; règles de flux à laisser passer le 802.1Q |
| Passerelles des segments | VIP CARP 10.1.10.1 / .20.1 / .30.1 | Alias IP temporaires sur FW-HQ-01 seulement | À supprimer avant de créer les VIP CARP (semaine 2) |
| Règles OPNsense | Règles de la matrice de flux | Règles temporaires `TEMP-S1` (tout autoriser) sur TRANSIT, USERS, SERVERS, DMZ et PFSYNC | À remplacer par la matrice de flux (semaine 2) |
| Paramètres OPNsense (TRANSIT) | Valeurs par défaut | « Block private networks » et « Block bogon networks » décochés ; génération du NAT sortant désactivée | Nécessaire pour que FG-HQ (10.1.0.1) atteigne OPNsense et que les adresses 10.1.x.x restent visibles |
| FG-HQ | Zones, tunnels et 3 politiques de la semaine 2 | Route 2 (`10.1.0.0/16` via `10.1.0.2`) et politiques 1 (`HQ-to-WAN`) et 3 (`WAN-to-HQ`) temporaires | À supprimer avant de créer la zone SD-WAN (semaine 2) |
| FW-HQ-02 | Configuré pour le HA | Sans alias temporaires, relais DHCP désactivé, adresses .3 et 172.16.255.2 | Le HA CARP + pfsync est configuré en semaine 2 |
| DHCP de VMware sur les VMnet | Aucun DHCP VMware sur les VMnet du lab | Service `VMnetDHCP` arrêté (il répondait sur VMnet10) | À relancer seulement pour installer des paquets sur une VM en NAT |
| Rangement des VM | Un dossier par VM | FW-HQ-01 dans le dossier du projet, FW-HQ-02 dans `C:\VMs\FW-HQ-02`, PVE dans `C:\VMs\PVE` | Une seule VM par dossier (deux VM dans le même dossier empêchaient leur démarrage) |
| Virtualisation imbriquée | VT-x/EPT exposé à la VM Proxmox | Windows 11 activait la VBS (hyperviseur) : ajout d'une entrée de démarrage « Windows - LAB (sans hyperviseur) » | Pour le lab, démarrer dans cette entrée ; BitLocker suspendu avant les redémarrages |
| Réseau de Proxmox | `vmbr0` sur VMnet1 | Deuxième carte NAT (`vmbr1`, 192.168.159.50/24) pour télécharger les paquets | Temporaire ; en semaine 2, LXC rattachés à `vmbr2`/`vmbr3` avec FW-A2 |
