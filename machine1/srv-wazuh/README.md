# SRV-WAZUH — OBSOLETE (D043, 2026-12-08)

The on-premises Wazuh OVA (SRV-WAZUH, 10.1.20.20, HQ SERVERS) is **abandoned**: on Machine 1 the indexer, manager and
dashboard never ran together. The SOC now uses **Wazuh Cloud** (managed, 14-day trial) — decision **D043** in
`docs/decisions.md`, runbook `docs/plan/wazuh-cloud.md`.

- Agents connect outbound over the Internet (TCP 1514/1515) to `<WAZUH_CLOUD_ADDRESS>`, not to 10.1.20.20.
- Firewall syslog goes to a local relay per site (HQ: `<HQ_RELAY_IP>`, branch 2: LXC-DNS 10.3.20.11).
- HQ relay configuration and agent `<localfile>` / active-response blocks go to `machine1/hq-relay/` (week 4).

Nothing in this folder is used any more; it is kept for history only.
