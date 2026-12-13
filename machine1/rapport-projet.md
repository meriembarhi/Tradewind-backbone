# Rapport de projet — Machine 1 (siège) — Semaine 2

**Projet :** Tradewind-backbone — infrastructure WAN hybride sécurisée (SD-WAN FortiGate + OPNsense, haute disponibilité, SOC)
**Auteure :** Niama (Membre 1) — Machine 1 : siège (HQ)
**Période couverte :** semaine 2 (30/11 → 07/12/2026), mise à jour en continu jusqu'à la fin du projet
**But de ce document :** expliquer *ce qui a été fait*, *pourquoi*, *comment ça marche* et *comment le prouver*, tâche par tâche, pour être capable de tout réexpliquer à l'oral (jury, binôme).

> Aucun secret dans ce document : les clés partagées (PSK) sont notées `<PSK_...>`, les vraies valeurs restent dans `C:\ISO\lab-passwords.txt` (hors Git, décision D025).

---

## Sommaire

0. Rappel du contexte : à quoi sert la semaine 2
1. Tâche 1 — Restes de la semaine 1 (liens WAN, licence)
2. Tâche 2 — Tunnels IPsec siège ↔ Branche 1 (A1-WAN1 / A1-WAN2)
3. Tâche 3 — Routage FG-HQ ↔ FW-HQ (réseau de transit)
4. Tâche 4 — Tunnels IPsec siège ↔ Branche 2 (B2-WAN1 / B2-WAN2) avec NAT-T
5. Tâche 5 — SD-WAN sur FG-HQ (zones, sondes SLA, règles)
6. Tâche 6 — Haute disponibilité FW-HQ-01 / FW-HQ-02 (CARP + pfsync) et test T4
7. Tâche 7 — Contrôle des tests T2 / T3 (bascule et dégradation)
8. Tâche 8 — Fin de semaine (exports, snapshots, Git)
9. Sécurité du siège : matrice de flux et comptes d'administration (début semaine 3)
10. Tableau des difficultés rencontrées (symptôme → cause → solution)
11. Questions qu'on peut me poser (et réponses)
12. Glossaire

Légende des statuts : ✅ terminé · 🔄 en cours · ⏸ reporté / en attente · ⬜ pas commencé

---

## 0. Rappel du contexte : à quoi sert la semaine 2

### L'architecture en une phrase
Tradewind a **un siège** (chez moi, Machine 1) et **deux branches** (chez Meriem, Machine 2). Chaque site a **deux accès Internet** : WAN1 (fibre, réseau 203.0.113.0/24) et WAN2 (4G, réseau 198.51.100.0/24). Les sites doivent communiquer **de façon chiffrée** (IPsec), **continuer à fonctionner si un lien tombe** (SD-WAN) et **si un pare-feu tombe** (haute disponibilité).

### Le siège est en deux étages (décision D030)
| Étage | Équipement | Rôle |
|---|---|---|
| Bord (edge) | **FG-HQ** (FortiGate) | parle à Internet et aux branches : tunnels IPsec, SD-WAN, NAT vers Internet |
| Intérieur | **FW-HQ-01 / FW-HQ-02** (OPNsense) | protège les zones internes (USERS 10.1.10.0/24, SERVERS 10.1.20.0/24, DMZ 10.1.30.0/24) et assure la haute disponibilité |

**Pourquoi deux étages ?** La licence gratuite FortiGate ne permet que **3 interfaces, 3 politiques, 3 routes**, un chiffrement faible (DES) et **pas de cluster HA**. Un seul FortiGate ne pouvait pas porter toutes les zones du siège. On a donc mis FortiGate là où il est indispensable (VPN + SD-WAN, exigés par le cahier des charges) et OPNsense (gratuit, sans limite) pour l'intérieur et la haute disponibilité.

Les deux étages sont reliés par un petit réseau de **transit 10.1.0.0/29** : FG-HQ = 10.1.0.1 (port3), FW-HQ-01 = 10.1.0.2, FW-HQ-02 = 10.1.0.3, et plus tard une adresse virtuelle partagée 10.1.0.4.

### Comment mes VM parlent à celles de Meriem
Nos deux PC sont dans des lieux différents. Les réseaux WAN1 et WAN2 sont « prolongés » d'un PC à l'autre par **ZeroTier** (un réseau virtuel par Internet). Sur ma machine, la VM **ZT-BRIDGE** fait le pont : elle relie mon VMnet2 (WAN1) et mon VMnet3 (WAN2) au routeur Internet de Meriem (**INET-RTR**, 203.0.113.1 / 198.51.100.1), en encapsulant chaque WAN dans un VXLAN (vxlan10 = WAN1, vxlan20 = WAN2, décision D037). Pour mes VM, c'est comme si un câble les reliait au routeur de Meriem.

👉 **Conséquence importante** : ce « câble » passe par Internet et par des VM imbriquées ; sa latence **varie selon la charge des machines** (≈ 450–550 ms mesurés le 07/12, ≈ 15–80 ms le 08/12 avec un lien ZeroTier direct à 14 ms). Ça a eu un impact direct sur le réglage du SD-WAN (tâche 5).

### Objectifs de la semaine 2 (jalon du cahier des charges)
- **T1** : tous les tunnels IPsec sont up.
- **T2** : on coupe WAN1 pendant un ping → bascule automatique en moins de 5 s.
- **T3** : on dégrade WAN1 (latence/perte) → le SD-WAN choisit le lien qui respecte le SLA.
- **T4** : on éteint FW-HQ-01 → au plus 5 paquets perdus (FW-HQ-02 prend le relais).

---

## 1. Tâche 1 — Restes de la semaine 1 — 🔄

### Ce qu'il fallait faire
1. Vérifier que **WAN2** fonctionne (FG-HQ port2 198.51.100.10 ↔ INET-RTR 198.51.100.1).
2. Donner l'accès Internet à FW-HQ-01 à travers FG-HQ.
3. Test de redémarrage : redémarrer ZT-BRIDGE → les WAN reviennent seuls. Snapshots `vxlan-ok`.
4. Vérifier la licence FortiGate.

### Pourquoi c'est important
Tout le reste de la semaine repose dessus : **sans les deux WAN, pas de deuxième tunnel, pas de bascule, pas de SD-WAN.** Et la licence est un piège connu (D026) : si elle passe en « Invalid », le FortiGate jette le trafic **sans aucun message d'erreur**.

### Ce qui a été fait et constaté (07/12)
| Vérification | Commande (sur FG-HQ) | Résultat |
|---|---|---|
| WAN1 | `execute ping 203.0.113.1` | ✅ 5/5 (07/12, 08/12) |
| WAN2 | `execute ping 198.51.100.1` | ✅ 5/5 (07/12, 08/12) |
| FG-A1 sur les deux WAN | `execute ping 203.0.113.20` / `198.51.100.20` | ✅ |
| Licence | `get system status \| grep -i license` | ✅ `License Status: Valid` (07/12 et 08/12) |

### État du pont ZeroTier (08/12) — et où se perd la latence
Vérifications sur ZT-BRIDGE (`ip -br addr`, `bridge link`, `zerotier-cli listnetworks`) : ponts `br-wan1` / `br-wan2` UP **sans IPv4** (pur niveau 2), `ztpp6nv6bo` en 10.139.151.2/24, `ens33`+`vxlan10` → br-wan1 et `ens34`+`vxlan20` → br-wan2 en *forwarding*, réseau `tradewind-wan` OK.

`zerotier-cli peers` montre le type de lien entre les deux PC :
- **DIRECT** = les deux PC se parlent directement (pair à pair) ;
- **RELAY** = ZeroTier n'arrive pas à traverser les NAT des box, le trafic passe par ses serveurs → latence élevée.
Résultat : INET-RTR en **DIRECT, 55 ms**. Le lien n'est pas relayé.

Mesure comparative (méthode : on mesure chaque couche séparément pour isoler le problème) :
| Chemin | min / moy / max | Lecture |
|---|---|---|
| ZT-BRIDGE → 10.139.151.1 (ZeroTier seul) | 10 / 14 / 18 ms | Internet + ZeroTier sont rapides et stables |
| FG-HQ → 203.0.113.1 (port1 → pont → VXLAN → ZeroTier → INET-RTR) | 13 / 79 / 191 ms | la plupart des pings ~15 ms, quelques pics |
| Le 07/12 (même chemin) | 398 / 550 / 681 ms | conjoncturel : PC/VM chargés ce jour-là |

Conclusion : la latence élevée du 07/12 n'était pas due à ZeroTier mais à la **charge des machines** (VM imbriquées, VMware). Les pics viennent des VM, pas d'Internet. Leçon : **mesurer couche par couche** avant de conclure.

**Figure — ZT-BRIDGE : ponts br-wan1/br-wan2 sans IP, VXLAN en forwarding, réseau ZeroTier OK**

![ZT-BRIDGE : ponts br-wan1/br-wan2 sans IP, VXLAN en forwarding, réseau ZeroTier OK](../docs/report/img/w2-03-zt-bridge-avant-reboot.png)

**Figure — ZT-BRIDGE : lien ZeroTier DIRECT vers INET-RTR (55 ms)**

![ZT-BRIDGE : lien ZeroTier DIRECT vers INET-RTR (55 ms)](../docs/report/img/w2-04-zt-bridge-peers.png)

**Figure — Latence mesurée couche par couche : ZeroTier seul vs chemin WAN1 complet**

![Latence mesurée couche par couche : ZeroTier seul vs chemin WAN1 complet](../docs/report/img/w2-04b-latence-zt-vs-wan1.png)

### Test de redémarrage de ZT-BRIDGE (08/12) — ✅
**Pourquoi :** si le pont ne revient pas seul après un redémarrage (coupure, PC éteint, jour de la démo), tout le labo est coupé entre les deux machines.
**Comment c'est automatisé :** au démarrage, le service systemd `zt-bridge` (type *oneshot*, lancé après `zerotier-one` et `networking`) exécute `/usr/local/sbin/zt-bridge.sh`, qui : attend l'interface ZeroTier (jusqu'à 60 s), pose l'IP 10.139.151.2, inscrit en dur la MAC d'INET-RTR (`ip neigh replace … PERMANENT`, car l'ARP ne traverse pas ZeroTier entre ces IP), crée `vxlan10` / `vxlan20` (UDP 4789) et les branche dans `br-wan1` / `br-wan2`.
**Résultat après `sudo reboot` :** service `active (exited)`, `status=0/SUCCESS` ; ponts et VXLAN reconstruits en *forwarding* ; MAC d'INET-RTR `PERMANENT` ; ping 10.139.151.1 5/5 (11 / 14 / 20 ms) — **sans aucune intervention**.

Puis, sans toucher à rien : pings FG-HQ → 203.0.113.1 et 198.51.100.1 OK, pings retour de Meriem OK. Meriem a fait le même test en redémarrant **INET-RTR** : les deux WAN sont revenus seuls. Snapshots **`vxlan-ok`** sur ZT-BRIDGE et INET-RTR. ✅

### Réveil du WAN en session commune (12/12) — ✅
Après plusieurs jours sans WAN, toute la chaîne est rallumée et vérifiée couche par couche : le lien, puis les sondes, les routes, les tunnels, Internet et les branches. La licence de FG-HQ est toujours **valide**, et les deux passerelles d'INET-RTR répondent sans perte. La latence moyenne est maintenant d'environ **17 ms** sur WAN1 et WAN2, contre 79 ms le 08/12 et environ 500 ms le 07/12. Cela confirme que les fortes latences du début venaient de la charge des machines, et non du lien ZeroTier.

**Figure — FG-HQ : licence valide et pings WAN1 / WAN2 lors du réveil du WAN**

![j1](../docs/report/img/w2-69-fg-hq-licence-wan-j1.png)

**Accès Internet de FW-HQ-01 (1.4) — ✅.** Une fois les sondes vivantes, FG-HQ a de nouveau une route par défaut. FW-HQ-01 pingue alors 8.8.8.8 depuis son adresse de transit **10.1.0.2**. Ce paquet passe par FG-HQ (10.1.0.1), qui le traduit (NAT) vers son adresse WAN : la politique 1 *HQ-to-INET* accepte en effet HQ-NETS (10.1.0.0/16) vers Internet.

**Figure — FW-HQ-01 : ping vers Internet depuis l'adresse de transit 10.1.0.2**

![fwping](../docs/report/img/w2-74-fw-hq-01-ping-internet-j1.png)

### À retenir pour l'oral
- `execute ping` est le ping **du FortiGate lui-même**. C'est le premier outil de diagnostic : on teste toujours **de la couche la plus basse vers la plus haute** (lien → tunnel → trafic des machines).
- La licence d'essai FortiGate a besoin de contacter Fortinet régulièrement ; sinon elle devient invalide et bloque tout (D026). D'où la vérification systématique avant chaque grosse manipulation.

---

## 2. Tâche 2 — Tunnels IPsec siège ↔ Branche 1 (A1-WAN1 / A1-WAN2) — ✅

### Le concept : qu'est-ce qu'un tunnel IPsec ?
Les sites communiquent à travers Internet, qui n'est pas sûr (on peut lire ou modifier les paquets). **IPsec** crée un **tunnel chiffré** : les paquets entre les réseaux internes (par ex. 10.1.20.10 au siège → 10.2.10.100 en branche 1) sont **chiffrés, signés et emballés** dans des paquets qui voyagent entre les adresses publiques (203.0.113.10 → 203.0.113.20). Personne sur le chemin ne voit les adresses internes ni le contenu.

