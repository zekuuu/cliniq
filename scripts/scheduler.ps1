<#
.SYNOPSIS
  Installs, checks or removes the Windows scheduled task that runs CLINIQ's scheduler (ADR-103).

.DESCRIPTION
  Laravel's scheduler (nightly backup and its catch-up, missed follow-ups, holiday sync) only runs
  when something calls `php artisan schedule:run` every minute. This script registers that call as
  one Windows scheduled task, "CLINIQ Scheduler":
    - it runs as the clinician's Windows account, whether or not anyone is signed in, with no
      stored password (S4U), so no window ever appears and a password change does not break it;
    - every minute for as long as the PC is on; as soon as possible after a missed start; never two
      at once; on battery too; never wakes the PC; a run that hangs is stopped after 1 hour.

  install   Creates the task, or updates it (running install twice never makes a second task).
  status    Read-only report: the task, its last run, the app's own heartbeat, and the services,
            time zone and queue setting the scheduler relies on. Changes nothing.
  remove    Deletes this one task after asking. Deletes no files.

  install and remove need an administrator terminal. Add -WhatIf to see what would happen.

.EXAMPLE
  npm run scheduler:install
  npm run scheduler:install -- -WhatIf
  npm run scheduler:status
  npm run scheduler:remove
  powershell -ExecutionPolicy Bypass -File scripts\scheduler.ps1 install -PhpPath "D:\xampp\php\php.exe"
#>
[CmdletBinding(SupportsShouldProcess = $true)]
param(
    [Parameter(Position = 0)]
    [ValidateSet('install', 'status', 'remove')]
    [string]$Command = 'status',

    # Where XAMPP's PHP is. Leave it out to use C:\xampp\php\php.exe (install asks if that is missing).
    [string]$PhpPath,

    # The task's name. Only change it for a test (for example "CLINIQ Scheduler Test").
    [string]$TaskName = 'CLINIQ Scheduler',

    # The CLINIQ folder (the one holding backend\artisan). Defaults to the folder above this script.
    [string]$ProjectPath,

    # The Windows account the task runs as. Defaults to the person signed in at the screen.
    [string]$User,

    # remove only: do not ask before removing.
    [switch]$Yes
)

$DefaultPhp = 'C:\xampp\php\php.exe'
if (-not $ProjectPath) { $ProjectPath = Split-Path -Parent $PSScriptRoot }   # not in param(): it is empty there in PowerShell 5.1
# Load the task modules with -WhatIf switched off for a moment, so a dry run prints only the task.
$dryRun = [bool]$WhatIfPreference; $WhatIfPreference = $false
Import-Module CimCmdlets, ScheduledTasks
$WhatIfPreference = $dryRun

# ---------- Small helpers (also used by scripts\scheduler.test.ps1) ----------

function Test-PhpPath([string]$Path) {
    # A usable PHP is an existing file called php.exe.
    return [bool]($Path -and (Test-Path -LiteralPath $Path -PathType Leaf) -and ((Split-Path -Leaf $Path) -ieq 'php.exe'))
}

function Test-CanAsk {
    # True only when a person can answer a question typed in this window.
    $nonInteractive = [Environment]::GetCommandLineArgs() | Where-Object { $_ -like '-NonI*' }
    return [Environment]::UserInteractive -and -not [Console]::IsInputRedirected -and -not $nonInteractive
}

