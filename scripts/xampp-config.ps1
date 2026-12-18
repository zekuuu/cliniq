<#
.SYNOPSIS
  Applies CLINIQ's clinic-PC settings to XAMPP's php.ini, my.ini, httpd.conf and httpd-vhosts.conf.

.DESCRIPTION
  Each file is copied to <file>.cliniq-backup-<time> before it is changed. Running it twice changes
  nothing more. Afterwards it checks the Apache configuration (httpd -t); if Apache rejects it, the
  Apache files are put back from their backups. Restart Apache and MySQL afterwards.

  php.ini      date.timezone=Asia/Manila; extension=intl, sodium, zip; OPcache (ADR-082)
  my.ini       [mysqld] bind-address="127.0.0.1", innodb_buffer_pool_size=256M
  httpd-xampp  LoadFile libsodium.dll, so Apache's PHP can load sodium
  httpd.conf   Listen 127.0.0.1:80; mod_filter, mod_deflate, mod_headers, mod_rewrite; the vhosts include
  vhosts       One "CLINIQ" block serving <ProjectPath>\backend\public at http://localhost,
               with compression and the asset cache headers (ADR-082, ADR-097)

.EXAMPLE
  npm run xampp:config
  npm run xampp:config -- -WhatIf
  powershell -ExecutionPolicy Bypass -File scripts\xampp-config.ps1 -XamppPath "D:\xampp"
#>
[CmdletBinding(SupportsShouldProcess = $true)]
param(
    # XAMPP's folder.
    [string]$XamppPath = 'C:\xampp',
    # The CLINIQ folder (the one holding backend\public). Defaults to the folder above this script.
    [string]$ProjectPath
)

$ErrorActionPreference = 'Stop'
if (-not $ProjectPath) { $ProjectPath = Split-Path -Parent $PSScriptRoot }
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$changed = @()

# Sets key=value in an ini file's text. In $Section only, when given. An active line wins over a
# commented one; with neither, the line is added at the end of the section (or file).
function Set-IniValue([string]$Text, [string]$Key, [string]$Value, [string]$Comment = ';', [string]$Section) {
    $lines = [Collections.Generic.List[string]]($Text -split "`r?`n")
    $start = 0; $end = $lines.Count
    if ($Section) {
        $start = $lines.FindIndex({ param($l) $l.Trim() -eq "[$Section]" })
        if ($start -lt 0) { throw "[$Section] is missing." }
        $start++
        $next = $lines.FindIndex($start, { param($l) $l -match '^\s*\[' })
        if ($next -ge 0) { $end = $next }
    }
    $k = [regex]::Escape($Key); $c = [regex]::Escape($Comment)
    $active = @(); $commented = -1
    for ($i = $start; $i -lt $end; $i++) {
        if ($lines[$i] -match "^\s*$k\s*=") { $active += $i }
        elseif ($commented -lt 0 -and $lines[$i] -match "^\s*$c+\s*$k\s*=") { $commented = $i }
    }
    $line = "$Key=$Value"
    if ($active.Count) { foreach ($i in $active) { $lines[$i] = $line } }
    elseif ($commented -ge 0) { $lines[$commented] = $line }
    else { $lines.Insert($end, $line) }
    return ($lines -join "`r`n")
}