### Comment se monte un tunnel : les deux phases
**Phase 1 — IKE (Internet Key Exchange)** : les deux pare-feux se parlent sur **UDP 500** pour :
1. se mettre d'accord sur les algorithmes (chiffrement, intégrité, groupe Diffie-Hellman) ;
2. créer une clé secrète commune grâce à **Diffie-Hellman** (chacun calcule la même clé sans jamais l'envoyer) ;
3. **s'authentifier** mutuellement avec la clé partagée (**PSK**) : si les PSK diffèrent → `AUTHENTICATION_FAILED`.
Résultat : un canal de contrôle sécurisé (« IKE SA »).

**Phase 2 — IPsec / ESP** : dans ce canal, ils négocient les **SA IPsec** = les clés qui chiffrent vraiment les données, **une par sens** (envoi / réception). Ils s'accordent aussi sur **ce qui a le droit de passer** dans le tunnel : les **sélecteurs** (réseaux source/destination). Les données voyagent ensuite en **ESP** (protocole IP 50, ou UDP 4500 avec NAT-T).

### Les paramètres choisis et pourquoi
| Paramètre | Valeur | Pourquoi |
|---|---|---|
| Version IKE | **IKEv2** | plus moderne, plus robuste et plus rapide qu'IKEv1 |
| Chiffrement / intégrité | **des-sha256** | la licence d'essai n'autorise **que DES** (faible) ; SHA-256 garantit l'intégrité. Limite de labo documentée — en production : AES-256 |
| Groupe DH | **14** (2048 bits) | niveau de sécurité correct pour l'échange de clés |
| Durée de vie phase 1 / phase 2 | **28800 s / 3600 s** | les clés sont renouvelées automatiquement (8 h / 1 h) : si une clé est cassée, elle ne sert pas longtemps |
| **DPD** (Dead Peer Detection) | on-idle, 10 s | si le tunnel est silencieux, FG-HQ envoie un « tu es là ? » ; sans réponse, il déclare le pair mort et relance le tunnel |
| NAT-T | **désactivé** pour A1 | FG-A1 a une vraie adresse publique, pas de NAT entre les deux |
| `peertype any` | | accepte l'identité envoyée par le pair (son adresse IP) |
| PFS (DH en phase 2) | 14 | chaque renouvellement de clé phase 2 refait un Diffie-Hellman : une clé volée ne permet pas de déchiffrer les anciennes ni les suivantes |

### Route-based : un tunnel = une interface
Sur FortiGate, chaque tunnel devient une **interface virtuelle** (A1-WAN1, A1-WAN2). On décide de ce qui y entre **avec le routage** (routes, SD-WAN), comme pour une vraie carte réseau. C'est ce qui permet au SD-WAN de choisir entre deux tunnels. Les sélecteurs de phase 2 sont donc larges (0.0.0.0/0) : c'est la table de routage qui filtre.

**Deux tunnels par branche** : un sur WAN1 (port1), un sur WAN2 (port2). Si WAN1 tombe, le tunnel WAN2 prend le relais (bascule SD-WAN, test T2).

| | A1-WAN1 | A1-WAN2 |
|---|---|---|
| Interface FG-HQ | port1 203.0.113.10 | port2 198.51.100.10 |
| Pair (FG-A1) | 203.0.113.20 | 198.51.100.20 |
| IP de tunnel FG-HQ / FG-A1 | 10.255.1.1 / 10.255.1.2 | 10.255.1.5 / 10.255.1.6 |
| PSK | `<PSK_HQ_A1_WAN1>` | `<PSK_HQ_A1_WAN2>` |

### Configuration (résumé)
```
config vpn ipsec phase1-interface
  edit "A1-WAN1"
    set interface "port1"
    set ike-version 2
    set peertype any
    set net-device disable
    set proposal des-sha256
    set dhgrp 14
    set remote-gw 203.0.113.20
    set psksecret <PSK_HQ_A1_WAN1>
    set dpd on-idle
    set dpd-retryinterval 10
    set nattraversal disable
    set keylife 28800
  next
  (idem "A1-WAN2" sur port2 vers 198.51.100.20)
end
config vpn ipsec phase2-interface
  edit "A1-WAN1"
    set phase1name "A1-WAN1"
    set proposal des-sha256
    set dhgrp 14
    set keylifeseconds 3600
    set auto-negotiate enable
  next
  (idem "A1-WAN2")
end
```
`auto-negotiate enable` : le tunnel se monte tout seul, sans attendre du trafic.

### Les adresses des interfaces tunnel (corrigées le 07/12)
```
config system interface
  edit "A1-WAN1"
    set ip 10.255.1.1 255.255.255.255
    set remote-ip 10.255.1.2 255.255.255.252
    set allowaccess ping
  next
  edit "A1-WAN2"
    set ip 10.255.1.5 255.255.255.255
    set remote-ip 10.255.1.6 255.255.255.252
    set allowaccess ping
  next
end
```
- `ip` /32 : l'adresse de FG-HQ dans le tunnel (une seule adresse, convention FortiGate).
- `remote-ip` /30 : l'adresse de FG-A1 en face ; le masque /30 crée **automatiquement la route** « 10.255.1.0/30 → A1-WAN1 ». Sans elle, FG-HQ ne sait pas que 10.255.1.2 est au bout du tunnel.
- `allowaccess ping` : FG-HQ répond aux pings reçus par le tunnel (utile pour les tests et les sondes SD-WAN de FG-A1).

### Ce qui s'est passé (voir aussi la difficulté n°1)
- 30/11 : tunnels montés avec Meriem.
- 07/12 : vérification → **phases 1 et 2 OK mais aucun paquet de données** (`rx/tx 0/0`). Cause : les interfaces tunnel **n'avaient pas d'adresse IP** (étape jamais appliquée). Corrigé → pings 5/5 dans les deux tunnels. **T1 validé pour la Branche 1.**

### Comment on prouve (méthode à réutiliser)
| Niveau | Commande | Ce qu'on regarde |
|---|---|---|
| Phase 1 | `diagnose vpn ike gateway list` | `status: established`, `proposal: des-sha256`, adresses `:500`, compteurs DPD qui avancent |
| Phase 2 | `diagnose vpn tunnel list` | `sa=1`, lignes `enc` / `dec` avec `esp=des` (⚠️ contient des clés → flouter) |
| Synthèse | `get vpn ipsec tunnel summary` | `selectors(total,up): 1/1`, compteurs `rx/tx` |
| Données | `execute ping-options source 10.255.1.1` puis `execute ping 10.255.1.2` | 5/5 et compteurs qui augmentent |

**Pourquoi forcer la source du ping ?** Sans `ping-options source`, FG-HQ choisirait l'adresse de l'interface de sortie et le ping pourrait passer à côté du tunnel. En partant de 10.255.1.1, le paquet est forcément chiffré dans A1-WAN1 et la réponse revient par le même chemin : on teste les **deux sens**.

**Lecture d'un détail** : dans `diagnose vpn ike gateway list`, `direction: initiator` = FG-HQ a lancé la négociation ; `responder` = c'est FG-A1. Les deux sont normaux. Les compteurs DPD sont en hexadécimal (`0x2a` = 42).

---

## 3. Tâche 3 — Routage FG-HQ ↔ FW-HQ (transit 10.1.0.0/29) — ✅

### Le concept : le routage et la « route la plus précise »
Un routeur choisit où envoyer un paquet en cherchant dans sa table **la route la plus spécifique** (le masque le plus long) qui contient la destination. Exemple : pour 10.1.20.10, une route 10.1.0.0/16 gagne contre 10.0.0.0/12, qui gagne contre 0.0.0.0/0 (route par défaut).

### Ce qui est en place sur FG-HQ (après SD-WAN, 07/12)
| Route | Vers | Rôle |
|---|---|---|
| 0.0.0.0/0 | zone SD-WAN **ZN-INET** | tout ce qui n'est pas connu → Internet par WAN1 ou WAN2 |
| 10.1.0.0/16 | **10.1.0.2** via port3 (FW-HQ-01) | tous les réseaux internes du siège sont derrière OPNsense |
| 10.0.0.0/12 | zone SD-WAN **ZN-VPN** | les branches (10.2, 10.3) et plus tard le cloud (10.10) passent par les tunnels |

**Pourquoi 10.0.0.0/12 ?** Ce masque couvre 10.0.0.0 → 10.15.255.255, donc 10.2/16, 10.3/16 et 10.10/16 en **une seule route** (on n'en a que 3). 10.1/16 est aussi dedans, mais la route 10.1.0.0/16 est plus précise → le trafic du siège reste au siège.

### Pas de NAT entre le siège et les branches (D030)
Entre sites, on garde les **vraies adresses** (10.1.x ↔ 10.2.x) : c'est nécessaire pour savoir qui parle à qui (journaux, Wazuh) et pour que les règles de pare-feu par adresse fonctionnent. Le NAT ne sert que vers Internet.

### FG-HQ pointe vers l'adresse virtuelle 10.1.0.4 (12/12) — ✅
**Pourquoi :** la route de FG-HQ vers le siège passait par **10.1.0.2**, l'adresse **propre** de FW-HQ-01. Si FW-HQ-01 tombait, FG-HQ aurait continué d'envoyer tout le trafic Internet / branches / cloud vers une machine éteinte, même avec FW-HQ-02 devenu MASTER. On la remplace par la **VIP CARP de transit 10.1.0.4**, toujours portée par le pare-feu actif.

```
config router static
  edit 2
    set gateway 10.1.0.4
  next
end
```
On ne change que la passerelle (même destination 10.1.0.0/16, même sortie port3) : le budget licence reste à 3 routes.

**Figure — FG-HQ avant : route 10.1.0.0/16 vers 10.1.0.2 (FW-HQ-01 seul)**

![FG-HQ avant : route 10.1.0.0/16 vers 10.1.0.2 (FW-HQ-01 seul)](../docs/report/img/w2-40-fg-hq-route-avant.png)

**Figure — FG-HQ après : route 10.1.0.0/16 via la VIP 10.1.0.4**

![FG-HQ après : route 10.1.0.0/16 via la VIP 10.1.0.4](../docs/report/img/w2-40b-fg-hq-route-vers-vip.png)

**Preuves :**
- `execute ping 10.1.10.129` (PC-HQ) depuis FG-HQ : 5/5, **ttl=63** (Linux répond avec 64 ; 63 = un routeur traversé, le pare-feu MASTER) ;
- `diagnose ip arp list | grep 10.1.0.4` : **10.1.0.4 → 00:00:5e:00:01:04**, l'adresse MAC **virtuelle** du VHID 4 : FG-HQ ne connaît plus la carte réelle de FW-HQ-01, mais l'adresse de la paire ;
- depuis PC-HQ, `ping 10.1.0.1` : 4/4, **ttl=254** (FortiGate répond avec 255) → le chemin USERS → TRANSIT → FG-HQ fonctionne dans les deux sens.

**Figure — FG-HQ joint PC-HQ et a appris la MAC virtuelle CARP de la VIP de transit (00:00:5e:00:01:04)**

![FG-HQ joint PC-HQ et a appris la MAC virtuelle CARP de la VIP de transit (00:00:5e:00:01:04)](../docs/report/img/w2-40c-fg-hq-ping-arp-vip.png)

**Figure — PC-HQ joint FG-HQ à travers le pare-feu et le réseau de transit**

![PC-HQ joint FG-HQ à travers le pare-feu et le réseau de transit](../docs/report/img/w2-41-pc-hq-ping-fg-hq-transit.png)

### Test de bout en bout vers les branches (12/12) — ✅
Avec le WAN rallumé, un vrai poste du siège joint les deux branches : PC-HQ → FW-HQ → FG-HQ → tunnel → branche. Les pings de Meriem, depuis PC-A1 et PC-A2 vers SRV-AD, réussissent aussi : la communication fonctionne **dans les deux sens**, sans NAT entre les sites.

Le **TTL** des réponses permet de compter les routeurs traversés au retour :
- **10.2.10.1 (FG-A1), TTL 253** : un FortiGate répond avec un TTL de départ de 255. FG-HQ puis FW-HQ le décrémentent, ce qui donne 253. Les deux FortiGate sont directement reliés par le tunnel A1.
- **10.3.10.1 (OPNsense branche 2), TTL 61** : OPNsense répond avec un TTL de départ de 64. VPN-B2, FG-HQ et FW-HQ le décrémentent, ce qui donne 61. On voit ainsi le saut supplémentaire de VPN-B2, qui termine le tunnel derrière l'OPNsense de la branche 2 (D040).

**Figure — PC-HQ : pings vers la Branche 1 (FG-A1) et la Branche 2 (OPNsense) à travers les tunnels**

![branches](../docs/report/img/w2-75-pc-hq-ping-branches-j1.png)

---

## 4. Tâche 4 — Tunnels IPsec siège ↔ Branche 2 (B2-WAN1 / B2-WAN2) — 🔄 (B2-WAN1 ✅)

### Ce qui est différent pour la Branche 2 (plan B, décisions D039/D040)
En branche 2, le pare-feu est **OPNsense** (adresse publique 203.0.113.30). L'IPsec entre FortiGate (avec la licence d'essai DES) et OPNsense n'a pas fonctionné, donc le tunnel ne se termine **pas** sur OPNsense mais sur une petite VM Debian **VPN-B2** (strongSwan, 10.3.0.2) **derrière** OPNsense. OPNsense redirige vers elle les ports IPsec (UDP 500 et 4500).

```
FG-HQ 203.0.113.10 ──Internet──> OPNsense 203.0.113.30 ──(redirection UDP 500/4500)──> VPN-B2 10.3.0.2
```

### Le concept clé : NAT-T (NAT Traversal)
IPsec chiffre les données dans le protocole **ESP** (protocole IP n°50), qui n'a **pas de numéro de port**. Or un équipement qui fait du NAT (ici OPNsense) a besoin de ports pour savoir à qui renvoyer les paquets. Résultat : l'ESP « nu » ne traverse pas un NAT.

**NAT-T** règle ça : pendant la phase 1, les deux côtés **détectent** qu'il y a un NAT entre eux, puis emballent tout (IKE et ESP) dans de l'**UDP port 4500**. L'UDP a des ports → le NAT sait le traiter.

👉 C'est pour ça que `set nattraversal enable` est **obligatoire** pour B2, alors qu'il est désactivé pour A1.
👉 **Preuve dans le résumé** : `'B2-WAN1' 203.0.113.30:4500` — le **:4500** montre que NAT-T est actif (pour A1 on voit `:0`).

### Paramètres
| | B2-WAN1 | B2-WAN2 |
|---|---|---|
| Interface FG-HQ | port1 203.0.113.10 | port2 198.51.100.10 |
| Pair | 203.0.113.30 (OPNsense) | 203.0.113.30 |
| PSK | `<PSK_HQ_B2_WAN1>` | `<PSK_HQ_B2_WAN2>` |
| Phase 1 | IKEv2, des-sha256, DH 14, 28800 s, DPD 10 s, **NAT-T on** | idem |
| Phase 2 | des-sha256, PFS 14, 3600 s, **10.1.0.0/16 ↔ 10.3.0.0/16** | idem |

**Pourquoi des sélecteurs précis (10.1/16 ↔ 10.3/16) au lieu de 0.0.0.0/0 ?** strongSwan, en face, est configuré en mode « par politique » : il n'accepte que ces réseaux-là. Les sélecteurs doivent être **identiques des deux côtés**, sinon erreur `TS_UNACCEPTABLE` (Traffic Selectors unacceptable).

**`peertype any`** : VPN-B2 est caché derrière OPNsense et s'annonce avec l'adresse 203.0.113.30 ; FG-HQ accepte cette identité.

### Configuration appliquée (07/12)
```
config vpn ipsec phase1-interface
  edit "B2-WAN1"
    set interface "port1"
    set ike-version 2
    set peertype any
    set net-device disable
    set proposal des-sha256
    set dhgrp 14
    set remote-gw 203.0.113.30
    set psksecret <PSK_HQ_B2_WAN1>
    set dpd on-idle
    set dpd-retryinterval 10
    set nattraversal enable
    set keylife 28800
  next
  (idem "B2-WAN2" sur port2)
end
config vpn ipsec phase2-interface
  edit "B2-WAN1"
    set phase1name "B2-WAN1"
    set proposal des-sha256
    set dhgrp 14
    set keylifeseconds 3600
    set auto-negotiate enable
    set src-subnet 10.1.0.0 255.255.0.0
    set dst-subnet 10.3.0.0 255.255.0.0
  next
  (idem "B2-WAN2")
end
config firewall address
  edit "B2-NETS"
    set subnet 10.3.0.0 255.255.0.0
  next
end
```
Un **objet d'adresse** (`B2-NETS`) est un nom donné à un réseau : les politiques utilisent des noms, plus lisibles et modifiables à un seul endroit.

Une route de test « 10.3.0.0/16 → B2-WAN1 » a été ajoutée, puis remplacée par le SD-WAN (tâche 5).

### Résultat
```
'B2-WAN1' 203.0.113.30:4500  selectors(total,up): 1/1  rx(pkt,err): 12/0  tx(pkt,err): 12/2
'B2-WAN2' 203.0.113.30:0     selectors(total,up): 1/0
```
- **B2-WAN1 up**, NAT-T actif, données qui passent ; `ping` 10.1.0.1 → 10.3.0.1 (OPNsense branche 2) OK. **T1 validé pour B2-WAN1.**
- `tx err 2` : deux paquets envoyés **pendant** la négociation, avant que le tunnel existe. Normal, le compteur ne bouge plus ensuite.

### Pourquoi B2-WAN2 reste down (c'est voulu)
1. **Actif / passif par conception** : strongSwan n'a **qu'une seule connexion** vers le siège avec les mêmes réseaux. Il ne peut avoir qu'un tunnel actif à la fois. B2-WAN2 est le **secours** : il monte quand WAN1 tombe.
2. Avant le SD-WAN, FG-HQ n'avait pas de route vers 203.0.113.30 **par port2**.
3. Côté OPNsense, la redirection n'accepte que les adresses listées dans l'alias `FG_HQ_WAN` : il doit contenir **198.51.100.10** (à vérifier par Meriem).
→ B2-WAN2 sera testé avec la bascule (T2).

### Remarque honnête : le ping de test ne prouvait pas tout
Le ping 10.1.0.1 → 10.3.0.1 est émis **par le FortiGate lui-même** (trafic « local »), qui n'a pas besoin de politique de pare-feu. En vérifiant les politiques ensuite, on a vu qu'**aucune politique ne laissait passer le trafic siège → branches** (l'ajout `append` sur la politique 1 n'avait pas été pris car sa destination était « all »). Un vrai PC du siège aurait été bloqué. Corrigé par les nouvelles politiques de la tâche 5.
👉 Leçon : **un test depuis le pare-feu ne remplace pas un test depuis un vrai poste.**

### Côté Meriem (pour comprendre l'ensemble)
Sur VPN-B2 : `sudo swanctl --list-sas` doit montrer `ESTABLISHED` (phase 1) et `hq-nets INSTALLED` (phase 2). Sur OPNsense : *Firewall → Log Files → Live View* montre les paquets UDP 500/4500 venant de 203.0.113.10 redirigés vers 10.3.0.2.

---

## 5. Tâche 5 — SD-WAN sur FG-HQ — 🔄 (configuré, sondes en cours de calibrage)

### Le concept : pourquoi le SD-WAN ?
**Sans SD-WAN**, les routes sont **fixes** : « Internet → port1 », « Branche 2 → B2-WAN1 ». Si WAN1 tombe ou devient très lent, **rien ne change** : le trafic continue d'aller dans un lien mort.

**Avec le SD-WAN** (Software-Defined WAN) :
1. on **regroupe** les liens équivalents dans des **zones** ;
2. le FortiGate **mesure en permanence** la qualité de chaque lien (**sondes SLA**) ;
3. des **règles** choisissent, pour chaque type de trafic, le lien qui **respecte la qualité exigée**.
→ bascule **automatique** en cas de panne (T2) ou de dégradation (T3).

C'est le cœur des exigences EF2 à EF5 du cahier des charges.

### Les éléments du SD-WAN
**1. Les membres et les zones**
| Membre | Interface | Zone | Passerelle |
|---|---|---|---|
| 1 | port1 (WAN1) | **ZN-INET** | 203.0.113.1 |
| 2 | port2 (WAN2) | ZN-INET | 198.51.100.1 |
| 3 | A1-WAN1 | **ZN-VPN** | — (tunnel) |
| 4 | A1-WAN2 | ZN-VPN | — |
| 5 | B2-WAN1 | ZN-VPN | — |
| 6 | B2-WAN2 | ZN-VPN | — |

Une **zone** se comporte comme une seule interface dans les routes et les politiques. La **passerelle** de port1/port2 est indispensable : c'est elle qui crée une route par défaut **sur chacun des deux WAN** (c'est aussi ce qui permettra à B2-WAN2 de sortir par port2).