function Resolve-PhpPath {
    param([string]$Given, [string]$Default = $DefaultPhp, [bool]$CanAsk, [scriptblock]$Ask = { param($q) Read-Host $q })
    if ($Given) {
        $Given = $Given.Trim().Trim('"')
        if (Test-PhpPath $Given) { return (Resolve-Path -LiteralPath $Given).Path }
        throw "PHP was not found at '$Given'. -PhpPath must be the full path to php.exe, for example C:\xampp\php\php.exe."
    }
    if (Test-PhpPath $Default) { return $Default }
    if (-not $CanAsk) {
        throw "PHP was not found at $Default. Run again with -PhpPath and the full path to php.exe, for example -PhpPath `"D:\xampp\php\php.exe`"."
    }
    $answer = [string](& $Ask "PHP was not found at $Default. Type the full path to php.exe (for example D:\xampp\php\php.exe)")
    $answer = $answer.Trim().Trim('"')
    if (Test-PhpPath $answer) { return (Resolve-Path -LiteralPath $answer).Path }
    throw "PHP was not found at '$answer'. Nothing was installed. Find php.exe in your XAMPP folder, then run install again."
}

function Get-BackendPaths([string]$Project) {
    $backend = Join-Path $Project 'backend'
    return @{ Backend = $backend; Artisan = (Join-Path $backend 'artisan'); Autoload = (Join-Path $backend 'vendor\autoload.php') }
}

function Get-DefaultUser {
    # The person signed in at the screen, even when this window was elevated with an IT account.
    try { $console = (Get-CimInstance Win32_ComputerSystem -ErrorAction Stop).UserName } catch { $console = $null }
    if ($console) { return $console }
    # Started by the Developer Console's worker as SYSTEM (ADR-109): never fall back to the computer account.
    if ([Security.Principal.WindowsIdentity]::GetCurrent().User.Value -eq 'S-1-5-18') {
        throw 'Nobody is signed in at this PC. Sign in as the clinician, or name the Windows account to use.'
    }
    return "$env:USERDOMAIN\$env:USERNAME"
}

function New-CliniqTaskParts([string]$Php, [string]$Artisan, [string]$Backend, [string]$Account) {
    # Every setting below was checked against Microsoft's ScheduledTasks documentation (ADR-103).
    return @{
        Action    = New-ScheduledTaskAction -Execute $Php -Argument "`"$Artisan`" schedule:run" -WorkingDirectory $Backend
        # One time trigger repeating every minute; with no repetition duration it repeats forever.
        Trigger   = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 1)
        # S4U: runs whether or not the user is signed in, no stored password, local drives only.
        Principal = New-ScheduledTaskPrincipal -UserId $Account -LogonType S4U -RunLevel Limited
        Settings  = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew `
            -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Hours 1)
    }
}

function Get-ResultText([long]$Code) {
    # Plain words for the task's "last run result".
    if ($Code -lt 0) { $Code += 4294967296 }   # a signed HRESULT read as a negative number
    $hex = '0x{0:X8}' -f $Code
    switch ($hex) {
        '0x00000000' { return 'OK' }
        '0x00041303' { return 'it has not run yet' }
        '0x00041301' { return 'running now' }
        '0x00041306' { return 'it was stopped before it finished' }
        '0x8007052E' { return "Windows refused to start it as this account without a stored password ($hex). This can happen with a Microsoft-account sign-in. See Troubleshooting in Environment-Setup.md, 'Scheduler on Windows'." }
        '0x80070569' { return "Windows refused to start it as this account without a stored password: the account may not run background tasks ($hex). See Troubleshooting in Environment-Setup.md, 'Scheduler on Windows'." }
        '0x80070005' { return "Windows denied access when starting it ($hex). See Troubleshooting in Environment-Setup.md, 'Scheduler on Windows'." }
        '0x80070002' { return "PHP or the CLINIQ folder was not found ($hex). Run install again." }
        '0x800710E0' { return "Windows did not start it, for example because a condition was not met ($hex)." }
        default {
            if ($Code -gt 0 -and $Code -lt 0x10000) { return "PHP stopped with an error (code $Code). See backend\storage\logs\laravel.log." }
            return "Windows reported $hex."
        }
    }
}

function Get-TaskPathProblem($Task, [string]$ExpectedArtisan) {
    # Returns a plain sentence when the task points somewhere stale, or $null when its paths are fine.
    $action = @($Task.Actions)[0]
    $php = [string]$action.Execute
    $artisan = ([string]$action.Arguments -replace '^\s*"([^"]+)".*$', '$1')
    if (-not (Test-PhpPath $php)) { return "the task runs PHP at '$php', which no longer exists. Run install again." }
    if (-not (Test-Path -LiteralPath $artisan -PathType Leaf)) { return "the task points to '$artisan', which no longer exists (was the folder moved?). Run install again from the CLINIQ folder." }
    if ($ExpectedArtisan -and ((Resolve-Path -LiteralPath $artisan).Path -ne (Resolve-Path -LiteralPath $ExpectedArtisan -ErrorAction SilentlyContinue).Path)) {
        return "the task points to another copy of CLINIQ at '$artisan'. Run install from the folder the clinic uses."
    }
    return $null
}

function Test-Elevated {
    return ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function Write-Line([string]$Label, [string]$Text) { Write-Output ('  {0,-18}{1}' -f "${Label}:", $Text) }

# ---------- The three commands ----------

function Invoke-Install {
    $paths = Get-BackendPaths $ProjectPath
    if (-not (Test-Path -LiteralPath $paths.Artisan -PathType Leaf)) {
        throw "backend\artisan was not found under '$ProjectPath'. Run this from the CLINIQ folder, or pass -ProjectPath."
    }
    if (-not $WhatIfPreference -and -not (Test-Elevated)) {
        throw 'Installing needs an administrator terminal. Open Terminal or PowerShell with "Run as administrator" (or double-click scripts\scheduler.bat), then run it again.'
    }
    $php = Resolve-PhpPath -Given $PhpPath -CanAsk ((-not $WhatIfPreference) -and (Test-CanAsk))
    if (-not (Test-Path -LiteralPath $paths.Autoload -PathType Leaf)) {
        $msg = "backend\vendor is missing, so every run would fail. Run 'composer install' in backend first."
        if (-not $WhatIfPreference) { throw $msg }
        Write-Warning $msg
    }
    $account = if ($User) { $User } else { Get-DefaultUser }
    $parts = New-CliniqTaskParts -Php $php -Artisan $paths.Artisan -Backend $paths.Backend -Account $account
    $existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue

    if ($WhatIfPreference) {
        $t = $parts.Trigger; $s = $parts.Settings; $a = $parts.Action
        Write-Output "What install would $(if ($existing) { 'update' } else { 'create' }) (nothing was changed):"
        Write-Line 'Task name' "$TaskName$(if ($existing) { ' (replaces the one already there)' })"
        Write-Line 'Runs as' "$account, whether signed in or not, no stored password (LogonType $($parts.Principal.LogonType), RunLevel $($parts.Principal.RunLevel))"
        Write-Line 'Program' $a.Execute
        Write-Line 'Arguments' $a.Arguments
        Write-Line 'Start in' $a.WorkingDirectory
        Write-Line 'Trigger' "from $(([datetime]$t.StartBoundary).ToString('yyyy-MM-dd HH:mm')) local time, every $($t.Repetition.Interval), duration $(if ($t.Repetition.Duration) { $t.Repetition.Duration } else { 'none (forever)' })"
        Write-Line 'Missed start' "run as soon as possible (StartWhenAvailable $($s.StartWhenAvailable))"
        Write-Line 'Already running' "do not start a second one (MultipleInstances $($s.MultipleInstances))"
        Write-Line 'On battery' "start (DisallowStartIfOnBatteries $($s.DisallowStartIfOnBatteries)), keep running (StopIfGoingOnBatteries $($s.StopIfGoingOnBatteries))"
        Write-Line 'Wake the PC' "no (WakeToRun $($s.WakeToRun))"
        Write-Line 'Time limit' "stop a run after 1 hour (ExecutionTimeLimit $($s.ExecutionTimeLimit))"
        return
    }

    Register-ScheduledTask -TaskName $TaskName -Action $parts.Action -Trigger $parts.Trigger -Principal $parts.Principal `
        -Settings $parts.Settings -Description 'Runs php artisan schedule:run every minute for CLINIQ (scripts\scheduler.ps1, ADR-103).' -Force | Out-Null
    Write-Output "$(if ($existing) { 'Updated' } else { 'Installed' }) the task '$TaskName': every minute, as $account, no window, no stored password."
    Write-Output 'Check it in a minute or two with: npm run scheduler:status'
}

