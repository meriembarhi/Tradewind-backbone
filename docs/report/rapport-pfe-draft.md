# Tradewind-backbone — Réseau hybride sécurisé SD-WAN

**Projet de fin d'études — brouillon**
Auteurs : Niama (Membre 1, siège) et Meriem Barhi (Membre 2, sites distants, cloud, attaquant)
Encadrement : à compléter
Date de rendu : à confirmer (le plan indique 16/12, la soutenance 18/12/2026)

> Ce document est un brouillon. Il regroupe la partie de Niama (siège) et la partie de Meriem (succursales, cloud, tests d'attaque). Les chiffres proviennent des captures et du journal du dépôt. Les points marqués **[À COMPLÉTER]** doivent être traités avant le rendu.

---

## Sommaire

0. Remerciements et résumé
1. Introduction
2. État de l'art
3. Analyse et spécification
4. Conception et architecture
5. Réalisation — partie siège (Niama)
6. Réalisation — partie succursales, cloud et SOC (Meriem)
7. Tests et résultats (T1 à T10)
8. Analyse de sécurité
9. Discussion
10. Gestion du projet et travail d'équipe
11. Conclusion et perspectives
Annexes

---

## 0. Résumé

Le projet construit un réseau d'entreprise hybride pour une société fictive de logistique, Tradewind : un siège, deux succursales et une application web hébergée dans le cloud public. Le réseau relie les sites par des tunnels IPsec en étoile (le siège est le centre), avec un routage SD-WAN qui bascule automatiquement sur un second lien en cas de panne ou de dégradation. Le siège est protégé par deux niveaux de pare-feu, dont une paire OPNsense en haute disponibilité. L'application web du cloud est protégée par un WAF ModSecurity avec les règles OWASP CRS, et tous les équipements remontent leurs journaux vers un SOC managé (Wazuh Cloud).

Les tests T1 à T10 définissent ce qui est démontré. Au 13/12/2026, les tests T1 (tunnels), T2 (basculement WAN, 4 s côté FortiGate et 0,4 s côté Internet), T3 (dégradation du WAN1 à 25 % de perte), T5 (tunnel siège ↔ cloud), T6 (détection Nmap par Suricata et alerte Wazuh), T7 (force brute SSH, alerte et blocage), T9 (DMZ vers LAN refusé), T10 (administrateur en lecture seule) et T4 (panne de FW-HQ-01) sont validés, avec preuves. T8 (injection SQL bloquée par le WAF) est partiellement prouvé. **[À COMPLÉTER : preuves finales T4, T8 et T9 dans `tests/results/`.]**

---

## 1. Introduction

### 1.1 Contexte
Tradewind exploite un siège, deux succursales et une plateforme de suivi de colis accessible sur Internet. Chaque site dépend du réseau pour l'accès aux applications, et la plateforme est une cible directe.

### 1.2 Problématique
Comment relier des sites distants par un réseau résilient, sécurisé et surveillé, avec un budget nul et des licences d'évaluation ?

### 1.3 Objectifs
- Relier le siège et deux succursales par des tunnels IPsec en étoile.
- Garantir la continuité de service par SD-WAN (basculement entre deux liens) et par haute disponibilité du pare-feu du siège.
- Héberger une application web dans le cloud, reliée au siège par tunnel et protégée par un WAF.
- Surveiller tous les sites et détecter les attaques (SOC).
- Démontrer chaque exigence par un test reproductible (T1 à T10).

### 1.4 Contraintes
- Budget zéro : licences d'évaluation (FortiGate), offre gratuite d'un SOC managé, niveau gratuit du cloud.
- Deux machines physiques, deux membres, quatre semaines.
- Environnement de laboratoire : les deux liens WAN traversent Internet via ZeroTier.

### 1.5 Organisation du rapport
Les chapitres 5 et 6 présentent chacun une partie. Le chapitre 7 présente les tests.

---

## 2. État de l'art

**[À COMPLÉTER — ce chapitre n'existe pas encore.]** Éléments à comparer :
- **SD-WAN** : solutions commerciales (FortiGate SD-WAN, Cisco Viptela, Versa) contre un tunnel IPsec avec basculement scripté. Choix : SD-WAN FortiGate, car il est l'outil du cahier des charges.
- **Haute disponibilité des pare-feu** : grappe FortiGate (non disponible avec la licence d'évaluation) contre paire OPNsense CARP et pfsync. Choix : architecture à deux étages (D030).
- **WAF** : WAF managé (Azure WAF, Cloudflare) contre ModSecurity avec OWASP CRS sur un serveur Nginx. Choix : ModSecurity, pour contrôler les règles et les journaux.
- **SOC** : SIEM et SOAR professionnels (Splunk, Microsoft Sentinel, Palo Alto XSOAR) contre Wazuh. Choix : Wazuh Cloud, en version managée d'essai, avec des réponses actives simples.

---

## 3. Analyse et spécification

### 3.1 Exigences
Le cahier des charges demande : tunnels IPsec, SD-WAN avec sondes SLA, basculement en moins de 5 secondes, haute disponibilité du siège, application cloud protégée par WAF, zones et politique de flux « tout est interdit sauf ce qui est prévu », administration par rôles, détection d'attaques par Suricata et Wazuh.

### 3.2 Plan d'adressage
Le plan d'adressage suit la règle `10.<site>.<segment>.0/24` : 1 pour le siège, 2 pour la succursale 1, 3 pour la succursale 2, 10 pour le cloud et 99 pour l'administration. Il est décrit dans `CLAUDE.md` (section 4) et dans les fiches de tunnels (`shared/tunnel-sheets/`).

### 3.3 Matrice de flux
La matrice (section 5 de `CLAUDE.md`) définit ce qui est autorisé : utilisateurs vers Internet en HTTP/HTTPS/DNS, utilisateurs vers les serveurs du siège, succursales vers les serveurs du siège, interdiction entre succursales, interdiction de la DMZ vers le LAN, agents vers Wazuh Cloud, pare-feu vers le relais syslog local.

### 3.4 Modèle de menace
- **Attaquant externe** : balayage, force brute SSH, injection SQL et XSS sur l'application web.
- **Attaquant interne (DMZ compromise)** : rebond vers le LAN, interdit par la règle DMZ vers LAN.
- **Panne** : lien WAN coupé ou dégradé, pare-feu du siège arrêté.

---

## 4. Conception et architecture

### 4.1 Vue d'ensemble
- **Siège** : FG-HQ (pare-feu de bord, concentrateur IPsec, SD-WAN) devant une paire OPNsense FW-HQ-01/02 en CARP pour les zones internes (LAN, serveurs, DMZ).
- **Succursale 1** : FG-A1 (SD-WAN, deux tunnels vers le siège) et PC-A1.
- **Succursale 2** : OPNsense (pare-feu) et VPN-B2 (Debian + strongSwan) qui termine le tunnel derrière OPNsense.
- **Cloud** : VM-CLOUD-WEB sous Azure, avec Nginx, PHP-FPM, SQLite, ModSecurity et strongSwan pour le tunnel vers le siège.
- **Internet simulé** : INET-RTR (routeur Debian) qui porte les deux liens WAN et applique les dégradations.
- **Attaquant** : Kali, sur un réseau séparé.
- **SOC** : Wazuh Cloud, avec des agents sur les serveurs et des relais syslog par site.

### 4.2 Choix de conception clés
| Décision | Choix | Référence |
|---|---|---|
| Pare-feu du siège | Deux étages : FortiGate de bord + paire OPNsense CARP | D030 |
| Succursale 2 | VPN-B2 derrière OPNsense (IPsec sur NAT-T) | D039, D040 |
| Transport entre machines | ZeroTier en pont de niveau 2, WAN en VXLAN | D002, D037 |
| SLA SD-WAN | Perte de paquets ≤ 5 % (pas la latence, peu représentative) | D042 |
| IPS de la succursale 2 | Suricata sur OPNsense, en mode IPS | D041 |
| SOC | Wazuh Cloud (essai managé de 14 jours) | D043 |
| Cloud | Microsoft Azure (Azure for Students), une seule VM | D044 |
| Cible du test T7 | Compte de test dédié sur la VM cloud | D045 |

### 4.3 Évolution de la conception
Le projet a changé plusieurs fois, principalement à cause de la licence d'évaluation et de la contrainte de temps. Chaque changement est justifié dans `docs/decisions.md` (D030 à D046). Il faut présenter ces changements comme une démarche d'ingénierie : le premier plan (grappe FortiGate, SOC sur machine locale, cloud Google) n'était pas réalisable, et chaque remplacement a été testé avant d'être retenu.

---

## 5. Réalisation — partie siège (Niama)

Cette partie reprend le rapport de semaine de Niama (`machine1/rapport-projet.md`) et doit être fusionnée dans le document final. Points principaux :

### 5.1 Réveil du WAN et ZeroTier
Mise en place du pont ZeroTier et des liens WAN1 et WAN2 entre les machines. Mesure de latence entre les deux liens (la latence de ZeroTier est variable, d'où le choix d'un SLA sur la perte).

### 5.2 Tunnels IPsec siège ↔ succursale 1 (A1-WAN1 et A1-WAN2)
Tunnels basés sur la route (une interface par tunnel), IKEv2, deux liens. Le test de bout en bout est validé.

### 5.3 Routage FG-HQ ↔ FW-HQ
Transit 10.1.0.0/29, pas de NAT entre siège et succursales (D030). Route vers la VIP CARP 10.1.0.4.

### 5.4 Tunnels siège ↔ succursale 2 (B2-WAN1, B2-WAN2)
Tunnel NAT-T vers VPN-B2 derrière OPNsense. B2-WAN1 est opérationnel ; B2-WAN2 reste volontairement désactivé (D040).

### 5.5 SD-WAN sur FG-HQ
Zones, sondes SLA (perte ≤ 5 %, intervalle 2 s), règles de sélection. Un correctif de la sonde `SLA_HQ` (source fixée à l'adresse de la LAN de FG-A1) est documenté dans D042.

### 5.6 Haute disponibilité FW-HQ-01 / FW-HQ-02 (CARP et pfsync) — T4
Quatre adresses virtuelles CARP (passerelles 10.1.10.1, 10.1.20.1, 10.1.30.1, transit 10.1.0.4), synchronisation des états par pfsync sur un réseau isolé, relais DHCP derrière la VIP. Le test T4 (arrêt brutal de FW-HQ-01) est validé. **[À COMPLÉTER : nombre exact de paquets perdus, à reporter dans le chapitre 7.]**

### 5.7 Sécurité du siège : matrice de flux et administration
Alias, règles par interface (USERS, SERVERS, DMZ, TRANSIT, PFSYNC), règle « tout est interdit sauf ce qui est prévu ». Test T9 : un flux de la DMZ vers le LAN est refusé et journalisé. Compte d'audit en lecture seule (T10), durcissement de l'administration, accès administratif restreint par liste de confiance.

### 5.8 Antivirus et filtrage web sur FG-HQ (13/12)
Configuration et tests du profil antivirus et du filtrage web. **[À COMPLÉTER : la licence d'évaluation limite-t-elle ces fonctions ? Vérifier avec `get system status`.]**

### 5.9 Journalisation du siège
Relais syslog et règles de flux vers Wazuh Cloud préparés ; agents à enrôler en semaine 4.

### 5.10 Supervision et détection
La supervision repose sur Wazuh Cloud (D043), un SIEM géré en mode SaaS : les agents et les relais syslog envoient les journaux
des sites vers la plateforme, qui applique ses règles de détection et déclenche les réponses actives.
- **Sources :** les journaux du pare-feu de la succursale 2 (Suricata, relayés par syslog vers LXC-DNS) et les journaux de VM-CLOUD-WEB (nginx et auth.log) sont remontés vers Wazuh Cloud. Les agents sont regroupés par site (groupes `branch2` et `cloud`).
- **Détection d'un scan (T6) :** un scan Nmap lancé depuis Kali est détecté par Suricata sur OPNsense (D041). L'alerte est transmise à Wazuh Cloud sous la règle 100202.
- **Détection et blocage d'une attaque par force brute (T7) :** Hydra lancé depuis Kali contre un compte de test sur VM-CLOUD-WEB (D045). Wazuh déclenche la règle 5763 (force brute), puis la règle 651 (réponse active `firewall-drop`) bloque l'adresse source. Aucun mot de passe n'a été trouvé, comme attendu.
- **Protection locale :** fail2ban (jail `sshd`, 5 échecs, bannissement de 600 s) et la limitation de débit nginx (10 requêtes/s, rafale de 20) complètent la détection côté VM-CLOUD-WEB. Configuration versionnée dans `cloud/waf/ratelimit/`.
- **Limites :** aucune preuve d'agent du siège n'est encore dans le rapport (à confirmer avec Niama) ; le compte de test T7 doit être supprimé après les tests ; la licence d'évaluation Wazuh Cloud est limitée dans le temps.

---

## 6. Réalisation — partie succursales, cloud et SOC (Meriem)

### 6.1 INET-RTR et liaison des deux WAN
Routeur Debian qui porte WAN1 et WAN2 via VXLAN sur ZeroTier (D037). Le script `machine2/inet-router/zt-bridge.sh` monte les interfaces au démarrage. NTP fourni aux sites par chrony.

### 6.2 Succursale 1 : FG-A1
Configuration SD-WAN (zones ZN-INET et ZN-VPN, sondes SLA_INET et SLA_HQ, règle A1-to-HQ, route 10.1.0.0/16 vers la zone VPN) décrite dans D042. Le FortiGate est en licence d'évaluation : trois ports, trois politiques, trois routes.

### 6.3 Succursale 2 : OPNsense et VPN-B2
- OPNsense : interfaces LAN, SERVERS, ADMIN, TRANSIT, Suricata en IPS sur quatre interfaces (D041).
- VPN-B2 (Debian + strongSwan) : connexion `hq` en IKEv2, DPD, démarrage automatique. Les PSK sont stockés hors du dépôt.
- Relais syslog de la succursale vers LXC-DNS, avec un agent Wazuh.

### 6.4 Cloud : VM-CLOUD-WEB
- **Application** : suivi de colis (PHP, SQLite), avec trois défauts volontaires et documentés pour les démonstrations : injection SQL sur `?ref=`, XSS réfléchi sur `?msg=`, redirection ouverte sur `?next=`.
- **Page de démonstration** : boutique fictive MARKET, présentée comme une simulation de phishing à but pédagogique, sans collecte de données (`cloud/webapp/phishing-demo.php`, commit `9c9ef50`).
- **WAF** : Nginx avec ModSecurity et OWASP CRS, mode blocage. Trois attaques (SQLi, XSS, redirection ouverte) sont bloquées avec un code 403 (commit `f33f150`, captures `w3-23` à `w3-29`).
- **Tunnel HQ↔Cloud (T5)** : strongSwan sur la VM et sur FG-HQ, SA établie, trafic vérifié par curl et traceroute et dans les journaux nginx.
- **Protection contre les attaques répétées** : fail2ban (jail `sshd`) et limitation de débit nginx (`limit_req`, 10 requêtes/s, rafale de 20). **[À COMPLÉTER : les fichiers de configuration ne sont pas encore dans le dépôt (`cloud/waf/ratelimit/`).]**

### 6.5 Agents Wazuh Cloud et relais
Agents sur LXC-DNS (groupe `branch2`) et sur VM-CLOUD-WEB (groupe `cloud`). Relais syslog de la succursale 2 actif. Capture : `docs/report/img/w4-05-wazuh-groups-branch2-active.png`.

### 6.6 Attaquant : Kali
Kali sur le réseau attaquant (192.0.2.0/24), outils Nmap et Hydra, et sqlmap pour T8. L'attaquant n'a accès qu'aux services prévus par la matrice de flux.

### 6.7 Réponse active de Wazuh
Une règle de réponse active bloque l'adresse source d'une attaque par force brute (`firewall-drop`). C'est la forme minimale d'un playbook SOAR : détection, décision, action, trace.

---

## 7. Tests et résultats

Chaque test suit le même modèle : objectif, procédure, résultat attendu, résultat obtenu, preuves, verdict.

| Test | Objectif | Résultat obtenu | Preuve | Verdict |
|---|---|---|---|---|
| T1 | Tous les tunnels établis | Succursale 1 (07/12), succursale 2 (07/12), cloud (13/12, via T5) | `tests/results/T1/` | ✅ |
| T2 | Coupure du WAN1 pendant un ping, basculement < 5 s | 4 s côté FG-A1, 0,4 s côté Internet | `docs/report/img/w3-46` à `w3-48`, captures Niama | ✅ |
| T3 | Dégradation du WAN1, le SD-WAN choisit le lien conforme au SLA | Perte de 25 % (D042 prévoyait 20 %) : bascule validée par Niama | `w3-t3-00`, `T3-01`, `w3-46-inet-rtr-netem-loss.png` | ✅ |
| T4 | Arrêt de FW-HQ-01, au plus 5 paquets perdus | Validé (rapport de Niama) | **[À COMPLÉTER : captures T4 manquantes dans le dépôt]** | ✅ (preuve à reconstituer) |
| T5 | Application cloud accessible par le tunnel | Tunnel établi, trafic vérifié | **[À COMPLÉTER : capture à flouter avant commit]** | ✅ |
| T6 | Scan Nmap détecté (IPS + alerte Wazuh) | Suricata (succursale 2) et règle Wazuh 100202 | `tests/results/T6/` | ✅ |
| T7 | Force brute SSH : alerte et blocage | Règles Wazuh 5763 et 651 ; 0 mot de passe trouvé (attendu) | `tests/results/T7/` | ✅ |
| T8 | Injection SQL bloquée par le WAF | Bloquée avec 403 (sqlmap et navigateur) | `docs/report/img/w3-27`, `w3-28` | ⚠️ partiel (alerte Wazuh à compléter) |
| T9 | DMZ vers LAN refusé et journalisé | Validé (rapport de Niama) | **[À COMPLÉTER : captures T9 manquantes dans le dépôt]** | ✅ (preuve à reconstituer) |
| T10 | Administrateur en lecture seule | Validé (compte d'audit) | `w2-62` à `w2-64` (supprimées du dépôt, à vérifier) | ✅ (preuve à reconstituer) |

**Remarque sur les preuves.** Certaines captures de Niama (HA, pare-feu, T4, T9, antivirus) ont été retirées du dépôt le 13/12. Le rapport les cite. Elles doivent être restaurées ou intégrées au document Word avant le rendu.

---

## 8. Analyse de sécurité

### 8.1 Défenses en place
- **Couche réseau** : pare-feu à deux étages, règles « tout est interdit sauf ce qui est prévu », NSG Azure qui limite SSH à une seule adresse.
- **Couche applicative** : WAF ModSecurity avec OWASP CRS, limitation de débit nginx.
- **Couche hôte** : fail2ban sur SSH, clés SSH pour l'administration.
- **Détection** : Suricata (succursale 2), Wazuh Cloud (tous les sites), réponse active.

### 8.2 Risques résiduels
- **Vulnérabilités volontaires** de l'application (injection SQL, XSS, redirection ouverte) : présentes pour la démonstration. Elles doivent être retirées ou isolées après la soutenance.
- **HTTP seulement** sur l'application cloud. Un déploiement réel exigerait HTTPS.
- **Authentification par mot de passe** activée pour le seul compte de test `testuser-t7`, jusqu'au nettoyage (D045).
- **Licence d'évaluation** du FortiGate : limites de politiques, de routes et de chiffrement.
- **Un seul serveur cloud** qui porte à la fois l'application et la passerelle IPsec : pas de séparation des rôles.

### 8.3 Lien avec la matrice de flux
Chaque risque ci-dessus correspond à une règle de la matrice ou à un test. La matrice est la référence, et les tests vérifient qu'elle est appliquée.

---

## 9. Discussion

### 9.1 Ce qui a fonctionné
- Le basculement SD-WAN est mesuré et documenté, avec des preuves des deux côtés.
- La haute disponibilité CARP a survécu à l'arrêt brutal d'un pare-feu (T4).
- La détection (Suricata, Wazuh) et la réponse active fonctionnent sur les attaques réelles.
- La démarche documentaire (journal, décisions, matrice de tests) permet de retracer chaque choix.

### 9.2 Ce qui a été difficile
- La licence d'évaluation FortiGate a imposé des contournements (un seul pare-feu SD-WAN, pas de grappe, politiques limitées).
- Le lien WAN sur ZeroTier est instable : la latence ne peut pas servir de critère, d'où la perte de paquets.
- L'ordre des opérations FortiOS (sondes SLA avant les routes) et les noms de sondes sans tiret ont causé des pannes à corriger.
- Le plan a été révisé à plusieurs reprises (voir `docs/decisions.md`) ; le test T7 a dû être réécrit parce que la cible initiale n'était pas réalisable avec la licence.

### 9.3 Comparaison avec l'industrie
Le laboratoire utilise les mêmes produits que la production (FortiGate, OPNsense, Suricata, ModSecurity, Wazuh, Kali), mais à petite échelle et en configuration manuelle. Une équipe réelle utiliserait un gestionnaire centralisé, de l'infrastructure en code (Ansible, Terraform), une chaîne d'intégration continue, un SIEM avec corrélation et un SOAR, et des solutions SASE ou ZTNA.

### 9.4 Limites
Pas de charge réelle, un seul flux de test à la fois, une seule VM cloud, pas de HTTPS, des captures à restaurer.

---

## 10. Gestion du projet et travail d'équipe

### 10.1 Répartition
- **Niama (Membre 1)** : siège (FG-HQ, FW-HQ-01/02, SRV-AD, SRV-WEB-DMZ, PC-HQ), règles de flux, haute disponibilité, relais syslog du siège.
- **Meriem (Membre 2)** : INET-RTR, FG-A1, succursale 2 (OPNsense, VPN-B2, LXC), cloud (VM, WAF, tunnel), Kali, tests d'attaque T6, T7, T8.
- **Tests** : chaque test a un responsable pour l'exécution et un responsable pour la vérification (tableau d'ownership dans `docs/plan/plan-4-weeks.md`).

### 10.2 Méthode
Plan en quatre semaines avec sessions communes, journal quotidien (`docs/progress.md`), décisions numérotées (`docs/decisions.md`), dépôt Git partagé et captures nommées selon une convention (`wN-NN-équipement-sujet.png`).

### 10.3 Temps et calendrier
Semaine 1 : fondations (VM, réseau, licences). Semaine 2 : WAN, tunnels, SD-WAN, haute disponibilité. Semaine 3 : cloud, WAF, sécurité. Semaine 4 : SOC et livrables.

---

## 11. Conclusion et perspectives

Le projet livre un réseau hybride résilient, sécurisé et surveillé, validé par des tests mesurés. Il respecte le budget nul et les contraintes de licence, en documentant chaque écart.

Perspectives : automatisation de la configuration (Ansible pour le déploiement et les règles de durcissement), HTTPS sur l'application cloud, gestion centralisée des pare-feu, réponse automatique plus riche (SOAR), infrastructure en code pour le cloud, et test de charge.

---

## Annexes

- **A. Décisions** : `docs/decisions.md` (D001 à D046).
- **B. Journal** : `docs/progress.md`.
- **C. Scripts de test** : `tests/` (T2 : `t2-wan1-cut.sh`, `t2-measure.sh` ; T3 : `t3-netem.sh`).
- **D. Configurations exportées (sans secrets)** : `machine2/`, `machine1/`, `cloud/`.
- **E. Fiches de tunnels** : `shared/tunnel-sheets/`.
- **F. Journal de dépannage** : à joindre (Troubleshooting.txt).
- **G. Captures** : `docs/report/img/` et `tests/results/`.

---

## Points à traiter avant le rendu

1. Restaurer ou réintégrer les captures T4, T9, antivirus et HA retirées le 13/12.
2. Flouter la capture T5 (IP publique domicile) avant de la committer.
3. Nettoyer le compte `testuser-t7` sur VM-CLOUD-WEB.
4. Committer la configuration fail2ban et limitation de débit, ou la retirer du rapport.
5. Rédiger le chapitre État de l'art.
6. Fusionner le rapport de Niama (`machine1/rapport-projet.md`) avec ce brouillon, en une seule voix et avec les mêmes dates.
7. Vérifier les chiffres : nombre de paquets perdus au T4, date exacte de la soutenance.