**2. Les sondes SLA (health-checks)**
Une sonde envoie un ping régulier **par chaque membre** vers une cible et mesure :
- **latence** (temps aller-retour), **gigue** (jitter = variation de la latence), **perte** de paquets.

| Sonde | Cible | Membres | Pourquoi cette cible |
|---|---|---|---|
| SLA_INET | 8.8.8.8 | 1, 2 | un serveur Internet fiable : teste vraiment l'accès Internet |
| SLA_A1 | 10.2.10.1 (LAN de FG-A1) | 3, 4 | teste le tunnel de bout en bout jusqu'à la branche 1 |
| SLA_B2 | 10.3.0.1 (OPNsense branche 2), **source 10.1.0.1** | 5, 6 | les tunnels B2 n'ont pas d'IP : on force une source du siège pour que la sonde corresponde aux sélecteurs 10.1/16 ↔ 10.3/16 |

Réglages de détection :
- `interval` : un ping toutes les X ms ;
- `failtime 3` : le membre est déclaré **mort** après 3 sondes ratées → temps de détection = 3 × intervalle ;
- `recoverytime 5` : il est déclaré **revenu** après 5 sondes réussies (évite le « ping-pong » sur un lien instable) ;
- `probe-timeout` : temps d'attente maximal d'une réponse ;
- bloc `sla` : seuils de qualité (latence, gigue, perte). Un membre **vivant mais hors seuils** a `sla_map=0x0` ; dans les seuils `sla_map=0x1`.

**3. Les règles (services)** — lues **de haut en bas**, la première qui correspond gagne
| # | Règle | Trafic | Mode | Choix |
|---|---|---|---|---|
| 1 | VOIP-TO-A1 | UDP 5060-5061 vers 10.2.10.0/24 | `priority` + `link-cost-factor latency` | le tunnel A1 avec la **latence la plus basse** maintenant (la voix supporte mal le retard) |
| 2 | DATA-TO-A1 | tout vers 10.2.10.0/24 | `sla` | le **premier membre de la liste** qui respecte le SLA : A1-WAN1, sinon A1-WAN2 |
| 3 | DATA-TO-B2 | tout vers 10.3.0.0/16 | `sla` | B2-WAN1, sinon B2-WAN2 |
| 4 | WEB-INTERNET | tout le reste | `sla` | port1, sinon port2 |
WEB-INTERNET (destination « all ») est **en dernier**, sinon elle avalerait tout.

**4. Routes et politiques sur les zones (budget licence respecté : 3/3 et 3/3)**
| Politique | De → vers | Adresses | Services | NAT |
|---|---|---|---|---|
| 1 HQ-to-INET | port3 → ZN-INET | HQ-NETS → all | HTTP, HTTPS, DNS, NTP, PING | **oui** |
| 2 HQ-to-Branches | port3 → ZN-VPN | HQ-NETS → A1-LAN, B2-NETS | ALL | non |
| 3 Branches-to-HQ | ZN-VPN → port3 | A1-LAN, B2-NETS → HQ-NETS | ALL | non |

- **Pare-feu « deny par défaut »** : tout ce qui n'est pas autorisé par une politique est bloqué. Il n'y a **pas** de politique ZN-VPN → ZN-VPN → une branche **ne peut pas** joindre l'autre (matrice de flux).
- **HQ-to-INET** respecte déjà la matrice de flux (web, DNS, NTP, ping uniquement). Le **NAT** remplace les adresses privées 10.1.x.x par l'adresse publique du WAN (indispensable pour aller sur Internet).
- L'ancienne politique `WAN-to-HQ` (Internet → siège, tout autorisé, reste de la semaine 1) a été **supprimée** : c'était un trou de sécurité. L'accès à la DMZ depuis Internet sera fait proprement en semaine 3 (VIP).

