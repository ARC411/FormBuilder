$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$historyFiles = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\history\*" }

$historyStatus = @()
foreach ($f in $historyFiles) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    $hasRenderOkNg = $content.Contains("renderOkNg(")
    $historyStatus += [PSCustomObject]@{
        File = $f.FullName.Substring($baseDir.Length + 1)
        HasRenderOkNg = $hasRenderOkNg
    }
}

$historyStatus | Group-Object HasRenderOkNg | ForEach-Object {
    Write-Output "HasRenderOkNg = $($_.Name): $($_.Count) files"
}
