# Tradewind-backbone — Conception et mise en œuvre d'un réseau multi-sites résilient et sécurisé

**Rapport technique — version de travail v0.1 (14/12/2026)**

Projet réalisé par deux étudiants : **Niama** (Membre 1 — siège, haute disponibilité, sécurité centrale) et **Meriem** (Membre 2 — Internet simulé, agences, cloud, attaque et détection).
Encadrement : `<NOM DE L'ENCADRANT>` · Établissement : `<ÉTABLISSEMENT>` · Année : 2026 · Soutenance prévue : vendredi 18/12/2026.

> **Statut du document.** Ce rapport est une version de travail. Chaque affirmation est rattachée à une preuve ou explicitement marquée comme non validée. La section 7.2 et l'annexe F donnent le statut exact de chaque test ; la liste des éléments manquants figure en annexe H.

---

## Remerciements

`<À compléter par les auteurs : encadrant, enseignants, relecteurs. Aucune information dans le dépôt.>`

---

## Résumé

Tradewind est une entreprise fictive de logistique qui exploite un siège, deux agences et une application web hébergée dans le cloud public. Ses communications inter-sites doivent rester disponibles malgré la défaillance d'une liaison Internet, les flux doivent être chiffrés de bout en bout, les ressources internes doivent être protégées contre les accès non autorisés, et l'activité du réseau doit être journalisée et surveillée. Le projet consiste à concevoir, déployer et valider cette infrastructure dans un laboratoire virtuel réparti sur deux machines, avec un budget nul et des licences d'évaluation limitées.

La solution retenue repose sur un modèle en étoile (hub-and-spoke) : le siège est le concentrateur des tunnels IPsec. Chaque site est relié par deux liens WAN simulés et un pare-feu SD-WAN choisit en permanence le lien qui respecte un seuil de qualité. Le siège combine un pare-feu FortiGate de bordure et une paire OPNsense en haute disponibilité (CARP et pfsync). La branche 2 est terminée par un routeur OPNsense devant une VM strongSwan, choix motivé par une limitation cryptographique de la licence FortiGate. La partie cloud héberge une application web derrière un WAF Nginx + ModSecurity + OWASP CRS. La supervision est assurée par Wazuh Cloud, avec un relais syslog par site et des agents sur les serveurs. Des attaques menées depuis une machine Kali valident la chaîne détection-alerte.

Les validations sont réparties en onze tests. Les tests de failover WAN (T2), de tunnel (T1), de détection et de blocage par IPS (T6), de brute force SSH avec alerte et réponse active (T7), de blocage WAF (T8 partiellement) et d'accès distant nomade (T11, bonus) sont appuyés par des preuves visibles dans le dépôt. D'autres tests (T3, T4, T5, T9, T10) sont déclarés réussis dans les journaux de l'équipe, mais leurs preuves sont absentes de l'arbre de travail ou incomplètes ; le rapport le signale explicitement. Le rapport analyse aussi les arbitrages successifs, les limites de l'architecture obtenue et les perspectives d'évolution.

**Mots-clés :** SD-WAN, IPsec, NAT-T, haute disponibilité, CARP, WAF, ModSecurity, OWASP CRS, SOC, Wazuh, défense en profondeur, moindre privilège.

---

## Abstract

Tradewind is a fictional logistics company operating a headquarters, two branch offices and a customer web application hosted in a public cloud. Its inter-site communications must survive the failure of an Internet link, traffic must be encrypted end to end, internal resources must be shielded from unauthorised access, and network activity must be logged and monitored. This project designs, deploys and validates such an infrastructure in a virtual laboratory spread over two physical machines, with zero budget and limited evaluation licences.

The architecture is a hub-and-spoke topology: the headquarters terminates the IPsec tunnels of every site. Each site is connected through two simulated WAN links, and an SD-WAN firewall continuously selects the link that meets a quality threshold. Headquarters combines a FortiGate edge appliance with an OPNsense pair in active/passive high availability (CARP and pfsync). Branch 2 terminates its tunnel on a strongSwan virtual machine placed behind an OPNsense firewall, a choice driven by a cryptographic restriction of the FortiGate evaluation licence. The cloud part hosts a web application behind a WAF built from Nginx, ModSecurity and the OWASP Core Rule Set. Monitoring relies on Wazuh Cloud, with one syslog relay per site and agents on servers. Attacks launched from a Kali Linux machine validate the chain from detection to alert.

Eleven validation tests were defined. Tests on WAN failover (T2), tunnels (T1), IPS detection and blocking (T6), SSH brute-force detection with active response (T7), WAF blocking (T8, partially) and nomadic remote access (T11, bonus) are supported by evidence stored in the repository. Other tests (T3, T4, T5, T9, T10) are reported as successful in the team's logs, but their evidence is missing from the working tree or incomplete; this report states it explicitly. The report also analyses the trade-offs made along the way, the limits of the resulting architecture and the directions for future work.

**Keywords:** SD-WAN, IPsec, NAT-T, high availability, CARP, WAF, ModSecurity, OWASP CRS, SOC, Wazuh, defence in depth, least privilege.

---

## Liste des acronymes

