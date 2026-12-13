# Journal de travail — Machine 1 (Niama)

Légende : ✅ terminé · 🔄 en cours · ⏸ reporté · ⬜ à faire

## Semaine 1 — Fondations
- ✅ Tâches 1 à 14, 16 à 18 et 20 à 22 (voir `machine1/progress-checklist.md`)
- ✅ SRV-WAZUH local abandonné, remplacé par Wazuh Cloud

## Semaine 2 — WAN, SD-WAN et haute disponibilité
### Tâche 1 — Restes de la semaine 1
- ✅ Licence FG-HQ vérifiée
- ✅ Liens WAN1 et WAN2 vers INET-RTR vérifiés
- ✅ Pont ZeroTier vérifié et mesure de latence
- ✅ Test de redémarrage de ZT-BRIDGE et d'INET-RTR
- ✅ Accès Internet de FW-HQ-01

### Tâche 2 — Tunnels siège ↔ Branche 1
- ✅ Tunnels A1-WAN1 et A1-WAN2 établis

### Tâche 3 — Routage FG-HQ ↔ FW-HQ
- ✅ Route vers le siège par la VIP CARP du transit
- ✅ Communication siège ↔ branches 1 et 2 dans les deux sens

### Tâche 4 — Tunnels siège ↔ Branche 2
- ✅ Tunnel B2-WAN1 établi (NAT-T)
- ✅ Bascule sur B2-WAN2 constatée pendant T2

### Tâche 5 — SD-WAN sur FG-HQ
- ✅ Zones, sondes SLA, règles, routes et politiques

### Tâche 6 — Haute disponibilité FW-HQ-01 / FW-HQ-02
- ✅ VIP CARP, synchronisation XMLRPC et pfsync
- ✅ Relais DHCP dépendant de CARP
- ✅ Test T4

### Tâche 7 — Tests SD-WAN
- ✅ Test T2 (coupure de WAN1)
- ✅ Test T3 (dégradation de WAN1)

## Semaine 3 — Sécurité du siège
- ✅ Matrice de flux sur FW-HQ
- ✅ Test T9 (DMZ → interne refusé et enregistré)
- ✅ Compte lecture seule `auditor` sur FG-HQ et OPNsense (T10)
- ✅ Durcissement de l'administration (FG-HQ et OPNsense)
- ✅ Sauvegardes de configuration et snapshots
- ✅ Réseau préparé pour les agents Wazuh Cloud
- ✅ Antivirus et filtrage web sur FG-HQ (tests avec le WAN à faire)
- ✅ Synchronisation horaire du siège
- ✅ Nettoyage de l'environnement VMware (DHCP désactivé sur les segments WAN et transit)
- ⏸ VIP DMZ et VPN SSL (limites de la licence)

## Avec Meriem
- ✅ Réveil du WAN
- ✅ Tests T2 et T3
- ⬜ Wazuh Cloud (compte, agents, blocage automatique)
- ⬜ Tunnel siège ↔ cloud et test T5
- ⬜ Tests T6, T7 et T8
- ⬜ Suricata sur FW-HQ, tests antivirus et filtrage web, test T1 final

## Livrables
- ⬜ Répétition T1–T10 et tableau des tests
- ⬜ Exports nettoyés, schéma, rapport final, vidéo
