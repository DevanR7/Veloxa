<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\LeadStage;

class LeadStageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stages = [
            [
                'name' => 'New',
                'color_hex' => '#3B82F6', // Blue
                'sequence_order' => 1,
                'probability_percent' => 10,
                'is_terminal_state' => false,
                'is_won_state' => false,
            ],
            [
                'name' => 'Contacted',
                'color_hex' => '#8B5CF6', // Purple
                'sequence_order' => 2,
                'probability_percent' => 30,
                'is_terminal_state' => false,
                'is_won_state' => false,
            ],
            [
                'name' => 'Qualified',
                'color_hex' => '#F59E0B', // Amber
                'sequence_order' => 3,
                'probability_percent' => 50,
                'is_terminal_state' => false,
                'is_won_state' => false,
            ],
            [
                'name' => 'Proposal',
                'color_hex' => '#F97316', // Orange
                'sequence_order' => 4,
                'probability_percent' => 70,
                'is_terminal_state' => false,
                'is_won_state' => false,
            ],
            [
                'name' => 'Negotiation',
                'color_hex' => '#EC4899', // Pink
                'sequence_order' => 5,
                'probability_percent' => 90,
                'is_terminal_state' => false,
                'is_won_state' => false,
            ],
            [
                'name' => 'Won',
                'color_hex' => '#10B981', // Emerald (Green)
                'sequence_order' => 6,
                'probability_percent' => 100,
                'is_terminal_state' => true,
                'is_won_state' => true,
            ],
            [
                'name' => 'Lost',
                'color_hex' => '#EF4444', // Red
                'sequence_order' => 7,
                'probability_percent' => 0,
                'is_terminal_state' => true,
                'is_won_state' => false,
            ],
        ];

        foreach ($stages as $stage) {
            LeadStage::updateOrCreate(
                ['name' => $stage['name']],
                $stage
            );
        }
    }
}