| Sigle | Signification |
|---|---|
| AD | Active Directory (annuaire Windows) |
| ADR | Architecture Decision Record (registre de décisions) |
| CARP | Common Address Redundancy Protocol (haute disponibilité des adresses IP) |
| CIA | Confidentialité, intégrité, disponibilité |
| CRS | Core Rule Set (ensemble de règles OWASP pour le WAF) |
| DMZ | Zone démilitarisée |
| DPD | Dead Peer Detection (détection de pair IPsec mort) |
| ESP | Encapsulating Security Payload (protocole IPsec de chiffrement) |
| FGCP | FortiGate Clustering Protocol |
| HA | High Availability (haute disponibilité) |
| IDS / IPS | Intrusion Detection / Prevention System |
| IKE | Internet Key Exchange (négociation des clés IPsec) |
| NAT-T | NAT Traversal (encapsulation UDP 4500 d'IPsec) |
| pfsync | Protocole de synchronisation d'état des pare-feux OpenBSD/OPNsense |
| PSK | Pre-Shared Key (clé partagée d'authentification IKE) |
| SASE | Secure Access Service Edge |
| SD-WAN | Software-Defined Wide Area Network |
| SIEM | Security Information and Event Management |
| SLA | Service Level Agreement (seuil de qualité d'un lien) |
| SOAR | Security Orchestration, Automation and Response |
| SOC | Security Operations Center |
| SQLi | Injection SQL |
| SSE | Security Service Edge |
| VIP | Virtual IP (adresse virtuelle CARP) |
| VNet | Virtual Network (réseau virtuel Azure) |
| VXLAN | Virtual eXtensible LAN (encapsulation de couche 2 sur UDP) |
| WAF | Web Application Firewall |
| WAN | Wide Area Network |
| XSS | Cross-Site Scripting |
| ZTNA | Zero Trust Network Access |

---

## Liste des figures

| N° | Titre | Section | Statut |
|---|---|---|---|
| Figure 3.1 | Vue d'ensemble de l'architecture (schéma PDF v2.4) | 3.1 | Existant (`docs/plan/Architecture_SDWAN.pdf`) |
| Figure 3.2 | Topologie hub-and-spoke et liens WAN simulés | 3.4 | À produire (schéma à extraire du PDF) |
| Figure 4.1 | Interconnexion des deux machines par ZeroTier et VXLAN | 4.1 | À produire |
| Figure 4.2 | Établissement du tunnel IPsec FG-A1 ↔ FG-HQ sur WAN1 et WAN2 | 4.6 | `tests/results/T1/T1-01-fga1-ike.png` |
| Figure 4.3 | Phase 2 et compteurs des tunnels de la branche 1 | 4.6 | `tests/results/T1/T1-02-fga1-tunnels.png` |
| Figure 4.4 | Tunnel de la branche 2 : SA établies sur VPN-B2 et ping | 4.6 | `tests/results/T1/T1-04-vpnb2-sas-ping.png` |
| Figure 4.5 | Politique de sortie de la branche 2 (NAT de destination UDP 500/4500) | 4.5 | `docs/report/img/w2-02-opnsense-dnat-vpnb2.png` |
| Figure 4.6 | Sondes SLA et tunnels de FG-A1 pendant le test T2 | 4.7 | `docs/report/img/T2-healthcheck-niama.png` |
| Figure 4.7 | Test T2 : coupure WAN1 et calcul de la plage sans réponse | 7.3 | `docs/report/img/w3-44-t2-pings-coupure-calcul.png` |
| Figure 4.8 | Test T2 : bascule vers WAN2 (côté FG-A1) | 7.3 | `docs/report/img/w3-45-fga1-tunnel-wan1-down-wan2-up.png` |
| Figure 4.9 | Test T3 : dégradation de WAN1 (perte de paquets injectée) | 7.3 | `docs/report/img/w3-46-inet-rtr-netem-loss.png` |
| Figure 4.10 | Test T3 : bascule SD-WAN pendant la dégradation (côté FG-A1) | 7.3 | **À restaurer** : `tests/results/T3/T3-02-health-check-degrade.png` et `T3-03-service4-degrade.png` (historique Git, commit `c4f81ff`) |
| Figure 4.11 | Test T4 : CARP — FW-HQ-01 MASTER avant la panne | 7.3 | **À restaurer** : `tests/results/T4/T4-01-carp-avant-fw01-master.png` (historique, `c4f81ff`) |
| Figure 4.12 | Test T4 : CARP — FW-HQ-02 prend les VIP pendant la panne | 7.3 | **À restaurer** : `tests/results/T4/T4-03-carp-fw02-master.png` (historique, `c4f81ff`) |
| Figure 5.1 | Politique de la branche 2 : règles LAN | 5.2 | `docs/report/img/w3-12-opnsense-rules-lan.png` |
| Figure 5.2 | Politique de la branche 2 : règles SERVERS | 5.2 | `docs/report/img/w3-13-opnsense-rules-servers.png` |
| Figure 5.3 | Test de la matrice de flux depuis PC-A2 | 5.2 | `docs/report/img/w3-15-pc-a2-flow-tests.png` |
| Figure 5.4 | Suricata en mode IDS : alerte sur le scan Nmap | 5.3 | `docs/report/img/w3-07-suricata-first-alert-nmap.png` |
| Figure 5.5 | Suricata en mode IPS : scans bloqués sur WAN | 5.3 | `docs/report/img/w3-10-suricata-scan-blocked.png` |
| Figure 5.6 | Test DMZ vers LAN : tentatives refusées et journalisées | 5.2 | **À restaurer** : `tests/results/T9/T9-01-dmz-tentatives-bloquees.png` (historique, `c4f81ff`) |
| Figure 5.7 | WAF ModSecurity : réponse 403 à une injection SQL dans le navigateur | 5.9 | `docs/report/img/annotated/w3-28-browser-sqli-403-blocked-hl.png` |
| Figure 5.8 | WAF ModSecurity : essai sqlmap bloqué | 5.9 | `docs/report/img/w3-27-kali-sqlmap-waf-blocked.png` |
| Figure 5.9 | Accès nomade WireGuard : poignée de main et règles de filtrage | 5.7 | `tests/results/T11/T11-03b-kali-wg-handshake.png`, `T11-02-fw-rule-wgnomad.png` |
| Figure 6.1 | Chaîne de supervision : relais syslog et agents Wazuh | 6.2 | `docs/report/img/w4-05-wazuh-groups-branch2-active.png` |
| Figure 6.2 | Relais syslog de la branche 2 : événements du pare-feu et de Suricata | 6.3 | `docs/report/img/w4-06c-relay-suricata-lines.png` |
| Figure 6.3 | Alerte Wazuh (règle personnalisée 100202) sur une détection Suricata | 6.5 | `docs/report/img/annotated/T6-03-wazuh-suricata-alert-b2-hl.png` |
| Figure 7.1 | Test T7 : Hydra ne trouve aucun mot de passe valide | 7.3 | `tests/results/T7/T7-01-kali-hydra.png` |
| Figure 7.2 | Test T7 : alerte Wazuh 5763 (brute force SSH) | 7.3 | `docs/report/img/annotated/T7-02-wazuh-alert-5763-hl.png` |
| Figure 7.3 | Test T11 : accès autorisé HTTP vers LXC-WEB, refus SSH | 7.3 | `tests/results/T11/T11-04-kali-curl-success.png`, `T11-06-kali-ssh-denied.png` |
| Figure 8.1 | Dépôt des captures et chaîne de preuves | 8 | Schéma à produire |

*Les figures marquées « À restaurer » existent dans l'historique Git (commit `c4f81ff`) mais ont été retirées de l'arbre de travail par le commit `60db32e`. Elles ne sont pas réintégrées dans ce brouillon sans accord de l'équipe (voir annexe H).*

---

## Liste des tableaux

| N° | Titre | Section |
|---|---|---|
| Tableau 1 | Périmètre du projet : ce qui est inclus, exclu et remplacé | 1.8 |
| Tableau 2 | Exigences fonctionnelles et non fonctionnelles | 2.1 |
| Tableau 3 | Choix technologiques et justifications | 2.3 |
| Tableau 4 | Plan d'adressage (sous-réseaux, rôles, passerelles) | 3.3 |
| Tableau 5 | Tunnels IPsec et sous-réseaux protégés | 3.4 |
| Tableau 6 | Sondes SLA et règles SD-WAN de FG-A1 | 3.4 |
| Tableau 7 | Protections par couche et niveau de preuve | 5 |
| Tableau 8 | Attaques simulées et événements attendus | 6.6 |
| Tableau 9 | Résultats des tests T1 à T11 | 7.2 |
| Tableau 10 | Difficultés rencontrées, décisions et solutions | 8 |
| Tableau 11 | Limites, compromis et risques résiduels | 9.2 |
| Tableau 12 | Points à valider avant la remise | Annexe H |

*Les tableaux de référence (matrice de flux, registre des décisions, plan d'adressage détaillé, commandes de vérification) sont en annexes B à E.*

---

## Table des matières

1. Contexte général et problématique
2. Analyse des besoins et étude conceptuelle
3. Conception et architecture globale de l'infrastructure
4. Mise en œuvre de l'infrastructure réseau
5. Mise en œuvre de la sécurité de l'infrastructure
6. Supervision et détection des menaces : SOC
7. Scénarios de tests, validation et résultats
8. Difficultés rencontrées, arbitrages et solutions techniques
9. Analyse critique et perspectives d'évolution

Conclusion générale

Annexes A à H — plan d'adressage détaillé, matrice des flux, tunnels IPsec, tableau T1–T11, index des preuves, glossaire et bibliographie, informations manquantes

---

# 1. Contexte général et problématique

## 1.1 Contexte du projet

Le projet s'inscrit dans le cadre d'un module d'ingénierie réseau et cybersécurité. Il demande de concevoir et de valider une infrastructure réseau qui réponde à un besoin réel d'entreprise, plutôt que de juxtaposer des machines virtuelles et des configurations. L'objectif pédagogique est de passer de l'expression d'un besoin à une architecture justifiée, puis à une mise en œuvre vérifiée par des tests.

Le laboratoire est réalisé avec des outils de virtualisation courants : VMware Workstation sur deux ordinateurs personnels, Proxmox VE à l'intérieur d'une de ces machines, et des images d'équipements de sécurité en version d'évaluation. Il n'existe aucun matériel physique, et le budget est nul : les seules ressources payantes autorisées sont l'offre gratuite d'un fournisseur cloud et les licences d'évaluation.

## 1.2 L'entreprise Tradewind

Tradewind est une entreprise fictive de logistique. Elle organise le transport et le suivi de colis pour ses clients, à partir d'un siège et de deux agences. Son activité dépend de trois éléments : la circulation des informations entre les sites (dossiers clients, tarifs, suivi des expéditions), l'accès à une application web de suivi des colis accessible aux clients et aux partenaires, et la capacité à journaliser et à détecter les incidents de sécurité, qui peuvent interrompre l'activité.

## 1.3 Besoins d'une entreprise multi-sites

L'organisation comprend :

- un **siège (HQ)** qui héberge l'annuaire Active Directory, les serveurs internes, une zone démilitarisée (DMZ) et le centre de supervision ;
- une **branche 1** et une **branche 2**, dont les postes doivent accéder aux services du siège et à Internet, mais pas l'un à l'autre ;
- une **application web** hébergée dans le cloud public, accessible depuis Internet et reliée au siège pour certains échanges ;
- des **collaborateurs nomades** qui doivent accéder à un service interne à distance.

## 1.4 Problématiques de connectivité, disponibilité, sécurité et supervision

Ces besoins posent quatre problèmes. La **connectivité** doit traverser Internet, qui ne garantit ni la qualité ni la disponibilité des liens. La **disponibilité** doit survivre à la panne d'un lien WAN, à celle d'un pare-feu du siège, ou à l'indisponibilité d'un tunnel. La **sécurité** doit empêcher qu'une agence compromise, une machine infectée ou une attaque depuis Internet atteigne les ressources internes. La **supervision** doit permettre de savoir ce qui se passe, de prouver que les protections fonctionnent et d'être alerté lorsqu'une attaque survient.

## 1.5 Limites d'une infrastructure traditionnelle

Une architecture classique repose sur un lien WAN unique ou un lien principal avec une liaison de secours passive, sur des tunnels statiques configurés par ligne de commande, et sur un pare-feu périmétrique qui fait tout le travail de filtrage. Elle présente trois limites : le basculement est souvent manuel ou lent, la périphérie devient un point de défaillance unique, et les journaux restent dispersés sur les équipements, ce qui retarde la détection. Dans le contexte Tradewind, où les flux dépendent d'Internet et où une application est exposée, ces limites sont directement économiques.

## 1.6 Problématique technique

> **Comment concevoir, avec un budget nul et des licences d'évaluation, un réseau multi-sites dont les communications restent disponibles lors d'une panne WAN, dont les flux sont chiffrés et filtrés par défaut, et dont les attaques sont détectées et journalisées de bout en bout ?**

## 1.7 Objectifs généraux et spécifiques

**Objectif général.** Concevoir, déployer et valider une infrastructure hybride (sites, cloud, supervision) qui satisfait les principes de disponibilité, de confidentialité et d'intégrité (triade CIA).

**Objectifs spécifiques :**

1. interconnecter le siège, les deux agences et le cloud par des tunnels IPsec redondants sur deux liens WAN ;
2. basculer automatiquement vers le lien sain en moins de 5 secondes (test T2) et sélectionner le lien qui respecte un seuil de qualité (test T3) ;
3. assurer la continuité du pare-feu du siège (test T4) ;
4. segmenter le réseau et appliquer une politique par défaut de refus (test T9) ;
5. protéger l'application web par un WAF (test T8) et détecter les balayages et les attaques par force brute (tests T6 et T7) ;
6. centraliser la journalisation et les alertes ;
7. limiter les privilèges administratifs (test T10).

## 1.8 Périmètre

| Élément | Statut dans le projet | Justification |
|---|---|---|
| Tunnels IPsec hub-and-spoke | Inclus | Cœur du sujet |
| SD-WAN avec sondes SLA | Inclus | Exigence de résilience |
| Haute disponibilité du siège | Inclus, modèle à deux niveaux | Voir §2.2 et §3.5 |
| WAF ModSecurity + OWASP CRS | Inclus | Protection de l'application web |
| SOC managé (Wazuh Cloud) | Inclus, remplace l'OVA sur site | Décision D043 |
| SSL VPN de FortiGate | **Remplacé** par un VPN WireGuard sur OPNsense (bonus T11) | Licence d'évaluation ; décision D047 |
| Path Traversal sur l'application | **Exclu** | Choix d'équipe, pour limiter le périmètre des tests |
| Cluster FortiGate (FGCP) | **Remplacé** par CARP/pfsync sur OPNsense | Deux FortiGate sous licence impossibles (D030) |
| Routage vers des équipements physiques, Palo Alto, Cisco ASA, EVE-NG, GNS3 | Hors périmètre | Contraintes du cahier des charges |

## 1.9 Méthodologie de travail

Le travail a été découpé en quatre semaines, avec une répartition par site entre les deux membres et des sessions communes pour les étapes qui exigent les deux machines (liaison WAN, tests de bascule). Trois principes ont guidé la méthode :

- **une décision écrite pour chaque changement d'architecture** : le registre `docs/decisions.md` contient 47 décisions datées (format ADR, *Architecture Decision Record*), chacune avec son contexte, ses alternatives et ses conséquences ;
- **un test défini avant l'implémentation** : les tests T1 à T10 (et le bonus T11) ont été écrits avec un critère chiffré, puis exécutés ;
- **une preuve par test** : chaque résultat doit être accompagné d'une capture ou d'un export, déposé dans `tests/results/` ou `docs/report/img/`.

## 1.10 Organisation du rapport

Le chapitre 2 analyse les exigences et les contraintes. Le chapitre 3 présente l'architecture cible. Le chapitre 4 décrit sa mise en œuvre dans l'ordre logique de déploiement. Le chapitre 5 détaille les mécanismes de sécurité couche par couche. Le chapitre 6 présente la chaîne de supervision. Le chapitre 7 expose les tests et leurs résultats réels. Le chapitre 8 reprend les difficultés et les arbitrages. Le chapitre 9 propose une analyse critique et des perspectives. Les annexes regroupent les tableaux de référence et les éléments à valider.

---

# 2. Analyse des besoins et étude conceptuelle

## 2.1 Exigences fonctionnelles et non fonctionnelles

Le tableau 2 relie chaque exigence à un élément de l'architecture et au test qui la valide. La colonne « Statut » reprend le niveau de preuve obtenu à la date de ce rapport (voir chapitre 7).

**Tableau 2 — Exigences**

| Identifiant | Exigence | Type | Mécanisme retenu | Test | Statut |
|---|---|---|---|---|---|
| E1 | Interconnexion chiffrée des sites | Fonctionnelle | Tunnels IPsec hub-and-spoke (IKEv2, ESP) | T1 | Validé |
| E2 | Disponibilité des communications | Non fonctionnelle | SD-WAN sur deux liens, sondes SLA | T2, T3 | T2 validé ; T3 partiel |
| E3 | Continuité en cas de panne WAN | Non fonctionnelle | Basculement automatique < 5 s | T2 | Validé (4 s mesurées côté branche 1) |
| E4 | Haute disponibilité du siège | Non fonctionnelle | CARP et pfsync sur FW-HQ-01/02 | T4 | Configuré, validation déclarée, preuve à restaurer |
| E5 | Segmentation des réseaux | Fonctionnelle | Zones USERS, SERVERS, DMZ, TRANSIT, ADMIN | T9 | Configuré ; test déclaré |
| E6 | Protection des ressources internes | Fonctionnelle | Politiques par défaut de refus, journalisation | T9, T10 | Configuré |
| E7 | Publication sécurisée de l'application web | Fonctionnelle | Reverse proxy Nginx + WAF ModSecurity/CRS | T5, T8 | T5 déclaré ; T8 partiel |
| E8 | Supervision centralisée | Fonctionnelle | Wazuh Cloud, agents, relais syslog | T6, T7 | Validé (alertes présentes) |
| E9 | Détection des activités malveillantes | Fonctionnelle | Suricata (IDS puis IPS), règles Wazuh | T6, T7 | Validé |
| E10 | Accès distant sécurisé (bonus) | Fonctionnelle | VPN WireGuard, accès limité à un service | T11 | Validé |

Les exigences non fonctionnelles de **performance** (délai de basculement inférieur à 5 s), de **résilience** (aucune perte de service sur la panne d'un pare-feu) et de **traçabilité** (horodatages cohérents entre équipements) sont traduites en critères mesurables dans le chapitre 7.

## 2.2 Contraintes matérielles, logicielles, licences, budget et virtualisation

**Contraintes matérielles.** Les deux machines disposent chacune de moins de 150 Go d'espace libre utilisable. La machine 2 n'a que 106 Go libres sur C: après nettoyage et doit accueillir Proxmox, quatre conteneurs, une VM Kali et plusieurs équipements ; une part importante des choix d'architecture (VM plutôt que conteneurs, OPNsense plutôt que plusieurs FortiGate) résulte de cette contrainte (décisions D007, D010).

**Contraintes de licence.** La licence d'évaluation FortiGate limite l'équipement à **3 interfaces, 3 politiques et 3 routes**, avec un chiffrement faible et sans accès aux services de signatures FortiGuard. Ces limites ont trois conséquences : la haute disponibilité FortiGate (FGCP) est impossible, le nombre de règles SD-WAN est contraint, et les bases de signatures IPS et antivirus restent anciennes (versions de 2015 et 2018 observées sur l'écran de licence, capture `docs/report/img/w1-01-fga1-licence.png`). La licence académique demandée n'a pas été obtenue à la date de ce rapport.

**Contraintes budgétaires.** Le budget est nul. Le cloud est limité à l'offre gratuite d'Azure for Students, et les ressources sont supprimées après la soutenance. Le SOC repose sur l'essai gratuit de Wazuh Cloud, d'une durée de 14 jours, plutôt que sur un serveur Wazuh local.

**Contraintes de virtualisation.** Proxmox VE, qui héberge OPNsense branche 2, VPN-B2 et les conteneurs, est exécuté à l'intérieur d'une VM VMware : c'est une virtualisation imbriquée. Elle a provoqué des plantages du noyau invité avec le type de processeur `host` (décision D031) et a imposé de réduire la mémoire de la VM Proxmox à 6 Go (D036). Les adresses et les réseaux de l'infrastructure sont conservés identiques sur les deux machines, ce qui implique des VMnets fixes (VMnet2 et VMnet3 pour les liens WAN, D015).

## 2.3 Choix technologiques et justifications

**Tableau 3 — Choix technologiques**

| Besoin | Choix retenu | Alternatives écartées | Raison principale |
|---|---|---|---|
| Edge du siège, concentrateur IPsec, SD-WAN | FortiGate-VM 7.4.13 (FG-HQ, FG-A1) | pfSense, OPNsense seul | Fonctions SD-WAN natives avec sondes SLA ; version figée pour éviter les régressions (D003, D019) |
| Pare-feu interne du siège et haute disponibilité | OPNsense 26.7 en paire CARP + pfsync (FW-HQ-01/02) | FGCP avec deux FortiGate | La licence FortiGate d'évaluation interdit le cluster (D030) |
| Pare-feu branche 2 | OPNsense 26.7 sous Proxmox | FortiGate (interop. multi-constructeur) | Décision de stabilité et interopérabilité (D034) |
| Terminaison IPsec de la branche 2 | strongSwan sur Debian 13 (VPN-B2) derrière OPNsense | Terminaison directe sur OPNsense, LXC | Le noyau FreeBSD d'OPNsense refuse les SA ESP DES et NULL imposées par la licence (D039, D040) |
| Accès distant (bonus) | WireGuard natif OPNsense | SSL VPN FortiGate, OpenVPN | Le SSL VPN n'est pas disponible avec la licence ; WireGuard est simple et audité (D047) |
| WAF | Nginx + ModSecurity + OWASP CRS | WAF managé Azure, Cloudflare | Maîtrise des règles et des journaux ; coût nul |
| IDS / IPS | Suricata sur OPNsense, règles Emerging Threats (ET Open) | Snort, IPS FortiGate | Suricata est intégré à OPNsense ; l'IPS FortiGate manque de signatures à jour |
| SOC | Wazuh Cloud (SaaS, essai) | Wazuh OVA local (abandonné, D043) | L'OVA ne tenait pas dans les ressources d'une machine ; le SaaS libère le SOC de la charge d'exploitation |
| Cloud | Microsoft Azure, VM Ubuntu 24.04 | Google Cloud (tenté puis abandonné le 11/12), Oracle Cloud | Compte étudiant disponible et région acceptée (D044) |
| Transport inter-machines | ZeroTier en pont de couche 2 avec VXLAN | Câble Ethernet direct, VLAN 802.1Q | Le plan gratuit de ZeroTier supprime les trames 802.1Q ; VXLAN contourne la limite (D037) |

## 2.4 Security by Design et Defense in Depth

La conception repose sur deux principes complémentaires. **Security by Design** signifie que la sécurité est intégrée dès la définition de l'architecture, et non ajoutée à la fin. Dans ce projet, elle se traduit par la segmentation en zones, par une politique par défaut de refus (un flux non listé dans la matrice est refusé), par la séparation des accès administratifs dans leur propre réseau ADMIN (10.99.0.0/24), et par le principe qu'aucune interface WAN n'accepte d'administration.

**Defense in Depth** signifie qu'une attaque doit franchir plusieurs barrières indépendantes. Une requête malveillante vers l'application web rencontre successivement le pare-feu périmétrique, le WAF, le reverse proxy, puis la détection par Wazuh. Un balayage depuis Internet est traité par Suricata sur OPNsense (détection puis blocage) et journalisé jusqu'au SOC. Ces couches ne reposent pas sur une seule technologie : si le WAF laisse passer une requête, la journalisation la signale ; si la journalisation échoue, le pare-feu continue de filtrer.

---

# 3. Conception et architecture globale de l'infrastructure

## 3.1 Architecture globale

L'infrastructure comprend sept ensembles. Le schéma complet est présenté dans le document d'architecture `docs/plan/Architecture_SDWAN.pdf` (figure 3.1) ; il est tenu à jour avec le registre de décisions.

- **Siège (HQ).** Le concentrateur FG-HQ assure la bordure : il reçoit les deux liens WAN, termine les tunnels IPsec des trois autres sites et achemine le trafic vers la paire OPNsense FW-HQ-01/02, qui porte les zones internes (utilisateurs, serveurs, DMZ). Le serveur Active Directory SRV-AD, le serveur web de DMZ SRV-WEB-DMZ et le poste PC-HQ y sont rattachés.
- **Branche 1 (FG-A1).** Un FortiGate-VM assure à la fois la sortie Internet et le SD-WAN. Le réseau local 10.2.10.0/24 accède au siège par deux tunnels (un par lien WAN).
- **Branche 2.** Une paire de services : OPNsense est le pare-feu du site (LAN, serveurs, administration, sortie Internet, Suricata) ; VPN-B2, une VM Debian avec strongSwan, termine le tunnel IPsec derrière OPNsense. Les conteneurs LXC-WEB, LXC-DNS et le poste PC-A2 complètent le site.
- **Infrastructure cloud Azure.** Un réseau virtuel `10.10.0.0/16` contient une seule VM, VM-CLOUD-WEB (10.10.1.10), qui porte le reverse proxy, le WAF, l'application web et la terminaison du tunnel vers le siège.
- **Réseau Internet simulé.** Le routeur INET-RTR (Debian 13) fournit les deux liens WAN (203.0.113.0/24 et 198.51.100.0/24), la translation d'adresse vers le réseau réel, la synchronisation de temps (chrony) et la dégradation contrôlée des liens (tc netem) utilisée pour T3. Le pont ZeroTier vers la machine 1 y est installé.
- **Environnement d'administration.** Le réseau 10.99.0.0/24 (VMnet1) relie l'hôte Windows aux administrations des équipements. Les interfaces d'administration ne sont jamais exposées sur les WAN.
- **Machine d'attaque et environnement de test.** La VM Kali (192.0.2.100) joue trois rôles selon les tests : attaquant pour T6, T7 et T8, client nomade pour T11, et agent de tests de charge du WAN.

## 3.2 Architecture physique et virtuelle

Le projet utilise deux machines physiques et deux plateformes de virtualisation :

| Machine | Membre | Plateforme | Sites portés |
|---|---|---|---|
| Machine 1 | Niama | VMware Workstation | Siège (FG-HQ, FW-HQ-01/02, SRV-AD, SRV-WEB-DMZ, PC-HQ), pont ZeroTier |
| Machine 2 | Meriem | VMware Workstation, Proxmox VE imbriqué | Internet simulé (INET-RTR), branche 1 (FG-A1, PC-A1), branche 2 (OPNsense, VPN-B2, LXC-WEB, LXC-DNS, PC-A2), Kali |

La communication entre les deux machines passe par ZeroTier, un réseau overlay chiffré. Les deux liens WAN, qui doivent apparaître comme des liaisons de couche 2 identiques sur les deux machines, sont encapsulés en VXLAN (VXLAN 10 pour WAN1, VXLAN 20 pour WAN2) dans le réseau ZeroTier `tradewind-wan`. Cette encapsulation est nécessaire parce que le plan gratuit de ZeroTier supprime les trames 802.1Q utilisées initialement (décision D037). Le chemin ZeroTier introduit une latence de 240 à 1 240 ms entre les deux domiciles, ce qui a influencé le choix des seuils SLA (§3.4).

La virtualisation imbriquée (Proxmox dans VMware) impose des précautions. Le type de processeur des VM Proxmox est fixé à `x86-64-v2-AES` et non `host`, car ce dernier fait tomber le noyau invité (D031). Les conteneurs LXC ne sont pas affectés, car ils partagent le noyau Proxmox.

## 3.3 Plan d'adressage IP

Le plan d'adressage suit la logique `10.<site>.<segment>.0/24` : 1 pour le siège, 2 pour la branche 1, 3 pour la branche 2, 10 pour le cloud, 99 pour l'administration.

**Tableau 4 — Sous-réseaux principaux**

| Réseau | Sous-réseau | Rôle | Passerelle |
|---|---|---|---|
| WAN1 (fibre simulée) | 203.0.113.0/24 | Lien WAN principal | 203.0.113.1 (INET-RTR) |
| WAN2 (4G simulée) | 198.51.100.0/24 | Lien WAN de secours | 198.51.100.1 (INET-RTR) |
| Attaquant | 192.0.2.0/24 | Réseau de la VM Kali | 192.0.2.1 (INET-RTR) |
| HQ — utilisateurs | 10.1.10.0/24 | LAN du siège (DHCP .100–.200) | 10.1.10.1 (VIP CARP) |
| HQ — serveurs | 10.1.20.0/24 | Serveurs internes | 10.1.20.1 (VIP CARP) |
| HQ — DMZ | 10.1.30.0/24 | Serveurs exposés | 10.1.30.1 (VIP CARP) |
| HQ — pfsync | 172.16.255.0/29 | Synchronisation CARP (isolé) | — |
| HQ — transit FG-HQ ↔ FW-HQ | 10.1.0.0/29 | Transit entre les deux niveaux | 10.1.0.1 (FG-HQ) ; VIP 10.1.0.4 (proposée) |
| Branche 1 — LAN | 10.2.10.0/24 | Utilisateurs de la branche 1 | 10.2.10.1 (FG-A1) |
| Branche 2 — LAN | 10.3.10.0/24 | Utilisateurs de la branche 2 | 10.3.10.1 (OPNsense) |
| Branche 2 — serveurs | 10.3.20.0/24 | LXC-WEB, LXC-DNS | 10.3.20.1 (OPNsense) |
| Branche 2 — transit | 10.3.0.0/29 | OPNsense ↔ VPN-B2 | 10.3.0.1 (OPNsense), 10.3.0.2 (VPN-B2) |
| Administration | 10.99.0.0/24 | Accès aux équipements | 10.99.0.1 (hôte Windows) |
| Cloud (Azure) | 10.10.0.0/16, sous-réseau 10.10.1.0/24 | VNet `vnet-tradewind-cloud` | 10.10.1.1 (Azure) |
| Tunnels (transit /30) | 10.255.1.0/30 et 10.255.1.4/30 (branche 1) ; 10.255.2.0/30 et 10.255.2.4/30 (branche 2) ; 10.255.3.0/30 (cloud) | Adresses des tunnels route-based | — |
| Accès nomade WireGuard | 10.9.0.0/24 | Serveur 10.9.0.1, client 10.9.0.2 | — |

Le plan d'adressage détaillé de l'annexe D reprend les adresses des équipements.

## 3.4 Architecture WAN et SD-WAN

**Topologie.** L'architecture est en étoile : chaque site n'a de relation de confiance qu'avec le siège, et il n'existe aucun tunnel entre les branches. Cette topologie est volontaire. Une maille complète multiplierait les tunnels à configurer et à auditer, et ferait traverser le siège par des flux que l'on ne peut pas inspecter autrement. En étoile, le siège concentre l'inspection et la journalisation des échanges inter-sites. L'absence de tunnel branche-à-branche se traduit dans la matrice de flux par un refus explicite (la branche 1 ne peut pas joindre la branche 2).

**Tunnels.** Chaque site est relié au siège par deux tunnels IPsec, un sur chaque lien WAN. Le tunnel est *route-based* : une interface virtuelle reçoit le trafic des routes, ce qui permet de l'utiliser pour le SD-WAN. La négociation est IKEv2 avec NAT-T pour la branche 2, qui traverse OPNsense. Le tableau 5 résume ces tunnels.

**Tableau 5 — Tunnels IPsec**

| Tunnel | Extrémités | Liens | Sous-réseaux protégés | Statut |
|---|---|---|---|---|
| HQ–Branche 1 | FG-HQ ↔ FG-A1 | WAN1, WAN2 | 10.1.10.0/24, 10.1.20.0/24 ↔ 10.2.10.0/24 | Établi, 5/5 ping par lien (T1) |
| HQ–Branche 2 | FG-HQ ↔ VPN-B2 (derrière OPNsense) | WAN1 (B2-WAN1), WAN2 (B2-WAN2) | 10.1.0.0/16 ↔ 10.3.0.0/16 | Établi, ping 3/3 (T1) |
| HQ–Cloud | FG-HQ ↔ VM-CLOUD-WEB | WAN (une liaison) | 10.1.20.0/24 ↔ 10.10.1.0/24 | Établi, trafic vérifié (T5 déclaré) |

Le chiffrement appliqué est volontairement faible : la licence FortiGate d'évaluation n'autorise que DES en phase 1 et en phase 2 (`des-sha256` en IKEv2, DH 14). La décision D026 et le chapitre 8 expliquent ce compromis ; une mise en production utiliserait AES-256-GCM.

**SD-WAN.** FG-A1 mesure en continu l'état de ses deux liens par des sondes ICMP (*health-checks*). Les noms `SLA_INET` (sonde vers 8.8.8.8 pour la sortie Internet) et `SLA_HQ` (sonde vers 10.1.0.1 du siège, émise depuis 10.2.10.1) définissent l'état de chaque membre. Le critère retenu est la **perte de paquets inférieure ou égale à 5 %**. Le tableau 6 présente les paramètres appliqués sur FG-A1, tels que documentés dans D042.

**Tableau 6 — Sondes SLA et règles SD-WAN de FG-A1**

| Élément | Valeur | Justification |
|---|---|---|
| Zones SD-WAN | ZN-INET (port1, port2) et ZN-VPN (tunnels HQ-WAN1, HQ-WAN2) | Regroupement des liens pour les règles |
| Sonde SLA_HQ | ICMP vers 10.1.0.1, source 10.2.10.1, intervalle 2 s, délai 2 s, *failtime* 2 | Détection d'une panne en environ 4 s, inférieure au seuil T2 de 5 s |
| Critère SLA | Perte ≤ 5 %, latence ≤ 2 000 ms, gigue ≤ 1 000 ms | La latence réelle du chemin ZeroTier (240 à 1 240 ms) rendait un seuil de 150 ms inutilisable (D042) |
| Règle `A1-to-HQ` | Mode SLA, priorité HQ-WAN1 puis HQ-WAN2 | Préférence pour WAN1, bascule vers WAN2 |
| Routes | Défaut vers ZN-INET ; 10.1.0.0/16 vers ZN-VPN | 2 routes sur les 3 autorisées |
| Politiques | `A1-to-Internet`, `A1-to-HQ`, `HQ-to-A1` | 3 politiques sur les 3 autorisées |

**Remarque sur les paramètres.** La documentation de D042 indique un intervalle et un délai de 2 000 ms, tandis que le rapport de la machine 1 cite 1 000 ms et un *failtime* de 3. Le rapport retient les valeurs de D042, qui sont celles appliquées sur FG-A1. L'annexe H demande de confirmer les valeurs réellement en place sur FG-HQ.

**Sélection et basculement.** Lorsque la perte de paquets dépasse le seuil sur HQ-WAN1, la sonde passe à l'état *dead*, la règle SD-WAN sélectionne HQ-WAN2 et le trafic de la branche 1 emprunte le second tunnel sans reconnexion manuelle. Le retour sur WAN1 n'est effectif qu'après la période de récupération (*recoverytime*), ce qui évite les oscillations.

## 3.5 Architecture de haute disponibilité du siège

Le siège applique un modèle à deux niveaux, décidé en raison de la licence (D030). Le premier niveau est **FG-HQ**, un FortiGate-VM unique, porteur des interfaces WAN et de la terminaison IPsec. Le second niveau est **FW-HQ-01** et **FW-HQ-02**, deux OPNsense en mode actif/passif, qui portent les zones internes et les règles inter-zones.

**CARP.** Le protocole CARP (*Common Address Redundancy Protocol*, équivalent propriétaire de VRRP) attribue une adresse virtuelle (VIP) à un groupe de pare-feux. Un seul nœud, le MASTER, répond aux clients ; l'autre, le BACKUP, prend le relais si le MASTER ne répond plus. Les passerelles des zones du siège (10.1.10.1, 10.1.20.1, 10.1.30.1) sont des VIP : les postes ne voient qu'une adresse et une adresse MAC virtuelle, quel que soit le nœud actif.

**pfsync.** Le protocole pfsync synchronise les tables d'états du pare-feu entre les deux nœuds via le réseau dédié PFSYNC (172.16.255.0/29, VMnet13, isolé). Sans cette synchronisation, une bascule couperait les connexions établies ; avec elle, le nœud de secours reprend les sessions existantes.

**Préemption.** Lorsque FW-HQ-01 redevient disponible, il reprend le rôle MASTER (préemption). Ce comportement est documenté dans le rapport de la machine 1 et doit être confirmé par la preuve T4 (§7.3).

**Continuité.** La perte attendue lors d'une panne du MASTER est au plus 5 paquets (critère T4). Le siège conserve sa connectivité vers les branches et Internet parce que FG-HQ, qui n'est pas en haute disponibilité, reste en service : la haute disponibilité couvre les zones internes, pas la bordure. Ce point est une limite explicite (chapitre 9).

## 3.6 Architecture des agences

**Branche 1.** La branche 1 est la plus simple : un FortiGate-VM (FG-A1) porte le LAN 10.2.10.0/24, la sortie Internet et le SD-WAN. Son administration est limitée à SSH depuis INET-RTR (*trusthost* 203.0.113.1/32), car la licence n'autorise que trois interfaces : le port d'administration dédié prévu dans le plan (10.99.0.21) n'est pas utilisé (décision D021).

**Branche 2 et interopérabilité multi-constructeur.** La branche 2 est la plus complexe. Elle associe un pare-feu OPNsense et une VM strongSwan, qui est la terminaison réelle du tunnel. Le motif est technique : le noyau FreeBSD d'OPNsense refuse l'installation des associations de sécurité ESP en DES et en NULL, seuls chiffrements proposés par la licence FortiGate (décision D039). La solution retenue (décision D040) place VPN-B2 derrière OPNsense sur un transit dédié 10.3.0.0/29, avec une translation de destination UDP 500 et 4500 vers VPN-B2, une translation de source statique sur le port 500/4500, et une route 10.1.0.0/16 vers VPN-B2. La démonstration d'interopérabilité entre FortiGate (côté siège) et strongSwan/OPNsense (côté branche 2) est l'un des résultats du projet : les deux implémentations négocient IKEv2, NAT-T et ESP sur la même configuration de chiffrement.

Ce montage a une contrepartie : VPN-B2 est un point de défaillance unique pour le tunnel de la branche 2. Il est documenté comme écart au cahier des charges, qui prévoyait la terminaison sur OPNsense.

## 3.7 Architecture cloud

Le cloud héberge l'application web de suivi de colis. L'infrastructure est volontairement minimale : un réseau virtuel `vnet-tradewind-cloud` (10.10.0.0/16), un sous-réseau `snet-web` (10.10.1.0/24), et une VM Ubuntu 24.04, `VM-CLOUD-WEB`, dont l'adresse privée est fixe (10.10.1.10). Un groupe de sécurité réseau (NSG) n'accepte en entrée que le SSH depuis l'adresse de l'administrateur, le HTTP et le HTTPS depuis Internet, et l'IPsec (UDP 500 et 4500) depuis l'adresse du domicile.

Sur cette VM, la pile applicative se présente en couches : Nginx reçoit les requêtes HTTP ; ModSecurity inspecte chaque requête avec les règles OWASP CRS ; l'application PHP interroge une base SQLite. La même VM termine le tunnel IPsec vers FG-HQ (rôle GW-CLOUD, décision D044). Cette concentration est une limite assumée : la passerelle et l'application partagent le même hôte, ce qui n'est pas une bonne pratique de production.

L'application expose deux faiblesses volontaires destinées aux tests T8 : une injection SQL sur le paramètre `ref` (fonction `track_shipments()`) et une réflexion XSS sur le paramètre `msg`. Une redirection ouverte (*open redirect*) est aussi présente pour une page de simulation d'hameçonnage. Ces éléments sont des cibles de test, et l'application n'a pas vocation à être exposée au-delà de la durée du projet.

---

# 4. Mise en œuvre de l'infrastructure réseau

Ce chapitre suit l'ordre de déploiement. Pour chaque composant, il indique le rôle, la position dans l'architecture, les paramètres importants et les vérifications effectuées. Les commandes complètes sont dans les fichiers de configuration des dossiers `machine1/`, `machine2/` et `cloud/`.

## 4.1 Préparation de l'environnement de virtualisation

La préparation a porté sur la configuration des deux machines. Sur la machine 2, la virtualisation imbriquée a exigé de démarrer Windows sur une entrée dédiée sans hyperviseur, de désactiver la sécurité basée sur la virtualisation (VBS) et de créer les VMnets avec les plages fixes du plan (VMnet1 administration, VMnet2 et VMnet3 WAN, VMnet4 attaquant, VMnet14 branche 1). Sur la machine 1, les VMnets 10 à 13 et 19 ont été configurés, avec désactivation du DHCP et de la carte hôte pour les réseaux internes du siège, afin que SRV-AD soit le seul serveur DHCP.

Trois décisions structurent cette phase : les images sont stockées hors du dépôt (`C:\ISO`), les mots de passe ne figurent dans aucun fichier versionné (décisions D016 et D025), et tous les serveurs Debian utilisent le même compte standard `labadmin` (décision D027).

## 4.2 Configuration du réseau Internet simulé

INET-RTR assure trois fonctions. Il **route** le trafic des sites vers l'Internet réel par translation d'adresse (nftables), il **sert l'heure** à tous les équipements par chrony (fuseau Africa/Casablanca, sauf les FortiGate en UTC, décision D018), et il **porte les liens WAN** entre les deux machines : les interfaces `br-wan1` et `br-wan2` relient les VMnets WAN aux VXLAN 10 et 20 transportés par ZeroTier.

La mise en place du pont a été la première difficulté de couche 2 du projet : les trames 802.1Q étaient supprimées par le plan gratuit de ZeroTier, et l'ARP ne traversait pas le pont entre les adresses ZeroTier. La solution retenue, décrite dans `shared/zerotier-vxlan-runbook.md`, consiste à encapsuler chaque lien WAN en VXLAN et à fixer l'adresse MAC du pair (`ip neigh replace`). Un test de redémarrage simultané d'INET-RTR et du pont ZT-BRIDGE a confirmé la reprise automatique du service sans intervention manuelle.

**Vérification.** Depuis INET-RTR, le ping vers FG-HQ sur 203.0.113.10 et 198.51.100.10 répond ; depuis FG-HQ, le ping vers FG-A1 et vers 8.8.8.8 répond. Ce jalon de la semaine 1 est atteint.

## 4.3 Déploiement des équipements réseau

**FG-HQ (bordure du siège).** Trois interfaces : port1 203.0.113.10/24 (WAN1), port2 198.51.100.10/24 (WAN2) et port3 10.1.0.1/29 (transit vers FW-HQ). Le paramétrage a corrigé une adresse d'usine (10.255.1.1/24) qui chevauchait le transit du tunnel branche 1, et a fixé le fuseau horaire en UTC (D018).

**FG-A1 (branche 1).** Trois interfaces : port1 203.0.113.20/24, port2 198.51.100.20/24, port3 10.2.10.1/24 (LAN). Les DNS sont en 8.8.8.8 et 1.1.1.1 en clair (D020), les mises à jour automatiques du firmware sont désactivées (D019), et un serveur DHCP sert le LAN avec `vci-match` désactivé (D023).

**OPNsense branche 2.** Quatre interfaces, WAN 203.0.113.30/24, LAN 10.3.10.1/24, SERVERS 10.3.20.1/24 et ADMIN 10.99.0.31/24, plus TRANSIT 10.3.0.1/29 ajoutée lors de la mise en place de VPN-B2. Le fuseau est fixé à UTC pour la cohérence des journaux (§8.6), et l'interface WAN ne bloque plus les plages de documentation RFC 5737 (203.0.113.0/24 et 198.51.100.0/24), que la liste de *bogons* d'OPNsense rejetait avant toute règle de passage (décision D038).

**Proxmox VE et conteneurs.** Proxmox porte OPNsense (VM 100), VPN-B2 (VM 104) et trois conteneurs : LXC-WEB (10.3.20.10, nginx), LXC-DNS (10.3.20.11, dnsmasq puis relais syslog) et PC-A2 (DHCP, 10.3.10.159). Le type de processeur est `x86-64-v2-AES` pour les VM (D031) et l'entrepôt de stockage est fin (*thin pool*), surveillé pour éviter la saturation.

**Kali.** La VM Kali est configurée sur VMnet4 en 192.0.2.100/24, passerelle 192.0.2.1. Docker est désactivé et l'accès SSH est réservé à l'administration depuis l'hôte.

## 4.4 Configuration du siège

Le siège repose sur la paire FW-HQ-01/02 dont la configuration est versionnée sous forme d'exports XML (`machine1/fw-hq-01/config.xml`, `machine1/fw-hq-02/config.xml`), vérifiés pour l'absence de champs de mot de passe et de clés d'API. Les zones sont USERS (10.1.10.0/24), SERVERS (10.1.20.0/24), DMZ (10.1.30.0/24), PFSYNC, TRANSIT et ADMIN. Le serveur SRV-AD assure le DNS et le DHCP du siège (10.1.20.10). Le trafic entre les zones suit la politique par défaut de refus : la règle `T9-DMZ-to-INTERNAL-DENY` bloque toute tentative de la DMZ vers les réseaux privés et la journalise.

## 4.5 Configuration des agences

**Branche 1.** La configuration de FG-A1 est documentée dans `machine2/fg-a1/fg-a1-week1.md` et `fg-a1-week2.md`. La sortie Internet passe par la politique `A1-to-Internet` (NAT) et l'accès au siège par `A1-to-HQ` et `HQ-to-A1`, qui sont les seules politiques autorisées par la licence à côté de la politique de sortie.

**Branche 2.** La matrice de flux de la branche 2 comprend huit règles LAN, sept alias et une règle par serveur autorisé, toutes journalisées. Elle est illustrée par les figures 5.1 et 5.2. Le test de la matrice depuis PC-A2 a validé les flux attendus : DNS vers LXC-DNS, HTTP vers LXC-WEB, HTTPS vers Internet, ping vers la passerelle ; et les flux refusés : ping vers la branche 1 (règle `LAN-to-BRANCH1-deny`), SSH vers LXC-WEB et vers une adresse publique (refus implicite).

## 4.6 Mise en place des tunnels IPsec

**Branche 1 — FG-A1 ↔ FG-HQ.** Les tunnels `HQ-WAN1`/`HQ-WAN2` côté FG-A1 et `A1-WAN1`/`A1-WAN2` côté FG-HQ ont été établis le 30/11 puis retestés le 07/12 après les corrections des adresses IP des interfaces tunnel. Les tunnels portent 10.255.1.0/30 et 10.255.1.4/30 et protègent 10.2.10.0/24 ↔ 10.1.10.0/16. Des politiques sont nécessaires pour qu'un tunnel *route-based* s'établisse, sans quoi FortiOS journalise « no policy configured ».

**Branche 2 — VPN-B2 derrière OPNsense.** Les tunnels `hq` (IKE) et `hq-nets` (ESP) sont configurés dans `/etc/swanctl/conf.d/hq.conf` sur VPN-B2, avec deux remotes (203.0.113.10 puis 198.51.100.10) et la négociation démarrée au chargement. La sortie de `swanctl --list-sas` confirme l'association `hq` ESTABLISHED en UDP 4500, l'association enfant `hq-nets` INSTALLED en chiffrement ESP DES, et le ping vers 10.1.0.1 réussi 3/3. Le secret partagé est stocké hors du dépôt, sur la machine de l'administrateur.

**Cloud — VM-CLOUD-WEB ↔ FG-HQ.** Le tunnel vers le cloud porte le trafic 10.1.20.0/24 ↔ 10.10.1.0/24. Il est établi côté strongSwan et côté FG-HQ, et la vérification par trafic réel (curl et traceroute passant par le tunnel, entrées du journal nginx) est rapportée dans le journal du 13/12. La preuve versionnée de ce test est absente (§7.3).

## 4.7 Configuration du SD-WAN

La configuration SD-WAN de FG-A1 est décrite au §3.4. Son déploiement a rencontré deux difficultés : les noms de sondes ne peuvent pas contenir de tiret (FortiOS les refuse) et les membres 3 et 4 ont perdu leur interface pendant les tests de licence, ce qui a laissé le tunnel sans membre actif. Le correctif le plus important est l'adresse source de la sonde `SLA_HQ` : sans `set source 10.2.10.1`, la sonde partait avec une mauvaise adresse et n'atteignait jamais 10.1.0.1 (décision D042, mise à jour du 13/12).

**Test de bascule T2.** Le script `tests/t2-wan1-cut.sh` coupe WAN1 sur INET-RTR pendant 30 s ; le script `tests/t2-measure.sh`, exécuté sur PC-A1, enregistre la plus longue absence de réponse au ping vers 10.1.0.1. Les mesures sont présentées au chapitre 7.

## 4.8 Configuration de la haute disponibilité

La paire CARP est configurée sur FW-HQ-01 (MASTER) et FW-HQ-02 (BACKUP) avec les VIP des zones et la VIP de transit. Les interfaces pfsync sont sur 172.16.255.1 et 172.16.255.2. La vérification consiste à observer le rôle sur chaque nœud, la MAC virtuelle des VIP (`00:00:5e:00:01:xx`) et la synchronisation des états. Le test T4 (arrêt de FW-HQ-01 pendant un ping continu) est décrit au chapitre 7 ; sa preuve est à restaurer (§7.3).

## 4.9 Interconnexion avec Azure

L'interconnexion avec Azure est réalisée par le tunnel HQ–Cloud (§4.6). La VM n'a pas de route particulière à configurer dans Azure : le trafic vers 10.1.20.0/24 est routé par la VM elle-même vers son tunnel. Le groupe de sécurité réseau limite l'exposition : SSH uniquement depuis l'adresse de l'administrateur, HTTP et HTTPS depuis Internet, IPsec depuis l'adresse du domicile. La procédure de suppression des ressources après la soutenance est documentée dans `cloud/README.md`.

---

# 5. Mise en œuvre de la sécurité de l'infrastructure

Ce chapitre présente les mécanismes de sécurité par couche. Pour chacun, il décrit la menace ciblée, le principe de fonctionnement, l'emplacement dans l'architecture et l'apport en réduction de risque. Le tableau 7 indique, pour chaque mécanisme, le niveau de preuve : **configuré** signifie que la configuration existe dans le dépôt ; **démontré** signifie qu'une preuve de fonctionnement est disponible.

**Tableau 7 — Protections et niveau de preuve**

| Mécanisme | Section | Niveau de preuve |
|---|---|---|
| Segmentation et zones | 5.1 | Configuré ; preuve T9 à restaurer |
| Politique par défaut de refus | 5.2 | Démontré sur la branche 2 (flux refusés) |
| IPS Suricata (IDS puis IPS) | 5.3 | Démontré (détection puis blocage) |
| Antivirus et filtrage web | 5.4 | **Non démontré** (bases de signatures anciennes) |
| Administration sécurisée | 5.5 | Partiellement démontré (SSH restreint, trusthost) |
| Rôles et MFA | 5.6 | Rôle lecture seule déclaré (T10) ; MFA non mis en œuvre |
| Accès distant | 5.7 | Démontré (WireGuard, T11) ; SSL VPN non mis en œuvre |
| Durcissement des systèmes | 5.8 | Partiel (clés SSH, fail2ban, comptes) |
| WAF ModSecurity et OWASP CRS | 5.9 | Démontré en blocage ; télémétrie partielle |
| Communications cloud | 5.10 | Démontré (tunnel, NSG) ; preuve T5 à déposer |

## 5.1 Segmentation et isolation réseau

**Menace.** Une machine compromise dans un réseau (poste utilisateur, serveur web de DMZ) peut servir de point d'appui pour se propager vers les serveurs internes (mouvement latéral).

**Principe.** La segmentation découpe le réseau en zones dont chacune n'accède aux autres que pour les flux explicitement autorisés. Au siège, USERS, SERVERS, DMZ, PFSYNC, TRANSIT et ADMIN sont séparées par FW-HQ. Entre les sites, les branches ne communiquent qu'avec le siège.

**Apport.** Une compromission de la DMZ ne donne pas accès aux serveurs internes. La règle `T9-DMZ-to-INTERNAL-DENY` le garantit et journalise chaque tentative. Cette règle est la seule protection en profondeur entre la zone exposée et l'intérieur du siège, et elle doit être vérifiée par la preuve T9.

## 5.2 Politiques de filtrage et Default-Deny

**Menace.** Un service oublié ou une règle trop large exposent une surface d'attaque inutile.

**Principe.** Le modèle *default-deny* refuse tout flux qui n'est pas explicitement autorisé. Sur OPNsense, la règle par défaut « Default allow LAN to any » de la branche 2 a été désactivée le 08/12. Les règles de la branche 2 sont donc les seules autorisations : DNS vers LXC-DNS, HTTP/HTTPS vers LXC-WEB, sortie Internet web, ping de la passerelle, et les flux vers le siège strictement nécessaires.

**Apport.** Les figures 5.1 et 5.2 montrent les règles LAN et SERVERS. La figure 5.3 montre que les flux refusés sont bien bloqués (ping vers la branche 1, SSH vers LXC-WEB). Le test contre le siège, la matrice et la journalisation sont présentés au chapitre 7.

## 5.3 Protection IPS et prévention des intrusions

**Menace.** Un balayage de ports (reconnaissance) précède la plupart des attaques. Des exploitations de services exposés peuvent suivre.

**Principe.** Suricata inspecte le trafic par des règles de signatures (Emerging Threats Open). Il fonctionne en mode IPS sur les interfaces WAN, LAN, SERVERS et TRANSIT d'OPNsense, en capture *netmap*. La décision de bloquer ou d'alerter est prise par politique et par règle. La démarche a suivi deux phases : une phase IDS où toutes les règles étaient en alerte pour valider la détection, puis une phase IPS où les rulesets *scan*, *exploit*, *sql* et *web_server* passent en blocage (décision D041). Les règles *attack_response* et *dos* restent en alerte pour limiter les faux positifs.

**Apport.** Le scan Nmap depuis Kali (192.0.2.100) vers 203.0.113.30 est d'abord **autorisé** et enregistré en phase IDS (signature ET SCAN NMAP `-sS`, sid 2009582, figure 5.4), puis **bloqué** en phase IPS (51 sondes bloquées, figure 5.5). Kali observe alors des ports filtrés, et le tunnel de la branche 2 reste en ligne.

**Limites.** Les règles ET visent le trafic externe vers le réseau interne. Le trafic interne n'est pas couvert par défaut. Le trafic chiffré ESP n'est pas inspecté sur le WAN : l'inspection se fait sur le trafic déchiffré côté TRANSIT.

## 5.4 Antivirus et filtrage Web

**Menace.** Un logiciel malveillant téléchargé ou un site de hameçonnage consulté depuis une branche.

**Principe.** L'antivirus et le filtrage web sont des fonctions des FortiGate. Sur FG-HQ, les captures montrent des bases de signatures datées (IPS 6.00741 de 2015, antivirus de 2018, base de filtrage de 2001). Ces bases ne sont pas à jour parce que le FortiGate n'accède pas aux services FortiGuard avec la licence d'évaluation.

**Position retenue.** Le projet **ne revendique pas** de protection antivirus ni de filtrage web efficace. Les règles de filtrage sortant (HTTP, HTTPS et DNS seulement) limitent les services accessibles, mais la fonction de filtrage de contenu n'a pas été démontrée. Ce point est reconnu comme une lacune (chapitre 9).

## 5.5 Sécurisation des accès administratifs

**Menace.** Un accès d'administration accessible depuis Internet ou depuis le LAN expose les équipements à une prise de contrôle.

**Principe.** Les interfaces d'administration sont dans le réseau ADMIN 10.99.0.0/24 (VMnet1), accessible depuis l'hôte Windows uniquement. Les interfaces WAN n'acceptent pas l'administration. FG-A1 n'autorise le SSH que depuis INET-RTR (trusthost 203.0.113.1/32, décision D021). La console des équipements utilise le clavier américain (décision D022), car une mauvaise disposition clavier produit un mot de passe différent de celui saisi.

**Apport.** Un attaquant depuis Internet ne voit ni le HTTPS ni le SSH des équipements. Cette protection s'appuie sur la règle de principe « jamais d'administration sur WAN » plutôt que sur un mécanisme d'authentification forte, qui reste à mettre en place (§5.6).

## 5.6 MFA et gestion des rôles

**Menace.** Un mot de passe volé ou un administrateur qui modifie la configuration sans contrôle.

**Principe.** Le moindre privilège limite chaque compte aux opérations nécessaires. Sur FG-HQ, un compte `auditor` peut consulter la configuration (`show`) mais ne peut pas la modifier (`config` refusé) ; l'invite se termine par `$` au lieu de `#`. C'est le test T10.

**Position.** Le compte de lecture seule est documenté par le rapport de la machine 1 (capture `w2-63`, absente du dépôt) ; il est donc **déclaré** et non démontré dans le dépôt. L'authentification multifacteur (MFA) n'est pas mise en œuvre : elle n'est ni disponible sur les équipements en licence d'évaluation, ni configurée sur les accès SSH. Elle est présentée comme une perspective (chapitre 9).

## 5.7 VPN SSL et accès distant

**Menace.** Un collaborateur nomade se connecte depuis un réseau non maîtrisé ; le réseau interne ne doit pas être exposé à ce réseau.

**Principe prévu.** Le cahier des charges prévoyait un VPN SSL de FortiGate. Il n'est pas réalisable avec la licence d'évaluation. La solution de remplacement (décision D047) est un VPN **WireGuard** sur OPNsense de la branche 2, en couche 3, avec les primitives Curve25519, ChaCha20-Poly1305 et BLAKE2s. Il ne s'agit pas d'un VPN SSL : la différence est signalée, et le remplacement est un écart assumé.

**Mise en œuvre.** L'instance WireGuard (wg0) porte 10.9.0.1/24 et écoute sur UDP 51820 de l'adresse WAN. Un seul pair est autorisé : le client nomade 10.9.0.2/32, la machine Kali. L'interface WG-NOMAD n'autorise que TCP 80 et 443 vers LXC-WEB (10.3.20.10). Tout autre flux atteint la règle de refus par défaut. L'accès repose sur la clé de la paire, non sur le système d'exploitation du client.

**Preuve (T11).** La poignée de main est établie des deux côtés. `curl` depuis 10.9.0.2 vers 10.3.20.10 renvoie **HTTP/1.1 200 OK** (figure 5.9 et 7.3). Une tentative SSH vers 10.3.20.10:22 expire, et Live View affiche l'action `pass` sur le port 80 et `block` par règle par défaut sur le port 22.

**Points d'attention.** La règle d'entrée UDP 51820 est ouverte à `any` sur le WAN : elle est nécessaire à un client mobile dont l'adresse n'est pas connue, mais elle doit être justifiée. Des règles temporaires de test (`TEMP test IPsec A1`, `TEMP - installation VPN-B2`) sont désactivées mais toujours présentes ; leur suppression fait partie des actions de durcissement (annexe H).

## 5.8 Hardening des systèmes

**Menace.** Un service mal configuré ou des mots de passe faibles facilitent une intrusion.

**Mesures appliquées.**

- Authentification par clé SSH pour `labadmin` sur VM-CLOUD-WEB et les serveurs Debian ; mots de passe refusés pour ce compte.
- fail2ban avec une prison `sshd` active sur VM-CLOUD-WEB : bannissement de 600 s après 5 échecs, action `nftables` (`cloud/waf/ratelimit/defaults-debian.conf`).
- Limitation de débit nginx (10 requêtes par seconde, rafale de 20) pour l'application web (`cloud/waf/ratelimit/`).
- Mises à jour de Proxmox sur le dépôt sans abonnement (décision D033) et mises à jour Debian.
- Aucun secret dans le dépôt : contrôle par motifs dans `scripts/git-sync.ps1` (`set psksecret`, `set password`, `secret =`, `password =`).

**Limites.** Un compte temporaire, `testuser-t7`, a une authentification par mot de passe depuis le test T7. Il doit être supprimé avant la remise (décision D045). Le fichier `nginx.conf` contient encore des protocoles TLS obsolètes (TLSv1 et TLSv1.1) dans sa configuration partagée : à corriger.

## 5.9 Protection de l'application Web par WAF

**Menace.** L'application web est exposée sur Internet. Les attaques par injection SQL (CWE-89), XSS (CWE-79) et redirection ouverte (CWE-601) sont les risques principaux du Top 10 OWASP (A03 Injection et A01 Contrôle d'accès défaillant).

**Principe.** Le WAF ModSecurity s'exécute dans Nginx et applique le jeu de règles OWASP CRS. Chaque requête est comparée à des motifs d'attaque, et les requêtes qui correspondent à une règle de score suffisant reçoivent une réponse 403. Le WAF ne corrige pas l'application : il réduit l'exposition en attendant une correction du code.

**Preuves.**

- Une injection SQL envoyée depuis le navigateur reçoit une réponse **403** (figure 5.7).
- Un test sqlmap sur `?ref=1` reçoit des réponses 403 et conclut à l'absence d'injection (figure 5.8).
- Une tentative XSS reçoit une réponse 403.
- Un essai d'injection SQL (`w3-24`) renvoie un code **000**, c'est-à-dire aucune réponse HTTP : cette capture est inconcluante et n'est pas utilisée comme preuve.

**Point d'attention.** La redirection ouverte vers `/phishing-demo.php` reçoit une réponse 302, alors que le fichier `cloud/waf/custom-open-redirect.conf` contient une liste blanche qui devrait la bloquer. Deux explications sont possibles : la règle n'est pas chargée sur la VM, ou le dépôt ne correspond pas à la configuration en service. Ce point doit être vérifié avant la soutenance. Il est donc **partiellement démontré** : le blocage est prouvé pour l'injection SQL et le XSS, non pour la redirection.

## 5.10 Sécurisation des communications Cloud

**Menace.** Une interception des flux entre le siège et le cloud, ou une exposition directe de l'administration.

**Principe.** Le flux siège–cloud est chiffré par le tunnel IPsec (IKEv2, ESP, NAT-T). Le groupe de sécurité réseau limite l'administration SSH à l'adresse du domicile, et n'expose que le HTTP et le HTTPS au public. Les journaux du WAF, du serveur nginx et de sshd remontent à Wazuh Cloud par l'agent.

**Apport.** Le cloud n'est pas accessible en administration depuis Internet, et les flux internes du siège n'empruntent Internet que dans le tunnel chiffré.

---

# 6. Supervision et détection des menaces : SOC

## 6.1 Rôle de Wazuh

Wazuh est une plateforme de supervision de sécurité et de détection (SIEM et EDR open source). Elle collecte les journaux, applique des règles de corrélation et de détection, génère des alertes et peut exécuter des réponses actives sur les agents. **Wazuh ne bloque pas le trafic réseau** : son rôle est la supervision et la détection. Le blocage est réalisé par les pare-feu (Suricata en IPS, WAF) et, pour la réponse active de T7, par l'agent qui modifie sa propre table de filtrage. Le SOC est donc un composant de détection et d'investigation, et non de prévention réseau.

## 6.2 Architecture de supervision

Wazuh Cloud est un service géré : le tableau de bord, le gestionnaire et l'indexeur sont hébergés par le fournisseur, pour une durée d'essai de 14 jours (décision D043). Le choix a été dicté par les ressources : l'OVA Wazuh local, à lui seul, ne tenait pas dans la mémoire disponible de la machine 1 avec le SRV-AD. L'architecture repose sur deux types de collecte :

- **les agents** installés directement sur les serveurs (LXC-DNS, VM-CLOUD-WEB, et prévus sur SRV-AD et SRV-WEB-DMZ). Ils se connectent **par Internet** au SOC sur TCP 1514 et 1515, sans passer par les tunnels ;
- **les relais syslog** : les pare-feu (OPNsense, Suricata, FG-HQ, FW-HQ, FG-A1) ne peuvent pas être agents. Chaque site dispose donc d'un relais rsyslog qui reçoit leurs journaux en UDP 514, les écrit dans un fichier par source, et les transmet à l'agent Wazuh local, qui les envoie au SOC.

Le relais de la branche 2 est installé sur LXC-DNS (10.3.20.11), qui reçoit les événements `filterlog` et Suricata d'OPNsense (figures 6.1 et 6.2). Le relais du siège n'est pas encore déployé : l'hôte est à décider (adresse `<HQ_RELAY_IP>`, décision ouverte D043). Cette absence est une limite du SOC pour la partie siège, et les alertes du siège ne sont donc pas démontrées.

## 6.3 Collecte centralisée et flux de journalisation

La chaîne de journalisation est la suivante : un événement est produit par le pare-feu ou par le service applicatif ; il est envoyé par syslog (UDP 514) au relais local ou lu par l'agent dans un fichier ; l'agent le transmet au SOC par TCP 1514 ; le gestionnaire applique les règles et crée une alerte. La matrice de flux intègre ces transmissions : « agents → Wazuh Cloud » est un flux Internet explicitement autorisé, et « pare-feu → relais local » reste dans le site.

Les fuseaux horaires ont demandé une attention particulière. Les FortiGate sont en UTC et les machines Debian en Africa/Casablanca, ce qui produit des décalages d'une heure dans l'affichage. Les horodatages doivent être cohérents pour corréler les événements ; la correction a été faite côté OPNsense et sur LXC-DNS, et le contrôle `timedatectl` reste à consigner.

## 6.4 Supervision des équipements et des systèmes

La supervision couvre les équipements par leurs journaux (OPNsense `filterlog`, Suricata, FG-A1 et FG-HQ en syslog), les serveurs par leurs agents (journaux d'authentification, journaux nginx), et l'application par ses journaux de WAF. Le groupe `branch2` regroupe les agents de la branche 2 ; le groupe `cloud` regroupe VM-CLOUD-WEB. La capture `w4-05` montre le groupe `branch2` actif ; elle ne prouve pas à elle seule le rattachement de VM-CLOUD-WEB au groupe `cloud`, car le compteur d'agents affiche zéro à ce moment-là.

## 6.5 Détection des événements de sécurité

Les règles de détection utilisées sont les règles par défaut de Wazuh pour l'authentification SSH (5760 et 5763 pour la force brute), la réponse active `firewall-drop` (651), et une règle locale de remontée des alertes Suricata, la règle **100202**. Cette dernière n'est pas versionnée dans le dépôt : elle n'existe que dans le gestionnaire Wazuh Cloud, ce qui est une lacune de reproductibilité (annexe H).

## 6.6 Exploitation des alertes et chaîne logique

La détection suit la chaîne : **génération d'un événement → collecte → transmission → analyse → alerte → investigation.**

1. *Génération.* Kali lance un balayage Nmap sur 203.0.113.30 (T6) ou une attaque Hydra sur SSH (T7).
2. *Collecte.* Suricata et OPNsense journalisent l'événement ; le journal de VM-CLOUD-WEB enregistre les échecs SSH.
3. *Transmission.* Le relais de LXC-DNS reçoit les messages syslog ; l'agent de VM-CLOUD-WEB lit auth.log ; les agents envoient leurs événements au SOC.
4. *Analyse.* Wazuh corrèle les événements avec ses règles (5763 pour l'attaque SSH, règle 100202 pour l'alerte Suricata).
5. *Alerte.* L'alerte apparaît sur le tableau de bord, avec son horodatage et sa source.
6. *Investigation.* L'analyste compare les heures et les adresses sources ; la réponse active `firewall-drop` bloque l'adresse source pendant 600 s.

Le tableau 8 résume les attaques et les événements attendus. La chaîne est démontrée pour les attaques de T6 et T7 ; elle reste partielle pour T8, car l'alerte SQLi du WAF (règle 942xxx) n'est pas exportée dans le dépôt. Les preuves de T6 couvrent trois dates (06/12 pour la phase IDS et IPS, 11/12 pour le relais, 13/12 pour l'alerte Wazuh) : ce point doit être énoncé dans les légendes des figures.

**Tableau 8 — Attaques simulées et événements attendus**

| Attaque (source Kali) | Cible | Détection attendue | Réponse attendue | Constat |
|---|---|---|---|---|
| Nmap SYN (`-sS`) | OPNsense branche 2 | Suricata ET SCAN NMAP ; alerte Wazuh 100202 | Blocage IPS | Démontré |
| Hydra SSH (force brute) | VM-CLOUD-WEB (`testuser-t7`) | Règle 5763 ; réponse 651 | Blocage 600 s de l'IP source | Démontré |
| sqlmap (injection SQL) | Application web, `?ref=1` | Règle 942xxx WAF | Réponse 403 | 403 démontré ; alerte non exportée |
| Client WireGuard nomade | LXC-WEB (80) et SSH (22) | Journal OPNsense (pass et block) | Refus par défaut | Démontré (T11) |

## 6.7 Lecture critique de la chaîne

La chaîne est fonctionnelle pour les attaques de T6 et T7, mais elle comporte trois réserves. La première concerne les horodatages : la capture T6-03 affiche un intervalle de 14:31 à 14:46 alors que l'événement porte 13:46, et la capture T7-02 présente un écart similaire ; l'écart d'affichage doit être expliqué ou la capture refaite. La deuxième concerne la reproductibilité : la règle 100202 et la liste de mots de passe de la capture T7 ne correspondent pas aux fichiers versionnés. La troisième concerne la couverture : le siège n'a pas encore de relais, donc aucune alerte du siège n'est démontrée.

---

# 7. Scénarios de tests, validation et résultats

## 7.1 Méthode de validation

La validation suit une démarche de test défini à l'avance. Chaque test a un objectif, des composants, des prérequis, une procédure (script ou commandes), un critère chiffré et une preuve. Le statut est établi selon trois règles :

- **Réussi** : le critère est atteint et une preuve est présente dans le dépôt ;
- **Partiel** : une partie du critère est démontrée, ou la preuve est incomplète ;
- **Déclaré** : le test est signalé comme réussi dans les journaux de l'équipe, sans preuve versionnée. Ce statut n'est pas un succès au sens du rapport.

Conformément à la règle suivante, aucun test n'est présenté comme réussi sans preuve : le chapitre 7 distingue donc les résultats démontrés et les résultats déclarés. La méthode s'inspire du guide NIST SP 800-115 et du référentiel OWASP WSTG pour l'application web (annexe G).

## 7.2 Tableau récapitulatif

**Tableau 9 — Résultats des tests T1 à T11**

| Test | Objectif et critère | Composants | Résultat obtenu | Statut | Preuve versionnée |
|---|---|---|---|---|---|
| T1 | Tous les tunnels établis | FG-A1, FG-HQ, VPN-B2, OPNsense | Branche 1 : IKE et ESP établis sur les deux liens, 5/5 ping par lien. Branche 2 : ESTABLISHED, INSTALLED, ping 3/3 | **Réussi** (branches) | `T1-01` à `T1-04` |
| T2 | Basculement WAN1 → WAN2 < 5 s | FG-A1, FG-HQ, INET-RTR, PC-A1 | 20 pings perdus côté A1, soit environ 4 s ; 2 pings côté Internet, soit environ 0,4 s | **Réussi** (bascule) — retour WAN1 non démontré | `w3-44`, `w3-45`, `w3-45b` |
| T3 | Dégradation d'un lien → SD-WAN choisit le lien conforme | FG-A1, INET-RTR (netem) | Dégradation appliquée à 25 % (script prévu à 20 %). Validation déclarée par Niama | **Partiel** — preuve pendant la dégradation absente du dépôt | `T3-01`, `w3-46`, `w3-t3-00` |
| T4 | Arrêt de FW-HQ-01 → au plus 5 paquets perdus | FW-HQ-01/02, SRV-AD, PC-HQ | Déclaré : 3 paquets perdus par flux, FW-HQ-02 prend les VIP (rapport M1) | **Déclaré** | Archivées (`c4f81ff`), non présentes |
| T5 | Application cloud accessible via le tunnel | VM-CLOUD-WEB, FG-HQ | Déclaré : SA ESTABLISHED, curl et traceroute par le tunnel, journal nginx | **Déclaré** | Absente (`tests/results/T5` inexistant) |
| T6 | Nmap → IPS et alerte Wazuh | Kali, OPNsense, Suricata, LXC-DNS, Wazuh Cloud | Scan autorisé puis bloqué (51 sondes) ; alerte 100202 | **Réussi** (réserve sur l'horodatage de T6-03) | `w3-07`, `w3-10`, `w4-06c`, `T6-01`, `T6-03` |
| T7 | Force brute SSH → alerte et blocage | Kali, VM-CLOUD-WEB, Wazuh Cloud | Hydra : aucun mot de passe trouvé. Alertes 5763 et 651 | **Réussi** (réserves : liste de la capture, horodatage, compte de test à supprimer) | `T7-01`, `T7-02` |
| T8 | Injection SQL bloquée par le WAF et journalisée | Kali, Nginx, ModSecurity, Wazuh Cloud | Requêtes SQLi et XSS : 403 ; sqlmap : 75 réponses 403 ; alerte 942xxx non exportée | **Partiel** | `w3-26` à `w3-29` |
| T9 | Tentatives DMZ → LAN refusées et journalisées | SRV-WEB-DMZ, FW-HQ-01 | Déclaré : toutes les tentatives bloquées par `T9-DMZ-to-INTERNAL-DENY` et journalisées | **Déclaré** | Archivée (`c4f81ff`), non présente |
| T10 | Compte lecture seule ne peut pas modifier la configuration | FG-HQ (compte auditor) | Déclaré : `show` autorisé, `config` refusé | **Déclaré** | Capture `w2-63` absente |
| T11 (bonus) | Accès nomade limité à LXC-WEB | Kali, OPNsense WireGuard, LXC-WEB | Poignée de main OK ; HTTP 200 depuis 10.9.0.2 ; SSH bloqué | **Réussi** | `T11-01a` à `T11-06` |

## 7.3 Résultats détaillés

### T1 — Tous les tunnels sont établis

**Objectif.** Vérifier que les trois tunnels (branche 1, branche 2, cloud) sont établis et transportent du trafic.

**Composants.** FG-A1 et FG-HQ (branche 1), VPN-B2 derrière OPNsense (branche 2).

**Procédure.** Lecture de l'état de la phase 1 (`diagnose vpn ike gateway list`), de la phase 2 (`diagnose vpn tunnel list`), puis ping depuis PC-A1 vers 10.1.0.1 et depuis VPN-B2 vers 10.1.0.1. Pour la branche 2 : `swanctl --list-sas`.

**Résultat attendu.** Phase 1 et phase 2 établies sur les deux liens, compteurs en augmentation, ping réussi.

**Résultat obtenu.** La figure 4.2 montre l'association IKE établie en `des-sha256`. La figure 4.3 montre la phase 2 active, les compteurs reçus et émis égaux (25 et 25 paquets sur WAN1, 15 et 15 sur WAN2) et aucune erreur. La figure 4.4 montre l'association `hq` ESTABLISHED sur VPN-B2, avec la phase 2 `hq-nets` INSTALLED et un ping réussi 3/3.

**Interprétation.** Les deux tunnels de la branche 1 sont opérationnels sur les deux liens, ce qui est la condition première du SD-WAN. Le tunnel de la branche 2 démontre l'interopérabilité entre un FortiGate et une terminaison strongSwan derrière un NAT. Le tunnel cloud est traité par T5.

Le délai aller-retour sur le chemin ZeroTier est de 240 à 1 240 ms : ce constat a motivé le choix d'un critère de perte plutôt que de latence (§3.4).

### T2 — Basculement WAN1 → WAN2 en moins de 5 secondes

**Objectif.** Une coupure de WAN1 pendant un ping continu doit déclencher une bascule en moins de 5 secondes.

**Procédure.** Sur PC-A1, `tests/t2-measure.sh 10.1.0.1 60` mesure la plus longue absence de réponse. Sur INET-RTR, `tests/t2-wan1-cut.sh 30` coupe WAN1 pendant 30 s. Côté FG-A1, `diagnose sys sdwan health-check` et `diagnose sys sdwan service` observent la bascule.

**Résultat attendu.** Plus longue absence de réponse inférieure à 5 s.

**Résultat obtenu.** Côté FG-A1, 20 pings sont perdus à un intervalle de 0,2 s, soit environ **4 s** (figure 4.7). Côté Internet, 2 pings sont perdus, soit environ **0,4 s** (même test, mesure depuis PC-A1). Côté FG-A1, la sonde HQ-WAN1 passe à l'état *dead* et le trafic emprunte HQ-WAN2 (figure 4.8). Les sondes SLA de Niama, côté siège, confirment la même bascule (figures 4.6).

**Réserve.** La capture présentée comme « retour WAN1 » (`w3-48`) est identique à la capture « pendant la coupure » (`w3-45b`) : les compteurs sont les mêmes. Le retour sur WAN1 n'est donc pas démontré par le dépôt. La capture archivée `tests/results/T2/T2-05-retour-wan1.png` (historique `c4f81ff`) peut le démontrer si elle est restaurée et relue.

**Interprétation.** Le délai de détection de 4 s est conforme à la configuration (`failtime` de 2 à intervalle de 2 s). Il est proche du seuil : une réduction de l'intervalle améliorerait la marge, au prix de sondes plus fréquentes.

### T3 — Dégradation d'un lien et sélection SD-WAN

**Objectif.** Une dégradation de WAN1 au-delà du seuil SLA doit faire choisir WAN2 par le SD-WAN.

**Procédure.** Sur INET-RTR, `tests/t3-netem.sh 60` injecte une perte de paquets sur `vxlan10`, qui porte WAN1. FG-A1 doit alors déclarer HQ-WAN1 hors SLA et choisir HQ-WAN2.

**Résultat obtenu.** La ligne de départ est documentée : qdisc sans file d'attente (`w3-t3-00`), perte injectée (`w3-46-inet-rtr-netem-loss`), état de santé avant dégradation (`T3-01`). La perte a été appliquée à **25 %**, alors que le script et D042 prévoient **20 %** : le rapport retient la valeur réelle. Le rapport de Niama et le journal signalent la validation du test.

**Réserve.** Les captures de la bascule pendant la dégradation (`T3-02` et `T3-03`, historique `c4f81ff`) ne sont pas dans l'arbre de travail. Le statut reste **partiel** tant qu'elles ne sont pas restaurées ou refaites.

**Interprétation.** Le choix d'un critère de perte (et non de latence) est justifié par le chemin ZeroTier, dont la latence varie de 240 à 1 240 ms. La valeur de perte réelle de 25 % est supérieure au seuil de 5 %, condition nécessaire de la bascule.

### T4 — Haute disponibilité du siège

**Objectif.** L'arrêt de FW-HQ-01 pendant un ping continu doit provoquer au plus 5 paquets perdus.

**Procédure (rapport M1).** Ping continu depuis PC-HQ vers SRV-AD et depuis FG-HQ vers la VIP de transit, puis mise hors tension de FW-HQ-01. Vérification des rôles CARP avant et après (MASTER sur FW-HQ-01, BACKUP sur FW-HQ-02, puis bascule), et du retour de FW-HQ-01 en MASTER (préemption).

**Résultat déclaré.** Trois paquets perdus par flux, FW-HQ-02 prend les quatre VIP, puis FW-HQ-01 redevient MASTER. Les captures correspondantes existent dans l'historique (`tests/results/T4`, commit `c4f81ff`).

**Statut.** **Déclaré.** Le rapport ne le présente pas comme acquis tant que les captures ne sont pas restaurées et relues. Le tableau de suivi `progress.md` indique encore ☐ : l'équipe doit trancher (B5 de l'audit).

### T5 — Application cloud accessible via le tunnel

**Résultat déclaré (13/12).** SA IPsec ESTABLISHED sur VM-CLOUD-WEB et FG-HQ, curl et traceroute depuis le siège, traces dans le journal nginx.

**Statut.** **Déclaré.** Aucun fichier `tests/results/T5` n'existe. La capture `swanctl --list-sas` doit être floutée (l'adresse publique domestique y apparaît) avant d'être versionnée.

### T6 — Nmap détecté par l'IPS et alerté dans Wazuh

**Objectif.** Un balayage Nmap doit être détecté, bloqué par l'IPS, et remonté au SOC.

**Procédure.** `sudo nmap -sS -Pn -p 1-200 203.0.113.30` depuis Kali (11:33 UTC le 11/12).

**Résultat obtenu.** La phase IDS enregistre la signature ET SCAN NMAP `-sS` comme autorisée (figure 5.4). La phase IPS bloque 51 sondes sur WAN (figure 5.5). L'événement `[Drop]` est reçu par le relais LXC-DNS (figure 6.2). Wazuh affiche l'alerte 100202 sur le groupe `suricata` (figure 6.3).

**Réserve.** La capture de l'alerte (`T6-03`) affiche une plage horaire de 14:31 à 14:46 alors que l'événement est daté 13:46. La capture doit être expliquée ou refaite. La règle 100202 n'est pas versionnée.

**Statut.** **Réussi**, avec ces deux réserves.

### T7 — Brute force SSH détecté et bloqué

**Objectif.** Une attaque par force brute SSH doit déclencher l'alerte 5763 et le blocage de l'adresse source.

**Procédure.** Hydra depuis Kali sur le compte `testuser-t7` de VM-CLOUD-WEB, avec une liste de mots de passe (décision D045).

**Résultat obtenu.** Hydra ne trouve aucun mot de passe valide (figure 7.1). Wazuh signale l'attaque par la règle 5763 (figure 7.2) et déclenche la réponse active `firewall-drop` (651) qui bloque l'adresse source pendant 600 s.

**Réserves.**

- La liste de mots de passe visible sur la capture `T7-01` contient des entrées absentes du fichier versionné `machine2/kali/wordlists/passwords.txt`. La capture et le fichier doivent être mis en cohérence, soit en versionnant la liste réellement utilisée, soit en refaisant la capture.
- Le compte `testuser-t7` autorise encore l'authentification par mot de passe ; il doit être supprimé avant la remise (procédure de D045).
- L'horodatage de `T7-02` présente le même écart que T6-03.

**Statut.** **Réussi**, avec réserves.

### T8 — Injection SQL bloquée par le WAF

**Objectif.** Une injection SQL envoyée à l'application doit recevoir une réponse 403 du WAF et déclencher une alerte.

**Résultat obtenu.** Dans le navigateur, une injection SQL sur `?ref=` reçoit une réponse 403 (figure 5.7). Un test sqlmap sur `?ref=1` obtient des réponses 403 et conclut à l'absence d'injection (figure 5.8). Une requête XSS reçoit une réponse 403. La requête de l'essai `w3-24` ne reçoit aucune réponse (inconcluante).

**Manques.** L'alerte de la règle 942xxx dans Wazuh Cloud n'est pas exportée. La documentation du dépôt (`tests/README.md`, `docs/plan/wazuh-cloud.md`) cite encore le paramètre `?id=1`, alors que le paramètre vulnérable est `ref` : la procédure doit être corrigée. La redirection ouverte, non bloquée, est traitée au §5.9.

**Statut.** **Partiel**.

### T9 — DMZ → LAN refusé et journalisé

**Résultat déclaré.** Les tentatives de SRV-WEB-DMZ vers les réseaux internes échouent, et chacune est journalisée avec le nom de la règle `T9-DMZ-to-INTERNAL-DENY`. Les captures existent dans l'historique (`c4f81ff`) mais ne sont pas dans l'arbre.

**Statut.** **Déclaré.**

### T10 — Lecture seule ne peut pas modifier la configuration

**Résultat déclaré.** Sur FG-HQ, le compte `auditor` affiche l'invite `$` ; `show firewall policy` est accepté, `config firewall policy` est refusé. La capture `w2-63` n'est pas dans le dépôt.

**Statut.** **Déclaré.** Il n'y a pas de test du MFA, qui n'est pas mis en œuvre.

### T11 — Accès nomade par WireGuard (bonus)

**Objectif.** Un client nomade atteint le serveur autorisé et rien d'autre.

**Procédure.** Sur Kali : `wg-quick up wg0`, `wg show`, `curl -v http://10.3.20.10/`, `nc -zv -w 5 10.3.20.10 22`. Sur OPNsense : Live View filtré sur `10.9.0.2`.

**Résultat obtenu.** La poignée de main est établie côté OPNsense et côté Kali (`T11-03a`, `T11-03b`). `curl` renvoie **HTTP/1.1 200 OK** avec la page de LXC-WEB (`T11-04`). La connexion SSH expire (`T11-06`). Live View affiche le passage sur le port 80 et le blocage par défaut sur le port 22 (`T11-05`).

**Dépannage documenté.** Trois incidents ont été résolus : la clé publique du pair était celle de Kali et non celle d'OPNsense ; le bouton général « Enable WireGuard » était désactivé ; l'interface assignée `opt4` n'était pas activée, si bien que la règle n'était pas chargée. Ce dernier cas a été identifié grâce à la mention `Interface opt4 not found` dans le fichier de règles de débogage.

**Écart.** Le SOC et le SSL VPN étaient des exigences du cahier des charges ; ce test est une alternative à l'accès SSL VPN, pas sa réalisation. La règle WireGuard déroge à la règle « pas de nouvelle configuration en semaine 4 » du plan ; elle est tracée par la décision D047.

**Statut.** **Réussi.**

## 7.4 Analyse des résultats par rapport aux objectifs

**Basculement.** Le critère de 5 s est atteint côté branche 1 (4 s). La marge est faible et dépend du couple intervalle/délai des sondes. Le retour sur WAN1 doit être démontré.

**Détection.** La chaîne de détection est démontrée pour les attaques de T6 et T7, avec un délai court entre la génération et l'alerte. Le délai exact n'a pas été mesuré de façon systématique : le calcul du MTTD (temps moyen de détection) n'est donc pas présenté comme une mesure.

**Blocage.** Le blocage IPS, la réponse active et le WAF réduisent les attaques à un refus. Le WAF bloque l'injection SQL et le XSS, mais pas la redirection ouverte.

**Haute disponibilité.** Le critère de 5 paquets est déclaré atteint, mais non démontré dans le dépôt.

---

# 8. Difficultés rencontrées, arbitrages et solutions techniques

Ce chapitre reprend les difficultés documentées dans `docs/decisions.md`, `docs/progress.md` et l'historique Git. Pour chacune, il indique le problème, la cause technique, la décision retenue, la solution mise en œuvre et la conséquence sur l'architecture. Le tableau 10 en donne la synthèse ; les sous-sections développent les cas les plus instructifs.

**Tableau 10 — Difficultés et arbitrages**

| Difficulté | Cause technique | Décision | Conséquence |
|---|---|---|---|
| Licence FortiGate d'évaluation (3 interfaces, 3 politiques, 3 routes) | Limite de la licence gratuite | D021, D030 | Cluster impossible ; OPNsense HA ; politiques réduites |
| Crypto FortiGate (DES seulement) incompatible avec OPNsense | Noyau FreeBSD refuse ESP DES et NULL | D039, D040 | VPN-B2 sur strongSwan derrière OPNsense |
| Virtualisation imbriquée Proxmox | Crash du noyau invité avec `host` | D031, D036 | Type `x86-64-v2-AES` ; mémoire réduite |
| Liaison entre les machines | Plan ZeroTier gratuit supprime le 802.1Q | D037 | VXLAN sur ZeroTier, MAC du pair figée |
| SOC local trop lourd | OVA Wazuh instable sur la machine 1 | D043 | Wazuh Cloud, relais par site |
| Latence du chemin ZeroTier | 240 à 1 240 ms | D042 | Critère SLA sur la perte, pas la latence |
| Cloud : quota de VM refusé | `AllocationFailed` sur B2ats_v2 | Redéploiement en B2ts_v2 | Région Sweden Central ; cloud Azure (D044) |
| Adresse domestique et clés | Données sensibles dans les captures | Floutage et placeholders (D025) | Preuves à flouter avant versionnement |

## 8.1 Limitations des licences FortiGate

La licence d'évaluation impose 3 interfaces, 3 politiques et 3 routes. Ces limites ont été découvertes en cours de projet, en découvrant qu'un tunnel *route-based* consomme une politique par sens de trafic, et que la sonde SLA et la route vers le siège consomment des routes. Le choix a été de répartir les rôles entre FG-HQ (bordure, IPsec, SD-WAN) et OPNsense (zones internes), de sorte que chaque équipement reste dans son budget. La conséquence est une architecture à deux niveaux, plus complexe qu'un cluster FortiGate, mais plus proche d'un pare-feu d'entreprise réel.

Une seconde contrainte, moins visible, a produit un blocage silencieux : lorsque la licence devient « Invalid » (par exemple faute d'accès à FortiGuard), FortiGate abandonne tout le trafic transféré sans message (décision D026). La procédure de diagnostic commence donc par `get system status | grep -i license`.

## 8.2 Interopérabilité IPsec FortiGate / OPNsense

La première tentative de tunnel FG-A1 ↔ OPNsense a échoué à deux endroits. D'abord, l'option « Block bogon networks » d'OPNsense rejetait les paquets IKE, car 203.0.113.0/24 et 198.51.100.0/24 sont des plages de documentation (RFC 5737) classées comme bogons ; l'option a été désactivée sur le WAN, la politique restant par défaut de refus (D038). Ensuite, la phase 1 réussissait, mais le noyau FreeBSD refusait d'installer les associations ESP en DES et NULL : aucune association enfant ne pouvait être créée (D039). La solution a consisté à déplacer la terminaison vers un noyau Linux, qui accepte ces algorithmes, tout en gardant OPNsense comme pare-feu de la branche (D040). Ce choix est un écart au cahier des charges, validé par l'équipe mais à soumettre à l'encadrant.

## 8.3 Terminaison strongSwan pour la branche 2

Le passage à strongSwan a demandé des réglages propres au noyau : redirection IP activée (`net.ipv4.ip_forward`), NAT de source statique sur le port 500/4500 pour que le retour atteigne VPN-B2, et une route 10.1.0.0/16 passant par la passerelle `GW_VPNB2`. Les PSK ont été régénérées lors de la mise en service ; les anciennes n'étaient plus disponibles. Le chiffrement de la branche 2 est donc identique à celui de la branche 1 (DES, DH 14), ce qui assure la cohérence des politiques.

## 8.4 Virtualisation imbriquée Proxmox

Le premier OPNsense a été créé avec le type de processeur `host`. Sous virtualisation imbriquée, le noyau invité de Proxmox s'arrêtait brutalement (« the CPU has been disabled by the guest OS »). Le correctif (D031) consiste à utiliser `x86-64-v2-AES`. Un second plantage, sans rapport avec le type de processeur, a conduit à réduire la mémoire de la VM Proxmox à 6 Go et à passer de 4 sockets à 1 socket de 4 cœurs (D036). Le principe retenu : ne jamais supposer qu'un plantage est causé par la dernière modification ; le symptôme (absence de trace dans le journal précédent) oriente vers la plateforme, pas vers l'invité.

## 8.5 Interconnexion ZeroTier et VXLAN

Le pont entre les machines a d'abord été construit avec des VLAN 802.1Q. Une capture `tcpdump` a montré que l'ARP vers 203.0.113.1 n'obtenait jamais de réponse : le plan ZeroTier gratuit supprimait les trames 802.1Q. La solution (VXLAN sur UDP 4789, décision D037) a demandé deux corrections : l'ARP ne traversait pas le réseau ZeroTier, donc la MAC du pair est fixée par `ip neigh replace` ; et les scripts ne contiennent pas le caractère `|`, que la console VMware transmettait mal, ce qui a motivé l'exécution des scripts par SSH. Le redémarrage simultané des deux côtés a validé la persistance du service.

## 8.6 Fuseaux horaires et corrélation des journaux

Les FortiGate affichent l'heure UTC (D018), les machines Debian l'heure de Casablanca (UTC+1 en affichage). Une même seconde apparaissait donc à deux heures différentes selon la source. OPNsense a été passé en UTC le 09/12. LXC-DNS affichait encore un décalage d'une heure le 11/12 (journal de progression), et la capture T6-03 présente un écart qui n'est pas expliqué : le contrôle `timedatectl` sur chaque équipement reste à consigner.

## 8.7 Passage vers Wazuh Cloud

Le SOC local (OVA Wazuh) n'a jamais conservé l'indexeur, le gestionnaire et le tableau de bord en fonctionnement simultané sur la machine 1. Le passage à Wazuh Cloud (D043) a résolu le problème de ressources, mais a créé trois contraintes : les journaux quittent le laboratoire vers Internet, l'essai de 14 jours impose une date de démarrage (10/12) et une expiration (24/12), et la démonstration dépend de la disponibilité d'Internet le jour de la soutenance. Le choix a été accepté parce que les tests de détection ne demandent pas de conservation longue.

## 8.8 Contraintes de ressources et de budget

La machine 2 dispose d'environ 106 Go libres ; la VM Kali, Proxmox et les VM de l'architecture ont été dimensionnées en conséquence, avec des disques à allocation dynamique et des instantanés limités à un ou deux par VM. Le *thin pool* de Proxmox a atteint 75,9 % : des instantanés ont été supprimés et le volume agrandi de 4 Go. Côté cloud, la taille B1s n'était pas proposée dans la région, et B2ats_v2 a provoqué une erreur `AllocationFailed` ; la VM a été redéployée en B2ts_v2.

---

# 9. Analyse critique et perspectives d'évolution

## 9.1 Points forts

- **Architecture cohérente et justifiée** : chaque changement de conception est tracé par une décision datée (47 au total), et les alternatives écartées sont explicites.
- **Résilience démontrée sur le WAN** : la bascule de T2 est mesurée des deux côtés et reproductible par script.
- **Interopérabilité réelle** : une terminaison IPsec strongSwan négocie avec un FortiGate à travers un NAT, ce qui n'était pas garanti au départ.
- **Chaîne de détection de bout en bout** : une attaque depuis Kali est détectée par Suricata, transmise par syslog et alertée dans Wazuh Cloud, avec une réponse active sur T7.
- **Défense en profondeur** : le WAF, l'IPS, la segmentation et le journal se complètent, et un contrôle d'absence de secrets précède chaque publication.
- **Honnêteté des preuves** : le rapport sépare les résultats démontrés, les résultats déclarés et les preuves manquantes.

## 9.2 Limites

**Tableau 11 — Limites, compromis et risques résiduels**

| Limite | Conséquence | Niveau de risque |
|---|---|---|
| Licence d'évaluation FortiGate | Chiffrement DES, bases IPS et AV anciennes, pas de SSL VPN | Élevé pour une production |
| FG-HQ non redondant | Panne de la bordure du siège = perte des tunnels | Élevé |
| VPN-B2 unique pour la branche 2 | Panne de la VM = perte du tunnel branche 2 | Moyen |
| Cloud sur une seule VM (passerelle et application) | Pas de séparation des fonctions | Moyen |
| Application volontairement vulnérable | Doit être isolée après soutenance | Élevé si exposée |
| SOC SaaS en essai | Dépendance à la date d'essai et à Internet | Moyen |
| Relais syslog du siège absent | Pas d'alerte démontrée pour le siège | Moyen |
| Pas de MFA | Accès par mot de passe ou clé uniquement | Moyen |
| Antivirus et filtrage non démontrés | Lacune de protection des postes | Moyen |
| Lien ZeroTier à forte latence | Bascule dépendante des seuils ; perte de paquets injectée | Faible pour le laboratoire |

## 9.3 Compromis techniques

Trois compromis structurent l'architecture. Le premier est la **séparation des rôles** entre FG-HQ et OPNsense : elle respecte les licences mais complexifie le routage. Le deuxième est le **critère de perte** plutôt que de latence pour le SD-WAN : il est plus stable sur un lien à latence variable, mais il ignore les dégradations de délai. Le troisième est l'**externalisation du SOC** : elle libère les ressources de la machine 1 au prix de la dépendance à Internet et à un essai.

## 9.4 Risques résiduels

Le premier risque est la **date de la soutenance** : l'essai Wazuh expire le 24/12, la soutenance a lieu le 18/12, et les ressources cloud doivent être supprimées après la soutenance. Le second est la **reproductibilité** : la règle 100202 et certaines captures ne sont pas dans le dépôt. Le troisième est la **sécurité du compte de test** `testuser-t7` et des règles temporaires OPNsense.

## 9.5 Éléments non finalisés

- Preuves de T3 (pendant la dégradation), T4, T5, T9 et T10 à restaurer ou refaire.
- Retour sur WAN1 à démontrer (T2).
- Relais syslog du siège et alertes du siège.
- Alerte 942xxx de Wazuh pour T8.
- Correction de la redirection ouverte (§5.9).
- Suppression de `testuser-t7`, des règles TEMP et des protocoles TLS obsolètes.
- Floutage de la capture T5, du numéro de série FortiGate (`w1-01`) et de l'identifiant de cluster Wazuh (`T6-03`, `T7-02`).

## 9.6 Perspectives d'évolution

Les perspectives suivantes sont **proposées, non réalisées** :

- **Renforcement vers le Zero Trust.** Aujourd'hui, la confiance est attachée au site et au tunnel. Une évolution vers un accès par identité (ZTNA), avec authentification forte et contrôle de posture des postes, réduirait la confiance implicite entre les réseaux. Le projet ne prétend pas implémenter une architecture Zero Trust complète : il n'en applique que la séparation des accès et le refus par défaut.
- **Automatisation.** Les configurations sont aujourd'hui saisies à la main, ce qui limite la reproductibilité. Des playbooks Ansible pour la VM cloud et pour les conteneurs seraient une première étape, puis une exportation automatisée des configurations OPNsense et FortiGate.
- **Infrastructure as Code et CI/CD.** Un dépôt de configuration testé en intégration continue (contrôle de syntaxe nginx et ModSecurity, validation de secrets, tests de fumée) empêcherait les régressions.
- **Observabilité.** Des métriques de performance des tunnels (latence, gigue, pertes) collectées en continu permettraient de calibrer les seuils SLA sur des mesures réelles plutôt que sur des hypothèses.
- **Détection.** L'enrichissement des règles Wazuh (corrélation entre le WAF et l'IPS, détection des mouvements latéraux depuis la DMZ) et la réponse automatisée (SOAR) réduiraient le délai de réaction.
- **Tests de charge et de résilience.** Des tests plus poussés (pertes multiples, panne simultanée des deux liens, charge applicative) compléteraient la validation.
- **Industrialisation.** Pour une production, il faudrait un chiffrement AES-256-GCM, une PKI à la place des clés partagées, un HTTPS avec certificat valide, une terminaison IPsec séparée de la passerelle applicative, et une haute disponibilité de la bordure.
- **Post-quantique.** Les normes FIPS 203, 204 et 205 (publiées en 2024) fixent des algorithmes à considérer pour une transition à long terme ; ce point n'est pas traité ici.

---

# Conclusion générale

**Le problème.** Tradewind doit relier son siège, deux agences et une application cloud, en garantissant la continuité des communications, la protection des ressources internes et la détection des attaques, avec un budget nul.

**L'approche.** Le projet a procédé par étapes : analyse des exigences, conception en étoile avec deux liens WAN, haute disponibilité à deux niveaux, WAF et supervision managée. Chaque choix a été justifié par une décision écrite, et les contraintes de licence et de virtualisation ont été traitées comme des données de conception.

**L'architecture obtenue.** Une étoile IPsec : deux tunnels par branche (un par lien WAN) et un tunnel vers le cloud ; un SD-WAN qui bascule en moins de 5 secondes, un siège à deux niveaux (FG-HQ et paire OPNsense CARP), une branche 2 interopérable multi-constructeur, un cloud avec WAF, un accès nomade WireGuard et une chaîne de détection Suricata et Wazuh Cloud.

**Les résultats.** Cinq tests sont démontrés par des preuves versionnées (T1, T2 pour la bascule, T6, T7 et le bonus T11), T8 l'est partiellement (blocage WAF prouvé, alerte non exportée), T3 est partiel, et T4, T5, T9 et T10 sont déclarés avec des preuves à restaurer ou à déposer. L'essentiel de la démonstration repose donc sur les preuves du dépôt ; les autres résultats sont présentés avec leur statut réel.

**Les compétences mobilisées.** Conception d'architecture réseau, configuration de pare-feu et de tunnels IPsec, haute disponibilité, SD-WAN, durcissement, WAF, supervision et analyse de journaux, test de sécurité, gestion de projet et documentation de décisions.

**Les perspectives.** Automatisation, Zero Trust progressif, observabilité et industrialisation, présentées au chapitre 9.

---

# Annexes

## Annexe A — Matrice MITRE ATT&CK des tests

| Test | Technique | Justification |
|---|---|---|
| T6 | T1046 Network Service Discovery | Balayage Nmap de la surface exposée |
| T7 | T1110 Brute Force (T1110.001 Password Guessing) | Hydra sur SSH |
| T8 | T1190 Exploit Public-Facing Application | Injection SQL et XSS sur l'application web |
| Redirection ouverte | T1566 Phishing (simulation) | Page de démonstration, sans envoi réel |

Les identifiants de technique sont à vérifier sur le site MITRE avant soutenance.

## Annexe B — Matrice de flux finale

Matrice simplifiée (les règles réelles figurent sur les équipements et dans les captures) :

| Source | Destination | Service | Décision | Justification |
|---|---|---|---|---|
| USERS branche 2 | LXC-WEB | HTTP, HTTPS | Autorisé | Service interne |
| USERS branche 2 | LXC-DNS | DNS | Autorisé | Résolution |
| USERS branche 2 | Internet | HTTP, HTTPS | Autorisé (journalisé) | Navigation |
| USERS branche 2 | Branche 1 | Tout | Refusé | Pas de flux inter-branches |
| WG-NOMAD (10.9.0.0/24) | LXC-WEB | TCP 80, 443 | Autorisé | Accès nomade minimal |
| WG-NOMAD | Autres | Tout | Refusé | Moindre privilège |
| Internet | SRV-WEB-DMZ / application | HTTP, HTTPS | Autorisé via WAF | Service public |
| DMZ | USERS, SERVERS | Tout | Refusé et journalisé | Cloisonnement |
| Serveurs et agents | Wazuh Cloud | TCP 1514, 1515 | Autorisé (Internet) | Supervision |
| Pare-feu | Relais local | UDP 514 | Autorisé (site) | Journalisation |
| Kali | DMZ et adresses publiques | Tests | Autorisé (journalisé) | Attaques de test |

## Annexe C — Registre des décisions (résumé)

| Décision | Date | Sujet |
|---|---|---|
| D002, D037 | 21/11, 22/11 | Transport WAN par ZeroTier, puis VXLAN |
| D003, D019 | 21/11 | FortiOS 7.4.x figé, mises à jour désactivées |
| D018 | 21/11 | FortiGate en UTC, autres équipements à Casablanca |
| D026 | 21/11 | Licence « Invalid » = trafic abandonné |
| D030 | 21/11 | Siège à deux niveaux (FG-HQ + FW-HQ-01/02) |
| D031, D036 | 22/11 | Processeur `x86-64-v2-AES`, mémoire Proxmox |
| D038 | 30/11 | Bogons désactivés sur le WAN OPNsense |
| D039, D040 | 30/11, 05/12 | Limite DES/NULL, terminaison strongSwan sur VPN-B2 |
| D041 | 06/12 | Suricata IDS puis IPS |
| D042 | 08/12 | SD-WAN FG-A1 sur la perte de paquets |
| D043 | 08/12 | SOC Wazuh Cloud et relais par site |
| D044 | 11/12 | Cloud Microsoft Azure, VM unique |
| D045 | 13/12 | Compte de test T7 sur VM-CLOUD-WEB |
| D046 | 13/12 | T1 cloud couvert par T5 |
| D047 | 14/12 | Accès nomade WireGuard (bonus T11) |

Le registre complet (D001 à D047) figure dans `docs/decisions.md`.

## Annexe D — Plan d'adressage détaillé

Les adresses par équipement sont celles du tableau 4 et de `CLAUDE.md`, section 4, avec les équipements suivants :

| Équipement | Adresses |
|---|---|
| INET-RTR | ens33 203.0.113.1 (WAN1), ens34 198.51.100.1 (WAN2), ens35 192.0.2.1 (attaquant), ens36 DHCP (NAT) |
| FG-HQ | port1 203.0.113.10, port2 198.51.100.10, port3 10.1.0.1/29 |
| FW-HQ-01 / FW-HQ-02 | Transit 10.1.0.2 / 10.1.0.3 ; PFSYNC 172.16.255.1 / .2 ; ADMIN 10.99.0.11 / .12 |
| FG-A1 | port1 203.0.113.20, port2 198.51.100.20, port3 10.2.10.1 |
| OPNsense (branche 2) | WAN 203.0.113.30, LAN 10.3.10.1, SERVERS 10.3.20.1, ADMIN 10.99.0.31, TRANSIT 10.3.0.1 |
| VPN-B2 | 10.3.0.2 (gateway 10.3.0.1) |
| LXC-WEB / LXC-DNS / PC-A2 | 10.3.20.10 / 10.3.20.11 / 10.3.10.159 (DHCP) |
| SRV-AD / SRV-WEB-DMZ | 10.1.20.10 / 10.1.30.10 |
| VM-CLOUD-WEB | 10.10.1.10 (privée) |
| Kali | 192.0.2.100 |
| WireGuard | serveur 10.9.0.1, client 10.9.0.2 |

## Annexe E — Commandes de vérification (une par test)

| Test | Commande de vérification |
|---|---|
| T1 | FortiGate : `diagnose vpn ike gateway list`, `diagnose vpn tunnel list` ; VPN-B2 : `swanctl --list-sas` |
| T2 | FG-A1 : `diagnose sys sdwan health-check`, `diagnose sys sdwan service` ; PC-A1 : `./t2-measure.sh 10.1.0.1 60` |
| T3 | INET-RTR : `sudo ./t3-netem.sh 60` ; contrôle : `tc qdisc show dev vxlan10` |
| T4 | FW-HQ : `Interfaces → Virtual IPs → Status` (rôles CARP) ; ping continu depuis PC-HQ |
| T5 | VM-CLOUD-WEB : `swanctl --list-sas`, `tail /var/log/nginx/access.log` |
| T6 | Kali : `sudo nmap -sS -Pn -p 1-1000 <cible>` |
| T7 | Kali : `hydra -l testuser-t7 -P <liste> ssh://<cible> -t 4 -V` (liste locale) |
| T8 | `curl -i "http://<IP>/?ref=1' OR '1'='1"` ; sqlmap sur `?ref=1` |
| T9 | Live View OPNsense / FW-HQ filtré sur la DMZ |
| T10 | FG-HQ compte `auditor` : `show firewall policy 1` (accepté), `config firewall policy` (refusé) |
| T11 | Kali : `wg show`, `curl -v http://10.3.20.10/`, `nc -zv -w 5 10.3.20.10 22` |

## Annexe F — Tableau détaillé T1–T11

Le tableau 9 (section 7.2) résume les tests. Les colonnes « Preuve versionnée » indiquent les fichiers réellement présents dans le dépôt à la date du 14/12/2026. Les preuves « archivées » sont accessibles dans l'historique Git au commit `c4f81ff` ; elles ont été retirées de l'arbre de travail par le commit `60db32e`.

## Annexe G — Glossaire et bibliographie

**Glossaire.** Les sigles sont définis dans la liste des acronymes. Les notions suivantes sont utilisées dans le texte :

- *Hub-and-spoke* : topologie en étoile dont le centre (hub) concentre les tunnels des branches (spokes).
- *Route-based VPN* : tunnel IPsec porté par une interface virtuelle, routé comme une interface réseau.
- *Default-deny* : politique qui refuse tout flux non explicitement autorisé.
- *Failtime / recoverytime* : nombre d'échecs de sonde avant de déclarer un lien mort, et délai avant de le réintégrer.

**Bibliographie** (références de référence ; les numéros de version et les liens sont à vérifier sur les sites officiels avant soutenance) :

1. Kent S., Seo K. — *RFC 4301 : Security Architecture for the Internet Protocol*, IETF, 2005.
2. Kent S. — *RFC 4303 : IP Encapsulating Security Payload (ESP)*, IETF, 2005.
3. Kaufman C. et al. — *RFC 7296 : Internet Key Exchange Protocol Version 2 (IKEv2)*, IETF, 2014.
4. Kivinen T. et al. — *RFC 3947 : Negotiation of NAT-Traversal in the IKE*, IETF, 2005 ; Huttunen A. et al. — *RFC 3948 : UDP Encapsulation of IPsec ESP Packets*, IETF, 2005.
5. Hoffman P. — *RFC 5798 : Virtual Router Redundancy Protocol (VRRP) Version 3*, IETF, 2010 (référence de comparaison avec CARP).
6. Donenfeld J. A. — *WireGuard: Next Generation Kernel Network Tunnel*, NDSS 2017 ; Nir Y., Langley A. — *RFC 8439 : ChaCha20 and Poly1305 for IETF Protocols*, IETF, 2018.
7. Mahalingam M. et al. — *RFC 7348 : Virtual eXtensible Local Area Network (VXLAN)*, IETF, 2014.
8. Rose S. et al. — *NIST SP 800-207 : Zero Trust Architecture*, NIST, 2020.
9. NIST — *Cybersecurity Framework (CSF) 2.0*, 2024.
10. NIST — *SP 800-115 : Technical Guide to Information Security Testing and Assessment*, 2008.
11. NIST — *SP 800-61 : Computer Security Incident Handling Guide* (révision en vigueur à vérifier).
12. NIST — *SP 800-77 Rev. 1 : Guide to IPsec VPNs*, 2020.
13. NIST — *FIPS 203, 204, 205 : normes post-quantiques*, 2024.
14. OWASP — *Top 10 2021*, *ASVS* et *Web Security Testing Guide (WSTG)*, documentation officielle.
15. OWASP — *ModSecurity Core Rule Set (CRS)*, documentation du projet.
16. ANSSI — recommandations relatives à IPsec et à la sécurisation des réseaux (référence exacte à vérifier sur cyber.gouv.fr).
17. Documentation officielle Fortinet : FortiOS 7.4 (SD-WAN, IPsec, politiques).
18. Documentation officielle OPNsense 26.7 : Suricata, WireGuard, CARP et pfsync.
19. Documentation officielle Wazuh : règles, agents, réponse active, Wazuh Cloud.
20. Documentation officielle Microsoft Azure : réseaux virtuels, groupes de sécurité réseau.
21. Documentation officielle strongSwan : `swanctl`, configuration IKEv2.
22. Documentation officielle Suricata et Emerging Threats Open.
23. Gartner — *SD-WAN et SASE* (définitions du marché, à citer avec la date du rapport consulté).

## Annexe H — Informations manquantes et validations à obtenir

**Tableau 12 — Points à valider avant la remise**

| N° | Élément | Responsable | Action |
|---|---|---|---|
| 1 | Preuves T3 (pendant la dégradation), T4, T9 et T10 : captures archivées dans `c4f81ff`, retirées par `60db32e` | Équipe | Décider de la restauration dans `tests/results/` (et `docs/report/img/` pour T10) |
| 2 | Preuve T5 (`swanctl --list-sas`) | Meriem | Flouter l'adresse domestique, déposer dans `tests/results/T5/` |
| 3 | Retour WAN1 (T2) | Meriem | Restaurer `tests/results/T2/T2-05-retour-wan1.png` depuis l'historique et relire ; sinon refaire |
| 4 | Horodatages de T6-03 et T7-02 | Meriem | Expliquer l'écart d'une heure ou refaire les captures |
| 5 | Liste de mots de passe de T7 | Meriem | Versionner la liste réellement utilisée ou refaire la capture |
| 6 | Règle 100202 de Wazuh | Meriem | Exporter et versionner la règle |
| 7 | Alerte 942xxx (T8) et export CSV | Meriem | Exporter depuis Wazuh Cloud |
| 8 | Paramètre `?id=1` dans les documents | Meriem | Remplacer par `?ref=1` |
| 9 | Redirection ouverte non bloquée | Meriem | Vérifier la règle `custom-open-redirect.conf` sur la VM |
| 10 | Valeurs des sondes SLA sur FG-HQ (1 000 ms ou 2 000 ms, failtime 2 ou 3) | Niama | Confirmer |
| 11 | Relais syslog du siège (`<HQ_RELAY_IP>`) | Niama | Décider de l'hôte et le déployer, ou marquer « non déployé » |
| 12 | Preuve de rattachement de VM-CLOUD-WEB au groupe `cloud` | Meriem | Capture du tableau de bord Wazuh Cloud |
| 13 | Suppression de `testuser-t7` et des règles TEMP OPNsense | Meriem | Procédure D045 ; suppression des règles |
| 14 | Protocoles TLSv1 et TLSv1.1 dans `cloud/waf/ratelimit/nginx.conf` | Meriem | Retirer |
| 15 | Floutage : numéro de série FortiGate (`w1-01`), identifiant de cluster Wazuh (`T6-03`, `T7-02`) | Les deux | Vérifier et flouter |
| 16 | Documents d'architecture : version du PDF publié (v2.3 ou v2.4) | Meriem | Confirmer |
| 17 | `machine1/srv-wazuh/README.md` pointe vers un dossier inexistant (`machine1/hq-relay/`) | Niama | Corriger |
| 18 | Deux fichiers Word différents (`Claude outputs/rapport-projet.docx`, `machine1/rapport-projet.docx`) | Les deux | Choisir une version finale |
| 19 | Date de rendu du rapport (brouillon 16/12, soutenance 18/12) | Encadrant | Confirmer |
| 20 | Validation de l'encadrant : OPNsense HA au lieu de FGCP (D030), VPN-B2 hors OPNsense (D040), Wazuh Cloud (D043), WireGuard hors SSL VPN (D047) | Les deux | Obtenir l'accord écrit |
| 21 | Licence académique FortiGate | Les deux | Statut à confirmer (non obtenue à la date du rapport) |
| 22 | Remerciements, nom de l'encadrant, établissement | Les deux | À compléter |
| 23 | Référence exacte des recommandations ANSSI et des documents Gartner | Les deux | Vérifier et compléter la bibliographie |
| 24 | Schémas : figures 3.2 et 4.1 et schéma de chaîne de preuves (8.1) | Meriem | À produire à partir du schéma PDF |
| 25 | Version Word (DOCX) du rapport | Les deux | À générer après validation du contenu |
