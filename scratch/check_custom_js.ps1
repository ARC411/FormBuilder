$files = Get-ChildItem -Path "public\assets\js" -Filter "*.js" | Where-Object { $_.Name -notmatch '(dataTable|bootstrap|jquery)' }

foreach ($f in $files) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    $lines = $content -split "`n"
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match '["''](OK|NG|V|X|✔|✖)["'']') {
            Write-Output "$($f.Name):$($i+1) -> $($lines[$i].Trim())"
        }
    }
}
