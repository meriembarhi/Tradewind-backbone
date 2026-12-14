# Tradewind-backbone — Réseau hybride sécurisé SD-WAN

**Projet de fin d'études**
Auteurs : Niama (Membre 1, siège) et Meriem Barhi (Membre 2, succursales, cloud, attaquant)
Encadrement : à compléter
Date de rendu : à confirmer

---

## Résumé

Tradewind est une entreprise fictive de logistique avec un siège, deux succursales et une application web de suivi de colis hébergée dans le cloud public. Ce projet construit un réseau hybride qui relie ces sites par des tunnels IPsec en étoile, dont le siège est le centre. Un routage SD-WAN bascule automatiquement sur un second lien en cas de panne ou de dégradation. Le siège est protégé par deux étages de pare-feu, dont une paire OPNsense en haute disponibilité. L'application cloud est protégée par un WAF ModSecurity avec les règles OWASP CRS, et les équipements envoient leurs journaux à un SOC managé, Wazuh Cloud.

Le budget est nul et les licences sont celles d'évaluation. Le projet vise donc la démonstration plutôt que l'échelle : chaque exigence est vérifiée par un test numéroté (T1 à T11) dont le résultat est mesuré et prouvé par une capture. Les tests démontrent la résilience (basculement en 4 s côté FortiGate et 0,4 s côté Internet), la détection (Suricata et Wazuh) et le blocage (WAF, réponse active). Les limites (licence, lien simulé par ZeroTier, application volontairement vulnérable) sont décrites explicitement.

**Mots-clés :** SD-WAN, IPsec, haute disponibilité, WAF, SOC, Zero Trust, défense en profondeur, NIST CSF 2.0.

## Abstract

Tradewind is a fictional logistics company with one headquarters, two branch offices and a web application for parcel tracking hosted in the public cloud. This project builds a hybrid network that connects these sites with IPsec tunnels in a hub-and-spoke topology, with the headquarters as the hub. An SD-WAN routing layer switches automatically to a second link when one link fails or degrades. The headquarters is protected by two firewall layers, including an OPNsense pair in high availability. The cloud application is protected by a ModSecurity WAF with the OWASP CRS rules, and all devices send their logs to a managed SOC, Wazuh Cloud.

The budget is zero and the licences are evaluation licences. The project therefore aims at demonstration rather than scale: each requirement is checked by a numbered test (T1 to T11) whose result is measured and backed by a capture. The tests show resilience (failover in 4 s on the FortiGate side and 0.4 s on the Internet side), detection (Suricata and Wazuh) and blocking (WAF, active response). Limits (licence, simulated link over ZeroTier, deliberately vulnerable application) are stated explicitly.

**Keywords:** SD-WAN, IPsec, high availability, WAF, SOC, Zero Trust, defence in depth, NIST CSF 2.0.

---

## 1. Introduction

### 1.1 Contexte

Tradewind exploite un siège, deux succursales et une plateforme de suivi de colis accessible depuis Internet. Chaque site dépend du réseau pour accéder aux applications, et la plateforme est une cible directe. Une panne du réseau bloque les opérations logistiques ; une compromission de la plateforme expose les données des clients.

### 1.2 Problématique

La sécurité de l'information repose sur trois propriétés, appelées triade CIA :

- **Confidentialité** : seules les personnes autorisées accèdent aux données, notamment par le chiffrement des liaisons et le cloisonnement des zones.
- **Intégrité** : les données et les configurations ne sont pas modifiées sans contrôle, notamment par le WAF et la journalisation.
- **Disponibilité** : les services restent accessibles en cas de panne d'un lien ou d'un équipement, notamment par le SD-WAN et la haute disponibilité.

La problématique du projet est la suivante : comment relier des sites distants par un réseau qui préserve ces trois propriétés, avec un budget nul et des licences d'évaluation ?

### 1.3 Objectifs mesurables

Les objectifs sont vérifiés par des tests dont les critères de réussite sont fixés à l'avance :

| Objectif | Test | Critère de réussite |
|---|---|---|
| Tunnels IPsec en étoile vers le siège | T1 | Tous les tunnels établis |
| Continuité de service sur panne de lien | T2 | Basculement < 5 s |
| Sélection du lien selon la qualité | T3 | Le SD-WAN quitte le lien hors SLA |
| Haute disponibilité du pare-feu du siège | T4 | ≤ 5 paquets perdus |
| Application cloud joignable par le tunnel | T5 | Requête réussie par le tunnel |
| Détection d'un scan | T6 | Alerte IPS et alerte SOC |
| Détection et blocage d'une force brute | T7 | Alerte SOC et adresse bloquée |
| Blocage des injections par le WAF | T8 | Requête refusée et journalisée |
| Cloisonnement DMZ vers LAN | T9 | Flux refusé et journalisé |
| Administration en lecture seule | T10 | Aucune modification possible |
| Accès nomade chiffré | T11 (bonus) | Accès au seul service autorisé |

