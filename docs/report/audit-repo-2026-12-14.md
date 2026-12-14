# Audit du dépôt et plan du rapport — 14/12/2026

Auteur : audit assisté par Claude (lecture seule, aucun fichier du projet modifié à part ce document).
Périmètre : 168 fichiers suivis par Git + 9 fichiers non suivis ; **91 captures lues une à une** (contenu, pas le nom) ;
`docs/progress.md` et `docs/decisions.md` lus en entier ; `docs/report/rapport-pfe-draft.md`, `cloud/README.md`,
`tests/README.md`, `docs/plan/plan-4-weeks.md`, READMEs des équipements lus ; `machine1/rapport-projet.md` lu par titres
et sections T3/T4/T9 seulement.
Non lus : `Cahier_des_charges_SDWAN.docx`, `Architecture_SDWAN.pdf`, `rapport-projet.docx` (binaires).

---

## 1. Synthèse

- Le dépôt contient une vraie base technique : les preuves T1, T2, T6, T7 et T11 sont cohérentes avec leurs
  commandes et leur date. La configuration WAF, le SD-WAN et la matrice de flux sont visibles dans les captures.
- Le rapport n'est **pas encore défendable en l'état** sur trois points : (a) environ **104 références d'images** pointent
  vers des fichiers absents, (b) **51 captures présentes** ne sont citées nulle part, (c) plusieurs statuts « ✅ » reposent
  sur le rapport de Niama sans preuve dans le dépôt (T3 en dégradation, T4, T5, T9, T10).
- Plusieurs captures ne prouvent pas ce qu'on leur fait dire (T2 « retour », T8 « injection bloquée », T7 « liste de mots de passe »,
  isolation branche 1 → branche 2). Voir section 3.
- Le vocabulaire et l'architecture sont au niveau d'un projet industriel (CIA, défense en profondeur, moindre privilège,
  SIEM/SOC, WAF OWASP CRS, IPsec NAT-T, HA CARP) ; il faut maintenant **relier chaque test à un référentiel** (section 6).

---

## 2. Constats bloquants (à traiter avant le rendu)

| # | Constat | Preuve | Action |
|---|---|---|---|
| B1 | **104 références d'images sans fichier** (T2-01…05, T3-02/03/05, T4-01…05, T5, T8-01…03, T9-01/02, w2-01…75 sauf quelques-unes, w3-01…03 AV, w4-01…04, 07…10). | Recherche croisée `.md` / `.html` ↔ disque | Restaurer depuis les machines (Niama : captures de son PC ou du `.docx`), ou retirer les références |
| B2 | **51 captures présentes non citées** (dont les 10 T11, `w3-02…08b`, `w3-14b…d`, `w3-19a`, `w3-20…20c`, `w3-23…26`, `w3-36`…`w3-48`). | Recherche inverse | Les intégrer dans les chapitres (la plupart sont des preuves utiles) |
| B3 | **T5 sans aucune preuve dans le dépôt** (pas de `tests/results/T5/`, capture à flouter absente). Statut ✅ dans `progress.md`. | Dossier absent | Flouter le `swanctl --list-sas` (IP domicile) et l'ajouter |
| B4 | **T4, T9, T10 ✅ sans capture** : `w2-30…41`, `w2-54/55`, `w2-62…65` absents. | Références cassées | Idem B1. Tant que absent : écrire « validé par déclaration de l'équipier, preuve à produire » |
| B5 | **T4 : statut contradictoire** — ✅ dans le brouillon, ☐ dans `progress.md`, « to confirm » dans `plan-4-weeks.md`. | Trois fichiers | Trancher : ✅ seulement si la preuve existe |
| B6 | **T8 : les docs demandent `?id=1`**, or le paramètre vulnérable est `ref` (`track_shipments()`). `tests/README.md`, `docs/plan/wazuh-cloud.md`, `docs/report/scenario-operationnel.md`, `week3/4-member2` utilisent `?id=1`. | `cloud/webapp/index.php` l. 24–29 | Remplacer par `?ref=1` partout |
| B7 | **Preuve T8 incomplète** : aucune alerte Wazuh 942xxx dans le dépôt ; la capture sqlmap « 82 × 403 » discutée n'est pas enregistrée dans `tests/results/T8/`. | `tests/results/` (pas de T8) | Enregistrer la capture et l'export CSV |

