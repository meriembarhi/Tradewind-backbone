# Enable nested virtualization on Windows (for Proxmox inside VMware)

**Who needs this:** whoever runs **Proxmox inside VMware Workstation** (branch 2). Proxmox is itself a
hypervisor, so it needs the CPU's virtualization features (Intel VT-x / AMD-V) to be passed through by VMware.
That only works if **Windows is not already running its own hypervisor (Hyper-V)** underneath VMware.

**Time needed:** about 20 minutes and 1–2 restarts.

---

## Why Hyper-V and VBS are a problem

- Windows features like **Hyper-V, WSL2, Docker Desktop, Windows Sandbox, Memory Integrity, Credential
  Guard** all rely on the Windows hypervisor. When it is running, it takes control of the CPU's
  virtualization features.
- VMware then runs *on top of* Hyper-V and **cannot give VT-x/AMD-V to its VMs**. Normal VMs still work,
  but a hypervisor inside a VM (Proxmox) cannot start its own VMs.
- **VBS** (Virtualization-Based Security) and **Memory Integrity** use the same hypervisor, so they must
  be off too.

---

## Step 1 — Check that virtualization is enabled in the BIOS/UEFI

1. Open **Task Manager** (Ctrl+Shift+Esc) → **Performance** → **CPU**.
2. Look at **Virtualization** (bottom right): it must say **Enabled**.
3. If it says **Disabled**: restart, enter the BIOS/UEFI (often F2, F10, F12 or Del at boot), enable
   **Intel Virtualization Technology (VT-x)** or **AMD SVM / AMD-V**, save and restart.

> Why: without this, no virtualization works at all, nested or not.

---

## Step 2 — See the current state (before changing anything)

Open **PowerShell as administrator** (right-click Start → *Terminal (Admin)*) and run:

```powershell
# VBS status: 0 = off, 1 = enabled but not running, 2 = running
(Get-CimInstance -Namespace root\Microsoft\Windows\DeviceGuard -ClassName Win32_DeviceGuard).VirtualizationBasedSecurityStatus

# Is a hypervisor running?
systeminfo | findstr /i "hyperviseur hypervisor"
```

- If the first command shows **2**, VBS is running → must be turned off.
- If `systeminfo` says **"A hypervisor has been detected"** (or *"Un hyperviseur a été détecté"*), the
  Windows hypervisor is running → must be turned off.

> Why: so you know what to fix, and can confirm at the end that it worked.

---

## Step 3 — Choose a method

| | Method A (recommended) | Method B |
|---|---|---|
| What | A **second Windows boot entry** without the hypervisor | Turn the hypervisor off **for good** |
| Reversible | Yes: choose the entry at startup | Yes, but you have to undo the steps |
| Keeps WSL2 / Docker Desktop / Memory Integrity on your normal Windows | **Yes** | No |
| Good for | Everyday PC that also runs the lab | PC used mostly for the lab |

Do **Method A**, then **Step 5** (Memory Integrity) only if Step 6 still shows a problem.

---

## Step 4A — Create a "Lab" boot entry without the hypervisor (recommended)

In **PowerShell as administrator**:

```powershell
# 1. Copy the current boot entry under a new name
bcdedit /copy "{current}" /d "Windows - Lab VMware (sans Hyper-V)"
```

This prints something like:
`The entry was successfully copied to {xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx}.`
Copy that GUID (with the braces), then:

```powershell
# 2. Turn the hypervisor off in the NEW entry only (replace the GUID)
bcdedit /set "{xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx}" hypervisorlaunchtype off

# 3. Show the boot menu for 10 seconds at startup
bcdedit /timeout 10
```

Restart. A menu appears: choose **"Windows - Lab VMware (sans Hyper-V)"** every time you work on the lab.

> Why: the hypervisor is simply not launched in that entry, so VBS, Memory Integrity and Hyper-V cannot run
> there — but your normal Windows entry is untouched.

---

## Step 4B — Turn the hypervisor off permanently (alternative)

Only if you don't want Method A. In **PowerShell as administrator**:

