$baseDir = "\\192.168.132.22\www\checkseet\app\Views\layout"
$files = Get-ChildItem -Path $baseDir -Recurse -Filter "*.php" | Where-Object { $_.FullName -like "*\input\*" }

$unconverted = @()

foreach ($f in $files) {
    $content = [System.IO.File]::ReadAllText($f.FullName)
    
    # Check if there is select option with value="OK" or value="NG" or value="V" or value="X"
    # or text >OK< or >NG< without checkmark
    $hasOldOk = [regex]::IsMatch($content, '<option[^>]*value=["'']?(OK|NG|V|X)["'']?[^>]*>')
    $hasOldText = [regex]::IsMatch($content, '<option[^>]*>\s*(OK|NG|V|X)\s*</option>')
    
    if ($hasOldOk -or $hasOldText) {
        # Check if it already uses renderOkNgSelect or renderStartupCheckSelect with ✔
        $hasCheckmark = $content.Contains("✔")
        $unconverted += [PSCustomObject]@{
            File = $f.FullName.Substring($baseDir.Length + 1)
            HasCheckmark = $hasCheckmark
            HasOldOk = $hasOldOk
            HasOldText = $hasOldText
        }
    }
}

Write-Output "Total files with old OK/NG/V/X options: $($unconverted.Count)"
$unconverted | Format-Table -AutoSize
