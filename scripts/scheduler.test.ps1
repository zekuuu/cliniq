# Checks the parts of scripts\scheduler.ps1 that can be tested without creating a task (ADR-103):
# PHP path discovery, the prompt, the task definition, stale paths and the plain result messages.
# Run: npm run scheduler:test
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'scheduler.ps1')

$failed = 0
function Check([string]$Name, [bool]$Ok) {
    if ($Ok) { Write-Output "ok    $Name" } else { Write-Output "FAIL  $Name"; $script:failed++ }
}
function Get-Error([scriptblock]$Block) { try { & $Block; return '' } catch { return $_.Exception.Message } }

$tmp = Join-Path ([IO.Path]::GetTempPath()) "cliniq scheduler test $PID"
New-Item -ItemType Directory -Path $tmp -Force | Out-Null
try {
    $fakePhp = Join-Path $tmp 'php.exe'; Set-Content -LiteralPath $fakePhp -Value ''
    $other = Join-Path $tmp 'notphp.exe'; Set-Content -LiteralPath $other -Value ''
    $missing = Join-Path $tmp 'missing\php.exe'

    # PHP discovery
    Check 'php.exe in a folder with spaces is accepted' (Test-PhpPath $fakePhp)
    Check 'a file not called php.exe is refused' (-not (Test-PhpPath $other))
    Check 'a missing path is refused' (-not (Test-PhpPath $missing))
    Check 'the default is used when it exists' ((Resolve-PhpPath -Default $fakePhp -CanAsk $false) -eq $fakePhp)
    Check '-PhpPath in quotes is accepted' ((Resolve-PhpPath -Given "`"$fakePhp`"" -Default $missing -CanAsk $false) -eq $fakePhp)
    Check 'a wrong -PhpPath fails plainly' ((Get-Error { Resolve-PhpPath -Given $other -Default $fakePhp -CanAsk $false }) -like "PHP was not found at '*notphp.exe'*")
    Check 'missing default with nobody to ask fails plainly, no hang' ((Get-Error { Resolve-PhpPath -Default $missing -CanAsk $false -Ask { throw 'asked' } }) -like 'PHP was not found at*-PhpPath*')
    Check 'missing default asks and takes the answer' ((Resolve-PhpPath -Default $missing -CanAsk $true -Ask { param($q) $fakePhp }) -eq $fakePhp)
    Check 'a wrong answer fails plainly' ((Get-Error { Resolve-PhpPath -Default $missing -CanAsk $true -Ask { param($q) $other } }) -like '*Nothing was installed*')

    # Project paths come from the script's own folder
    $paths = Get-BackendPaths (Split-Path -Parent $PSScriptRoot)
    Check 'backend\artisan is found from the script folder' (Test-Path -LiteralPath $paths.Artisan)

    # The task definition (built in memory only; nothing is registered)
    $p = New-CliniqTaskParts -Php $fakePhp -Artisan 'C:\Has Space\backend\artisan' -Backend 'C:\Has Space\backend' -Account "$env:USERDOMAIN\$env:USERNAME"
    Check 'artisan path is quoted' ($p.Action.Arguments -eq '"C:\Has Space\backend\artisan" schedule:run')
    Check 'starts in backend' ($p.Action.WorkingDirectory -eq 'C:\Has Space\backend')
    Check 'repeats every minute' ($p.Trigger.Repetition.Interval -eq 'PT1M')
    Check 'repeats forever (no duration)' (-not $p.Trigger.Repetition.Duration)
    Check 'no stored password (S4U)' ([string]$p.Principal.LogonType -eq 'S4U')
    Check 'limited rights' ([string]$p.Principal.RunLevel -eq 'Limited')
    Check 'runs after a missed start' ($p.Settings.StartWhenAvailable -eq $true)
    Check 'never two at once' ([string]$p.Settings.MultipleInstances -eq 'IgnoreNew')
    Check 'starts on battery' ($p.Settings.DisallowStartIfOnBatteries -eq $false)
    Check 'keeps running on battery' ($p.Settings.StopIfGoingOnBatteries -eq $false)
    Check 'does not wake the PC' ($p.Settings.WakeToRun -eq $false)
    Check 'stops a run after 1 hour' ($p.Settings.ExecutionTimeLimit -eq 'PT1H')

    # Stale paths after a move
    $stale = [pscustomobject]@{ Actions = @([pscustomobject]@{ Execute = $fakePhp; Arguments = '"C:\Moved Away\backend\artisan" schedule:run' }) }
    Check 'a moved folder is reported' ((Get-TaskPathProblem $stale $paths.Artisan) -like '*no longer exists*')
    $here = [pscustomobject]@{ Actions = @([pscustomobject]@{ Execute = $fakePhp; Arguments = "`"$($paths.Artisan)`" schedule:run" }) }
    Check 'the current folder is fine' ($null -eq (Get-TaskPathProblem $here $paths.Artisan))
    $noPhp = [pscustomobject]@{ Actions = @([pscustomobject]@{ Execute = $missing; Arguments = "`"$($paths.Artisan)`" schedule:run" }) }
    Check 'a moved PHP is reported' ((Get-TaskPathProblem $noPhp $paths.Artisan) -like 'the task runs PHP at*')

    # Plain result messages
    Check 'result 0 is OK' ((Get-ResultText 0) -eq 'OK')
    Check 'not run yet' ((Get-ResultText 267011) -eq 'it has not run yet')
    Check 'S4U logon failure is explained' ((Get-ResultText 2147943726) -like '*without a stored password*0x8007052E*')
    Check 'S4U logon failure as a negative number' ((Get-ResultText -2147023570) -like '*0x8007052E*')
    Check 'logon type not granted is explained' ((Get-ResultText 2147943785) -like '*without a stored password*')
    Check 'a PHP error points to laravel.log' ((Get-ResultText 255) -like '*laravel.log*')
} finally {
    Remove-Item -LiteralPath $tmp -Recurse -Force
}

if ($failed) { Write-Output "$failed check(s) failed."; exit 1 }
Write-Output 'All scheduler checks passed.'
