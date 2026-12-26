# Mengaktifkan ekstensi PHP yang dibutuhkan Laravel + SQLite secara otomatis
$ErrorActionPreference = 'Stop'
try {
    $phpExe = (Get-Command php).Source
    $phpDir = Split-Path $phpExe
    $ini = (& php -r "echo php_ini_loaded_file();")

    if (-not $ini) {
        $ini = Join-Path $phpDir 'php.ini'
        $dev = Join-Path $phpDir 'php.ini-development'
        if (Test-Path $dev) { Copy-Item $dev $ini }
        else { Set-Content -Path $ini -Value "[PHP]" -Encoding ASCII }
        Write-Host "php.ini dibuat: $ini"
    }

    $c = [IO.File]::ReadAllText($ini)
    $ext = Join-Path $phpDir 'ext'

    # extension_dir harus menunjuk ke folder ext
    if ($c -notmatch '(?m)^[ \t]*extension_dir[ \t]*=') {
        if ($c -match '(?m)^[ \t]*;[ \t]*extension_dir[ \t]*=[ \t]*"ext".*$') {
            $c = [regex]::Replace($c, '(?m)^[ \t]*;[ \t]*extension_dir[ \t]*=[ \t]*"ext".*$', "extension_dir = `"$ext`"")
        } else {
            $c += "`r`nextension_dir = `"$ext`""
        }
    }

    $diubah = @()
    foreach ($e in 'curl', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo_sqlite', 'sqlite3', 'zip') {
        $aktif = "(?m)^[ \t]*extension[ \t]*=[ \t]*`"?(php_)?$e(\.dll)?`"?[ \t]*\r?$"
        $mati  = "(?m)^[ \t]*;[ \t]*extension[ \t]*=[ \t]*`"?(php_)?$e(\.dll)?`"?[ \t]*\r?$"
        if ($c -match $aktif) { continue }
        if ($c -match $mati) { $c = [regex]::Replace($c, $mati, "extension=$e`r") }
        else { $c += "`r`nextension=$e" }
        $diubah += $e
    }

    [IO.File]::WriteAllText($ini, $c)
    if ($diubah.Count) { Write-Host ("Ekstensi diaktifkan: " + ($diubah -join ', ')) }
    else { Write-Host "Semua ekstensi PHP sudah aktif." }
    Write-Host "php.ini: $ini"
} catch {
    Write-Host "Tidak bisa mengubah php.ini otomatis: $($_.Exception.Message)"
}
