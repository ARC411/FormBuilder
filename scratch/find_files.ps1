Get-ChildItem -Path "app\Views" -Recurse -Filter "*.php" | ForEach-Object {
    $c = [System.IO.File]::ReadAllText($_.FullName)
    if ($c.Contains("MSP Chip") -and $c.Contains("Crack")) {
        Write-Output $_.FullName
    }
}