### La contrainte FortiOS qui impose l'ordre des opérations
**Une interface ne peut pas devenir membre SD-WAN tant qu'une route ou une politique la cite.** Il a donc fallu :
1. **snapshot `pre-sdwan`** + sauvegarde texte de la config (`C:\ISO\fg-hq-avant-sdwan.txt`) ;
2. supprimer les 3 anciennes politiques et les routes 1 et 3 (la route 2 vers port3 reste : port3 n'est pas membre, et elle garde la session SSH) ;
3. créer le SD-WAN (zones, membres, sondes, règles) ;
4. recréer routes et politiques **sur les zones**.
Pendant ce temps, Internet et les tunnels sont coupés (prévenir le binôme).

### État avant / après
| | Avant (route fixe) | Après (SD-WAN) |
|---|---|---|
| Routes | défaut → port1 ; 10.1/16 → 10.1.0.2 ; 10.3/16 → B2-WAN1 | défaut → ZN-INET ; 10.1/16 → 10.1.0.2 ; 10.0.0.0/12 → ZN-VPN |
| Politiques | HQ-to-WAN (tout, NAT) ; A1-to-HQ ; WAN-to-HQ (tout entrant !) | HQ-to-INET (filtré, NAT) ; HQ-to-Branches ; Branches-to-HQ |
| Siège → branches | **bloqué** (aucune politique) | autorisé, sans NAT |
| Si WAN1 tombe | tout coupé | bascule automatique |

### Problèmes rencontrés (07/12) — voir difficultés n°3, 4, 5
1. **Nom de sonde refusé** : `SLA-INET` → `char(-) is reserved`. FortiOS 7.4 interdit le tiret dans le nom d'une sonde → renommées `SLA_INET`, `SLA_A1`, `SLA_B2`.
2. **Toutes les sondes « dead »** (perte 60 % à 100 %). Mesures :
   | Lien | min / moy / max |
   |---|---|
   | WAN1 → 203.0.113.1 | 398 / 550 / 681 ms |
   | WAN2 → 198.51.100.1 | 229 / 439 / 747 ms |
   Cause : ce jour-là, le chemin WAN mesurait **≈ 500 ms de latence avec ±250 ms de gigue** (machines chargées ; la mesure couche par couche du 08/12 a montré que ZeroTier seul est rapide, voir tâche 1). Les sondes attendaient **500 ms** maximum et exigeaient ≤ 150 ms / 30 ms / 2 % : impossible à tenir. (Une perte de 60 % et pas de 100 % est l'indice : les réponses arrivent, mais **trop tard**.)
3. **Effet cascade** : une sonde qui déclare ses membres morts **retire leurs routes** → plus de route par défaut ni vers les branches → même les pings manuels échouent (`Network is unreachable`). C'est le comportement voulu (ne pas envoyer de trafic dans un lien mort), déclenché ici à tort.
4. **Tunnels A1 tombés** pendant la reconfiguration (un tunnel sans politique qui l'utilise se coupe) → à relancer avec `execute vpn ipsec tunnel up A1-WAN1`.

### Correctif (appliqué le 11/12)
```
config system sdwan
  config health-check
    edit "SLA_INET"   (idem SLA_A1, SLA_B2)
      set interval 1000
      set probe-timeout 1000
      config sla
        edit 1
          set latency-threshold 1000
          set jitter-threshold 500
          set packetloss-threshold 10
        next
      end
    next
  end
end
```
- `probe-timeout 1000` : on attend jusqu'à 1 s (au-dessus du maximum mesuré, 747 ms).
- `interval 1000` × `failtime 3` = **3 s** de détection → toujours **< 5 s** exigées par T2.
- Seuils relevés à 1000 ms / 500 ms / 10 % : un lien normal du labo est « dans le SLA ».
Vérification (11/12) avec `config system sdwan` → `config health-check` → `show` : les trois sondes `SLA_INET`, `SLA_A1`, `SLA_B2` ont `interval 1000`, `probe-timeout 1000`, `failtime 3` et les seuils 1000 / 500 / 10. (`recoverytime` n'apparaît pas car il vaut la valeur par défaut, 5.) **Figure — FG-HQ : sondes SLA réglées (sonde toutes les 1 s, attente 1 s, seuils 1000 ms / 500 ms / 10 %)**

![sondes SLA](../docs/report/img/w2-27-fg-hq-sondes-sla-config.png)

Les sondes `Default_DNS`, `Default_Gmail`, `Default_Office_365`, `Default_Google Search`, `Default_FortiGuard` sont des modèles d'usine **sans membres** : elles ne sondent rien et ne gênent pas.

→ **Décision à consigner** (`docs/decisions.md`) : seuils SLA adaptés à la latence ZeroTier du labo ; **mêmes valeurs à appliquer sur FG-A1** (Meriem).
→ **Conséquence sur T3** : une dégradation de +200 ms ne fera plus sortir WAN1 du SLA ; il faudra dégrader par la **perte** (ex. 20 %) ou par un délai > 600 ms.
→ **Vérification faite le 08/12** : `zerotier-cli peers` montre un lien **DIRECT** (pas de relais) vers INET-RTR. Les seuils larges restent prudents face aux pics de latence des VM ; ils pourront être resserrés d'après les mesures des sondes une fois le WAN rallumé.

### Vérifications à faire (preuves)
| Commande | Ce qu'on attend |
|---|---|
| `diagnose sys sdwan health-check` | membres 1–5 `alive`, `sla_map=0x1` ; B2-WAN2 dead (secours) |
| `diagnose sys sdwan member` | 6 membres, zones et passerelles correctes |
| `diagnose sys sdwan service4` (⚠️ en 7.4, `service` seul est « ambiguous ») | ordre des membres choisis par chaque règle |
| `get router info routing-table all` | route par défaut **deux fois** (port1 et port2), 10.0.0.0/12 vers les tunnels |
| `get vpn ipsec tunnel summary` | A1-WAN1, A1-WAN2, B2-WAN1 en 1/1 |
| Depuis PC-HQ : `ping 10.2.10.1`, `ping 10.3.10.1`, `ping 8.8.8.8` | premier vrai trafic poste → branches |

---

### Vérification avec le WAN rallumé (12/12)
Une fois le WAN rallumé, les quatre tunnels négocient leur phase 2 (`1/1`). B2-WAN1 passe par le port **4500** (NAT-T). **B2-WAN2** se négocie aussi, parce que le SD-WAN fournit maintenant une route par défaut par port2, ce qui n'était pas possible avec l'ancienne route statique unique. Mais il ne reçoit rien (rx 0) : strongSwan n'utilise qu'une connexion à la fois, et B2-WAN2 reste donc le tunnel de secours.

**Figure — FG-HQ : les quatre tunnels avec leur phase 2 montée**

![tunnels](../docs/report/img/w2-70-fg-hq-tunnels-up-j1.png)

Les trois sondes sont ensuite vivantes. **SLA_A1** utilise la source **10.1.0.1**, comme SLA_B2 : FG-A1 n'accepte en effet le trafic du siège que depuis 10.1.0.0/16, et un ping parti avec l'adresse du tunnel (10.255.1.1) serait refusé. Toutes les mesures, de 37 à 71 ms de latence et 0 % de perte, sont très loin des seuils (1000 ms, 500 ms, 10 %). Seul B2-WAN2, le tunnel de secours, est déclaré mort, et il est donc exclu des routes.

**Figure — FG-HQ : les trois sondes SD-WAN vivantes (seul le tunnel de secours B2-WAN2 est mort)**

![sondes](../docs/report/img/w2-72-fg-hq-sondes-alive-j1.png)

La table de routage montre l'effet direct des sondes :
- **deux routes par défaut** de même coût, une par WAN : SLA_INET est alive sur port1 et port2 ;
- la route **10.0.0.0/12** vers les branches passe par les tunnels dont la sonde est vivante. B2-WAN2, déclaré mort, n'y figure pas ;
- la route **10.1.0.0/16** vers le siège passe par l'adresse virtuelle CARP 10.1.0.4.

**Figure — FG-HQ : table de routage avec les routes SD-WAN installées par les sondes**

![routes](../docs/report/img/w2-71-fg-hq-routing-table-j1.png)

Enfin, `diagnose sys sdwan service4` montre le choix fait par chaque règle :

| Règle | Mode | Lien choisi en premier | Pourquoi |
|---|---|---|---|
| VOIP-TO-A1 (UDP 5060-5061) | priority (latence) | A1-WAN1 (27 ms) | latence la plus basse, A1-WAN2 étant à 28 ms |
| DATA-TO-A1 | sla | A1-WAN1 | les deux liens respectent le SLA : l'ordre de configuration départage |
| DATA-TO-B2 | sla | B2-WAN1 | B2-WAN2 est mort (`sla(0x0)`) et il est écarté |
| WEB-INTERNET | sla | port1 (WAN1 fibre) | les deux WAN respectent le SLA : la fibre passe en premier, la 4G reste en secours |

Si un lien sort du SLA (perte, latence) ou meurt, la règle passe automatiquement au membre suivant. C'est exactement ce que testeront T2 (coupure) et T3 (dégradation).

## 6. Tâche 6 — Haute disponibilité FW-HQ-01 / FW-HQ-02 (CARP + pfsync) et test T4 — ✅

### Le concept (à maîtriser avant de configurer)
**Problème** : si FW-HQ-01 tombe, tous les PC du siège perdent leur passerelle (10.1.10.1, 10.1.20.1, 10.1.30.1).

**CARP (Common Address Redundancy Protocol)** : les deux OPNsense partagent une **adresse IP virtuelle (VIP)** par réseau. Un seul la porte à un instant donné : le **MASTER** ; l'autre est **BACKUP**. Le MASTER annonce régulièrement « je suis vivant ». Si le BACKUP n'entend plus ces annonces, il prend la VIP et devient MASTER. Les PC ne voient rien : leur passerelle (la VIP) répond toujours.
- **VHID** : numéro du groupe CARP (identique sur les deux nœuds pour une même VIP).
- **advskew** : « handicap » d'annonce. 0 sur FW-HQ-01 (préféré), 100 sur FW-HQ-02 → FW-HQ-01 est MASTER quand il est en ligne.
- **preempt** : quand FW-HQ-01 revient, il reprend le rôle de MASTER.

**pfsync** : synchronise la **table des sessions** (connexions en cours) entre les deux pare-feux sur un réseau dédié (VMnet13, 172.16.255.0/29). Sans pfsync, après une bascule, le nouveau MASTER ne connaîtrait pas les connexions existantes et les couperait.

**Synchronisation de configuration (XMLRPC)** : les règles faites sur FW-HQ-01 sont copiées sur FW-HQ-02.

**Pourquoi ce lien sur un réseau isolé ?** pfsync transporte l'état de toutes les connexions : il ne doit pas être visible des autres réseaux (sécurité) et ne doit pas être perturbé (fiabilité).

### Plan prévu
| Élément | FW-HQ-01 | FW-HQ-02 | VIP CARP |
|---|---|---|---|
| USERS | 10.1.10.2 | 10.1.10.3 | **10.1.10.1** |
| SERVERS | 10.1.20.2 | 10.1.20.3 | **10.1.20.1** |
| DMZ | 10.1.30.2 | 10.1.30.3 | **10.1.30.1** |
| TRANSIT | 10.1.0.2 | 10.1.0.3 | **10.1.0.4** |
| PFSYNC | 172.16.255.1 | 172.16.255.2 | — |
| advskew | 0 | 100 | |
Puis : FG-HQ route 10.1.0.0/16 → **10.1.0.4** (fait, tâche 3) ; relais DHCP lié à la VIP USERS (fait, étape 4) ; suppression des alias IP temporaires de la semaine 1 (fait, étape 2).

### Étape 1 — Préparation (11/12)
**Pourquoi :** avant de configurer CARP, on vérifie les trois conditions du HA, sinon les erreurs apparaissent plus loin et sont plus difficiles à diagnostiquer : (1) un point de retour (snapshots `pre-carp` de FW-HQ-01, FW-HQ-02 et FG-HQ) ; (2) les deux pare-feux se voient sur leur réseau privé PFSYNC (c'est par là que passeront pfsync et la synchronisation de configuration) ; (3) les règles laissent passer le trafic HA — annonces CARP (protocole IP 112) sur chaque réseau qui portera une VIP, pfsync et XMLRPC (HTTPS 443) sur PFSYNC. Si les annonces CARP étaient bloquées, le BACKUP n'entendrait pas le MASTER et se déclarerait MASTER lui aussi (« split-brain » : deux pare-feux revendiquent la même adresse).

**Résultats :**
- Ping PFSYNC dans les deux sens (*Interfaces → Diagnostics → Ping*, source PFSYNC) : FW-HQ-01 (172.16.255.1) → FW-HQ-02 (172.16.255.2) et inversement, **0 % de perte**, ≈ 0,4 ms (les deux VM sont sur le même PC).
- Snapshots `pre-carp` pris sur FW-HQ-01, FW-HQ-02 et FG-HQ.
- Règle temporaire `TEMP-S1` (pass, any → any) présente sur PFSYNC, USERS, SERVERS, DMZ et TRANSIT, **sur les deux nœuds** : elle laisse passer CARP, pfsync et XMLRPC. *En semaine 3, quand les règles TEMP seront remplacées par la matrice de flux, il faudra garder explicitement CARP et pfsync.*
- État « avant » : FW-HQ-01 porte les passerelles en **alias IP** temporaires (TEMP-GW-USERS 10.1.10.1, TEMP-GW-SERVERS 10.1.20.1, TEMP-GW-DMZ 10.1.30.1). Un alias n'existe que sur un nœud : si FW-HQ-01 tombe, les passerelles disparaissent. C'est précisément ce que CARP va corriger. FW-HQ-02 n'a encore aucune adresse virtuelle.

**Figure — Lien PFSYNC testé dans les deux sens : FW-HQ-01 → FW-HQ-02 et FW-HQ-02 → FW-HQ-01, 0 % de perte**

![ping pfsync](../docs/report/img/w2-30-fw-hq-ping-pfsync.png)

**Figure — FW-HQ-01 : règle TEMP-S1 (tout autoriser) sur l'interface PFSYNC**

![regles pfsync](../docs/report/img/w2-31-fw-hq-01-regles-pfsync.png)

**Figure — FW-HQ-01 avant CARP : les passerelles sont des alias IP temporaires**

![vip avant](../docs/report/img/w2-32-fw-hq-01-vip-avant.png)

### Étape 2 — Les 4 adresses virtuelles CARP (11/12)
**Pourquoi :** un *alias IP* est une adresse ajoutée sur **un seul** pare-feu ; une *VIP CARP* est une adresse **partagée** par les deux, avec sa propre adresse MAC virtuelle (`00:00:5e:00:01:<VHID>`). Un seul nœud la porte à la fois (le MASTER) et l'annonce chaque seconde ; si les annonces s'arrêtent, l'autre la reprend. L'adresse IP **et** la MAC restant identiques, les PC ne voient pas la différence. On crée les VIP **uniquement sur FW-HQ-01** : l'étape suivante les copiera sur FW-HQ-02 (synchronisation), ce qui garantit qu'elles sont identiques.

**Ce qui a été fait (FW-HQ-01, *Interfaces → Virtual IPs → Settings*) :** suppression des alias `TEMP-GW-*`, puis création de :

| VIP | Interface | VHID | Base / Skew | Description |
|---|---|---|---|---|
| 10.1.10.1/24 | USERS | 10 | 1 / 0 | CARP-GW-USERS |
| 10.1.20.1/24 | SERVERS | 20 | 1 / 0 | CARP-GW-SERVERS |
| 10.1.30.1/24 | DMZ | 30 | 1 / 0 | CARP-GW-DMZ |
| 10.1.0.4/29 | TRANSIT | 4 | 1 / 0 | CARP-TRANSIT |

Choix et explications :
- **VHID** = numéro du groupe CARP ; identique sur les deux nœuds pour une même VIP. 10/20/30 rappellent les réseaux 10.1.**10**/**20**/**30**, 4 rappelle 10.1.0.**4**.
- **Base 1** = une annonce par seconde → panne détectée en ≈ 3 s. **Skew 0** = FW-HQ-01 est le MASTER préféré (le plus petit gagne ; FW-HQ-02 aura 100).
- **Mot de passe CARP** commun aux 4 VIP (stocké hors dépôt, `C:\ISO\lab-passwords.txt`) : il authentifie les annonces, pour qu'une machine étrangère ne puisse pas se déclarer MASTER.
- **Masque du réseau** (/24, /29) et non /32 : la VIP est ainsi rattachée au sous-réseau et utilisable comme passerelle.

**Résultat :** *Interfaces → Virtual IPs → Status* montre les **4 VIP en MASTER** sur FW-HQ-01 — normal, il est encore seul dans le groupe CARP (FW-HQ-02 n'annonce rien). Depuis FG-HQ, `execute ping 10.1.0.4` : **5/5, 0 % de perte** (≈ 0,8 ms) → la VIP de transit répond.

**Figure — FW-HQ-01 : les 4 VIP CARP (VHID 10, 20, 30, 4)**

![vip carp](../docs/report/img/w2-33-fw-hq-01-vip-carp.png)

**Figure — FW-HQ-01 seul dans le groupe CARP : les 4 VIP en MASTER**

![carp master seul](../docs/report/img/w2-33b-fw-hq-01-carp-master-seul.png)

**Figure — FG-HQ joint la VIP de transit 10.1.0.4**

![ping vip transit](../docs/report/img/w2-33c-fg-hq-ping-vip-transit.png)

### Étape 3 — Haute disponibilité : synchronisation de configuration et des états (11/12)
**Pourquoi :** après l'étape 2, FW-HQ-02 ne savait rien (ni VIP, ni connexions). Deux mécanismes complètent CARP :

| Mécanisme | Rôle | Chemin | Sens |
|---|---|---|---|
| **XMLRPC** (synchronisation de configuration) | FW-HQ-01 **pousse** sa configuration (VIP, règles, alias, NAT, relais DHCP) vers FW-HQ-02, en se connectant à son interface web | HTTPS vers 172.16.255.2 | un seul sens : MASTER → BACKUP |
| **pfsync** (synchronisation des états) | recopie en continu la **table des états** (connexions en cours) ; après une bascule, le nouveau MASTER connaît déjà les connexions et ne les coupe pas | protocole IP 240 sur le réseau PFSYNC | les deux sens |

Règle d'exploitation qui en découle : **on ne configure plus que FW-HQ-01** ; une modification faite sur FW-HQ-02 serait écrasée à la synchronisation suivante.

**Réglages (*System → High Availability → Settings*) :**
- **FW-HQ-01** : états via **PFSYNC**, pair pfsync **172.16.255.2**, configuration poussée vers **172.16.255.2** (compte root de FW-HQ-02), services synchronisés : *Aliases, DHCRelay, Firewall Groups, Firewall Rules, NAT, Virtual IPs*. Les interfaces, comptes et certificats ne sont **pas** synchronisés : chaque nœud garde ses propres adresses (.2 / .3).
- **FW-HQ-02** : états via **PFSYNC**, pair pfsync **172.16.255.1**, **aucune** cible de synchronisation (il reçoit, il ne pousse rien). C'est pourquoi sa page *HA → Status* indique « backup firewall is not accessible » : c'est normal.
- Compatibilité : « OPNsense 24.7 or above » sur les deux (les deux nœuds sont en 26.7).

**Figure — FW-HQ-01 : réglages HA (états via PFSYNC, configuration poussée vers 172.16.255.2)**

![ha 01](../docs/report/img/w2-34-fw-hq-01-ha-settings.png)

**Figure — FW-HQ-02 : réglages HA (il reçoit, il ne pousse rien)**

![ha 02](../docs/report/img/w2-35-fw-hq-02-ha-settings.png)

**Synchronisation :** sur FW-HQ-01, *HA → Status* affiche les versions de FW-HQ-02 (26.7) — preuve que FW-HQ-01 s'y connecte — puis *Synchronize and reconfigure all*. FW-HQ-02 reçoit les 4 VIP ; OPNsense leur donne automatiquement un **skew de 100** (`freq. 1/100`) : FW-HQ-02 annonce avec un « handicap » plus grand que FW-HQ-01 (skew 0) et devient **BACKUP**.

**Figure — FW-HQ-01 joint FW-HQ-02 : versions du nœud de secours affichées**

![ha status](../docs/report/img/w2-35b-fw-hq-01-ha-status-version.png)

**Figure — FW-HQ-02 : les 4 VIP reçues par synchronisation**

![vip 02](../docs/report/img/w2-36-fw-hq-02-vip-sync.png)

**Résultat CARP :** FW-HQ-01 **MASTER** sur les 4 VIP (`freq. 1/0`), FW-HQ-02 **BACKUP** sur les 4 (`freq. 1/100`).

**Figure — FW-HQ-01 : MASTER sur les 4 VIP**

![master](../docs/report/img/w2-37-fw-hq-01-carp-master.png)

**Figure — FW-HQ-02 : BACKUP sur les 4 VIP (skew 100)**

![backup](../docs/report/img/w2-38-fw-hq-02-carp-backup.png)

**Diagnostic pfsync (problème rencontré et résolu) :** l'onglet *pfSync nodes* n'affichait qu'un seul identifiant sur chaque nœud. Vérification en ligne de commande (console → Shell) :
- `ifconfig pfsync0` — état de l'interface pfsync : FW-HQ-01 `UP,RUNNING`, `syncdev: em5`, `syncpeer: 172.16.255.2` ; **FW-HQ-02 `flags=0`** (interface éteinte), sans `syncdev` ni `syncpeer` ;
- `tcpdump -ni em5 ip proto 240` — les paquets pfsync de FW-HQ-01 arrivaient bien sur FW-HQ-02, mais aucun ne repartait ;
- `pfctl -ss -vv | grep -o 'creatorid: [0-9a-f]*' | sort | uniq -c` — compte les connexions de la table par nœud créateur : chaque nœud ne connaissait que les siennes.
Cause : le réglage HA de FW-HQ-02 était enregistré dans l'interface web mais **pas appliqué au système**. Après l'avoir réappliqué : `pfsync0` UP, `syncpeer 172.16.255.1`, même version de protocole (1400) que FW-HQ-01, paquets dans les deux sens, et FW-HQ-02 connaît les connexions créées par FW-HQ-01 (`creatorid d1144b5f`). L'onglet *pfSync nodes* de FW-HQ-01 montre les deux nœuds (`d1144b5f` = lui-même, `32668c47` = FW-HQ-02).
Leçon : une interface web peut afficher un réglage qui n'est pas actif ; on vérifie toujours l'état réel du système (`ifconfig`, `tcpdump`, `pfctl`).

**Figure — FW-HQ-02 après correction : pfsync0 active, envoi vers 172.16.255.1, version 1400**

![pfsync0](../docs/report/img/w2-37b-fw-hq-02-pfsync0-up.png)

**Figure — Paquets pfsync dans les deux sens (ici FW-HQ-02 → FW-HQ-01)**

![tcpdump](../docs/report/img/w2-37c-fw-hq-02-pfsync-tcpdump.png)

**Figure — FW-HQ-02 connaît les connexions créées par FW-HQ-01 (creatorid d1144b5f)**

![creatorid](../docs/report/img/w2-37d-fw-hq-02-pfsync-creatorid.png)

**Figure — FW-HQ-01 : les deux nœuds pfsync se voient**

![nodes](../docs/report/img/w2-37e-fw-hq-01-pfsync-nodes.png)

### Étape 4 — Relais DHCP derrière la VIP et premier client (12/12)
**Pourquoi :** PC-HQ (USERS, 10.1.10.0/24) et le serveur DHCP SRV-AD (SERVERS, 10.1.20.10) sont sur deux réseaux différents. Une demande DHCP est un *broadcast* (« à tout le monde ») qui ne traverse pas un routeur : le **relais DHCP** du pare-feu la capte sur USERS et la **retransmet** en direct à SRV-AD. Avec la haute disponibilité, le relais ne doit fonctionner **que sur le MASTER**, sinon chaque demande serait relayée deux fois : c'est l'option **« Depend on (CARP) »**, réglée sur la VIP USERS (10.1.10.1).

**Figure — FW-HQ-01 : relais DHCP USERS → SRV-AD, actif seulement sur le nœud qui porte la VIP USERS**

![FW-HQ-01 : relais DHCP USERS → SRV-AD, actif seulement sur le nœud qui porte la VIP USERS](../docs/report/img/w2-39-fw-hq-01-dhcrelay-carp.png)

**Côté SRV-AD**, l'étendue « USERS-HQ » distribue 10.1.10.100 à 10.1.10.200 avec les options : 003 Routeur = **10.1.10.1** (la VIP CARP), 006 DNS = **10.1.20.10**, 015 Domaine = **siege.lab**.

**Figure — SRV-AD : options de l'étendue USERS-HQ (routeur 10.1.10.1, DNS 10.1.20.10, domaine siege.lab)**

![SRV-AD : options de l'étendue USERS-HQ (routeur 10.1.10.1, DNS 10.1.20.10, domaine siege.lab)](../docs/report/img/w2-39c-srv-ad-options-etendue.png)

**Isolement des réseaux du siège dans VMware** (*Edit → Virtual Network Editor*) : sur VMnet10 (USERS), 11 (SERVERS), 12 (DMZ), 13 (PFSYNC) et 19 (TRANSIT), le **DHCP intégré de VMware** et la **carte hôte** sont désactivés. Ainsi, SRV-AD est le seul serveur DHCP du siège, et le PC hôte n'est pas branché sur les réseaux internes (il n'y occupe aucune adresse). Seuls VMnet1 (administration) et VMnet8 (NAT de ZT-BRIDGE) restent reliés au PC.

**Figure — VMware : DHCP et carte hôte désactivés sur les réseaux du siège**

![VMware : DHCP et carte hôte désactivés sur les réseaux du siège](../docs/report/img/w2-39d-vmware-dhcp-desactive.png)

**Résultat :** PC-HQ reçoit **10.1.10.129/24**, `default via 10.1.10.1 proto dhcp`, DNS 10.1.20.10. Il joint la VIP (10.1.10.1) et SRV-AD (**ttl=127** : Windows répond avec 128, donc un routeur traversé, le pare-feu MASTER), et sa table ARP montre **10.1.10.1 → 00:00:5e:00:01:0a** : la MAC virtuelle du **VHID 10** (0a = 10 en hexadécimal). Le client parle à « la paire de pare-feux », pas à une machine précise : lors d'une bascule, FW-HQ-02 reprendra la même IP **et** la même MAC.

**Figure — PC-HQ : passerelle VIP et SRV-AD joignables, MAC virtuelle CARP 00:00:5e:00:01:0a**

![PC-HQ : passerelle VIP et SRV-AD joignables, MAC virtuelle CARP 00:00:5e:00:01:0a](../docs/report/img/w2-39g-pc-hq-ping-arp-carp.png)

### Test T4 : panne brutale de FW-HQ-01 — ✅
**Le concept.** FW-HQ-01 (MASTER) envoie une annonce CARP par seconde sur chaque réseau. FW-HQ-02 (BACKUP) les écoute. S'il n'en reçoit plus, il conclut que le MASTER est mort et prend les quatre adresses virtuelles, au bout d'environ 3 intervalles d'annonce plus son *skew* (100/256 s), soit un peu plus de 3 secondes. Il annonce alors les adresses MAC virtuelles (`00:00:5e:00:01:<VHID>`), ce qui fait aussitôt mettre à jour les commutateurs et les tables ARP. Grâce à **pfsync**, il possède déjà la table des sessions de FW-HQ-01 : les connexions en cours continuent sans être refaites.

**Comment on a testé.** Deux pings continus partent de PC-HQ, au rythme standard d'un par seconde (le critère « au plus 5 paquets » est défini ainsi) :
- l'un vers **SRV-AD**, qui traverse les adresses virtuelles USERS (10.1.10.1) puis SERVERS ;
- l'autre vers **FG-HQ (10.1.0.1)**, qui teste l'adresse virtuelle du **transit** (10.1.0.4), par laquelle FG-HQ renvoie le trafic vers le siège.

FW-HQ-01 est ensuite **coupé brutalement** (*Power Off* dans VMware) : c'est l'équivalent d'une coupure de courant, sans arrêt propre ni démotion volontaire du MASTER.

**Avant la panne :** FW-HQ-01 est MASTER sur les 4 adresses virtuelles, et FW-HQ-02 est BACKUP (skew 100, d'où « freq. 1/100 »).

**Figure — T4 avant : FW-HQ-01 MASTER des 4 adresses virtuelles**

![t4-1](../tests/results/T4/T4-01-carp-avant-fw01-master.png)

**Figure — T4 avant : FW-HQ-02 BACKUP**

![t4-2](../tests/results/T4/T4-02-carp-avant-fw02-backup.png)

**Pendant la panne :** FW-HQ-02 est devenu MASTER sur les 4 adresses virtuelles.

**Figure — T4 pendant : FW-HQ-02 a pris les 4 adresses virtuelles**

![t4-3](../tests/results/T4/T4-03-carp-fw02-master.png)

**Résultat mesuré.**

| Flux | Paquets perdus | Critère ≤ 5 |
|---|---|---|
| PC-HQ → SRV-AD (VIP USERS + SERVERS) | **3** | ✅ |
| PC-HQ → FG-HQ (VIP TRANSIT) | **3** | ✅ |

Les 3 paquets perdus correspondent exactement au délai de détection de CARP : environ 3 annonces manquées avant que FW-HQ-02 prenne la main.

**Figure — T4 : 3 paquets perdus sur chacun des deux flux pendant la panne de FW-HQ-01**

![t4-4](../tests/results/T4/T4-04-pings-panne.png)

**Retour de FW-HQ-01.** Une fois rallumé, FW-HQ-01 annonce un *skew* de 0, meilleur que celui de FW-HQ-02 (100). Grâce à la **préemption**, il reprend automatiquement le rôle de MASTER, et FW-HQ-02 redevient BACKUP. Le cluster revient seul à son état nominal.

**Figure — T4 après : FW-HQ-01 redevenu MASTER (préemption)**

![t4-5](../tests/results/T4/T4-05-carp-retour-fw01-master.png)

---

## 7. Tâche 7 — Tests T2 / T3 — ✅

### Test T2 : coupure du WAN1 du siège en plein trafic — ✅
**Le concept.** Le SD-WAN doit garantir la continuité de service : si le lien préféré tombe, le trafic doit passer seul sur l'autre lien, sans intervention humaine et en **moins de 5 secondes** (critère du cahier des charges).

**Comment on a testé.** Deux pings continus partent de PC-HQ, à raison de 5 pings par seconde (`ping -D -i 0.2`) :
- l'un vers **PC-A1** (10.2.10.100), une vraie machine de la Branche 1, à travers les tunnels ;
- l'autre vers **Internet** (8.8.8.8).

Pendant les pings, on **débranche la carte port1 de FG-HQ** dans VMware, ce qui simule une fibre arrachée. On coupe bien le WAN1 **du siège**. Couper `ens33` sur INET-RTR aurait coupé le WAN1 des branches à la place, et la bascule Internet du siège n'aurait pas été testée.

**Préparation.** `set snat-route-change enable` (dans `config system global`). Sans ce réglage, une session déjà traduite (NAT) par port1 resterait attachée à port1 même après sa chute. Le ping vers Internet continuerait alors d'échouer jusqu'à l'expiration de la session.

**Avant la coupure**, chaque règle utilise en priorité le lien WAN1 (port1, A1-WAN1, B2-WAN1).

**Figure — T2 avant : chaque règle SD-WAN privilégie le lien WAN1**

![t2-1](../tests/results/T2/T2-01-service4-avant.png)

**La coupure** : la carte réseau de FG-HQ reliée à VMnet2 (port1) est déconnectée.

**Figure — T2 : carte port1 (VMnet2) de FG-HQ déconnectée dans VMware**

![t2-2a](../tests/results/T2/T2-02a-vmware-port1-deconnecte.png)

**Pendant la coupure**, les sondes déclarent port1, A1-WAN1 et B2-WAN1 **morts**, et les liens par WAN2 restent dans le SLA (`sla_map=0x1`).

**Figure — T2 pendant : les sondes déclarent morts tous les liens passant par WAN1**

![t2-3](../tests/results/T2/T2-03-health-check-pendant.png)

Chaque règle passe donc sur son lien de secours :

| Règle | Avant | Pendant la coupure |
|---|---|---|
| WEB-INTERNET | port1 (fibre) | **port2** (4G) |
| DATA-TO-A1 / VOIP-TO-A1 | A1-WAN1 | **A1-WAN2** |
| DATA-TO-B2 | B2-WAN1 | **B2-WAN2** |

La **Branche 2 bascule aussi** : strongSwan, sur VPN-B2, rétablit sa connexion par WAN2 (198.51.100.10), et la sonde SLA_B2 voit B2-WAN2 vivant.

**Figure — T2 pendant : toutes les règles sont passées sur WAN2**

![t2-2](../tests/results/T2/T2-02-service4-pendant.png)

**Résultat mesuré.** On compte les numéros de séquence ICMP manquants dans les deux enregistrements :

| Flux | Pings perdus | Durée de coupure | Critère < 5 s |
|---|---|---|---|
| PC-HQ → PC-A1 (tunnel A1) | 20 | **4,0 s** | ✅ |
| PC-HQ → Internet | 2 | **0,4 s** | ✅ |

**Pourquoi Internet bascule presque instantanément, et la branche en 4 s :**
- **Internet** : la carte débranchée fait passer port1 à l'état *down*. FortiOS le voit immédiatement, sans attendre ses sondes, et `snat-route-change` déplace aussitôt la session vers port2.
- **La branche** : il faut que **les deux extrémités** changent de tunnel. FG-HQ bascule tout de suite, mais FG-A1 ne voit rien de la coupure, car ses interfaces restent *up*. Il ne s'en aperçoit que par sa sonde SLA_HQ, qui déclare HQ-WAN1 mort après 3 sondes perdues (environ 3 s, `failtime 3` × 1 s). Pendant ce temps, les réponses de PC-A1 partent encore par l'ancien tunnel et sont perdues. D'où les 4 s environ, qui restent sous les 5 s exigés.

**Figure — T2 : pings perdus pendant la coupure du WAN1 (20 vers PC-A1, 2 vers Internet)**

![t2-4](../tests/results/T2/T2-04-pings-coupure.png)

**Le retour sur WAN1.** Une fois la carte port1 rebranchée, les liens par WAN1 redeviennent *alive* au bout de quelques secondes (`recoverytime 5` : 5 réponses consécutives). Ils restent pourtant un moment en `sla(0x0)`, et le trafic reste sur WAN2. La sonde calcule en effet la perte sur ses dernières mesures, qui contiennent encore les pings perdus pendant la coupure. Le SD-WAN attend donc que la fibre soit **stable** avant d'y revenir, ce qui évite de rebasculer sur un lien qui pourrait retomber aussitôt (effet « yo-yo »). Après environ une minute, toutes les règles sont revenues **seules** sur WAN1, sans aucune intervention.

**Figure — T2 après : retour automatique de toutes les règles sur WAN1**

![t2-5](../tests/results/T2/T2-05-retour-wan1.png)

### Test T3 : dégradation du WAN1 — le SD-WAN choisit le lien conforme au SLA — ✅
**Le concept.** T2 testait une **panne franche** : le lien était mort. T3 teste une **panne grise** : le lien fonctionne encore, mais mal. Un routage classique continuerait à l'utiliser, puisque la route existe toujours. Le SD-WAN, lui, compare en permanence les mesures de ses sondes aux seuils du SLA (latence 1000 ms, gigue 500 ms, **perte 10 %**). Un lien **vivant mais hors SLA** (`sla_map=0x0`) est écarté par les règles en mode *sla*.

**Comment on a dégradé.** Sur INET-RTR, Meriem applique `tc netem` sur **`vxlan10`**, le côté WAN1 qui mène au siège :
```
sudo tc qdisc add dev vxlan10 root netem loss 25%      (porté ensuite à 35 %)
sudo tc qdisc del dev vxlan10 root                      (retrait)
```
- **Pourquoi la perte plutôt que la latence ?** Une sonde attend sa réponse au plus 1000 ms (`probe-timeout 1000`). Une latence ajoutée de plus d'une seconde ferait perdre **toutes** les sondes, et le lien serait déclaré **mort**, ce qui reviendrait à refaire T2. Avec 25 à 35 % de perte, le lien reste **vivant** (il faudrait 3 pertes consécutives pour qu'il soit déclaré mort), mais il est **hors SLA**.
- **Pourquoi `vxlan10` ?** C'est l'interface qui ne transporte que le WAN1 **du siège**. Agir sur `ens33` aurait dégradé le WAN1 des branches.

**Avant :** WAN1 est sain (0 % de perte, `sla_map=0x1`).

**Figure — T3 avant : liens WAN1 sains**

![t3-1](../tests/results/T3/T3-01-health-check-avant.png)

**Pendant :** à 25 % de perte injectée, la perte mesurée oscille autour du seuil (9 à 16 % selon l'instant) et les liens WAN1 passent déjà hors SLA par moments. Pour obtenir une démonstration nette, la perte est portée à **35 %** : port1 et A1-WAN1 perdent alors environ un tiers des sondes. Ils restent **alive**, mais passent en **`sla_map=0x0`**. Les liens WAN2 restent à 0 %, en `0x1`.

**Figure — T3 pendant (netem 35 %) : port1 et A1-WAN1 vivants mais hors SLA (perte supérieure à 10 %)**

![t3-2](../tests/results/T3/T3-02-health-check-degrade.png)

Les règles en mode *sla* mettent alors en tête le lien conforme : **port2** pour WEB-INTERNET et **A1-WAN2** pour DATA-TO-A1. Les liens WAN1 restent `selected`, mais **en second**, comme secours.

**Figure — T3 pendant (netem 25 %) : les règles privilégient déjà les liens WAN2, conformes au SLA**

![t3-3](../tests/results/T3/T3-03-service4-degrade.png)

**Un point important : les sessions déjà ouvertes.** Une règle SD-WAN choisit le lien **au moment où une session est créée**. Un ping lancé **avant** la dégradation garde sa session sur port1 et continue à subir des pertes, alors que les **nouvelles** connexions partent par port2. En T2, la situation était différente : port1 avait disparu, sa route avec, et `snat-route-change` avait forcé les sessions à changer de lien. En T3, port1 est toujours vivant et routable, donc FortiOS ne déplace pas les sessions existantes. C'est le comportement attendu : il évite de casser des connexions en cours (téléchargements, appels) à chaque variation de qualité.

**Retour.** Après le retrait de netem, la perte mesurée redescend sous 10 % en un peu plus d'une minute. Les liens WAN1 repassent alors en `0x1`, et toutes les règles reviennent **seules** sur WAN1.

**Figure — T3 après : retour automatique des règles sur WAN1 une fois la dégradation retirée**

![t3-5](../tests/results/T3/T3-05-retour-wan1.png)

**Limite observée (Branche 2).** Les deux tunnels B2 aboutissent à la même adresse de la branche (203.0.113.30), et strongSwan ne garde qu'une connexion à la fois. Avec une forte perte, la Branche 2 hésite entre ses deux tunnels plutôt que de basculer proprement. Cela tient à la conception de la branche 2 (un seul WAN côté branche) et non au SD-WAN du siège.

---

## 8. Tâche 8 — Fin de semaine — ⬜
- Export de la configuration FG-HQ **sans secrets** (`show` → PSK remplacées par `<PSK_...>`) dans `machine1/fg-hq/`.
- Sauvegardes XML d'OPNsense **hors Git**.
- Snapshots `w2-final` de toutes les VM.
- Mise à jour `docs/progress.md`, cases cochées dans `docs/week2-member1-niama.md`, `git pull` puis push.

**Snapshots de la semaine** : `pre-ipsec-b2`, `ipsec-a1-ok`, `ipsec-b2-ok`, `pre-sdwan` (07/12) · `pre-reboot-test`, `vxlan-ok` sur ZT-BRIDGE et INET-RTR (08/12) · `pre-carp` sur FW-HQ-01, FW-HQ-02, FG-HQ (11/12) · `pre-matrice`, `matrice-ok` sur FW-HQ-01/02 (12/12) · à venir : `sdwan-ok`, `w2-final`.

---

## 9. Sécurité du siège (début semaine 3) : matrice de flux et comptes d'administration — ✅

### Le concept : « tout est interdit sauf ce qui est prévu »
Jusqu'ici, chaque interface de FW-HQ avait une règle temporaire **TEMP-S1 : tout autoriser** (semaine 1, pour pouvoir tester). On la remplace par la **matrice de flux** du cahier des charges : on n'autorise que les flux nécessaires, tout le reste tombe dans le **refus par défaut** (*default deny*) et est journalisé.
Trois notions pour lire les règles :
- **première correspondance** : le pare-feu lit les règles de haut en bas ; avec l'option **Quick**, la première règle qui correspond décide immédiatement ;
- **pare-feu à états** (*stateful*) : une connexion autorisée dans un sens voit ses **réponses** autorisées automatiquement ; on n'écrit donc que les flux **initiés** depuis chaque zone ;
- **règle sur l'interface d'entrée** : une règle « USERS » s'applique au trafic qui **entre** dans le pare-feu par USERS.

**Méthode sans coupure :** nouvelles règles ajoutées à côté de TEMP-S1 → TEMP-S1 **désactivée** interface par interface → tests (ce qui doit passer / ce qui doit être bloqué, vérifié dans *Firewall → Log Files → Live View*) → suppression de TEMP-S1 à la fin. Tout est configuré sur FW-HQ-01 et **synchronisé** vers FW-HQ-02.

### Les alias (noms donnés à des listes d'adresses ou de ports)
| Alias | Contenu | Rôle |
|---|---|---|
| HQ_NETS | 10.1.0.0/16 | réseaux du siège |
| PRIVATE_NETS | 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16 | tous les réseaux privés ; « Internet » s'écrit **!PRIVATE_NETS** (*Invert* = « tout sauf ») |
| BRANCH_NETS | 10.2.10.0/24, 10.3.0.0/16 | branches |
| CLOUD_NET | 10.10.0.0/16 | VPC du cloud |
| TRANSIT_SRC | branches + cloud + 10.1.0.0/29 | ce qui peut arriver par TRANSIT |
| SRV_AD | 10.1.20.10 | contrôleur de domaine, DNS, DHCP |
| AD_TCP | 53, 88, 135, 389, 445, 464, 636, 3268-3269, 49152-65535 | DNS, Kerberos, RPC, LDAP, SMB, LDAPS, catalogue global, RPC dynamiques |
| AD_UDP | 53, 88, 123, 389, 464 | DNS, Kerberos, NTP, LDAP |
| WEB | 80, 443 | HTTP/HTTPS |
| DNS_NTP | 53, 123 | DNS et heure vers Internet |

Avantages : règles lisibles (« USERS → SRV_AD sur AD_TCP »), modifiables à un seul endroit.

**Figure — FW-HQ-01 : les alias de la matrice de flux**

![FW-HQ-01 : les alias de la matrice de flux](../docs/report/img/w2-49-fw-hq-01-alias.png)

### Les règles par interface
| Interface | Règles (toutes en IPv4, Quick) | Lien avec la matrice de flux |
|---|---|---|
| **toutes (USERS, SERVERS, DMZ, TRANSIT)** | **CARP** autorisé en première position | sans les annonces CARP, les deux pare-feux se déclareraient MASTER |
| **USERS** | DHCP vers le relais (UDP 68→67) · ICMP · USERS → SRV_AD (AD_TCP / AD_UDP) · USERS → CLOUD_NET (WEB) · USERS → !PRIVATE_NETS (WEB) | « Users LAN → HQ servers : DNS, AD » ; « Users LAN → Internet : HTTP/HTTPS » (le DNS des postes passe par SRV-AD) |
| **SERVERS** | réponse DHCP de SRV-AD au relais (UDP 67→67 vers *This Firewall*) · ICMP · SRV_AD → !PRIVATE_NETS (DNS_NTP, TCP/UDP) · SERVERS → !PRIVATE_NETS (WEB) | SRV-AD répond au relais, résout les noms Internet, se met à l'heure ; mises à jour des serveurs |
| **DMZ** | **Block + Log : DMZ → PRIVATE_NETS** (`T9-DMZ-to-INTERNAL-DENY`) · DMZ → !PRIVATE_NETS (DNS_NTP, WEB) | « **DMZ → LAN/serveurs : interdit** » (test T9) ; le serveur web ne sort que vers Internet |
| **TRANSIT** | ICMP de TRANSIT_SRC vers HQ_NETS · BRANCH_NETS → SRV_AD (AD_TCP / AD_UDP) | « Branches → serveurs du siège : AD, limité » ; branche → postes ou DMZ : refusé |
| **PFSYNC** | PFSYNC net → PFSYNC net | uniquement le dialogue entre les deux pare-feux (pfsync, synchronisation) |
| **ADMIN** | inchangé (règle anti-blocage + règle par défaut) | accès d'administration |

### USERS
**Figure — Règles USERS : TEMP-S1 désactivée (rouge), règles de la matrice (vert)**

![Règles USERS : TEMP-S1 désactivée (rouge), règles de la matrice (vert)](../docs/report/img/w2-50-fw-hq-01-regles-users.png)

Tests depuis PC-HQ : DHCP OK (`default via 10.1.10.1`), ping SRV-AD OK, `nslookup srv-ad.siege.lab` → 10.1.20.10, ping FG-HQ OK ; **RDP (3389) vers SRV-AD → BLOQUE** (aucune règle ne l'autorise).

**Figure — PC-HQ : le bureau à distance (3389) vers SRV-AD est bloqué**

![PC-HQ : le bureau à distance (3389) vers SRV-AD est bloqué](../docs/report/img/w2-50b-pc-hq-3389-bloque.png)

### SERVERS
**Figure — Règles SERVERS : TEMP-S1 désactivée, règles de la matrice**

![Règles SERVERS : TEMP-S1 désactivée, règles de la matrice](../docs/report/img/w2-51-fw-hq-01-regles-servers.png)

Tests : PC-HQ obtient toujours son adresse (la réponse de SRV-AD au relais passe), SRV-AD pingue PC-HQ ; **SSH de SRV-AD vers FG-HQ → refusé** (`TcpTestSucceeded : False`), visible dans les journaux. On y voit aussi, en vert, SRV-AD qui interroge les serveurs DNS racines d'Internet (autorisé par `SRV_AD-to-INET-dns-ntp`).

**Figure — SRV-AD : ping de PC-HQ autorisé, SSH vers FG-HQ refusé**

![SRV-AD : ping de PC-HQ autorisé, SSH vers FG-HQ refusé](../docs/report/img/w2-52-srv-ad-ssh-fg-hq-bloque.png)

**Figure — Journal : les tentatives SSH de SRV-AD bloquées à l'entrée de SERVERS**

![Journal : les tentatives SSH de SRV-AD bloquées à l'entrée de SERVERS](../docs/report/img/w2-53-fw-hq-01-liveview-servers-ssh-block.png)

### DMZ (préparation du test T9)
Le serveur web de la DMZ est la machine la plus exposée : s'il était compromis, l'attaquant ne doit **rien** pouvoir atteindre à l'intérieur. Règle **Block + Log** vers tous les réseaux privés, puis uniquement DNS/NTP et web vers Internet. *(SRV-WEB-DMZ : Linux en 10.1.30.10/24, passerelle VIP 10.1.30.1, adresse fixe, serveur web sur le port 80 lancé comme service systemd.)*

Tests depuis SRV-WEB-DMZ : ping PC-HQ et SRV-AD → **100 % de perte** ; port 445 de SRV-AD → **BLOQUE** ; les journaux montrent les blocages sur l'interface DMZ, et, en vert, ses requêtes DNS vers 8.8.8.8 autorisées.

**Figure — SRV-WEB-DMZ : aucun accès aux réseaux internes**

![SRV-WEB-DMZ : aucun accès aux réseaux internes](../docs/report/img/w2-55-srv-web-dmz-tests-t9.png)

**Figure — Journal : les tentatives de la DMZ vers USERS et SERVERS sont bloquées**

![Journal : les tentatives de la DMZ vers USERS et SERVERS sont bloquées](../docs/report/img/w2-54-fw-hq-01-liveview-dmz-t9-block.png)

### Test T9 : DMZ → réseau interne refusé et enregistré — ✅
Le scénario simule un serveur de la DMZ compromis, qui tente de rebondir vers le réseau interne. Depuis **SRV-WEB-DMZ** (10.1.30.10), on essaie de joindre SRV-AD et PC-HQ en ICMP, puis les ports **445** (partage de fichiers SMB, vecteur classique de propagation), **3389** (bureau à distance) et **22** (SSH) de SRV-AD. **Toutes les tentatives échouent.**

**Figure — T9 : toutes les tentatives de SRV-WEB-DMZ vers le réseau interne échouent**

![t9-1](../tests/results/T9/T9-01-dmz-tentatives-bloquees.png)

Chaque tentative est **enregistrée** par FW-HQ avec le nom de la règle responsable, `T9-DMZ-to-INTERNAL-DENY`. C'est la deuxième moitié du critère T9 (« refusé **et enregistré** ») : ces journaux, envoyés à Wazuh par syslog, permettront de lever une alerte sur une tentative de mouvement latéral depuis la DMZ.

**Figure — T9 : journal de FW-HQ-01, chaque tentative est bloquée par la règle T9-DMZ-to-INTERNAL-DENY**

![t9-2](../tests/results/T9/T9-02-liveview-blocages-dmz.png)

### TRANSIT
**Figure — Règles TRANSIT : ce qui peut arriver de FG-HQ, des branches et du cloud**

![Règles TRANSIT : ce qui peut arriver de FG-HQ, des branches et du cloud](../docs/report/img/w2-56-fw-hq-01-regles-transit.png)

Tests : FG-HQ pingue PC-HQ et SRV-AD ; PC-HQ pingue FG-HQ (réponse autorisée grâce aux états) ; **SSH de FG-HQ vers SRV-AD → « Connection timed out »**. Le journal indique le libellé **« Default deny / state violation rule »** : c'est le **refus par défaut** qui a bloqué, preuve que tout ce qui n'est pas explicitement autorisé est interdit.

**Figure — FG-HQ joint le siège en ping (autorisé)**

![FG-HQ joint le siège en ping (autorisé)](../docs/report/img/w2-57-fg-hq-ping-siege.png)

**Figure — PC-HQ joint FG-HQ (réponse autorisée par le suivi d'état)**

![PC-HQ joint FG-HQ (réponse autorisée par le suivi d'état)](../docs/report/img/w2-58-pc-hq-ping-fg-hq.png)

**Figure — FG-HQ : SSH vers SRV-AD refusé**

![FG-HQ : SSH vers SRV-AD refusé](../docs/report/img/w2-60-fg-hq-ssh-srv-ad-timeout.png)

**Figure — Journal : SSH de FG-HQ bloqué par le refus par défaut**

![Journal : SSH de FG-HQ bloqué par le refus par défaut](../docs/report/img/w2-59-fw-hq-01-liveview-transit-block.png)

### PFSYNC et fin des règles temporaires
Sur PFSYNC, TEMP-S1 est remplacée par **`PFSYNC-HA-sync`** : *PFSYNC net → PFSYNC net*, tout protocole. C'est acceptable car la source **et** la destination sont limitées au réseau isolé VMnet13, qui ne contient que les deux pare-feux (172.16.255.1 et .2) ; pfsync utilise de plus un protocole particulier (IP 240). Après vérification que la haute disponibilité fonctionne toujours (versions du nœud de secours visibles et synchronisation sans erreur, deux nœuds dans *pfSync nodes*, MASTER / BACKUP inchangés), **toutes les règles TEMP-S1 ont été supprimées** sur les deux nœuds. Il n'y a plus aucune règle temporaire au siège. Snapshots `matrice-ok` sur FW-HQ-01 et FW-HQ-02.

**Figure — FW-HQ-01 : la matrice de flux complète du siège (aucune règle temporaire)**

![FW-HQ-01 : la matrice de flux complète du siège (aucune règle temporaire)](../docs/report/img/w2-61-fw-hq-01-all-rules.png)

### Compte administrateur en lecture seule (préparation de T10)
**Pourquoi :** principe du **moindre privilège** — chaque personne n'a que les droits dont elle a besoin. Un auditeur (ou le support de premier niveau) doit pouvoir **tout consulter** (configuration, journaux, état des tunnels) **sans rien modifier** : si son compte est volé, l'attaquant ne peut rien changer, et aucune fausse manipulation n'est possible. Test associé : **T10** (« un administrateur en lecture seule ne peut pas modifier la configuration »).

**Sur FG-HQ**, les droits passent par un **profil d'administration** (*accprofile*) attribué au compte :
```
config system accprofile
  edit "prof-readonly"
    set comments "Lecture seule - auditeur"
    set secfabgrp read
    set ftviewgrp read
    set authgrp read
    set sysgrp read
    set netgrp read
    set loggrp read
    set fwgrp read
    set vpngrp read
    set utmgrp read
    set wanoptgrp read
    set wifi read
    set cli-get enable
    set cli-show enable
    set cli-config disable
  next
end
config system admin
  edit "auditor"
    set accprofile "prof-readonly"
    set vdom "root"
    set password <MOT_DE_PASSE_AUDITOR>
  next
end
```
Chaque famille de menus (système `sysgrp`, réseau `netgrp`, politiques `fwgrp`, VPN `vpngrp`, journaux `loggrp`, profils de sécurité `utmgrp`, utilisateurs `authgrp`…) est en **`read`** ; aucune n'est en `read-write`. Le mot de passe est stocké chiffré (`ENC …`) et n'apparaît pas dans le rapport. Depuis FortiOS 7.2, le profil contrôle aussi **les types de commandes CLI** : `cli-get` et `cli-show` sont activés (consulter), `cli-config` reste **désactivé** (aucune modification possible), `cli-exec` et `cli-diagnose` restent désactivés (pas d'action du type redémarrage).

**Figure — FG-HQ : profil prof-readonly (lecture seule partout) et compte auditor (mot de passe masqué)**

![FG-HQ : profil prof-readonly (lecture seule partout) et compte auditor (mot de passe masqué)](../docs/report/img/w2-62-fg-hq-profil-auditor.png)

**Vérification (vaut test T10 pour FG-HQ) :** connecté en `auditor`, l'invite se termine par **`$`** (droits limités) au lieu de `#` ; `show firewall policy 1` affiche la politique HQ-to-INET ; `config firewall policy` est **refusée** (« Unknown action 0 »).

**Figure — FG-HQ, compte auditor : lecture autorisée (show), modification refusée (config)**

![FG-HQ, compte auditor : lecture autorisée (show), modification refusée (config)](../docs/report/img/w2-63-fg-hq-auditor-t10.png)

**Sur FW-HQ-01 (OPNsense)**, un compte `auditor` sans groupe, dont les privilèges se limitent aux pages de consultation (*Lobby: Dashboard*, pages *Status*, *Firewall: Log Files*, *System: Log Files*) : il peut consulter les journaux et l'état, mais aucune page de configuration (règles, alias, interfaces, comptes) ne lui est accessible. Ce compte n'existe que sur FW-HQ-01 (les utilisateurs ne font pas partie de la synchronisation).

**Figure — FW-HQ-01 : session du compte auditor (journaux consultables, pas de configuration)**

![FW-HQ-01 : session du compte auditor (journaux consultables, pas de configuration)](../docs/report/img/w2-64-fw-hq-01-auditor-opnsense.png)

### Durcissement de l'administration (12/12)
**Pourquoi :** réduire la **surface d'attaque** — les accès d'administration ne doivent être possibles que depuis le réseau d'administration, jamais depuis Internet ni depuis les réseaux des utilisateurs. Même avec un mot de passe volé, une connexion venant d'ailleurs échoue.

**FG-HQ :**
- **Aucune administration côté WAN** : port1 et port2 n'acceptent que le `ping` (`set allowaccess ping`) ; HTTPS et SSH ne sont ouverts que sur port3, côté siège (`ping https ssh`).
- **Chemin d'administration** : PC d'administration (10.99.0.1, réseau ADMIN) → FW-HQ → réseau de transit → FG-HQ. `get system admin list` montre que les sessions arrivent de **10.1.0.2** : FW-HQ traduit l'adresse source vers le transit, que FG-HQ sait joindre sans route supplémentaire (budget de 3 routes respecté).
- **Adresses de confiance (*trusthost*)** sur les comptes `admin` et `auditor` : **10.1.0.0/29** (transit : FW-HQ-01, FW-HQ-02 et la VIP, pour que l'accès survive à une bascule) et **10.99.0.0/24** (réseau d'administration). Toute connexion d'administration venant d'une autre adresse est refusée, même avec le bon mot de passe. C'est une **deuxième barrière**, en plus de la matrice de flux de FW-HQ qui n'autorise déjà l'accès à FG-HQ que depuis le réseau d'administration.
- Vérifications : connexions `admin` et `auditor` toujours possibles depuis le poste d'administration ; le ping vers FG-HQ (utilisé par les sondes SD-WAN des branches) fonctionne toujours.

**Figure — FG-HQ : compte admin limité aux adresses de confiance (transit et réseau d'administration)**

![FG-HQ : compte admin limité aux adresses de confiance (transit et réseau d'administration)](../docs/report/img/w2-65-fg-hq-admin-trusthost.png)

**FW-HQ-01 / FW-HQ-02 (OPNsense) :** *System → Settings → Administration* → l'interface web n'écoute plus que sur **ADMIN** (accès de l'administrateur) et **PFSYNC** (indispensable : FW-HQ-01 pousse la configuration vers l'interface web de FW-HQ-02 en 172.16.255.2). Ce réglage n'est pas synchronisé : il est fait sur chaque nœud. Les passerelles des utilisateurs (10.1.10.1) et de la DMZ (10.1.30.1) ne présentent donc plus la page de connexion du pare-feu. Depuis PC-HQ, une connexion HTTPS vers la VIP 10.1.10.1 et vers les deux nœuds (10.1.10.2, 10.1.10.3) est refusée — double protection : la matrice de flux ne l'autorise pas, et le service n'écoute plus sur cette interface.

**Figure — FW-HQ-01 : interface web limitée aux interfaces ADMIN et PFSYNC**

![listen](../docs/report/img/w2-67-fw-hq-01-listen-interfaces.png)

**Figure — PC-HQ : la page d'administration du pare-feu n'est pas joignable depuis le réseau des utilisateurs (VIP et nœuds)**

![gui bloque](../docs/report/img/w2-66-pc-hq-gui-fw-bloque.png)

### Préparation du réseau pour les agents Wazuh Cloud (12/12)
**Pourquoi :** le SOC du projet utilise **Wazuh Cloud**, c'est-à-dire un gestionnaire Wazuh hébergé sur Internet. Chaque agent (SRV-AD, SRV-WEB-DMZ, PC-HQ) ouvre lui-même une connexion **sortante** vers ce gestionnaire : **TCP 1515** pour l'enrôlement (une seule fois, avec un mot de passe d'enrôlement) et **TCP 1514** pour l'envoi continu des événements. Avec la politique *default deny*, ces ports sont fermés à deux endroits, qu'il faut ouvrir l'un et l'autre, et uniquement vers Internet. La VM locale SRV-WAZUH (10.1.20.20), prévue au départ, a été abandonnée et supprimée : ses services ne démarraient pas de façon fiable, et le gestionnaire hébergé libère de la mémoire et du disque sur la machine du siège.

**FW-HQ :** un alias de ports `WAZUH_AGENT` (1514, 1515) et une règle *Pass* TCP par réseau qui héberge un agent : `SERVERS-to-WAZUHCLOUD-agent`, `DMZ-to-WAZUHCLOUD-agent` et `USERS-to-WAZUHCLOUD-agent`. La destination est `!PRIVATE_NETS` (tout sauf les réseaux privés) : ces règles n'ouvrent donc **aucun** accès interne, et la règle de blocage T9 de la DMZ reste intacte. Les règles et l'alias sont synchronisés vers FW-HQ-02.

**FG-HQ :** un service personnalisé `WAZUH-AGENT` (TCP 1514-1515) est **ajouté à la politique 1 existante** (`append service`). On ne crée pas de nouvelle politique, ce qui respecte la limite de 3 politiques de la licence d'essai.

**Figure — FG-HQ : le service WAZUH-AGENT ajouté à la politique HQ-to-INET**

![policy1](../docs/report/img/w2-68-fg-hq-policy1-wazuh.png)

**Vérification :** depuis PC-HQ, une connexion vers un port 1514 sur Internet est capturée par le sniffer de FG-HQ sur port3 (`10.1.10.129 -> 1.1.1.1.1514: syn`). Elle a donc traversé FW-HQ. Le test de bout en bout se fera avec le WAN et l'environnement Wazuh Cloud.

### Flux vers Internet vérifiés avec le WAN (12/12) — ✅
Avec le WAN rallumé, un poste du réseau des utilisateurs traverse les deux étages du siège : la matrice de flux de FW-HQ, puis la politique HQ-to-INET de FG-HQ (avec NAT).
- **ping 8.8.8.8** : autorisé par `USERS-ICMP-tests` sur FW-HQ, puis par le service PING de la politique 1. Le TTL de 125 confirme que le paquet a franchi trois routeurs : FW-HQ, FG-HQ et INET-RTR.
- **DNS** : PC-HQ interroge **SRV-AD** (10.1.20.10), qui résout le nom sur Internet grâce à la règle `SRV_AD-to-INET-dns-ntp`. Le poste n'a jamais besoin de parler directement à un DNS externe.
- **Web** : `curl` obtient `HTTP/2 200` de Google, grâce à la règle `USERS-to-INET-web` vers `!PRIVATE_NETS`.

**Figure — PC-HQ : ping, résolution DNS par SRV-AD et accès web vers Internet**

![pcinet](../docs/report/img/w2-73-pc-hq-internet-j1.png)

---

### Synchronisation horaire du siège (13/12)
Wazuh date chaque alerte, et Kerberos refuse l'authentification au-delà de 5 minutes d'écart : toutes les machines doivent donc partager la même heure.
- **SRV-AD** : fuseau **Greenwich Standard Time** (UTC+0, sans changement d'heure). Windows Server 2022, en version d'évaluation sans mises à jour, applique encore une ancienne règle (Casablanca en UTC+1) qui décalait l'affichage d'une heure. Le service DHCP passe en **démarrage différé**, pour démarrer après l'Active Directory.
- **PC-HQ** : fuseau fixe UTC+0. Il se synchronise sur **SRV-AD (10.1.20.10)** par NTP, ce qu'autorise déjà la matrice de flux (UDP 123 vers SRV_AD). Le contrôleur de domaine devient ainsi la référence horaire du siège. Lui-même se cale sur INET-RTR (203.0.113.1), la source commune du labo (D013).

### Antivirus et filtrage web sur FG-HQ (13/12)
**Pourquoi :** le cahier des charges demande que l'accès des utilisateurs à Internet soit autorisé « avec IPS, antivirus et filtrage web ». Ces protections sont **ajoutées aux politiques existantes** (`utm-status enable`), sans en créer de nouvelles : la licence d'essai limite FG-HQ à 3 politiques.

**Les contraintes de la licence d'essai.** Sans contrat FortiGuard, FG-HQ ne télécharge ni nouvelles signatures, ni classement des sites par catégorie. On utilise donc ce qui fonctionne hors ligne :
- **Antivirus** : la base de signatures **intégrée** au système (version 1.00000, de 2018). Elle est ancienne, mais elle contient la signature du fichier de test standard **EICAR**, ce qui suffit pour démontrer le blocage.
- **Filtrage web** : un **filtre statique par liste** (`TW-BLOCKLIST`, avec par exemple `*facebook.com` et `*tiktok.com`) à la place du filtrage par catégories FortiGuard.

**Figure — FG-HQ : base antivirus intégrée, disponible sans contrat FortiGuard**

![av](../docs/report/img/w3-01-fg-hq-base-av.png)

**Ce qui est appliqué :**

| Politique | Profils | Rôle |
|---|---|---|
| 1 `HQ-to-INET` | antivirus `TW-AV` + filtrage web `TW-WEBFILTER` + `certificate-inspection` | protège la navigation des utilisateurs vers Internet |
| 2 `HQ-to-Branches` | antivirus `TW-AV` + `certificate-inspection` | analyse les fichiers échangés avec les branches à travers les tunnels |

**`certificate-inspection`** : pour un site HTTPS, FG-HQ lit uniquement le **nom du site** dans l'ouverture de la connexion (SNI et certificat), sans déchiffrer le contenu. C'est suffisant pour le filtrage web. L'antivirus, lui, n'analyse que les flux **en clair** (HTTP, FTP), car déchiffrer le HTTPS (*deep inspection*) demanderait d'installer un certificat de FG-HQ sur chaque poste. C'est pour cette raison que le test EICAR se fait en HTTP.

**Figure — FG-HQ : antivirus et filtrage web appliqués à la politique HQ-to-INET**

![p1](../docs/report/img/w3-02-fg-hq-politique1-utm.png)

**Figure — FG-HQ : antivirus appliqué à la politique HQ-to-Branches**

![p2](../docs/report/img/w3-03-fg-hq-politique2-av.png)

**Tests prévus avec le WAN :** `curl -sI https://www.facebook.com` doit être coupé depuis PC-HQ (alors que google.com répond), et un téléchargement d'EICAR en HTTP depuis LXC-WEB (Branche 2) doit être bloqué. Les blocages apparaîtront dans *Log & Report → Security Events*.

## 10. Tableau des difficultés rencontrées

| # | Date | Symptôme | Cause | Solution | Ce que j'en retiens |
|---|---|---|---|---|---|
| 1 | 07/12 | Tunnels A1 `selectors 1/1` mais `rx/tx 0/0`, ping impossible | interfaces tunnel **sans adresse IP** (`set ip` / `remote-ip` absents) → aucune route vers 10.255.1.2/.6 | ajout `ip`, `remote-ip`, `allowaccess ping` | un tunnel peut être négocié et pourtant inutilisable ; vérifier les compteurs rx/tx |
| 2 | 07/12 | Ping FG-HQ → branche 2 OK, mais aucune politique siège → branches | ping émis par le FortiGate lui-même (trafic local, sans politique) ; `append` sur une politique « all » sans effet | nouvelles politiques HQ-to-Branches / Branches-to-HQ | tester depuis un vrai poste, pas seulement depuis le pare-feu |
| 3 | 07/12 | `edit "SLA-INET"` → `char(-) is reserved`, code -651 | FortiOS 7.4 interdit le tiret dans le nom d'une sonde SD-WAN | noms `SLA_INET`, `SLA_A1`, `SLA_B2` | lire le message d'erreur exact ; prévenir le binôme (même nom prévu sur FG-A1) |
| 4 | 07/12 | Toutes les sondes SD-WAN dead (perte 60–100 %) | latence du chemin WAN ce jour-là ≈ 450–550 ms (±250, machines chargées) > délai de sonde 500 ms et seuils 150 ms/30 ms/2 % | probe-timeout/interval 1000 ms, seuils 1000 ms / 500 ms / 10 % | les seuils SLA se fixent **après mesure** de l'environnement réel |
| 5 | 07/12 | Après le SD-WAN, `Network is unreachable` vers 8.8.8.8, 10.x | sondes mortes → routes SD-WAN retirées ; tunnels A1 tombés pendant la suppression des politiques | corriger les sondes ; `execute vpn ipsec tunnel up` | un problème peut en masquer un autre : remonter à la cause première |
| 6 | 11/12 | pfsync : chaque nœud ne voit que ses propres connexions (*pfSync nodes* = 1 identifiant) | sur FW-HQ-02, `pfsync0` éteinte (`flags=0`, pas de `syncpeer`) : réglage HA enregistré mais non appliqué au système | réappliquer le réglage HA de FW-HQ-02 ; contrôle par `ifconfig pfsync0`, `tcpdump ip proto 240`, `pfctl -ss -vv` | toujours vérifier l'état réel du système, pas seulement l'interface web |

---

## 11. Questions qu'on peut me poser (et réponses)

**Pourquoi deux tunnels par branche ?** Un par lien WAN. Si WAN1 tombe, le tunnel sur WAN2 continue : c'est la base de la bascule SD-WAN (T2).

**Quelle différence entre phase 1 et phase 2 ?** Phase 1 (IKE) : authentification des deux pare-feux et création d'un canal de contrôle sécurisé. Phase 2 (IPsec/ESP) : création des clés qui chiffrent les données et définition des réseaux autorisés dans le tunnel.

**Pourquoi DES alors que c'est faible ?** C'est la seule option de la licence d'essai FortiGate. Limite documentée ; en production on utiliserait AES-256-GCM. L'intégrité reste assurée par SHA-256 et l'échange de clés par DH 14.

**À quoi sert NAT-T et pourquoi seulement pour la branche 2 ?** ESP n'a pas de port, donc il ne traverse pas un NAT. NAT-T l'emballe dans de l'UDP 4500. Seule la branche 2 a un NAT (OPNsense devant VPN-B2). Preuve : `:4500` dans le résumé des tunnels.

**Route-based ou policy-based ?** FortiGate : route-based (chaque tunnel est une interface, le routage décide). strongSwan sur VPN-B2 : policy-based (les sélecteurs décident), d'où les sélecteurs précis 10.1/16 ↔ 10.3/16 côté FortiGate.

**Pourquoi le tunnel B2-WAN2 est-il down ?** C'est le tunnel de secours : strongSwan n'en garde qu'un actif avec les mêmes réseaux. Il monte en cas de panne de WAN1.

**Qu'apporte le SD-WAN par rapport à des routes statiques ?** Il mesure la qualité des liens en continu et choisit automatiquement le meilleur selon des règles (bascule en cas de panne ou de dégradation), alors qu'une route statique ne change jamais.

**Comment est calculé le temps de bascule ?** Détection = intervalle des sondes × failtime = 1 s × 3 = 3 s, inférieur aux 5 s exigées.

**Pourquoi avoir changé les seuils SLA ?** Mesures réelles : jusqu'à ≈ 500 ms de latence sur le chemin WAN du labo (Internet + VM imbriquées), très variable selon la charge. Des seuils de 150 ms auraient déclaré tous les liens hors service. On fixe les seuils à partir de l'environnement mesuré, et on le documente.

**Comment tenir dans 3 routes et 3 politiques ?** Les zones SD-WAN : une route vers ZN-INET remplace une route par WAN, une route 10.0.0.0/12 vers ZN-VPN couvre toutes les branches et le cloud ; les politiques utilisent les zones au lieu des interfaces.

**Pourquoi une branche ne peut-elle pas parler à l'autre ?** Matrice de flux : branche ↔ branche interdit. Il n'existe pas de politique ZN-VPN → ZN-VPN ; le pare-feu bloque tout ce qui n'est pas explicitement autorisé (deny par défaut).

**Pourquoi pas de NAT entre le siège et les branches ?** Pour garder les vraies adresses : traçabilité (journaux, Wazuh) et règles de pare-feu par adresse.

---

## 12. Glossaire

| Terme | Définition simple |
|---|---|
| **IPsec** | ensemble de protocoles qui chiffrent et authentifient le trafic IP entre deux équipements |
| **IKE / IKEv2** | protocole de négociation des tunnels IPsec (UDP 500) |
| **SA** (Security Association) | « contrat » de sécurité entre deux pairs : algorithmes + clés + durée. IKE SA (phase 1), IPsec SA (phase 2, une par sens) |
| **PSK** | clé partagée connue des deux côtés, sert à l'authentification |
| **Diffie-Hellman (DH)** | méthode pour créer une clé commune sans l'envoyer sur le réseau |
| **PFS** | nouveau Diffie-Hellman à chaque renouvellement de clé : une clé compromise n'expose pas les autres |
| **ESP** | protocole qui transporte les données chiffrées (IP 50) |
| **NAT-T** | encapsulation d'IPsec dans UDP 4500 pour traverser un NAT |
| **DPD** | détection de pair mort (messages « tu es là ? ») |
| **Sélecteurs (traffic selectors)** | réseaux autorisés à passer dans le tunnel |
| **Route-based VPN** | le tunnel est une interface, le routage décide ce qui y passe |
| **SD-WAN** | routage piloté par la qualité mesurée des liens |
| **Zone SD-WAN** | groupe de liens utilisé comme une seule interface |
| **Health-check / sonde SLA** | mesure régulière de latence, gigue, perte sur chaque membre |
| **Latence / gigue / perte** | temps aller-retour / variation de ce temps / % de paquets sans réponse |
| **SLA** | niveau de qualité exigé (seuils) |
| **NAT** | traduction d'adresses privées en adresse publique |
| **Politique de pare-feu** | règle qui autorise un trafic (source, destination, service) ; le reste est refusé |
| **CARP** | protocole d'adresse IP virtuelle partagée entre deux pare-feux (MASTER/BACKUP) |
| **VIP** | adresse IP virtuelle portée par le pare-feu actif |
| **pfsync** | synchronisation de la table des sessions entre deux OPNsense |
| **VXLAN** | encapsulation d'un réseau de niveau 2 dans de l'UDP (ici pour transporter WAN1/WAN2 sur ZeroTier) |
| **ZeroTier** | réseau virtuel privé par Internet qui relie nos deux PC |
