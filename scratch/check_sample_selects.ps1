$files = (powershell -ExecutionPolicy Bypass -File scratch\find_unconverted_inputs.ps1)
# Let's inspect a few files
$sampleFiles = @(
    "fl18\input\foregoing\fl18-f-fdb1.php",
    "fl18\input\production\fl18-p-cs.php",
    "fl18\input\startup\fl18-s-bi.php",
    "sl33\input\production\sl33-p-cs.php",
    "sl38\input\production\sl38-p-cs.php",
    "sl56\input\production\sl56-p-ldsm.php",
    "sl90\input\startup\sl90-s-ht.php"
)

$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"

foreach ($sf in $sampleFiles) {
    $full = Join-Path $baseDir $sf
    $content = [System.IO.File]::ReadAllText($full)
    Write-Output "=== FILE: $sf ==="
    $matches = [regex]::Matches($content, '<select[\s\S]*?</select>')
    Write-Output "Found $($matches.Count) select elements"
    if ($matches.Count -gt 0) {
        Write-Output "Sample 1: $($matches[0].Value.Substring(0, [Math]::Min(120, $matches[0].Value.Length)).Replace("`r`n", " "))"
    }
}
