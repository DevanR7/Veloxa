$paths = @(
    "resources\css\admin",
    "resources\js\admin\utils",
    "resources\js\admin\app.js",
    "routes\admin.php",
    "app\Http\Controllers\Admin",
    "resources\views\admin\layouts\app.blade.php",
    "app\Http\Controllers\Admin\Auth"
)

$outputFile = "export_admin_modules.txt"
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
            # Exclude Auth folder inside Admin Controllers when processing the parent Admin folder
            if ($path -eq "app\Http\Controllers\Admin" -and $file.FullName -match "app[\\/]Http[\\/]Controllers[\\/]Admin[\\/]Auth") {
                continue
            }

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
Write-Host "Proses export modul admin selesai!"