---

## 3. Audit par test (contenu des captures)

| Test | Statut déclaré | Ce que montrent réellement les preuves | Écart / action |
|---|---|---|---|
| **T1** tunnels | ✅ (branches 07/12, cloud via T5) | `T1-01` : IKE SA `established`, `des-sha256` ; `T1-02` : phase 2 `up`, DPD ok ; `T1-03` : 5/5 ping par tunnel, compteurs rx=tx ; `T1-04` : VPN-B2 `ESTABLISHED`, NAT-T 4500, 3/3 ping, `hq-nets INSTALLED` | Solide. Le cloud dépend de T5 (sans preuve, B3) |
| **T2** basculement < 5 s | ✅ | `w3-44` : 20 pings perdus côté A1 (≈ 4 s à 0,2 s), 2 côté Internet (≈ 0,4 s) — **bonne preuve** ; `w3-45` : HQ-WAN1 `dead` | **`w3-48` (« retour WAN1 ») est identique à `w3-45b` (« pendant coupure »)** : mêmes compteurs 1652/0, 2180/4, 7491/0, 13317/2. Pas de preuve du retour. `w3-40c` ne contient que la commande, sans sortie. `w3-47` est nommée « baseline après fix » mais montre un état `alive` à 1 % — à clarifier. `T2-01…05` absents |
| **T3** dégradation → SLA | ✅ « validé par Niama » | Seulement la **ligne de départ** : `w3-t3-00` (qdisc noqueue), `w3-46-inet-rtr` (netem 25 % posé), `T3-01` (health-check tout `alive`). | **Aucune capture pendant la dégradation** (WAN1 hors SLA, `service4` → WAN2) ni après. Valeur : 25 % (progress, Niama « porté à 35 % »), 20 % (D042, script, tests/README). Le nom `w3-46` est utilisé **deux fois** pour deux sujets différents. Action : reproduire T3 avec capture, ou écrire « validé par déclaration » |
| **T4** HA CARP | ✅ (brouillon) / ☐ (progress) | Rien dans le dépôt. `machine1/rapport-projet.md` décrit la procédure, avec des figures absentes | Voir B4/B5 |
| **T5** cloud via tunnel | ✅ | Rien dans le dépôt | Voir B3 |
| **T6** Nmap → IPS + Wazuh | ✅ | `T6-01` : Nmap 13/12 12:57, 1000 ports filtrés. `w3-07` : alerte `allowed` (phase IDS, 06/12). `w3-10` : 51 `blocked` (phase IPS). `w3-08/08b` : politique `drop`, 320 règles. `w4-06c` : chaîne Kali → OPNsense → relais syslog → `[Drop]` (11/12). `T6-03` : Wazuh règle 100202 sur LXC-DNS (13/12) | (1) **`T6-03` : en-tête « 14:31–14:46 » mais l'événement est à 13:46** (même chose pour `T7-02` : en-tête 17:23–17:38, événements 16:37) → écart d'affichage à expliquer ou recapturer. (2) La chaîne de preuve couvre **trois dates** (06, 11, 13/12) : le dire. (3) `T6-02` et `T6-04` absents. (4) **La règle 100202 n'existe pas dans le dépôt** (elle est seulement dans Wazuh Cloud) |
| **T7** brute force | ✅ | `T7-01` : Hydra, `0 valid password found`. `T7-02` : 5760 ×2, **5763** (brute force), **651** (`firewall-drop`) à 16:37 | (1) **La liste de la capture n'est pas la liste versionnée** : `admin123`, `Password1`, `qwerty123`, `P@ssw0rd`, `letmein123`, `welcome1`, `changeme123`, `testuser-t7` ne figurent pas dans `machine2/kali/wordlists/passwords.txt` (qui contient `123456, password, admin, letmein, qwerty, welcome, changeme, azerty, root, toor`). (2) La capture cible `testuser-t7`, alors que `tests/README.md` écrit `-l labadmin`. (3) Le nom d'utilisateur figure dans la liste (`testuser-t7` comme mot de passe). (4) `T7-03`, `T7-04` absents. (5) **Nettoyage du compte non fait** (`Match User testuser-t7` actif depuis le 13/12) |
| **T8** SQLi bloquée par WAF | ⚠️ partiel | `w3-24` : requête SQLi renvoie **000** (aucune réponse HTTP) → **inconcluante**. `w3-26` : SQLi 403, XSS 403, open redirect externe 403, interne 302. `w3-27` : sqlmap `?ref=1` → 75 × 403, « not injectable ». `w3-28/29` : 403 dans le navigateur | Les 403 prouvent le **blocage**, pas l'alerte. Pas de 942xxx dans le dépôt (B7). Le WAF est en mode blocage (`SecRuleEngine On`, `w3-25` ne montre pas la ligne : seulement `nginx -t`) |
| **T9** DMZ → LAN refusé | ✅ (Niama) | Pas de capture de test DMZ dans le dépôt. Les captures OPNsense `w3-12…14` montrent les règles LAN/SERVERS, pas la DMZ | B4 |
| **T10** lecture seule | ✅ (Niama) | Rien dans le dépôt (`w2-62…65` absents) | B4 |
| **T11** WireGuard nomade (bonus) | ✅ | **Bonne preuve** : `T11-03b` handshake Kali ; `T11-04` `curl` → **HTTP/1.1 200 OK** « Tradewind – Branch 2 – LXC-WEB » depuis 10.9.0.2 ; `T11-06` `nc` 22 : timeout ; `T11-05` Live View : `pass` sur 80, `block` « Default deny » sur 22 | (1) Règles `TEMP test IPsec A1` toujours présentes (désactivées) : `T11-02-fw-rule-wan`, `w3-14c`. (2) UDP 51820 ouvert à `any` sur le WAN : à justifier. (3) Déroge à « pas de nouvelle config en W4 » : c'est écrit dans D047, à citer dans le rapport |

