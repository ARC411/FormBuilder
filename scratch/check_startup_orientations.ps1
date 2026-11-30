$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$startupFiles = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\history\startup\*" }

$results = @()

foreach ($f in $startupFiles) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    $rel = $f.FullName.Substring($baseDir.Length + 1)
    
    # Check if horizontal (loop over alldata inside td) or vertical (loop creates tr)
    # Horizontal pattern: for(...) { <td> or <td ...>$alldata[$i]
    # Vertical pattern: foreach($alldata as ...) <tr> or for(...) <tr>
    $isVertical = $false
    $isHorizontal = $false
    
    if ($content -match '<tbody>\s*<\?php\s*(foreach|for)[^>]*>\s*<tr>') {
        $isVertical = $true
    } elseif ($content -match '<\?php\s*for\s*\(\s*\$i\s*=\s*0;\s*\$i\s*<\s*\$lenData') {
        $isHorizontal = $true
    } elseif ($content -match '<tr>[\s\S]*?<\?php\s*for[\s\S]*?alldata\[\$i\]') {
        $isHorizontal = $true
    } else {
        # check row loop
        if ($content -match 'foreach\s*\(\s*\$alldata\s+as') {
            $isVertical = $true
        } else {
            $isHorizontal = $true
        }
    }
    
    $results += [PSCustomObject]@{
        File = $rel
        Orientation = if ($isHorizontal) { "Horizontal (Ke Kanan)" } else { "Vertical (Ke Bawah)" }
    }
}

$results | Format-Table -AutoSize
$results | Group-Object Orientation | ForEach-Object { Write-Output "$($_.Name): $($_.Count) files" }
