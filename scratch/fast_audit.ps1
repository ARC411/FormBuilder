$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"

function Get-LayoutType($filePath) {
    $lines = [System.IO.File]::ReadAllLines($filePath)
    
    $inTr = $false
    $loopInsideTr = $false
    $loopBeforeTr = $false
    $hasLenDataLoop = $false
    
    foreach ($line in $lines) {
        if ($line -match '<\?php\s*for\s*\(\s*\$i\s*=\s*0;\s*\$i\s*<\s*\$lenData') {
            $hasLenDataLoop = $true
        }
        
        if ($line -match '<tr\b') {
            $inTr = $true
        }
        if ($line -match '</tr>') {
            $inTr = $false
        }
        
        if ($inTr -and ($line -match '<\?php\s*(for|foreach)')) {
            $loopInsideTr = $true
        }
        if (-not $inTr -and ($line -match '<\?php\s*(for|foreach)')) {
            $loopBeforeTr = $true
        }
    }
    
    if ($hasLenDataLoop -or $loopInsideTr) {
        return "Horizontal (Ke Kanan)"
    } elseif ($loopBeforeTr) {
        return "Vertical (Ke Bawah)"
    } else {
        return "Unknown"
    }
}

$files = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\history\*" }

$results = @()
foreach ($f in $files) {
    $rel = $f.FullName.Substring($baseDir.Length + 1)
    $parts = $rel.Split([System.IO.Path]::DirectorySeparatorChar)
    if ($parts.Length -lt 4) { continue }
    $dev = $parts[0]
    $view = $parts[1]
    $cat = $parts[2]
    $proc = [System.IO.Path]::GetFileNameWithoutExtension($parts[3])
    
    $layout = Get-LayoutType $f.FullName
    $results += [PSCustomObject]@{
        Device = $dev
        Category = $cat
        Process = $proc
        Layout = $layout
        File = $rel
    }
}

Write-Output "=== PRODUCTION HISTORY ORIENTATIONS ==="
$prod = $results | Where-Object { $_.Category -eq 'production' }
$prod | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | ForEach-Object { Write-Output "  - $($_.Device) : $($_.Process)" }
}

Write-Output "`n=== STARTUP HISTORY ORIENTATIONS ==="
$startup = $results | Where-Object { $_.Category -eq 'startup' }
$startup | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | ForEach-Object { Write-Output "  - $($_.Device) : $($_.Process)" }
}

Write-Output "`n=== FOREGOING HISTORY ORIENTATIONS ==="
$foregoing = $results | Where-Object { $_.Category -eq 'foregoing' }
$foregoing | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | ForEach-Object { Write-Output "  - $($_.Device) : $($_.Process)" }
}
