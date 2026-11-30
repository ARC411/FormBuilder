$path = "\\192.168.132.22\www\checkseet\app\Views\layout\sl56\input\production\sl56-p-db1.php"
$content = [System.IO.File]::ReadAllText($path)

# Replace par035..par040 block:
# Look for pattern from '<td rowspan="2" >\s*<select id="par035"' to '</select>\s*</td>\s*<td rowspan="1" >\s*<input[^>]*id="par017"'
$pattern1 = '(?s)<td rowspan="2"\s*>\s*<select id="par035".*?</select>\s*</td>(?=\s*<td rowspan="1"\s*>\s*<input[^>]*id="par017")'
$replace1 = @"
        <td rowspan="2"><?= renderOkNgSelect('par035', `$alldata[0]['par035'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par036', `$alldata[0]['par036'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par037', `$alldata[0]['par037'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par038', `$alldata[0]['par038'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par039', `$alldata[0]['par039'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par040', `$alldata[0]['par040'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
"@

$content = [regex]::Replace($content, $pattern1, $replace1)

# Replace par041:
$pattern2 = '(?s)<td rowspan="2"\s*>\s*<select id="par041".*?</select>\s*</td>'
$replace2 = '        <td rowspan="2"><?= renderOkNgSelect(''par041'', $alldata[0][''par041''] ?? ''-'', ''form-select foregoing-select text-center''); ?></td>'

$content = [regex]::Replace($content, $pattern2, $replace2)

if (-not $content.Contains("setAllForegoingOk")) {
    $content += @"

<script>
function setAllForegoingOk() {
    var selects = document.querySelectorAll('#sldb1 .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>
"@
}

[System.IO.File]::WriteAllText($path, $content)
Write-Output "Updated sl56-p-db1.php successfully!"