```powershell
# 1. Remove the Windows features that start the hypervisor
Disable-WindowsOptionalFeature -Online -FeatureName Microsoft-Hyper-V-All -NoRestart
Disable-WindowsOptionalFeature -Online -FeatureName VirtualMachinePlatform -NoRestart
Disable-WindowsOptionalFeature -Online -FeatureName HypervisorPlatform -NoRestart
Disable-WindowsOptionalFeature -Online -FeatureName Containers-DisposableClientVM -NoRestart

# 2. Don't launch the hypervisor at boot
bcdedit /set hypervisorlaunchtype off
```

Errors like *"feature name is unknown"* just mean that feature isn't installed: ignore them.
Then do **Step 5** and restart.

> Why: each of these features (Hyper-V, Virtual Machine Platform used by WSL2/Docker, Windows Hypervisor
> Platform, Windows Sandbox) can start the hypervisor on its own.

---

## Step 5 — Turn off Memory Integrity and VBS (Method B, or if Step 6 still fails)

1. **Memory Integrity:** Start → **Windows Security** → **Device security** → **Core isolation details**
   → **Memory integrity = Off**. Restart when asked.
2. **VBS / Credential Guard** — in **PowerShell as administrator**:

```powershell
reg add "HKLM\SYSTEM\CurrentControlSet\Control\DeviceGuard" /v EnableVirtualizationBasedSecurity /t REG_DWORD /d 0 /f
reg add "HKLM\SYSTEM\CurrentControlSet\Control\Lsa" /v LsaCfgFlags /t REG_DWORD /d 0 /f
```

3. **Windows Pro/Education only** (if the setting comes back): run `gpedit.msc` →
   *Computer Configuration → Administrative Templates → System → Device Guard →
   Turn On Virtualization Based Security* → **Disabled**.

Restart.

> Why: Memory Integrity and Credential Guard are VBS features; while they are on, Windows keeps starting
> the hypervisor. On some company or school PCs these are enforced by policy — if they turn themselves back
> on, ask the IT administrator.

---

## Step 6 — Check that it worked

After restarting (into the **Lab** entry if you used Method A), in PowerShell:

```powershell
(Get-CimInstance -Namespace root\Microsoft\Windows\DeviceGuard -ClassName Win32_DeviceGuard).VirtualizationBasedSecurityStatus
systeminfo | findstr /i "hyperviseur hypervisor"
```

Expected:
- VBS status = **0**
- `systeminfo` **no longer** says "A hypervisor has been detected"; instead it lists the
  *Hyper-V Requirements* (or prints nothing).

---

## Step 7 — Enable nested virtualization on the Proxmox VM in VMware

1. Shut down the Proxmox VM.
2. **VM → Settings → Processors**: tick **"Virtualize Intel VT-x/EPT or AMD-V/RVI"**.
   Give it at least **2 vCPU** and **4–6 GB of RAM**.
3. Start the VM.
   - If VMware says *"Virtualized Intel VT-x/EPT is not supported on this platform"*, the Windows hypervisor
     is still running → go back to Steps 4–6.
4. Inside Proxmox (shell), check:

```bash
egrep -c '(vmx|svm)' /proc/cpuinfo   # must be greater than 0
```

> Why: this box is what passes VT-x/AMD-V into the VM. Without it, Proxmox installs fine but refuses to
> start VMs like OPNsense ("KVM virtualisation configured, but not available").

**Network tip:** the VMs and containers inside Proxmox use their own MAC addresses on the VMnets. If they
can't reach the network, make sure promiscuous mode is allowed on those VMnets (it is usually allowed by
default on Windows hosts).

---

## What you lose while the hypervisor is off

In the Lab boot entry (Method A) or permanently (Method B):
- **WSL2, Docker Desktop, Windows Sandbox, Hyper-V VMs** don't work.
- **Memory Integrity / Credential Guard** protections are off → slightly less protected PC.

With Method A, just reboot into the normal entry to get everything back.

## Undo everything after the project

- **Method A:** `bcdedit /delete "{GUID-of-the-Lab-entry}"` (find it with `bcdedit /enum`).
- **Method B:** `bcdedit /set hypervisorlaunchtype auto`, re-enable the Windows features you removed,
  turn **Memory integrity** back on, set the two registry values back to 1 (or delete them), restart.