# Adds or turns on one extension=<name> line.
function Enable-PhpExtension([string]$Text, [string]$Name) {
    if ($Text -match "(?m)^[ \t]*extension\s*=\s*`"?(php_)?$Name(\.dll)?`"?[ \t]*(?=\r?$)") { return $Text }
    $pattern = "(?m)^[ \t]*;+\s*extension\s*=\s*`"?(php_)?$Name(\.dll)?`"?[ \t]*(?=\r?$)"
    if ($Text -match $pattern) { return ([regex]$pattern).Replace($Text, "extension=$Name", 1) }
    return $Text.TrimEnd() + "`r`nextension=$Name`r`n"
}

# Turns on a commented LoadModule line, or adds it.
function Enable-ApacheModule([string]$Text, [string]$Module, [string]$File) {
    if ($Text -match "(?m)^[ \t]*LoadModule\s+$Module\s") { return $Text }
    $pattern = "(?m)^[ \t]*#\s*(LoadModule\s+$Module\s+.*)$"
    if ($Text -match $pattern) { return ([regex]$pattern).Replace($Text, '$1', 1) }
    return $Text.TrimEnd() + "`r`nLoadModule $Module modules/$File`r`n"
}

function Save-Config([string]$Path, [string]$Before, [string]$After) {
    if ($Before -eq $After) { Write-Host "  unchanged  $Path"; return }
    if ($PSCmdlet.ShouldProcess($Path, 'Back up and update')) {
        Copy-Item -LiteralPath $Path -Destination "$Path.cliniq-backup-$stamp"
        [IO.File]::WriteAllText($Path, $After)   # no BOM: Apache and PHP read plain text
        Write-Host "  updated    $Path (backup: $Path.cliniq-backup-$stamp)"
        $script:changed += $Path
    }
}

$php = Join-Path $XamppPath 'php\php.ini'
$my = Join-Path $XamppPath 'mysql\bin\my.ini'
$httpd = Join-Path $XamppPath 'apache\conf\httpd.conf'
$vhosts = Join-Path $XamppPath 'apache\conf\extra\httpd-vhosts.conf'
$xamppConf = Join-Path $XamppPath 'apache\conf\extra\httpd-xampp.conf'
$public = Join-Path $ProjectPath 'backend\public'
foreach ($path in @($php, $my, $httpd, $vhosts, $xamppConf)) { if (-not (Test-Path -LiteralPath $path)) { throw "Not found: $path. Pass -XamppPath." } }
if (-not (Test-Path -LiteralPath (Join-Path $public 'index.php'))) { throw "Not found: $public\index.php. Pass -ProjectPath." }
if ($ProjectPath -match '"') { throw 'The CLINIQ folder path cannot contain a double quote.' }

Write-Host 'PHP'
$before = [IO.File]::ReadAllText($php); $text = $before
$text = Set-IniValue $text 'date.timezone' 'Asia/Manila'
foreach ($name in 'intl', 'sodium', 'zip') { $text = Enable-PhpExtension $text $name }
$opcache = [ordered]@{ 'opcache.enable' = '1'; 'opcache.memory_consumption' = '128'; 'opcache.interned_strings_buffer' = '16'
    'opcache.max_accelerated_files' = '20000'; 'opcache.validate_timestamps' = '1'; 'opcache.revalidate_freq' = '60' }
foreach ($key in $opcache.Keys) { $text = Set-IniValue $text $key $opcache[$key] ';' 'opcache' }
Save-Config $php $before $text

Write-Host 'MariaDB'
$before = [IO.File]::ReadAllText($my); $text = $before
$text = Set-IniValue $text 'bind-address' '"127.0.0.1"' '#' 'mysqld'
$text = Set-IniValue $text 'innodb_buffer_pool_size' '256M' '#' 'mysqld'
Save-Config $my $before $text

Write-Host 'Apache'
$before = [IO.File]::ReadAllText($httpd); $text = $before
$text = ([regex]'(?m)^[ \t]*Listen\s+(0\.0\.0\.0:)?80[ \t]*(?=\r?$)').Replace($text, 'Listen 127.0.0.1:80')
$text = Enable-ApacheModule $text 'filter_module' 'mod_filter.so'   # AddOutputFilterByType
$text = Enable-ApacheModule $text 'deflate_module' 'mod_deflate.so'
$text = Enable-ApacheModule $text 'headers_module' 'mod_headers.so'
$text = Enable-ApacheModule $text 'rewrite_module' 'mod_rewrite.so'
$text = ([regex]'(?m)^[ \t]*#\s*(Include\s+conf/extra/httpd-vhosts\.conf)[ \t]*(?=\r?$)').Replace($text, '$1')
if ($text -notmatch '(?m)^[ \t]*Include\s+conf/extra/httpd-vhosts\.conf') { $text = $text.TrimEnd() + "`r`nInclude conf/extra/httpd-vhosts.conf`r`n" }
$httpdBefore = $before
Save-Config $httpd $before $text

# Apache's PHP cannot load the sodium extension unless Apache preloads libsodium.dll,
# as XAMPP already does for php8ts.dll, libpq.dll and libsqlite3.dll.
$before = [IO.File]::ReadAllText($xamppConf); $text = $before
$sodium = 'LoadFile "' + ((Join-Path $XamppPath 'php\libsodium.dll') -replace '\\', '/') + '"'
if ($text -notmatch '(?mi)^[ \t]*LoadFile\s+"?[^"\r\n]*libsodium\.dll') {
    $text = ([regex]'(?m)^[ \t]*LoadModule\s+php_module\s').Replace($text, "$sodium`r`n`$0", 1)
}
$xamppBefore = $before
Save-Config $xamppConf $before $text

$root = $public -replace '\\', '/'
$block = @"
# BEGIN CLINIQ (scripts/xampp-config.ps1; edit the script, not this block)
<VirtualHost 127.0.0.1:80>
    ServerName localhost
    DocumentRoot "$root"
    DirectoryIndex index.html index.php
    AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml
    <Directory "$root">
        AllowOverride None
        Options -Indexes +FollowSymLinks -MultiViews
        Require local
        RewriteEngine On
        RewriteCond %{HTTP:Authorization} .
        RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
        RewriteCond %{HTTP:x-xsrf-token} .
        RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]
        RewriteCond %{REQUEST_URI} ^/(api|sanctum|cliniq-dev)(/|$)
        RewriteRule ^ index.php [L]
        RewriteCond %{REQUEST_FILENAME} -f
        RewriteRule ^ - [L]
        RewriteRule ^assets/ - [R=404,L]
        RewriteRule ^ index.html [L]
    </Directory>
    <LocationMatch "^/assets/">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </LocationMatch>
    <Files "index.html">
        Header set Cache-Control "no-store"
    </Files>
