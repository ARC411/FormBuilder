$xml = Import-Clixml -Path "\\192.168.132.22\www\checkseet\scratch\audit.xml"

Write-Output "=== FILES WITH OK/NG DROPDOWNS (NOT YET ✔/✖) ==="
$okFiles = $xml | Where-Object { $_.HasOkNgSelect -eq $true -and $_.ViewType -eq 'input' }
$okFiles | ForEach-Object {
    Write-Output "[$($_.Category)] $($_.Device) -> $($_.Process) ($($_.RelPath))"
}

Write-Output "`n=== FILES WITH V/X DROPDOWNS ==="
$vxFiles = $xml | Where-Object { $_.HasVxSelect -eq $true -and $_.ViewType -eq 'input' }
$vxFiles | ForEach-Object {
    Write-Output "[$($_.Category)] $($_.Device) -> $($_.Process) ($($_.RelPath))"
}