**Autres constats de preuve :**
- **Isolation branche 1 → branche 2 (`w3-30`)** : le blocage vient vraisemblablement de l'**absence de route** (FG-A1 n'a qu'une route vers 10.1.0.0/16), pas d'une politique testée. À présenter comme tel, ou à prouver avec un log de refus.
- **Redirection ouverte (`w3-26`)** : `next=/phishing-demo.php` renvoie **302** (autorisé), alors que `cloud/waf/custom-open-redirect.conf` (liste blanche `^/?$`) bloquerait ce chemin. Donc soit la règle n'est pas chargée sur la VM, soit le dépôt ne correspond pas à la VM. À vérifier avec `/var/log/nginx/modsec_audit.log` et `grep custom-open-redirect /etc/nginx/*.conf /etc/modsecurity/*`. Le « blocage des trois attaques » du brouillon n'est vrai que pour l'externe.
- **Pare-feu FG-HQ / AV** (`w1-01`) : `IPS-DB 6.00741 (2015)`, `Virus-DB (2018)`, `FMWP-DB (2001)`. Les bases de signatures ne sont pas à jour : **ne pas revendiquer une protection AV/IPS FortiGate**. La section 5.8 de Niama (AV, filtrage) n'a pas de preuve (`w3-01…03` absents).
- **Groupe Wazuh `cloud` (`w4-05`)** : affiche **0 agent** au moment de la capture, alors que `progress.md` place VM-CLOUD-WEB dans ce groupe. La capture ne prouve pas ce rattachement.
- **Wazuh `T6-03` et `T7-02`** : l'identifiant de cluster `szh2ut45tsah` est visible ; à flouter.

---

## 4. Constats de cohérence documentaire