</VirtualHost>
# END CLINIQ
"@ -replace "`r?`n", "`r`n"
$before = [IO.File]::ReadAllText($vhosts)
$pattern = '(?s)# BEGIN CLINIQ.*?# END CLINIQ'
$text = if ($before -match $pattern) { ([regex]$pattern).Replace($before, { $block }, 1) } else { $before.TrimEnd() + "`r`n`r`n" + $block + "`r`n" }
$vhostsBefore = $before
Save-Config $vhosts $before $text

# Check what Apache and PHP now read.
$httpdExe = Join-Path $XamppPath 'apache\bin\httpd.exe'
if (-not $WhatIfPreference -and (Test-Path -LiteralPath $httpdExe)) {
    # httpd writes "Syntax OK" to stderr; cmd merges it so PowerShell 5.1 does not treat it as an error.
    $check = cmd /c "`"$httpdExe`" -t 2>&1" | Out-String
    if ($LASTEXITCODE -ne 0) {
        if ($changed -contains $httpd) { [IO.File]::WriteAllText($httpd, $httpdBefore) }
        if ($changed -contains $vhosts) { [IO.File]::WriteAllText($vhosts, $vhostsBefore) }
        if ($changed -contains $xamppConf) { [IO.File]::WriteAllText($xamppConf, $xamppBefore) }
        throw "Apache rejected the configuration, so the Apache files were put back:`n$check"
    }
    Write-Host '  httpd -t   Syntax OK'
}
$phpExe = Join-Path $XamppPath 'php\php.exe'
if (-not $WhatIfPreference -and (Test-Path -LiteralPath $phpExe)) {
    $modules = cmd /c "`"$phpExe`" -c `"$php`" -m 2>&1" | Out-String
    $missing = @('intl', 'sodium', 'zip', 'pdo_mysql', 'openssl', 'mbstring', 'fileinfo', 'bcmath', 'Zend OPcache') |
        Where-Object { $modules -notmatch "(?m)^$([regex]::Escape($_))[ \t]*(?=\r?$)" }
    if ($missing) { Write-Warning "PHP is missing: $($missing -join ', '). Check the DLLs in $XamppPath\php\ext." }
    else { Write-Host '  php -m     all required extensions load' }
}

Write-Host ''
Write-Host 'Done. Restart Apache and MySQL in the XAMPP Control Panel, then finish the manual steps in INSTALL-COMMANDS.md.'
