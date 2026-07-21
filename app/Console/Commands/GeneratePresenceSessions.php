<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PresenceSchedule;
use App\Models\PresenceSession;
use Carbon\Carbon;

class GeneratePresenceSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presence:generate-sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate today\'s presence sessions from active presence schedules';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        // date('N') returns 1 for Monday through 7 for Sunday
        $dayOfWeek = $today->dayOfWeekIso;

        $schedules = PresenceSchedule::where('is_active', true)
            ->where('day_of_week', $dayOfWeek)
            ->get();

        $count = 0;
        foreach ($schedules as $schedule) {
            // Check if session already exists for this schedule today to prevent duplicates
            $exists = PresenceSession::where('presence_schedule_id', $schedule->id)
                ->where('date', $today->toDateString())
                ->exists();

            if (!$exists) {
                PresenceSession::create([
                    'presence_schedule_id' => $schedule->id,
                    'name' => $schedule->name . ' - ' . $today->translatedFormat('d M Y'),
                    'date' => $today->toDateString(),
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'is_auto_close' => $schedule->is_auto_close,
                    'status' => 'open',
                    'branch_id' => $schedule->branch_id,
                ]);
                $count++;
            }
        }

        $this->info("Generated {$count} presence sessions for today.");
    }
}
