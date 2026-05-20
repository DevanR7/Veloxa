<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportProjectCode extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:export {--output= : The file to write output to. If not provided, prints to console.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export comprehensive project code to a single output file.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Define the list of paths to export relative to base_path()
        $paths = [
            'app/Console/Commands',
            'app/Http/Controllers/Admin',
            'app/Http/Controllers/Client',
            'app/Http/Middleware',
            'app/Http/Requests',
            'app/Imports',
            'app/Models',
            'app/Services',
            'app/Policies',
            'app/Notifications',
            'app/Providers',
            'app/Traits',
            'app/View/Components',
            'app/View/Composers',
            'database/migrations',
            'tailwind.config.js',
            'vite.config.js',
            'routes',
            'resources/views/components',
            'resources/views/vendor',
        ];

        $output = "";
        $totalFiles = 0;

        foreach ($paths as $relativePath) {
            $absPath = base_path($relativePath);
            
            if (!file_exists($absPath)) {
                $this->warn("Path not found: $relativePath");
                continue;
            }

            $this->info("Processing: $relativePath");
            
            $output .= "### [PATH] $relativePath ###\n";
            $output .= str_repeat("=", 50) . "\n\n";

            if (is_dir($absPath)) {
                $files = File::allFiles($absPath);
                
                // Sort files by path name for consistent output
                usort($files, function ($a, $b) {
                    return strcmp($a->getPathname(), $b->getPathname());
                });

                foreach ($files as $file) {
                    $totalFiles++;
                    $relFile = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $file->getPathname());
                    
                    // Normalize directory separators for display
                    $relFile = str_replace('\\', '/', $relFile);

                    $output .= "File: {$relFile}\n";
                    $output .= str_repeat("-", 20) . "\n";
                    $output .= $file->getContents() . "\n\n";
                    $output .= str_repeat("-", 50) . "\n\n";
                }
            } else {
                // It's a single file
                $totalFiles++;
                $relFile = str_replace('\\', '/', $relativePath);
                
                $output .= "File: {$relFile}\n";
                $output .= str_repeat("-", 20) . "\n";
                $output .= File::get($absPath) . "\n\n";
                $output .= str_repeat("-", 50) . "\n\n";
            }
        }

        $summary = "Total files exported: $totalFiles";
        $this->info($summary);

        $outputFile = $this->option('output');

        if ($outputFile) {
            File::put($outputFile, $output);
            $this->info("Project code exported to {$outputFile}");
        } else {
            $this->line($output);
        }
    }
}
