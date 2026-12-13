# Journal de travail — Machine 1 (Niama)

Légende : ✅ terminé · 🔄 en cours · ⏸ reporté · ⬜ à faire

## Semaine 1 — Fondations
- ✅ Tâches 1 à 14, 16 à 18 et 20 à 22 (voir `machine1/progress-checklist.md`)
- ✅ SRV-WAZUH local abandonné et supprimé, remplacé par Wazuh Cloud

## Semaine 2 — WAN, SD-WAN et haute disponibilité
### Tâche 1 — Restes de la semaine 1
- ✅ Licence FG-HQ vérifiée (Valid)
- ✅ Liens WAN1 et WAN2 vers INET-RTR vérifiés
- ✅ Pont ZeroTier vérifié (lien direct) et mesure de latence couche par couche
- ✅ Test de redémarrage de ZT-BRIDGE et d'INET-RTR
- ✅ Snapshots `vxlan-ok`

### Tâche 2 — Tunnels siège ↔ Branche 1
- ✅ Tunnels A1-WAN1 et A1-WAN2 établis
- ✅ Adresses IP des interfaces tunnel et pings dans les tunnels

### Tâche 3 — Routage FG-HQ ↔ FW-HQ
- ✅ Route vers le siège par la VIP CARP 10.1.0.4
- ✅ Pings FG-HQ ↔ PC-HQ ↔ SRV-AD
- ✅ PC-HQ ↔ branches 1 et 2 dans les deux sens

### Tâche 4 — Tunnels siège ↔ Branche 2
- ✅ Tunnel B2-WAN1 établi (NAT-T)
- ⏸ B2-WAN2 (secours, à tester avec Meriem)

### Tâche 5 — SD-WAN sur FG-HQ
- ✅ Zones ZN-INET et ZN-VPN
- ✅ Sondes SLA_INET, SLA_A1, SLA_B2 (paramètres adaptés au labo)
- ✅ Règles SD-WAN, routes et politiques (3/3)

### Tâche 6 — Haute disponibilité FW-HQ-01 / FW-HQ-02
- ✅ Préparation (règles temporaires, snapshots)
- ✅ 4 VIP CARP (USERS, SERVERS, DMZ, TRANSIT)
- ✅ Synchronisation XMLRPC et pfsync
- ✅ Relais DHCP dépendant de CARP
- ⬜ Test T4

### Tâche 7 — Tests T2 / T3
- ✅ T2 : coupure WAN1 → Internet 0,4 s, Branche 1 4,0 s, Branche 2 basculée sur B2-WAN2, retour automatique sur WAN1
- ✅ T3 : dégradation tc netem (perte 25-35 % sur vxlan10) → WAN1 alive mais hors SLA, règles sur WAN2, retour automatique

## Semaine 3 — Sécurité du siège
- ✅ Matrice de flux sur FW-HQ (alias, règles USERS, SERVERS, DMZ, TRANSIT, PFSYNC, fin des règles temporaires)
- ✅ Compte lecture seule `auditor` sur FG-HQ et OPNsense (T10)
- ✅ Durcissement de l'administration FG-HQ (trusthost, pas d'admin côté WAN)
- ✅ Interface web OPNsense limitée à ADMIN et PFSYNC
- ✅ Sauvegardes de configuration (hors dépôt) et snapshots `config-ok-1212`
- ✅ Réseau préparé pour les agents Wazuh Cloud (FW-HQ + FG-HQ)
- ⬜ Antivirus et filtrage web sur FG-HQ
- ⏸ VIP DMZ et VPN SSL (limites de la licence)

## Reste à faire avec Meriem
- ✅ Réveil du WAN : liens, tunnels, sondes, SD-WAN, Internet au siège, branches dans les deux sens, nginx sur SRV-WEB-DMZ (reste : heure SRV-AD et PC-HQ)
- ✅ T2 / T3
- ⬜ Wazuh Cloud (compte, agents, blocage automatique)
- ⬜ Tunnel siège ↔ cloud et T5
- ⬜ T6 / T7 / T8
- ⬜ Suricata sur FW-HQ, test antivirus, B2-WAN2, T1 final

## Livrables
- ⬜ Répétition T1–T10 et tableau des tests
- ⬜ Exports nettoyés dans le dépôt, schéma, rapport final, vidéo
