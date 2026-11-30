$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$prodFiles = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\history\production\*" }

$results = @()

foreach ($f in $prodFiles) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    $rel = $f.FullName.Substring($baseDir.Length + 1)
    
    $isVertical = $false
    $isHorizontal = $false
    
    # Check if horizontal (loop over alldata inside td) or vertical (loop creates tr)
    if ($content -match '<\?php\s*for\s*\(\s*\$i\s*=\s*0;\s*\$i\s*<\s*\$lenData' -or ($content -match '<tr>[\s\S]*?<\?php\s*for[\s\S]*?alldata\[\$i\]')) {
        $isHorizontal = $true
    } elseif ($content -match '<tbody>[\s\S]*?(foreach|for)[\s\S]*?<tr>') {
        $isVertical = $true
    } else {
        $isVertical = $true
    }
    
    $results += [PSCustomObject]@{
        File = $rel
        Orientation = if ($isHorizontal) { "Horizontal (Ke Kanan)" } else { "Vertical (Ke Bawah)" }
    }
}

$results | Format-Table -AutoSize
$results | Group-Object Orientation | ForEach-Object { Write-Output "$($_.Name): $($_.Count) files" }
