# Mengizinkan aplikasi Android memanggil backend lewat http (bukan https)
$f = Join-Path $PSScriptRoot 'android\app\src\main\AndroidManifest.xml'
if (-not (Test-Path $f)) { Write-Host 'AndroidManifest.xml tidak ditemukan, lewati.'; exit 0 }

$c = [IO.File]::ReadAllText($f)

if ($c -notmatch 'android.permission.INTERNET') {
    $c = $c -replace '<application', "<uses-permission android:name=`"android.permission.INTERNET`"/>`r`n    <application"
}
if ($c -notmatch 'usesCleartextTraffic') {
    $c = $c -replace '<application', '<application android:usesCleartextTraffic="true"'
}

[IO.File]::WriteAllText($f, $c)
Write-Host 'AndroidManifest.xml sudah diperbarui.'