### 1.4 Périmètre

Le périmètre comprend les tunnels entre le siège, les succursales et le cloud ; le SD-WAN ; la haute disponibilité du siège ; le WAF et l'application cloud ; la supervision par Wazuh Cloud ; et les tests d'attaque depuis Kali. Il exclut la configuration de production, les équipements physiques, la haute disponibilité des FortiGate (non disponible avec la licence d'évaluation) et toute mise en charge réelle.

### 1.5 Contraintes

- **Budget zéro** : licences d'évaluation (FortiGate), essai gratuit d'un SOC managé de 14 jours, niveau gratuit du cloud.
- **Deux machines physiques** et deux membres, sur quatre semaines.
- **Liens simulés** : les deux liens WAN traversent Internet via ZeroTier, ce qui rend la latence instable et impose un critère de perte de paquets.

### 1.6 Organisation du rapport

Le chapitre 2 pose le cadre de référence qui sert de grille de lecture. Le chapitre 3 analyse les risques et les exigences. Le chapitre 4 présente l'architecture. Les chapitres 5 et 6 décrivent la réalisation, côté siège (Niama) et côté succursales, cloud et SOC (Meriem). Le chapitre 7 présente les tests et leurs preuves. Les chapitres 8, 9 et 10 analysent la sécurité, discutent les résultats et décrivent la gestion du projet.

---

## 2. Cadre de référence

Ce chapitre pose les notions utilisées dans le reste du rapport. Il ne sert pas de revue exhaustive de la littérature.

### 2.1 NIST CSF 2.0

Le NIST Cybersecurity Framework 2.0 organise la sécurité en six fonctions :

| Fonction | Sens | Où elle apparaît dans le projet |
|---|---|---|
| GOVERN | Gouvernance, décisions, rôles | Registre des décisions (`docs/decisions.md`), répartition des rôles |
| IDENTIFY | Connaître les biens et les risques | Analyse des risques (chapitre 3), plan d'adressage |
| PROTECT | Réduire la probabilité d'un incident | Zones, règles de flux, WAF, durcissement SSH |
| DETECT | Découvrir un incident | Suricata, Wazuh Cloud, journaux nginx et auth |
| RESPOND | Agir pendant un incident | Réponse active Wazuh (blocage d'adresse) |
| RECOVER | Revenir à la normale | Basculement SD-WAN, haute disponibilité CARP, sauvegardes avant changement |

### 2.2 Zero Trust

Le modèle Zero Trust (NIST SP 800-207) part du principe qu'aucun flux n'est fiable par défaut, même à l'intérieur du réseau. Le projet l'applique partiellement : chaque zone est cloisonnée, les règles sont refusées par défaut, et chaque flux autorisé est journalisé. Le projet n'implémente pas d'authentification continue ni de ZTNA ; cette limite est discutée au chapitre 9.

### 2.3 Principes

- **Défense en profondeur** : plusieurs couches indépendantes, de sorte qu'une défaillance d'une couche ne suffise pas à compromettre le service.
- **Moindre privilège** : chaque compte et chaque service n'a que les droits nécessaires. Le compte d'audit est en lecture seule (T10).
- **Refus par défaut** : tout flux non prévu par la matrice est refusé.

### 2.4 Référentiels utilisés

- **OWASP Top 10** pour les vulnérabilités de l'application web (injection, XSS, redirection ouverte).
- **CIS Controls v8** pour les mesures d'hygiène (inventaire, durcissement, journalisation, gestion des accès).
- **MITRE ATT&CK** pour classer les techniques d'attaque utilisées (balayage réseau, force brute, injection).
- **PTES** (Penetration Testing Execution Standard) pour la méthode des tests d'attaque : reconnaissance, exploitation, rapport.

---

## 3. Analyse des risques et spécification

### 3.1 Méthode

L'analyse suit la logique d'EBIOS Risk Manager (ANSSI) dans une version allégée : identification des biens essentiels, des sources de menace et des scénarios, puis traitement par les tests. **[À CONFIRMER : méthode retenue avec l'enseignant, EBIOS RM ou ISO/IEC 27005.]**

### 3.2 Biens essentiels

| Bien | Enjeu principal |
|---|---|
| Liaison siège ↔ succursales | Disponibilité |
| Application de suivi de colis | Disponibilité et intégrité |
| Données de démonstration (colis, comptes fictifs) | Confidentialité |
| Pare-feu du siège | Disponibilité et cloisonnement |
| Journaux et alertes | Intégrité et traçabilité |

### 3.3 Sources de menace

- **Attaquant externe** (Internet) : balayage, force brute SSH, injection SQL, XSS, redirection ouverte.
- **Attaquant ayant pris pied dans la DMZ** : rebond vers le LAN du siège.
- **Panne technique** : lien WAN coupé ou dégradé, pare-feu arrêté.
- **Erreur d'administration** : modification involontaire d'une règle.

### 3.4 Scénarios de risque

| Scénario | Source | Bien | Traitement | Test |
|---|---|---|---|---|
| S1 : un lien WAN tombe pendant l'activité | Panne | Liaison | SD-WAN, deux liens | T2 |
| S2 : un lien se dégrade sans tomber | Panne | Liaison | SLA sur la perte | T3 |
| S3 : le pare-feu du siège tombe | Panne | Pare-feu | Paire CARP | T4 |
| S4 : balayage du réseau | Externe | Pare-feu, services | Suricata en IPS | T6 |
| S5 : force brute sur SSH | Externe | VM cloud | fail2ban, réponse active Wazuh | T7 |
| S6 : injection SQL sur le suivi de colis | Externe | Application, données | WAF ModSecurity | T8 |
| S7 : rebond de la DMZ vers le LAN | Interne | LAN | Règle de flux refusée | T9 |
| S8 : modification de configuration par un auditeur | Erreur | Configuration | Compte en lecture seule | T10 |

### 3.5 Analyse STRIDE de l'application web

| Catégorie | Menace sur l'application | Contrôle |
|---|---|---|
| Spoofing | Redirection vers une page trompeuse (`?next=`) | Démonstration volontaire, à retirer après la soutenance |
| Tampering | Injection SQL sur `?ref=` | WAF (T8) |
| Repudiation | Actions non tracées | Journaux nginx, alertes Wazuh |
| Information disclosure | Lecture de la base par injection | WAF ; données de démonstration fictives uniquement |
| Denial of service | Force brute ou flot de requêtes | fail2ban, limitation de débit nginx |
| Elevation of privilege | Non applicable : pas de comptes applicatifs | — |

### 3.5.1 Vulnérabilités volontaires

L'application contient trois défauts documentés : injection SQL sur `?ref=`, XSS réfléchi sur `?msg=` et redirection ouverte sur `?next=`. Ils existent pour démontrer la détection et le blocage. Ils ne sont pas des erreurs de conception non maîtrisées.

### 3.6 Profil NIST CSF 2.0

| Fonction | État actuel | Cible du projet |
|---|---|---|
| GOVERN | Registre des décisions tenu | Maintenu |
| IDENTIFY | Biens et plan d'adressage documentés | Maintenu |
| PROTECT | Zones, WAF, durcissement SSH | Renforcé par la limitation de débit |
| DETECT | Suricata, Wazuh Cloud, journaux | Renforcé par les règles personnalisées |
| RESPOND | Réponse active Wazuh | Démontrée sur T7 |
| RECOVER | Basculement SD-WAN, CARP | Démontré sur T2 et T4 (preuve à confirmer, voir chapitre 7) |

### 3.7 Exigences retenues

- Tunnels IPsec en étoile, avec route vers le siège et sans succursale à succursale.
- SD-WAN avec sondes SLA, basculement en moins de 5 s.
- Haute disponibilité du siège sans perte au-delà de 5 paquets.
- Application cloud protégée par WAF, joignable par tunnel.
- Politique « tout est interdit sauf ce qui est prévu », journalisée.
- Administration par rôles, avec un compte en lecture seule.
- Détection par Suricata et Wazuh, avec réponse active sur la force brute.

---

## 4. Conception et architecture

### 4.1 Défense en profondeur et cloisonnement

Le trafic traverse plusieurs couches : pare-feu de bord, pare-feu interne, zones cloisonnées, WAF devant l'application, fail2ban et limitation de débit sur la VM, et détection au niveau du SOC.

Le siège est cloisonné en zones : USERS (postes), SERVERS (serveurs), DMZ (services exposés), TRANSIT (liaison entre les deux étages de pare-feu), PFSYNC (synchronisation de haute disponibilité, réseau isolé) et ADMIN (administration).

### 4.2 Schéma d'architecture

```mermaid
flowchart LR
    subgraph SIEGE[Siège]
      FGHQ[FG-HQ<br/>concentrateur IPsec, SD-WAN]
      FWHQ[FW-HQ-01 / 02<br/>OPNsense CARP]
      SRV[Serveurs, DMZ, USERS]
      FGHQ --- FWHQ --- SRV
    end
    subgraph SUCC1[Succursale 1]
      FGA1[FG-A1<br/>SD-WAN]
    end
    subgraph SUCC2[Succursale 2]
      OPN[OPNsense + Suricata IPS]
      VPNB2[VPN-B2<br/>strongSwan]
      OPN --- VPNB2
    end
    subgraph CLOUD[Cloud Azure]
      WEB[VM-CLOUD-WEB<br/>Nginx, ModSecurity, strongSwan]
    end
    INET[INET-RTR<br/>liens WAN simulés]
    WAZUH[(Wazuh Cloud)]
    FGA1 -- IPsec WAN1/WAN2 --> FGHQ
    VPNB2 -- IPsec NAT-T --> FGHQ
    WEB -- IPsec --> FGHQ
    INET -. WAN1 / WAN2 .- FGA1
    SIEGE -. syslog, agents .-> WAZUH
    SUCC2 -. syslog, agents .-> WAZUH
    CLOUD -. agents .-> WAZUH
```

### 4.3 Plan d'adressage

Le plan suit la règle `10.<site>.<segment>.0/24` : 1 pour le siège, 2 pour la succursale 1, 3 pour la succursale 2, 10 pour le cloud et 99 pour l'administration. Il est détaillé dans `CLAUDE.md` (section 4) et dans les fiches de tunnels (`shared/tunnel-sheets/`).

| Réseau | Plage | Rôle |
|---|---|---|
| WAN1 / WAN2 | 203.0.113.0/24 / 198.51.100.0/24 | Liens simulés |
| LAN siège | 10.1.10.0/24 | Postes |
| Serveurs siège | 10.1.20.0/24 | Serveurs |
| DMZ siège | 10.1.30.0/24 | Services exposés |
| Transit siège | 10.1.0.0/29 | FG-HQ ↔ FW-HQ |
| Synchronisation HA | 172.16.255.0/29 | pfsync, isolé |
| LAN succursale 1 | 10.2.10.0/24 | Postes |
| LAN succursale 2 | 10.3.10.0/24, 10.3.20.0/24 | Postes, serveurs |
| Cloud | 10.10.1.0/24 | VM-CLOUD-WEB |
| Attaquant | 192.0.2.0/24 | Kali |

### 4.4 Choix de conception

Chaque choix est un registre de décision au format ADR, numéroté dans `docs/decisions.md`.

| Décision | Choix | Référence |
|---|---|---|
| Pare-feu du siège | Deux étages : FortiGate de bord, paire OPNsense CARP | D030 |
| Succursale 2 | VPN-B2 derrière OPNsense (IPsec sur NAT-T) | D039, D040 |
| Transport entre machines | ZeroTier en pont de niveau 2, WAN en VXLAN | D002, D037 |
| Critère SD-WAN | Perte de paquets ≤ 5 % (la latence est peu représentative) | D042 |
| IPS de la succursale 2 | Suricata sur OPNsense, en mode IPS | D041 |
| SOC | Wazuh Cloud (essai managé de 14 jours) | D043 |
| Cloud | Microsoft Azure, une seule VM | D044 |
| Cible du test T7 | Compte de test dédié sur la VM cloud | D045 |
| Périmètre T1 | Le tunnel cloud est prouvé par T5 | D046 |
| Accès nomade | WireGuard sur OPNsense succursale 2 | D047 |

### 4.5 Évolution de la conception

La conception a changé plusieurs fois, surtout à cause de la licence d'évaluation et du calendrier. Le premier plan (grappe FortiGate, SOC sur une machine locale, cloud Google) n'était pas réalisable. Chaque remplacement a été testé avant d'être retenu, et chaque changement est justifié dans le registre des décisions (D030 à D047).

---

## 5. Réalisation — siège (Niama)

Cette partie reprend le travail de Niama, réalisé sur la machine 1 (siège).

### 5.1 Liaison WAN : ZeroTier et VXLAN

Les liens WAN1 et WAN2 sont transportés entre les deux machines par ZeroTier en pont de niveau 2, puis en VXLAN (vxlan10 pour WAN1, vxlan20 pour WAN2, D037). La latence de ZeroTier varie fortement, ce qui explique le choix d'un SLA sur la perte de paquets (D042).

![Liaison des deux WAN depuis FG-A1](img/w3-36-fga1-ping-gateways-wan1-wan2-ok.png)
*Ce qu'il faut voir : les passerelles des deux WAN répondent au ping depuis FG-A1.*

### 5.2 Tunnels IPsec siège ↔ succursale 1

Tunnels basés sur la route (une interface par tunnel), IKEv2, sur les deux liens WAN. L'authentification utilise une clé pré-partagée (PSK) stockée hors du dépôt. Le test de bout en bout est validé (T1).

![Tunnels HQ-WAN1 et HQ-WAN2 établis sur FG-A1](../../tests/results/T1/T1-02-fga1-tunnels.png)
*Ce qu'il faut voir : les deux tunnels en `status=up`, DPD en `ok`, une SA par tunnel.*

### 5.3 Routage FG-HQ ↔ FW-HQ

Transit 10.1.0.0/29, sans NAT entre le siège et les succursales (D030). Une route mène à l'adresse virtuelle CARP 10.1.0.4.

### 5.4 Tunnels siège ↔ succursale 2

Tunnel NAT-T vers VPN-B2 derrière OPNsense. Le tunnel B2-WAN1 est opérationnel ; B2-WAN2 reste volontairement désactivé (D040).

### 5.5 SD-WAN sur FG-HQ

Zones, sondes SLA (perte ≤ 5 %, intervalle 2 s), règles de sélection. Une sonde `SLA_HQ` doit utiliser l'adresse LAN de FG-A1 comme source ; ce correctif est documenté dans D042.

![SLA_HQ : WAN1 mort, WAN2 vivant](img/annotated/w3-45-fga1-tunnel-wan1-down-wan2-up-hl.png)
*Ce qu'il faut voir : HQ-WAN1 en `state(dead)` avec 21 % de perte, HQ-WAN2 en `state(alive)` avec 0 %.*

### 5.6 Haute disponibilité FW-HQ-01 / FW-HQ-02 (CARP et pfsync) — T4

Quatre adresses virtuelles CARP (passerelles 10.1.10.1, 10.1.20.1, 10.1.30.1 et transit 10.1.0.4). Les états sont synchronisés par pfsync sur un réseau isolé. Le relais DHCP fonctionne derrière la VIP.

Le test T4 consiste à arrêter FW-HQ-01 pendant un ping et à compter les paquets perdus. Le rapport de Niama indique un résultat validé, mais **la preuve n'est pas dans le dépôt** et le journal de progression le marque encore « ☐ ». **[À CONFIRMER : nombre exact de paquets perdus et captures à restaurer.]**

### 5.7 Sécurité du siège : matrice de flux et administration

Alias par zone, règles par interface (USERS, SERVERS, DMZ, TRANSIT, PFSYNC) et règle « tout est interdit sauf ce qui est prévu ». Le test T9 vérifie qu'un flux de la DMZ vers le LAN est refusé et journalisé. Le test T10 vérifie qu'un compte d'audit en lecture seule ne peut pas modifier la configuration. Le rapport de Niama indique ces deux tests comme validés, mais **les captures ne sont pas dans le dépôt** (T9 et T10). **[À CONFIRMER.]**

### 5.8 Antivirus et filtrage web sur FG-HQ

Configuration et tests du profil antivirus et du filtrage web. **[À COMPLÉTER : la licence d'évaluation limite-t-elle ces fonctions ? Vérifier avec `get system status`.]**

### 5.9 Journalisation du siège

Relais syslog et règles de flux vers Wazuh Cloud préparés. Les agents du siège sont à enrôler ; aucune preuve d'agent du siège n'est encore dans le dépôt. **[À CONFIRMER avec Niama.]**

### 5.10 Supervision et détection

La supervision repose sur Wazuh Cloud (D043), un SIEM géré. Les agents et les relais syslog envoient les journaux des sites à la plateforme, qui applique ses règles de détection et déclenche les réponses actives.

- **Sources :** les journaux de la succursale 2 (Suricata, relayés par syslog vers LXC-DNS) et de VM-CLOUD-WEB (nginx et auth.log). Les agents sont regroupés par site (groupes `branch2` et `cloud`).
- **Détection d'un scan (T6) :** un scan Nmap lancé depuis Kali est bloqué par Suricata sur OPNsense (D041). L'alerte arrive dans Wazuh Cloud sous la règle 100202.
- **Détection et blocage d'une force brute (T7) :** Hydra lancé depuis Kali contre un compte de test sur VM-CLOUD-WEB (D045). Wazuh déclenche la règle 5763, puis la règle 651 (réponse active `firewall-drop`) bloque l'adresse source. Aucun mot de passe n'est trouvé, comme attendu.
- **Protection locale :** fail2ban (jail `sshd`, 5 échecs, bannissement de 600 s) et limitation de débit nginx (10 requêtes/s, rafale de 20). Configuration versionnée dans `cloud/waf/ratelimit/`.

![Alerte Suricata dans Wazuh Cloud](img/annotated/T6-03-wazuh-suricata-alert-b2-hl.png)
*Ce qu'il faut voir : agent LXC-DNS, alerte Suricata IPS (OPNsense), règle 100202.*

**Limites :** les agents du siège ne figurent pas encore dans les preuves ; le compte de test T7 doit être supprimé après les tests ; l'essai Wazuh Cloud est limité dans le temps.

---

## 6. Réalisation — succursales, cloud et SOC (Meriem)

### 6.1 INET-RTR et liaison des deux WAN

Routeur Debian qui porte WAN1 et WAN2 en VXLAN sur ZeroTier (D037). Le script `machine2/inet-router/zt-bridge.sh` monte les interfaces au démarrage. Un serveur chrony y fournit l'heure aux sites (D013).

Les dégradations de lien sont appliquées avec `tc netem` sur vxlan10 (script `tests/t3-netem.sh`).

![Perte de 25 % appliquée sur vxlan10](img/annotated/w3-46-inet-rtr-netem-loss-hl.png)
*Ce qu'il faut voir : `qdisc netem ... loss 25%` sur vxlan10.*

### 6.2 Succursale 1 : FG-A1

Configuration SD-WAN : zones ZN-INET et ZN-VPN, sondes SLA_INET et SLA_HQ, règle A1-to-HQ, route 10.1.0.0/16 vers la zone VPN (D042). La licence d'évaluation impose trois ports, trois politiques et trois routes.

Le test T2 mesure le basculement. Le FortiGate bascule en 4 s, et le ping vu depuis Internet ne subit qu'une interruption de 0,4 s.

![Lien WAN1 coupé, WAN2 actif, sur FG-A1](img/annotated/w3-45-fga1-tunnel-wan1-down-wan2-up-hl.png)
*Ce qu'il faut voir : la sonde de HQ-WAN1 est morte et HQ-WAN2 prend le relais.*

### 6.3 Succursale 2 : OPNsense et VPN-B2

- **OPNsense** : interfaces LAN, SERVERS, ADMIN, TRANSIT ; Suricata en IPS sur quatre interfaces (D041). Les règles de flux bloquent le scan Nmap (T6).
- **VPN-B2** (Debian + strongSwan) : connexion `hq` en IKEv2, DPD, démarrage automatique. Les PSK sont stockés hors du dépôt.
- **Relais syslog** de la succursale vers LXC-DNS, avec un agent Wazuh.

### 6.4 Cloud : VM-CLOUD-WEB

- **Application** : suivi de colis (PHP, SQLite) avec trois défauts volontaires documentés (voir 3.5.1).
- **Page de démonstration** : boutique fictive MARKET, présentée comme une simulation de phishing à but pédagogique. Aucun formulaire, aucune donnée collectée (`cloud/webapp/phishing-demo.php`, commit `9c9ef50`).
- **WAF** : Nginx avec ModSecurity et OWASP CRS, en mode blocage (commit `f33f150`).
- **Tunnel HQ ↔ Cloud (T5)** : strongSwan sur la VM et sur FG-HQ. La SA est établie, et le trafic est vérifié par curl, traceroute et les journaux nginx. **[À FAIRE : flouter la capture contenant l'IP personnelle avant de la publier.]**
- **Protection contre les attaques répétées** : fail2ban et limitation de débit (chapitre 5.10). La configuration est versionnée dans `cloud/waf/ratelimit/`.

![Blocage du WAF](img/annotated/w3-26-vm-waf-blocking-confirmed-hl.png)
*Ce qu'il faut voir : XSS et redirection externe en 403, redirection interne en 302.*

![Blocage d'une injection SQL dans le navigateur](img/annotated/w3-28-browser-sqli-403-blocked-hl.png)
*Ce qu'il faut voir : le payload SQLi dans l'URL et la page 403 du WAF.*

![Groupes d'agents Wazuh Cloud](img/w4-05-wazuh-groups-branch2-active.png)
*Ce qu'il faut voir : le groupe `branch2` avec un agent.* **Attention :** cette capture montre le groupe `cloud` avec 0 agent, alors que VM-CLOUD-WEB est censée y être. **[À VÉRIFIER avant de citer la capture.]**

### 6.5 Attaquant : Kali

Kali se trouve sur le réseau attaquant (192.0.2.0/24) avec Nmap, Hydra et sqlmap. Il n'accède qu'aux services prévus par la matrice de flux, et le test T11 montre qu'un accès bloqué sort en délai dépassé.

![Accès bloqué depuis Kali](img/annotated/T11-06-kali-ssh-denied-hl.png)
*Ce qu'il faut voir : la tentative SSH vers le serveur ne reçoit pas de réponse (délai dépassé).*

### 6.6 Réponse active de Wazuh

Une règle de réponse active bloque l'adresse source d'une force brute (`firewall-drop`, règle 651). C'est la forme minimale d'un playbook SOAR : détection, décision, action, trace.

![Alerte force brute et blocage dans Wazuh](img/annotated/T7-02-wazuh-alert-5763-hl.png)
*Ce qu'il faut voir : règle 5763 (force brute) suivie de la règle 651 (blocage).*

---

## 7. Tests et résultats

Chaque test suit le même modèle : objectif, procédure, résultat attendu, résultat obtenu, preuve, verdict. Le statut reflète ce qui est **prouvé dans le dépôt**. Un test validé seulement par un rapport, sans capture, reste marqué « à confirmer ».

| Test | Objectif | Résultat obtenu | Preuve dans le dépôt | Verdict |
|---|---|---|---|---|
| T1 | Tous les tunnels établis | Succursale 1 et succursale 2 établies (07/12) ; cloud couvert par T5 | `tests/results/T1/` | ✅ |
| T2 | Coupure de WAN1 pendant un ping, basculement < 5 s | 4 s côté FG-A1, 0,4 s côté Internet | `docs/report/img/w3-44` à `w3-48`, captures de Niama | ✅ |
| T3 | Dégradation de WAN1, le SD-WAN choisit le lien conforme | Perte de 25 % (D042 prévoyait 20 %) ; validé par Niama | `w3-t3-00`, `T3-01`, `w3-46-inet-rtr-netem-loss` | ✅ |
| T4 | Arrêt de FW-HQ-01, ≤ 5 paquets perdus | Validé dans le rapport de Niama | Aucune capture dans le dépôt | ⚠️ à confirmer |
| T5 | Application cloud joignable par le tunnel | Tunnel établi, trafic vérifié | Capture à flouter avant publication | ✅ |
| T6 | Scan Nmap détecté (IPS et alerte SOC) | Suricata et règle Wazuh 100202 | `tests/results/T6/` | ✅ |
| T7 | Force brute SSH : alerte et blocage | Règles 5763 et 651 ; aucun mot de passe trouvé | `tests/results/T7/` | ✅ |
| T8 | Injection SQL bloquée par le WAF | Bloquée en 403 (sqlmap et navigateur) | `w3-26` à `w3-28` | ⚠️ partiel (alerte SOC à ajouter) |
| T9 | DMZ vers LAN refusé et journalisé | Validé dans le rapport de Niama | Aucune capture dans le dépôt | ⚠️ à confirmer |
| T10 | Administrateur en lecture seule | Validé dans le rapport de Niama | Captures `w2-62` à `w2-64` absentes du dépôt | ⚠️ à confirmer |
| T11 (bonus) | Accès nomade par WireGuard, seul le service autorisé | Handshake des deux côtés, accès au serveur autorisé, SSH refusé | `tests/results/T11/` | ✅ |

### 7.1 Détails des tests de réussite

**T2 — basculement.** Le ping vers 10.1.0.1 est lancé toutes les 0,2 s pendant la coupure de WAN1 (`tests/t2-wan1-cut.sh`). Le FortiGate bascule en 4 s, et la mesure côté Internet donne 0,4 s.

![Mesure du trou de ping pendant la coupure](img/w3-44-t2-pings-coupure-calcul.png)
*Ce qu'il faut voir : le calcul du plus long trou de ping pendant la coupure.*

**T3 — dégradation.** La perte de 25 % est appliquée sur vxlan10 (voir 6.1). Le SD-WAN quitte HQ-WAN1 (figure 5.5) pour HQ-WAN2.

**T6 — détection.** Le scan Nmap est bloqué par Suricata sur OPNsense, puis remonté à Wazuh Cloud.

![Scan Nmap depuis Kali](../../tests/results/T6/T6-01-kali-nmap.png)
*Ce qu'il faut voir : la commande Nmap lancée depuis Kali.*

**T7 — force brute.** Hydra est lancé contre le compte de test. Wazuh enregistre les échecs (5760), la force brute (5763), puis bloque l'adresse (651).

![Hydra depuis Kali](../../tests/results/T7/T7-01-kali-hydra.png)
*Ce qu'il faut voir : la tentative Hydra et son résultat, sans mot de passe trouvé.*

**T8 — WAF.** Les requêtes d'injection et de XSS sont refusées en 403 (voir 6.4). La partie SOC de T8 (alerte Wazuh) n'est pas encore prouvée.

**T11 — accès nomade (bonus).** Un utilisateur nomade se connecte par WireGuard sur OPNsense de la succursale 2. Il accède à LXC-WEB (HTTP 200) et ne peut pas joindre le SSH (voir 6.5).

![Réussite depuis Kali](../../tests/results/T11/T11-04-kali-curl-success.png)
*Ce qu'il faut voir : le code HTTP 200 du serveur autorisé.*

**T1 — tunnels.** Voir 5.2.

### 7.2 Preuves à compléter avant le rendu

- **T4, T9, T10** : les captures ont été retirées du dépôt. Les restaurer ou les refaire.
- **T5** : flouter l'IP personnelle avant de publier la capture.
- **T8** : ajouter l'alerte Wazuh correspondant à l'injection bloquée.

---

## 8. Analyse de sécurité

### 8.1 Défenses en place

- **Réseau** : pare-feu à deux étages, règle « tout est interdit sauf ce qui est prévu », NSG Azure qui limite SSH à une seule adresse.
- **Application** : WAF ModSecurity avec OWASP CRS, limitation de débit nginx.
- **Hôte** : fail2ban sur SSH, authentification par clé pour l'administration.
- **Détection** : Suricata (succursale 2), Wazuh Cloud (tous les sites), réponse active.
- **Accès** : compte d'audit en lecture seule (T10), accès nomade limité à un seul service (T11).

### 8.2 Risques résiduels

- **Vulnérabilités volontaires** de l'application : présentes pour la démonstration, à retirer ou isoler après la soutenance.
- **HTTP seulement** sur l'application cloud : un déploiement réel exigerait HTTPS.
- **Authentification par mot de passe** activée pour le seul compte de test (D045), jusqu'à son nettoyage.
- **Licence d'évaluation** du FortiGate : limites de politiques, de routes et de chiffrement.
- **Un seul serveur cloud** porte l'application et la passerelle IPsec : pas de séparation des rôles.
- **Page de démonstration phishing** : publiée sur une adresse publique, elle est fictive mais doit être retirée après la soutenance.

### 8.3 Lien avec la matrice de flux

Chaque risque correspond à une règle de la matrice ou à un test. La matrice est la référence ; les tests vérifient qu'elle est appliquée.

---

## 9. Discussion

### 9.1 Ce qui a fonctionné

- Le basculement SD-WAN est mesuré, avec des preuves des deux côtés (T2).
- La détection et la réponse active fonctionnent sur des attaques réelles lancées depuis Kali (T6, T7).
- Le WAF bloque les injections et les XSS sans toucher à l'application (T8, partiel).
- La démarche documentaire (journal, registre des décisions, matrice de tests) permet de retracer chaque choix.

### 9.2 Ce qui a été difficile

- La licence d'évaluation FortiGate a imposé des contournements : un seul pare-feu SD-WAN, pas de grappe, politiques limitées.
- Le lien WAN sur ZeroTier est instable : la latence ne peut pas servir de critère, d'où la perte de paquets.
- L'ordre des opérations FortiOS (sondes SLA avant les routes) et les noms de sondes sans tiret ont causé des pannes à corriger.
- Le plan a été révisé à plusieurs reprises (voir `docs/decisions.md`). Le test T7 a dû être réécrit parce que la cible initiale n'était pas réalisable avec la licence.

### 9.3 Comparaison avec l'industrie

Le laboratoire utilise les mêmes produits que la production (FortiGate, OPNsense, Suricata, ModSecurity, Wazuh, Kali), mais à petite échelle et en configuration manuelle. Une équipe réelle utiliserait un gestionnaire centralisé, de l'infrastructure en code (Ansible, Terraform), une chaîne d'intégration continue, un SIEM avec corrélation et un SOAR, ainsi que des solutions SASE ou ZTNA.

### 9.4 Limites

- Pas de charge réelle : les mesures portent sur un flux de test à la fois.
- Une seule VM cloud, sans HTTPS.
- Un lien WAN simulé, qui ne représente pas un lien opérateur.
- Des captures à restaurer pour T4, T9 et T10.

---

## 10. Gestion du projet et travail d'équipe

### 10.1 Répartition

- **Niama (Membre 1)** : siège (FG-HQ, FW-HQ-01/02, SRV-AD, SRV-WEB-DMZ, PC-HQ), règles de flux, haute disponibilité, relais syslog du siège.
- **Meriem (Membre 2)** : INET-RTR, FG-A1, succursale 2 (OPNsense, VPN-B2, LXC), cloud (VM, WAF, tunnel), Kali, tests T6, T7, T8, T11.
- **Tests communs** : chaque test a un responsable pour l'exécution et un responsable pour la vérification (`docs/plan/plan-4-weeks.md`).

### 10.2 Méthode

Plan en quatre semaines avec sessions communes, journal quotidien (`docs/progress.md`), décisions numérotées (`docs/decisions.md`), dépôt Git partagé et captures nommées selon une convention (`wN-NN-équipement-sujet.png`).

### 10.3 Calendrier

- **Semaine 1** : fondations (VM, réseau, licences).
- **Semaine 2** : WAN, tunnels, SD-WAN, haute disponibilité.
- **Semaine 3** : cloud, WAF, sécurité.
- **Semaine 4** : SOC, attaques et livrables.
