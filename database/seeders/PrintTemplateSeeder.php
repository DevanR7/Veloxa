<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\PrintTemplateService;

class PrintTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $service = app(PrintTemplateService::class);
        $modules = array_keys($service->getSupportedModules());

        foreach ($modules as $module) {
            $service->ensureDefaultTemplates($module);
        }
    }
}
