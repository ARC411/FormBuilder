$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"

function Analyze-TableLayout($filePath) {
    $content = [System.IO.File]::ReadAllText($filePath)
    
    # We look inside <tbody>
    if ($content -match '<tbody>([\s\S]*?)</tbody>') {
        $tbody = $matches[1]
    } else {
        $tbody = $content
    }
    
    # If <tr> contains a loop that generates <td> or <th>, it is Horizontal (columns expand right)
    # If a loop wraps <tr> (i.e. loop starts before <tr> and ends after </tr>), it is Vertical (rows expand down)
    $hasLoopInsideTr = [regex]::IsMatch($tbody, '<tr>[\s\S]*?<\?php\s*(for|foreach)[\s\S]*?<td[\s\S]*?<\?php\s*\}?\s*[\s\S]*?</tr>')
    $hasLoopAroundTr = [regex]::IsMatch($tbody, '<\?php\s*(for|foreach)[\s\S]*?<tr>[\s\S]*?</tr>[\s\S]*?<\?php\s*\}')

    # Also check thead: in standard horizontal startup, thead has dates across <td> in a row
    $hasHorizontalThead = [regex]::IsMatch($content, '<thead[\s\S]*?<\?php\s*(for|foreach)[\s\S]*?\$alldata[\s\S]*?<td>[\s\S]*?</thead>')

    if ($hasLoopInsideTr -or $hasHorizontalThead) {
        return "Horizontal (Ke Kanan)"
    } elseif ($hasLoopAroundTr) {
        return "Vertical (Ke Bawah)"
    } else {
        return "Static / Custom"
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
    
    $layout = Analyze-TableLayout $f.FullName
    $results += [PSCustomObject]@{
        Device = $dev
        Category = $cat
        Process = $proc
        Layout = $layout
        File = $rel
    }
}

Write-Output "=== PRODUCTION HISTORY ORIENTATIONS ==="
$results | Where-Object { $_.Category -eq 'production' } | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | Select-Object -ExpandProperty Process
}

Write-Output "`n=== STARTUP HISTORY ORIENTATIONS ==="
$results | Where-Object { $_.Category -eq 'startup' } | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | Select-Object -ExpandProperty Process
}

Write-Output "`n=== FOREGOING HISTORY ORIENTATIONS ==="
$results | Where-Object { $_.Category -eq 'foregoing' } | Group-Object Layout | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | Select-Object -ExpandProperty Process
}