| Sujet | Ce qui est écrit | Ce qui est vrai (preuve) | Correction |
|---|---|---|---|
| WAF | `cloud/README.md` l. 60 : « WAF non encore configuré » ; l. 64 : « déploiement de la v3 non encore fait » | Déployé 12/12 (`progress.md`), ModSecurity commité (`f33f150`), `w3-23…26` | Réécrire les deux phrases |
| Rate limit | Brouillon : « à committer » / « non encore dans le dépôt » | Fichiers présents en non suivi (`cloud/waf/ratelimit/`) ; `nginx.conf` contient `ssl_protocols TLSv1 TLSv1.1 …` (protocoles obsolètes, même si le bloc HTTPS n'existe pas) | Committer et retirer `TLSv1 TLSv1.1` |
| T3 | 20 % (D042, script, tests/README, next-session) | 25 % appliqué (progress, Niama) ; Niama : « porté à 35 % » | Aligner : valeur réelle dans toutes les pages |
| Sondes SD-WAN | D042 : intervalle 2000 ms, timeout 2000 ms, failtime 2 | `machine1/rapport-projet.md` l. 509 : intervalle 1000, timeout 1000, failtime 3 (sondes `SLA_INET`, `SLA_A1`, `SLA_B2` sur FG-HQ) | Dire quelles valeurs sont en place sur FG-HQ, et les noms réels |
| Architecture PDF | `plan-4-weeks.md` : v2.3 | `progress.md` (11/12) : v2.4 ; HTML source mentionne v2.4 | Vérifier la version du PDF publié |
| Relais HQ | `machine1/srv-wazuh/README.md` renvoie vers `machine1/hq-relay/` | Dossier inexistant | Créer ou corriger le renvoi |
| Rapport Word | `.gitignore` ligne 97 ignore `machine1/rapport-projet.docx` | Ce fichier est **suivi** par Git ; deux `.docx` différents (`Claude outputs/` et `machine1/`, md5 différents) | Choisir une seule version finale |
| Date de rendu | Brouillon : 16/12 ; CLAUDE.md : soutenance 18/12 | `week4-member1` : « vidéo, répétition, gel déplacés au mercredi 16/12 » | Confirmer la date de rendu |
| Wazuh HQ | `Niama` : relais HQ à déterminer | `<HQ_RELAY_IP>` toujours en placeholder | Renseigner ou marquer « non déployé » |
| Journal Niama | `machine1/progress-checklist.md` : `pve.siege.lab`, relais en VLAN | Ancien état (remplacé par VXLAN, D037) | Marquer comme historique |

---

## 5. Sécurité et secrets (contrôle du contenu)

- **Aucun secret trouvé dans les fichiers suivis** : pas de PSK en clair (`hq.conf` = placeholders), pas de `set password`, pas de clé privée, pas de hash.
- `machine1/fw-hq-01/config.xml` et `fw-hq-02/config.xml` : aucun champ `<password>` ; `<apikeys/>` vide. Bon signe, mais le contrôle est une recherche de motifs, pas une preuve exhaustive.
- `machine2/kali/wordlists/passwords.txt` : mots courants uniquement, aucun mot de passe de labo (D016 respecté).
- `scripts/git-sync.ps1` : contrôle des motifs `set psksecret`, `set password`, `secret =`, `password =`. Bon réflexe, à citer comme contrôle (DevSecOps « shift-left »).
- **Images à flouter avant rendu** : numéro de série FortiGate (`w1-01` : `FGVMEVIEQGNZCU70`) ; identifiant de cluster Wazuh (`T6-03`, `T7-02`) ; IP domicile (T5, à ajouter). Les IP publiques de la VM Azure (51.107.188.73) sont visibles dans de nombreuses captures : non personnelles, à garder mais à mentionner comme choix.
- **Compte `testuser-t7`** : authentification par mot de passe active pour ce seul compte depuis le 13/12. À nettoyer avant le rendu (D045).
- **Règles TEMP** sur OPNsense (`TEMP test IPsec A1`, `TEMP - installation VPN-B2`) : désactivées mais présentes. À supprimer pour finir le durcissement.

---

## 6. Plan du rapport (frameworks et approches)

Principe : chaque chapitre répond à une question de référentiel ; chaque test est rattaché à une **fonction NIST CSF 2.0**,
un **contrôle CIS v8**, un **risque OWASP / CWE** et une **technique MITRE ATT&CK**. C'est ce qui montre la maîtrise des bases
(CIA, défense en profondeur, moindre privilège) et la mise à jour (Zero Trust, SASE, SOC managé, IaC).

> Vérifier les versions et numéros avant citation sur les sites officiels : les révisions évoluent et ce plan ne les garantit pas.

### 0. Résumé (FR) et Abstract (EN), mots-clés
Mots-clés : SD-WAN, IPsec, haute disponibilité, WAF, SOC, Zero Trust, défense en profondeur, NIST CSF 2.0.

### 1. Introduction
- Contexte Tradewind ; problématique : « Comment garantir **disponibilité, confidentialité et intégrité** (triade CIA) d'un réseau multi-sites, avec budget nul ? »
- Objectifs mesurables (T1–T11) ; périmètre (Path Traversal exclu, SSL VPN remplacé par WireGuard : **justifier**) ; contraintes (licence d'évaluation, cloud gratuit).

### 2. État de l'art
- **SD-WAN et SASE** (Gartner, convergence réseau + sécurité cloud : SWG, CASB, ZTNA, FWaaS) → positionner le projet comme « SD-WAN + pare-feu d'entreprise, sans la couche SSE cloud ».
- **Zero Trust** : NIST SP 800-207 (principes : pas de confiance implicite entre sites, vérification continue).
- **IPsec** : RFC 4301 (architecture), RFC 4303 (ESP), RFC 7296 (IKEv2), RFC 3947/3948 (NAT-T) ; recommandations ANSSI IPsec ; NIST SP 800-77 Rev.1.
- **Haute disponibilité** : VRRP (RFC 5798), CARP + pfsync (OPNsense) vs FGCP (FortiGate) ; choix fait sous contrainte de licence (D030).
- **WAF** : OWASP CRS (Core Rule Set), ModSecurity v3 (libmodsecurity) ; comparatif avec WAF managés (Azure WAF, Cloudflare).
- **Détection** : IDS/IPS (NIST SP 800-94 ; Suricata, règles Emerging Threats), SIEM/SOC (Wazuh ; comparatif Splunk, Microsoft Sentinel), SOAR (réponse automatisée).
- **Accès distant** : IPsec vs OpenVPN vs WireGuard (Curve25519, ChaCha20-Poly1305) ; NIST SP 800-46 Rev.2 (accès distant).
- **Crypto** : NIST SP 800-131A (transition ; DES n'est plus acceptable), FIPS 203/204/205 (post-quantique, 2024) en perspective.

### 3. Analyse des risques et modèle de menace
- Méthode : **EBIOS Risk Manager (ANSSI)** ou ISO/IEC 27005. Une page suffit : biens essentiels (services de suivi de colis, données clients), biens supports (VM, pare-feu), sources de menace, scénarios.
- **STRIDE** appliqué à l'application web : Spoofing, Tampering, Repudiation, Information disclosure, Denial of service, Elevation of privilege. Montrer quelle ligne est couverte par quel test.
- **Profil NIST CSF 2.0** : fonctions **GOVERN, IDENTIFY, PROTECT, DETECT, RESPOND, RECOVER** ; état « actuel » et « cible » pour chacune (la fonction GOVERN est souvent oubliée : la mentionner explicitement avec la matrice de décisions).
- Scores **CVSS v4.0** indicatifs pour SQLi, XSS et open redirect (à calculer et à justifier, sans les présenter comme mesures).

### 4. Exigences et triade CIA
- Tableau par actif : Confidentialité / Intégrité / Disponibilité (ex. : tunnels = C+I ; SD-WAN = A ; journaux SOC = I et traçabilité ; base SQLite = C et I).
- Matrice de flux (CLAUDE.md §5) : principe **default deny** ; chaque flux autorisé justifié.

### 5. Conception : architecture « by design »
- **Défense en profondeur** : périmètre (FG-HQ, OPNsense), cloisonnement (zones USERS, SERVERS, DMZ, TRANSIT, PFSYNC, ADMIN), couche applicative (WAF), couche hôte (SSH par clé, fail2ban), couche détection (Suricata, Wazuh).
- **Cloisonnement ANSSI** et micro-segmentation partielle (DMZ sans accès au LAN, branche 2 sans accès à la branche 1).
- **Résilience** : NIST CSF PR.IR-03 (mécanismes de résilience) : SD-WAN (T2, T3), CARP (T4).
- **Registre de décisions = ADR** (Architecture Decision Records, format MADR) : `docs/decisions.md` (D001–D047) est exactement cela : le citer comme tel.
- Schéma d'architecture (PDF v2.4) et tableau d'adressage `10.<site>.<segment>.0/24` (CLAUDE.md §4).

### 6. Réalisation — siège (Niama) et succursales, cloud, SOC (Meriem)
- Pour chaque équipement : rôle, configuration (sans secret), **durcissement** (CIS Benchmarks Ubuntu 24.04 / Debian 13 ; référence OpenSCAP possible), journalisation (ANSSI).
- Gestion des secrets : `.env` ignoré, placeholders, contrôle pré-commit (`git-sync.ps1`) → **DevSecOps** (shift-left).
- Infrastructure as Code en perspective : Ansible (playbook `deploy-webapp.yml`, `harden-cloud-web.yml`), non réalisé — le dire clairement.

### 7. Sécurisation de l'application web (OWASP)
- Tableau : vulnérabilité volontaire → **OWASP Top 10** (2021 : A03 Injection pour SQLi et XSS ; A01 Broken Access Control pour l'open redirect), **CWE-89, CWE-79, CWE-601** → protection (WAF CRS, requête à corriger en production : requêtes préparées, échappement `htmlspecialchars`, liste blanche).
- Référentiel de contrôle : **OWASP ASVS** (checklist) et **OWASP WSTG** (méthode de test).
- Limite honnête : application **volontairement vulnérable** ; à isoler après soutenance.

### 8. Détection et réponse
- Suricata (IDS puis IPS, D041) ; Wazuh (règles 5760/5763, réponse active 651 `firewall-drop`) ; règle personnalisée 100202 à **versionner**.
- Cycle de vie de l'incident : **NIST SP 800-61** (préparation, détection, endiguement, éradication, rétablissement, retour d'expérience).
- Playbook SOAR minimal (détection → décision → action → trace) ; **mesures** : MTTD et MTTR pour T7 (horodatages 16:37:19 → 16:37:30) ; RTO pour T2 (4 s) ; RPO non applicable (le dire).
- **Purple team** : T6–T8 = attaque (Kali) + détection (Wazuh) + correction (WAF) ; c'est le vocabulaire à employer.

### 9. Validation (méthode de test)
- Méthode : **PTES** (Penetration Testing Execution Standard), **NIST SP 800-115** (guide des tests de sécurité), **OWASP WSTG** pour l'application.
- Plan T1–T11 : objectif, procédure (scripts dans `tests/`), résultat attendu, résultat obtenu, preuve (fichier), verdict (VALIDÉ / PARTIEL / À FAIRE).
- Critères d'acceptation chiffrés : T2 < 5 s ; T3 perte > 5 % sur le lien dégradé ; T4 ≤ 5 paquets ; T8 403 + alerte.
- **Reproductibilité** : chaque test a son script ou sa commande exacte ; les écarts sont écrits, pas cachés.

### 10. Résultats et analyse
- Tableau de synthèse (verdicts réels, après section 3 de cet audit).
- Métriques : temps de bascule (T2 : 4 s côté A1, 0,4 s côté Internet), détection (T6, T7), blocage (T8 : 75 à 82 requêtes sqlmap bloquées).

### 11. Discussion
- **Limites** : licence FortiGate d'évaluation (3 interfaces, 3 politiques, 3 routes, DES, pas de FortiGuard : bases IPS/AV de 2015/2018) ; HTTP seul ; une seule VM cloud (passerelle et application) ; logs sortant vers un SOC managé (données de labo) ; essai Wazuh de 14 jours ; VPN d'accès à distance de substitution (WireGuard ≠ SSL VPN).
- **Comparaison avec l'industrie** : SASE/SSE et ZTNA, SOAR complet, corrélation SIEM, IaC et CI/CD, PKI et certificats, TLS obligatoire, crypto-agilité, gestion des vulnérabilités (scanner, CVE, patch management).
- Ce que nous changerions : Ansible dès le départ ; HTTPS avec Let's Encrypt ; règles WAF ajustées (faux positifs) ; comptes de test dans un inventaire.

### 12. Gestion de projet et travail d'équipe
- Planning sur 4 semaines (`plan-4-weeks.md`), répartition par site (Niama : siège ; Meriem : succursales, cloud, attaque), sessions communes (J1…J5).
- Journal (`progress.md`), registre de décisions (`decisions.md`), dépôt Git, convention de nommage des captures `wN-NN-équipement-sujet.png`.
- **Registre des risques** (repris de `plan-4-weeks.md`) avec mitigation et résultat réel (licence, ZeroTier, trial Wazuh).
- Retour d'expérience : chaque changement de conception (D030, D037, D040, D042, D043, D044, D045, D047) comme une démarche d'ingénierie.

### 13. Conclusion et perspectives
- Résultats au regard de la triade CIA ; perspectives : Ansible, HTTPS, GOVERN (politique de sécurité), post-quantique (FIPS 203/204/205), SASE.

### Annexes
- A. Matrice MITRE ATT&CK des tests (T1046 Network Service Discovery ; T1110 Brute Force ; T1190 Exploit Public-Facing Application ; T1566 Phishing pour la démo MARKET, à titre de simulation).
- B. Matrice de flux finale (après corrections de section 3).
- C. Registre des décisions D001–D047 (résumé).
- D. Plan d'adressage.
- E. Commandes de vérification (une par test).
- F. Index des preuves réellement présentes (après correction de B1–B7).
- G. Glossaire : CIA, CARP, pfsync, SD-WAN, SLA, IPS/IDS, WAF, CRS, SOC, SIEM, SOAR, ZTNA, SASE, DMZ, NAT-T, DPD, PSK, IKEv2, ESP, MTTD, MTTR, RTO, RPO, ADR.
- H. Bibliographie (référentiels cités, avec version et date vérifiées).

---

## 7. Matrice de couverture (test → référentiels)

| Test | NIST CSF 2.0 | CIS v8 | OWASP / CWE | MITRE ATT&CK | Triade CIA |
|---|---|---|---|---|---|
| T1 tunnels IPsec | PR.DS-02 (données en transit) | 12 (infrastructure réseau) | — | — | C, I |
| T2 failover < 5 s | PR.IR-03 (résilience) | 12 | — | — | A |
| T3 SD-WAN SLA | PR.IR-03 | 12 | — | — | A |
| T4 CARP ≤ 5 paquets | PR.IR-03 | 12 | — | — | A |
| T5 cloud via tunnel | PR.DS-02, ID.AM (inventaire) | 1, 12 | — | — | C, A |
| T6 Nmap → IPS + alerte | DE.CM-01 (surveillance réseau), DE.AE-02 | 13 | — | T1046 | A, I |
| T7 brute force → alerte + blocage | PR.AA (accès), DE.AE-02, RS.MI-01 (endiguement) | 5, 6, 8 | A07 ; CWE-307 | T1110 | C, A |
| T8 SQLi → WAF + alerte | PR.PS (sécurité des plateformes), DE.CM | 16 | A03 ; CWE-89 | T1190 | C, I |
| T8 XSS | idem | 16 | A03 ; CWE-79 | T1190 | I |
| Open redirect | PR.PS | 16 | A01 ; CWE-601 | T1566 (hameçonnage, simulation) | I |
| T9 DMZ → LAN refusé | PR.IR-01 (réseaux protégés) | 12, 13 | — | — | C, I |
| T10 lecture seule | PR.AA-05 (moindre privilège) | 6 | A01 | — | I |
| T11 WireGuard nomade | PR.AA, PR.DS-02 | 12, 6 | — | — | C |

---

## 8. Actions avant rendu (ordre proposé)

1. **Niama** : restaurer les captures T4, T9, T10, HA, antivirus (ou les retirer des références), et confirmer les valeurs de sondes SD-WAN sur FG-HQ.
2. **Meriem** : corriger `?id=1` → `?ref=1` (B6) ; enregistrer la capture T8 (82 × 403) et l'export des alertes ; écrire ce qui manque pour T8 (942xxx).
3. **Meriem** : refaire ou documenter la preuve « retour WAN1 » (T2) et une capture pendant la dégradation (T3) ; renommer les doublons `w3-46`.
4. **Meriem** : vérifier la règle `custom-open-redirect.conf` sur la VM (section 3) et corriger le dépôt ou la VM.
5. **Meriem** : nettoyer `testuser-t7` (D045) ; supprimer les règles TEMP OPNsense ; retirer `TLSv1 TLSv1.1` de `nginx.conf`.
6. **Les deux** : flouter le numéro de série (`w1-01`), l'identifiant Wazuh (`T6-03`, `T7-02`), l'IP domicile (T5) ; ajouter `tests/results/T5/` et `T8/`.
7. **Les deux** : intégrer les 51 captures non citées et corriger les 104 références cassées ; committer le ratelimit et ce document.
8. **Les deux** : corriger `cloud/README.md` (l. 60, 64), les versions de l'architecture PDF, le lien `machine1/hq-relay/`, et choisir un seul `.docx`.
9. Rédiger le chapitre « État de l'art » (section 2 de ce plan) et l'analyse de risques (section 3).
