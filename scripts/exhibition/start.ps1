param([switch]$SkipFirewall)
. "$PSScriptRoot\network.ps1"
$root = (Resolve-Path "$PSScriptRoot\..\..").Path
$router = Join-Path $PSScriptRoot 'router.php'
$public = Join-Path $root 'public'
$php = (Get-Command php.exe -CommandType Application | Select-Object -First 1).Source
if (!(Test-Path "$root\vendor\autoload.php") -or (Test-Path "$root\bootstrap\cache\config.php") -or (Test-Path "$public\hot")) {
    throw 'Periksa autoload, cache konfigurasi dan mode Vite. Jangan jalankan server pameran dengan debug aktif.'
}
$wifi = Get-HotspotNetwork
$ip = $wifi.IP
$address = "http://$($ip):8000"
$probe = "$address/api/exhibition"
Write-Host "SiagaNow  |  $($wifi.Alias)  |  Hotspot ponsel $($wifi.Phone)"
Write-Host "Pengaturan Server di HP: IP $ip   Port 8000"
Write-Host "Tes melalui browser HP: $probe"
Write-Host "Unduh APK pameran di HP: $address/SiagaNow.apk"
if ($ip -ne '192.168.18.7') {
    Write-Warning 'IP berbeda dari bawaan APK (192.168.18.7). Masukkan IP di atas, tes dan simpan. Masuk kembali setelah ganti server.'
}
Write-Host 'Gunakan hanya hotspot pribadi. DHCP dan DNS tidak diubah.'
# A loopback-only development listener cannot serve the hotspot. Never stop it.
$existing = @(Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
    Where-Object { $_.LocalAddress -notin '127.0.0.1', '::1' })
if ($existing.Count -gt 1) { throw 'Ada beberapa listener port 8000. Tidak ada proses yang dihentikan.' }
$restart = $true
if ($existing.Count) {
    $listener = $existing[0]
    $worker = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)"
    if ($worker.Name -ne 'php.exe' -or !$worker.CommandLine.Contains($router)) {
        throw 'Port 8000 sudah dipakai. Tutup server lama dahulu. Tidak ada proses yang dihentikan.'
    }
    $restart = $listener.LocalAddress -ne $ip -or !$worker.CommandLine.Contains("siaganow.gateway=$($wifi.Phone) ")
    if ($restart) {
        # Only the instance started by this checkout, verified above.
        $process = Get-Process -Id $worker.ProcessId
        if ([Math]::Abs(($process.StartTime.ToUniversalTime() - $worker.CreationDate.ToUniversalTime()).TotalMilliseconds) -gt 1) {
            throw 'Identitas proses berubah. Periksa kembali server yang berjalan.'
        }
        Stop-Process -InputObject $process -ErrorAction Stop
        $process.WaitForExit(4000) | Out-Null
    }
}
if ($restart) {
    $env:APP_DEBUG = 'false'
    $env:APP_URL = $address
    $env:ASSET_URL = $address
    $env:SIAGANOW_WIFI = $ip
    $env:SIAGANOW_PHONE = $wifi.Phone
    $argsPhp = '-d display_errors=0 -d siaganow.gateway=' + $wifi.Phone + ' -S ' + $ip + ':8000 -t "' + $public + '" "' + $router + '"'
    $process = Start-Process -FilePath $php -ArgumentList $argsPhp -WorkingDirectory $root -WindowStyle Hidden -PassThru
    Start-Sleep -Milliseconds 900
    if ($process.HasExited) { throw 'PHP gagal mendengarkan pada alamat Wi-Fi.' }
}
$client = New-Object Net.WebClient
$client.Proxy = $null
try {
    $result = $client.DownloadString($probe) | ConvertFrom-Json
    if ($result.service -ne 'SiagaNow' -or $result.api -ne '/api' -or $result.version -ne 1) { throw 'Respons bukan API SiagaNow.' }
    Write-Host 'Backend SiagaNow aktif. Jendela ini boleh ditutup.' -ForegroundColor Green
} finally { $client.Dispose() }
if (!$SkipFirewall) {
    try {
        $rule = Get-NetFirewallRule -Name 'SiagaNow-Exhibition-Phone-8000' -ErrorAction SilentlyContinue
        if ($rule -and $rule.Enabled -eq 'True' -and $rule.Direction -eq 'Inbound' -and $rule.Action -eq 'Allow') {
            $scope = $rule | Get-NetFirewallAddressFilter
            $ports = $rule | Get-NetFirewallPortFilter
            if (($scope.RemoteAddress -join ',') -eq $wifi.Phone -and ($scope.LocalAddress -join ',') -eq $ip -and
                $ports.Protocol -eq 'TCP' -and ($ports.LocalPort -join ',') -eq '8000' -and
                ($rule | Get-NetFirewallApplicationFilter).Program -eq $php -and
                (($rule | Get-NetFirewallInterfaceFilter).InterfaceAlias -join ',') -eq $wifi.Alias) {
                Write-Host 'Aturan firewall hotspot sudah sesuai.'
                return
            }
        }
        $fw = Start-Process powershell.exe -Verb RunAs -ArgumentList ('-NoProfile -ExecutionPolicy Bypass -File "' + $PSScriptRoot + '\firewall.ps1"') -WindowStyle Hidden -PassThru -Wait
        if ($fw.ExitCode -ne 0) { throw 'Aturan tidak dapat diverifikasi.' }
        Write-Host "Firewall diatur hanya untuk ponsel $($wifi.Phone) pada TCP 8000."
    } catch {
        Write-Warning 'Firewall belum terkonfirmasi. Jalankan ulang launcher dan setujui UAC jika tes dari HP gagal.'
    }
}
