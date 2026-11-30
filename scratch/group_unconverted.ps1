$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$files = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\input\*" }

$unconverted = @()
foreach ($f in $files) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    $hasOldOk = [regex]::IsMatch($content, '<option[^>]*value=["'']?(OK|NG|V|X)["'']?[^>]*>')
    $hasOldText = [regex]::IsMatch($content, '<option[^>]*>\s*(OK|NG|V|X)\s*</option>')
    if ($hasOldOk -or $hasOldText) {
        $rel = $f.FullName.Substring($baseDir.Length + 1)
        $parts = $rel.Split([System.IO.Path]::DirectorySeparatorChar)
        $unconverted += [PSCustomObject]@{
            Device = $parts[0]
            Category = $parts[2]
            File = $parts[3]
            RelPath = $rel
            FullName = $f.FullName
        }
    }
}

Write-Output "=== BREAKDOWN BY DEVICE ==="
$unconverted | Group-Object Device | ForEach-Object {
    Write-Output "`n$($_.Name): $($_.Count) files"
    $_.Group | Group-Object Category | ForEach-Object {
        Write-Output "  [$($_.Name)] $($_.Count) files: $(($_.Group | Select-Object -ExpandProperty File) -join ', ')"
    }
}
