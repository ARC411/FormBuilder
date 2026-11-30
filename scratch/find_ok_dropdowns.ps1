$results = @()
Get-ChildItem -Path "app\Views" -Recurse -Filter "*.php" | ForEach-Object {
    $content = [System.IO.File]::ReadAllText($_.FullName)
    $lines = $content -split "`n"
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match '<option[^>]*>.*(OK|NG).*</option>' -or $lines[$i] -match '<option\s+value=["'']?(OK|NG)["'']?') {
            $results += [PSCustomObject]@{
                File = $_.FullName.Replace("\\192.168.132.22\www\checkseet\", "")
                Line = $i + 1
                Text = $lines[$i].Trim()
            }
        }
    }
}
$results | Group-Object File | ForEach-Object {
    Write-Output "$($_.Name) ($($_.Count) matches)"
}
