$path = "\\192.168.132.22\www\checkseet\app\Views\layout\sl33\input\foregoing\sl33-f-fcs.php"
$lines = [System.IO.File]::ReadAllLines($path)

$newLines = @()
$inPeelOff1 = $false
$inPeelOff2 = $false
$skipUntilSample2 = $false
$skipUntilTbodyEnd = $false

for ($i = 0; $i -lt $lines.Count; $i++) {
    $line = $lines[$i]
    
    # Check start of Peel Off 1
    if ($line.Contains("PEEL OFF") -and -not $inPeelOff1 -and -not $inPeelOff2) {
        $inPeelOff1 = $true
        $newLines += '        <tr>'
        $newLines += '            <td>PEEL OFF</td>'
        for ($p = 1; $p -le 12; $p++) {
            $num = "{0:D3}" -f $p
            $id = "par${num}e"
            $col = "par${num}"
            $newLines += "            <td><?= renderOkNgSelect('$id', `$alldata[4]['$col'] ?? '-', 'form-select foregoing-select text-center'); ?></td>"
        }
        $newLines += '        </tr>'
        $skipUntilSample2 = $true
        continue
    }
    
    if ($skipUntilSample2) {
        if ($line.Contains('Sample 2')) {
            $skipUntilSample2 = $false
            $inPeelOff1 = $false
            $newLines += $line
        }
        continue
    }

    # Check start of Peel Off 2
    if ($line.Contains("PEEL OFF") -and -not $inPeelOff2) {
        $inPeelOff2 = $true
        $newLines += '        <tr>'
        $newLines += '            <td>PEEL OFF</td>'
        for ($p = 13; $p -le 24; $p++) {
            $num = "{0:D3}" -f $p
            $id = "par${num}e"
            $col = "par${num}"
            $newLines += "            <td><?= renderOkNgSelect('$id', `$alldata[4]['$col'] ?? '-', 'form-select foregoing-select text-center'); ?></td>"
        }
        $newLines += '        </tr>'
        $skipUntilTbodyEnd = $true
        continue
    }
    
    if ($skipUntilTbodyEnd) {
        if ($line.Contains('</tbody>')) {
            $skipUntilTbodyEnd = $false
            $inPeelOff2 = $false
            $newLines += $line
        }
        continue
    }
    
    $newLines += $line
}

# Add script at bottom if not present
$content = $newLines -join "`r`n"
if (-not $content.Contains("setAllForegoingOk")) {
    $content += @"

<script>
function setAllForegoingOk() {
    var selects = document.querySelectorAll('#sl33-s-fcs .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>
"@
}

[System.IO.File]::WriteAllText($path, $content)
Write-Output "Successfully updated sl33-f-fcs.php! New line count: $(($content -split "`r`n").Count)"
