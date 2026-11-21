# FG-A1 — Branch 1 FortiGate — week 1 configuration (2026-11-21)

Status: **applied and tested**, snapshot "base-ok". No password in this file (D025): the admin password is in `C:\ISO\lab-passwords.txt`.

## VM and licence
- Image: `FortiGate-VM64.ovf` from `FGT_VM64-v7.4.13.M-build2933-FORTINET.out.ovf.zip` → **FortiOS 7.4.13 build 2933** (D003, D019).
- VMware: 1 vCPU, 2 GB RAM, **exactly 3 NICs** (NICs 4–10 of the OVF removed — licence limit, D021).
- Licence: free permanent **EVAL** licence on Meriem's Fortinet account. Model EVAL, 1 CPU, 2 GB, **max 3 interfaces / 3 policies / 3 routes**, low encryption only, no FortiGuard (no IPS/AV/web filter updates).
- Licence use after week 1: interfaces 3/3 · policies 1/3 · static routes 1/3.

## Interfaces

| Port | VMware | Role | Address | allowaccess |
|---|---|---|---|---|
| port1 | VMnet2 | WAN1 | 203.0.113.20/24 | ping ssh (SSH restricted by trusthost) |
| port2 | VMnet3 | WAN2 | 198.51.100.20/24 | ping |
| port3 | VMnet14 | Branch 1 LAN | 10.2.10.1/24 | ping |
| ~~port4~~ | — | admin 10.99.0.21 (plan) | **not configured** (3-interface licence, D021) | — |

## CLI used

> Settings as applied. Commands typed in the console need the US keyboard layout (D022); SSH (`ssh fg-a1`) avoids the problem.
> To compare with the device: `show system global`, `show system interface`, `show system dns`, `show system ntp`, `show system dhcp server`, `show firewall policy`, `show router static`.

### Hostname, timezone, admin timeout (D018)
```
config system global
    set hostname FG-A1
    set timezone "UTC"
    set admintimeout 30
end
```
FortiOS maps Africa/Casablanca to UTC+1, so FortiGates use UTC (D018). Check: `get system global | grep -i timezone` and `execute date`.

### No automatic firmware upgrade (D019)
```
config system fortiguard
    set auto-firmware-upgrade disable
end
```

### Interfaces
```
config system interface
    edit port1
        set ip 203.0.113.20 255.255.255.0
        set allowaccess ping ssh
    next
    edit port2
        set ip 198.51.100.20 255.255.255.0
        set allowaccess ping
    next
    edit port3
        set ip 10.2.10.1 255.255.255.0
        set allowaccess ping
    next
end
```

### Default route
```
config router static
    edit 1
        set gateway 203.0.113.1
        set device port1
    next
end
```
(`dst` left at its default 0.0.0.0/0. WAN2 and SD-WAN come in week 2.)

### DNS (D020)
```
config system dns
    set primary 8.8.8.8
    set secondary 1.1.1.1
    set protocol cleartext
end
```

### NTP from INET-RTR (D013)
```
config system ntp
    set ntpsync enable
    set type custom
    config ntpserver
        edit 1
            set server "203.0.113.1"
        next
    end
end
```
Check: `diagnose sys ntp status` → server 203.0.113.1 reachable, synchronised (offset ~9 ms on 2026-11-21).

### DHCP server for Branch 1 LAN (D023)
```
config system dhcp server
    edit 1
        set interface "port3"
        set default-gateway 10.2.10.1
        set netmask 255.255.255.0
        set dns-service default
        set ntp-service local
        set vci-match disable
        config ip-range
            edit 1
                set start-ip 10.2.10.100
                set end-ip 10.2.10.200
            next
        end
    next
end
```
`vci-match disable` is required, otherwise only Fortinet devices get a lease. Check: `execute dhcp lease-list`.

### Temporary firewall policy (replaced in week 3)
```
config firewall policy
    edit 1
        set name "LAN-to-WAN-temp"
        set srcintf "port3"
        set dstintf "port1"
        set srcaddr "all"
        set dstaddr "all"
        set action accept
        set schedule "always"
        set service "ALL"
        set nat enable
    next
end
```
Only for week-1 tests (PC-A1 → Internet). Week 3 replaces it with the CLAUDE.md section 5 flows (HTTP/HTTPS/DNS + security profiles).

### Admin access only from INET-RTR (D021)
```
config system admin
    edit "admin"
        set trusthost1 203.0.113.1 255.255.255.255
    next
end
```
SSH on port1 is accepted only from 203.0.113.1 (INET-RTR). The Windows host reaches FG-A1 with `ssh fg-a1` (ProxyJump through INET-RTR — see `README.md`). The console is not affected by trusthost.
**Rule:** never enable `https`/`ssh` on a WAN port without a trusthost.

## Tests (2026-11-21)
```
execute ping 203.0.113.1      # INET-RTR WAN1   OK
execute ping 198.51.100.1     # INET-RTR WAN2   OK
execute ping 8.8.8.8          # Internet via INET-RTR NAT   OK
execute ping google.com       # DNS cleartext   OK
diagnose sys ntp status       # synchronised to 203.0.113.1
```
Still to test with PC-A1 (task 10): lease in 10.2.10.100–200, ping 10.2.10.1 and 203.0.113.1, Internet through `LAN-to-WAN-temp`.

## Troubleshooting — licence "Invalid" (D026)
If forwarded traffic (e.g. PC-A1 → Internet) suddenly stops while `execute ping` from FG-A1 still works, and `diagnose debug flow` stops right after "find a route":
```
get system status | grep -i license     # must be Valid
```
If it is not Valid: re-enter `vm-license-options`, run `execute vm-license`, then check `get system status` again. FG-A1 must reach FortiGuard (route via 203.0.113.1, DNS cleartext, INET-RTR NAT up).

## Rollback
- Revert the VM to snapshot "base-ok", or remove one item, e.g. `config firewall policy` → `delete 1`; `config system admin` → `edit admin` → `unset trusthost1`.
- Back up before changes: `execute backup config ...` to a file **outside the repo** (full backups contain password hashes; `.gitignore` excludes `*-backup-*.conf`).
