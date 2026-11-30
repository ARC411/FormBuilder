$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$files = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php"

$audit = @()

foreach ($f in $files) {
    $rel = $f.FullName.Substring($baseDir.Length + 1)
    $parts = $rel.Split([System.IO.Path]::DirectorySeparatorChar)
    if ($parts.Length -ge 4) {
        $device = $parts[0]
        $viewType = $parts[1]
        $category = $parts[2]
        $process = [System.IO.Path]::GetFileNameWithoutExtension($parts[3])
    } else {
        continue
    }

    $content = [System.IO.File]::ReadAllText($f.FullName)

    $hasOkNgSelect = ($content -match '<option[^>]*>.*(OK|NG).*</option>') -or ($content -match '<option\s+value=["'']?(OK|NG)["'']?')
    $hasCheckmarkSelect = ($content -match '[✔✖]')
    $hasVxSelect = ($content -match '<option[^>]*>[VX]</option>')
    $hasDailyCheck = ($content -match 'daily\s*check')
    $hasForegoing = ($content -match 'foregoing')

    # Detect horizontal vs vertical orientation
    # Horizontal startup usually loops over parameters as rows or has date/shift columns across <th>
    # Check if table headers have shift/date across top or parameter across top
    $isHorizontal = $false
    $isVertical = $false

    if ($category -eq 'startup') {
        # Standard startup has dates or shifts horizontally (like sl56-s-db2)
        # Check if sl56-s-db2 structure exists: rows for items, columns for shift/date
        if ($content -match 'colspan' -and ($content -match 'shift|shift_c|tanggal')) {
            $isHorizontal = $true
        } else {
            $isVertical = $true
        }
    }

    $audit += [PSCustomObject]@{
        Device = $device
        ViewType = $viewType
        Category = $category
        Process = $process
        HasOkNgSelect = $hasOkNgSelect
        HasCheckmarkSelect = $hasCheckmarkSelect
        HasVxSelect = $hasVxSelect
        HasDailyCheck = $hasDailyCheck
        HasForegoing = $hasForegoing
        IsHorizontal = $isHorizontal
        IsVertical = $isVertical
        RelPath = $rel
    }
}

$audit | Export-Clixml -Path "\\192.168.132.22\www\checkseet\scratch\audit.xml"

# Summary counts
Write-Output "=== SUMMARY ==="
Write-Output "Total files: $($audit.Count)"

Write-Output "`n--- Dropdown / Symbol Audit ---"
$withOkNg = $audit | Where-Object { $_.HasOkNgSelect -eq $true }
Write-Output "Files with OK/NG select: $($withOkNg.Count)"
$withVx = $audit | Where-Object { $_.HasVxSelect -eq $true }
Write-Output "Files with V/X select: $($withVx.Count)"
$withCheckmark = $audit | Where-Object { $_.HasCheckmarkSelect -eq $true }
Write-Output "Files with Checkmark (✔/✖): $($withCheckmark.Count)"

Write-Output "`n--- Daily Check Anomalies in Production ---"
$dailyProd = $audit | Where-Object { $_.Category -eq 'production' -and $_.HasDailyCheck -eq $true }
$dailyProd | Select-Object Device, Process, RelPath | Format-Table -AutoSize

Write-Output "`n--- Foregoing in Production ---"
$foregoingProd = $audit | Where-Object { $_.Category -eq 'production' -and $_.HasForegoing -eq $true }
$foregoingProd | Select-Object Device, Process -Unique | Format-Table -AutoSize

Write-Output "`n--- Standalone Foregoing Views ---"
$standaloneForegoing = $audit | Where-Object { $_.Category -eq 'foregoing' }
$standaloneForegoing | Select-Object Device, Process -Unique | Format-Table -AutoSize
