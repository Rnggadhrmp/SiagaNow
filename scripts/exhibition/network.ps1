$ErrorActionPreference = 'Stop'
function Test-PrivateIPv4([string]$Address) {
    return $Address -match '^(10\.|172\.(1[6-9]|2[0-9]|3[01])\.|192\.168\.)' -and
        ([ipaddress]$Address).AddressFamily -eq 'InterNetwork'
}
function Get-HotspotNetwork {
    $found = @(foreach ($adapter in Get-NetAdapter -Physical) {
        if ($adapter.Status -ne 'Up' -or [int]$adapter.NdisPhysicalMedium -notin 1,9) { continue }
        $routes = @(Get-NetRoute -InterfaceIndex $adapter.ifIndex -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue |
            Where-Object {Test-PrivateIPv4 $_.NextHop})
        if ($routes.Count -ne 1) { continue }
        $gateway = $routes[0].NextHop
        foreach ($addr in Get-NetIPAddress -InterfaceIndex $adapter.ifIndex -AddressFamily IPv4 -AddressState Preferred) {
            $ip = $addr.IPAddress
            if ($addr.SkipAsSource -or !(Test-PrivateIPv4 $ip) -or $ip -eq $gateway) { continue }
            $bits = $addr.PrefixLength
            $a = ([ipaddress]$ip).GetAddressBytes()
            $b = ([ipaddress]$gateway).GetAddressBytes()
            [array]::Reverse($a)
            [array]::Reverse($b)
            if (($bits -lt 8) -or (([BitConverter]::ToUInt32($a,0) -shr (32-$bits)) -ne ([BitConverter]::ToUInt32($b,0) -shr (32-$bits)))) { continue }
            [pscustomobject]@{ IP=$ip; Phone=$gateway; Alias=$adapter.Name }
        }
    })
    if ($found.Count -ne 1) { throw 'Sambungkan hanya satu Wi-Fi fisik ke hotspot pribadi ponsel dengan alamat IPv4 privat.' }
    return $found[0]
}
