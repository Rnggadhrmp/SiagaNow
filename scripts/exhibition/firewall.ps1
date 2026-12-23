# This is the only elevated step. PHP and Laravel run as the regular user.
. "$PSScriptRoot\network.ps1"
$wifi = Get-HotspotNetwork
$php = (Get-Command php.exe -CommandType Application | Select-Object -First 1).Source
$id = 'SiagaNow-Exhibition-Phone-8000'
$old = Get-NetFirewallRule -Name $id -ErrorAction SilentlyContinue
if ($old) {
    if ($old.Group -ne 'SiagaNow Exhibition') { throw 'Nama aturan firewall telah dipakai.' }
    Remove-NetFirewallRule -Name $id
}
New-NetFirewallRule -Name $id -Group 'SiagaNow Exhibition' -DisplayName 'SiagaNow - hotspot ponsel TCP 8000' -Direction Inbound -Enabled True -Action Allow -Protocol TCP -LocalPort 8000 -LocalAddress $wifi.IP -RemoteAddress $wifi.Phone -InterfaceAlias $wifi.Alias -Profile Any -Program $php -EdgeTraversalPolicy Block | Out-Null
$rule = Get-NetFirewallRule -Name $id -PolicyStore ActiveStore
$addresses = $rule | Get-NetFirewallAddressFilter
if ($rule.Enabled -ne 'True' -or $addresses.RemoteAddress -notcontains $wifi.Phone -or $addresses.LocalAddress -notcontains $wifi.IP) { throw 'Aturan belum aktif.' }
