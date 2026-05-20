$paths = @(
    "app\Http\Controllers\Client",
    "routes\client.php",
    "resources\js\client\app.js",
    "resources\js\client\utils\alerts.js",
    "resources\css\client\app.css",
    "resources\views\client\layouts\app.blade.php"
)

$outputFile = "export_client_modules.txt"
Remove-Item -Path $outputFile -ErrorAction SilentlyContinue

$contentBuilder = [System.Text.StringBuilder]::new()
$fileCount = 0

foreach ($path in $paths) {
    if (Test-Path $path) {
        $item = Get-Item -Path $path
        
        $files = @()
        if ($item.PSIsContainer) {
            $files += Get-ChildItem -Path $path -File -Recurse
        } else {
            $files += $item
        }
        
        foreach ($file in $files) {
            $fileCount++
            $relativePath = $file.FullName.Substring((Get-Location).Path.Length + 1)
            
            [void]$contentBuilder.AppendLine("================================================================")
            [void]$contentBuilder.AppendLine("File: $relativePath")
            [void]$contentBuilder.AppendLine("================================================================")
            
            try {
                $content = Get-Content $file.FullName -Raw
                [void]$contentBuilder.AppendLine($content)
            } catch {
                [void]$contentBuilder.AppendLine("<Error reading file contents>")
            }
            
            [void]$contentBuilder.AppendLine("")
        }
    } else {
        Write-Host "Path not found: $path"
    }
}

if ($fileCount -gt 0) {
    Set-Content -Path $outputFile -Value $contentBuilder.ToString() -Encoding UTF8
    Write-Host "Export completed to $outputFile ($fileCount files)"
} else {
    Write-Host "Skipped $outputFile (No files found)"
}

Write-Host ""
Write-Host "Proses export modul client selesai!"
