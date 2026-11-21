> ⚠️ **Superseded by decision D010 (2026-11-21):** KALI is now Meriem's existing **Kali VM** on VMnet4
> (192.0.2.100/24, gw 192.0.2.1), not a Docker container. `docker-compose.yml` was removed; this folder is kept
> only for reference. See `docs/week1-member2-meriem.md` task 14.

# KALI container (Machine 2 — Member 2: Meriem)

**Goal:** run the attacker `KALI` (`192.0.2.100`, gw `192.0.2.1`, VMnet4) as a Docker container inside the
INET router VM instead of a separate VM. It saves several GB on C: (see `docs/decisions.md` D007).

Tools: `nmap` (T6), `hydra` (T7), `sqlmap` (T8). Use them **only against this isolated lab**.

> 📸 **Snapshot the INET router VM before step 1.** Steps 1–2 change its network configuration.

---

## 1. One-time: move 192.0.2.1 to a macvlan shim (`atk0`)

**Why:** a macvlan container cannot talk to its parent interface's own IP. If `192.0.2.1` stays on `eth2`,
KALI cannot reach its gateway. Putting `192.0.2.1` on a macvlan sibling (`atk0`) fixes this. The address does not change.

In `/etc/network/interfaces` on the INET router (Debian), replace the `eth2` block with:

```
auto eth2
iface eth2 inet manual
    up ip link set eth2 up

auto atk0
iface atk0 inet static
    address 192.0.2.1/24
    pre-up ip link add atk0 link eth2 type macvlan mode bridge
    post-down ip link del atk0
```

Then apply the change: `systemctl restart networking`, or reboot.

Any firewall/NAT rule on the INET router that names `eth2` must now name **`atk0`**.

**Check:**

```bash
ip -br addr show atk0      # 192.0.2.1/24, UP
ip -br addr show eth2      # UP, no IPv4
```

## 2. One-time: install Docker without iptables management

**Why:** when Docker starts, it sets the iptables `FORWARD` policy to `DROP`. That would stop the INET router
from routing between WAN1, WAN2 and the attacker network. Macvlan does not need Docker's iptables rules.

```bash
apt-get update && apt-get install -y docker.io docker-compose-plugin   # or Docker's official repo
mkdir -p /etc/docker
cat > /etc/docker/daemon.json <<'EOF'
{ "iptables": false, "ip6tables": false, "bridge": "none" }
EOF
systemctl restart docker
```

If the `docker-compose-plugin` package is not found, install Docker from Docker's official Debian
repository, which provides it.

**Check:**

```bash
iptables -S FORWARD | head -1   # must still be your own policy (not changed to DROP by Docker)
sysctl net.ipv4.ip_forward      # = 1
```

## 3. Start KALI

Copy this folder to the INET router, for example with `git clone` of the repo or `scp`. Then:

```bash
cd machine2/inet-router/kali
mkdir -p results
docker compose up -d --build
docker exec -it KALI bash
```

**Check from inside KALI:**

```bash
ip -br addr              # 192.0.2.100/24 on eth0
ip route                 # default via 192.0.2.1
ping -c 3 192.0.2.1      # INET router (via atk0)
ping -c 3 203.0.113.10   # HQ WAN1 (once FG-HQ is up)
```

## 4. Test commands (fill the placeholders from docs/decisions.md)

```bash
# T6 — scan the HQ public address
nmap -sS -sV -T4 203.0.113.10 -oN /root/results/T6-nmap.txt

# T7 — SSH brute force on the test target (only with the test-only firewall policy enabled)
hydra -l <TEST_USER> -P /root/wordlists/passwords.txt ssh://<DMZ_SSH_TEST_TARGET> -t 4 -o /root/results/T7-hydra.txt

# T8 — SQL injection on the cloud portal
sqlmap -u "http://<CLOUD_PUBLIC_IP>/<PATH>?id=1" --batch --level 2 --output-dir=/root/results/T8-sqlmap
```

Copy evidence from `results/` to `tests/T6`, `tests/T7` and `tests/T8`. The `results/` folder itself is git-ignored.

## Rollback

```bash
docker compose down            # stop and remove KALI and the attacker network
docker image rm lab/kali-tools # free the disk space
```

Then restore the original `eth2` block in `/etc/network/interfaces`, or revert to the snapshot.

## Troubleshooting

| Symptom | Cause / fix |
|---|---|
| KALI cannot ping 192.0.2.1 | `192.0.2.1` is still on `eth2` instead of `atk0` (step 1) |
| Routing between WAN1/WAN2 stops after installing Docker | Docker changed FORWARD to DROP. Check `daemon.json` (step 2) and run `iptables -P FORWARD ACCEPT` (or your own policy). |
| KALI has no traffic on VMnet4 | Allow promiscuous mode on the INET router's `eth2` adapter / VMnet4. Each container has its own MAC address. |