function Invoke-Remove {
    $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    if (-not $task) { Write-Output "There is no task called '$TaskName'. Nothing to remove."; return }
    if ($WhatIfPreference) { Write-Output "Would remove the task '$TaskName' and nothing else (no files). Nothing was changed."; return }
    if (-not (Test-Elevated)) { throw 'Removing needs an administrator terminal. Open Terminal or PowerShell with "Run as administrator", then run it again.' }
    if (-not $Yes) {
        if (-not (Test-CanAsk)) { throw "Removing asks first, and nobody can answer here. Run it in a terminal, or add -Yes." }
        $answer = Read-Host "Remove the task '$TaskName'? Automatic backups and the daily jobs stop until it is installed again. Type Y to remove"
        if ($answer.Trim() -notmatch '^(y|yes)$') { Write-Output 'Nothing was removed.'; return }
    }
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
    Write-Output "Removed the task '$TaskName'. No files were deleted."
}

function Get-Check([bool]$Ok, [string]$Text, [string]$Fix) {
    if ($Ok) { return "OK      $Text" }
    return "Check   $Text. $Fix"
}

function Invoke-Status {
    $paths = Get-BackendPaths $ProjectPath
    Write-Output "CLINIQ scheduler status ($(Get-Date -Format 'yyyy-MM-dd HH:mm'))"
    $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    $php = if ($PhpPath) { $PhpPath } else { $DefaultPhp }
    if (-not $task) {
        $hint = if (Test-Elevated) { '' } else { ' (if it was installed from an administrator terminal, run status there too)' }
        Write-Line 'Task' "Not installed$hint. Automatic backups and the daily jobs do not run. Install: npm run scheduler:install"
    } else {
        $info = Get-ScheduledTaskInfo -TaskName $TaskName
        $action = @($task.Actions)[0]
        $php = [string]$action.Execute
        Write-Line 'Task' "Installed, $($task.State)"
        $mode = if ([string]$task.Principal.LogonType -eq 'S4U') { 'whether signed in or not, no stored password' } else { "logon type $($task.Principal.LogonType)" }
        Write-Line 'Runs as' "$($task.Principal.UserId), $mode"
        Write-Line 'Runs' "$php $($action.Arguments)"
        $problem = Get-TaskPathProblem $task $paths.Artisan
        Write-Line 'Paths' $(if ($problem) { "Check: $problem" } else { 'OK' })
        $last = if ($info.LastRunTime -and $info.LastRunTime.Year -gt 2000) { $info.LastRunTime.ToString('yyyy-MM-dd HH:mm') } else { 'never' }
        Write-Line 'Last run' "$last, $(Get-ResultText $info.LastTaskResult)"
        Write-Line 'Next run' $(if ($info.NextRunTime) { $info.NextRunTime.ToString('yyyy-MM-dd HH:mm') } else { 'none scheduled' })
    }

    # The app's own heartbeat (ADR-098), read through the existing BackupSchedule class. Read-only.
    $phpOk = Test-PhpPath $php
    $appOk = $phpOk -and (Test-Path -LiteralPath $paths.Autoload -PathType Leaf)
    if (-not $phpOk) {
        Write-Line 'App heartbeat' "Check: PHP was not found at '$php', so the app could not be asked."
    } elseif (-not $appOk) {
        Write-Line 'App heartbeat' "Check: backend\vendor is missing, so the app could not be asked. Run 'composer install' in backend."
    } else {
        $out = & $php $paths.Artisan tinker '--execute=echo(json_encode(app(App\Modules\BackupVerification\Services\BackupSchedule::class)->summary()));' 2>$null
        $json = @($out) | Where-Object { $_ -like '{*' } | Select-Object -Last 1
        if ($json) {
            $s = $json | ConvertFrom-Json
            $seen = if ($s.schedulerLastSeenAt) { $s.schedulerLastSeenAt } else { 'never' }
            $state = if ($s.schedulerRunning) { 'running' } else { 'not running: no check in the last day (the Backup page says "Automatic backups are not running")' }
            Write-Line 'App heartbeat' "last scheduler check $seen, $state"
            Write-Line 'Next backup' $s.nextAt
        } else {
            Write-Line 'App heartbeat' 'Check: the app did not answer. Is MariaDB running? Run the command in COMMANDS.md, Scheduler, by hand to see the error.'
        }
    }

    # What the scheduler relies on, reported only (ADR-103). Service names come from XAMPP's own settings.
    Write-Output 'Things the scheduler relies on (reported, not changed):'
    $ini = if ($phpOk) { Join-Path (Split-Path -Parent (Split-Path -Parent $php)) 'xampp-control.ini' } else { '' }
    $names = @{ Apache = 'Apache2.4'; MySQL = 'mysql' }
    if ($ini -and (Test-Path -LiteralPath $ini)) {
        $section = ''
        foreach ($line in Get-Content -LiteralPath $ini) {
            if ($line -match '^\[(.+)\]') { $section = $Matches[1] }
            elseif ($section -eq 'ServiceNames' -and $line -match '^(Apache|MySQL)=(.+)$') { $names[$Matches[1]] = $Matches[2].Trim() }
        }
    }
    foreach ($key in 'MySQL', 'Apache') {
        $label = if ($key -eq 'MySQL') { 'MariaDB' } else { 'Apache' }
        $svc = Get-Service -Name $names[$key] -ErrorAction SilentlyContinue
        if (-not $svc) {
            Write-Line $label (Get-Check $false "not a Windows service ('$($names[$key])')" "Fix: open the XAMPP Control Panel as administrator and tick 'Svc' next to $key.")
        } else {
            Write-Line $label (Get-Check ([string]$svc.StartType -eq 'Automatic') "service '$($svc.Name)' starts $($svc.StartType), now $($svc.Status)" "Fix: in services.msc set '$($svc.Name)' to start Automatic.")
        }
    }
    $tz = Get-TimeZone
    Write-Line 'Windows zone' (Get-Check ($tz.BaseUtcOffset.TotalHours -eq 8 -and -not $tz.SupportsDaylightSavingTime) $tz.DisplayName "Fix: Settings > Time & language > set the time zone to (UTC+08:00) Kuala Lumpur, Singapore (Manila's zone).")
    if ($phpOk) {
        $zone = [string](& $php '-r' 'echo(ini_get(''date.timezone''));' 2>$null)
        Write-Line 'php.ini zone' (Get-Check ($zone -eq 'Asia/Manila') "date.timezone is '$zone'" "Fix: set date.timezone=Asia/Manila in $(Split-Path -Parent $php)\php.ini (CLINIQ itself always uses Asia/Manila).")
    }
    if ($appOk) {
        $queue = (@(& $php $paths.Artisan config:show queue.default 2>$null) -join ' ') -replace '.*queue\.default\W*(\w+).*', '$1'
        Write-Line 'Queue' (Get-Check ($queue -eq 'sync') "QUEUE_CONNECTION is '$queue'" "Fix: set QUEUE_CONNECTION=sync in backend\.env, then run php artisan optimize.")
    }
}

# ---------- Run (skipped when the test script dot-sources this file) ----------

if ($MyInvocation.InvocationName -ne '.') {
    try {
        switch ($Command) { 'install' { Invoke-Install } 'remove' { Invoke-Remove } default { Invoke-Status } }
        exit 0
    } catch {
        Write-Host "CLINIQ scheduler: $($_.Exception.Message)" -ForegroundColor Red
        exit 1
    }
}
