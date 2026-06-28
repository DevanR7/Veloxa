<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PresenceSession;
use Carbon\Carbon;

class ClosePresenceSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presence:close-sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close presence sessions that have is_auto_close true and have passed their end time';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // Get sessions that are open, have auto_close enabled, and end_time is in the past
        // Note: we need to check both date and end_time.
        // It's safer to compare full datetime.
        $sessions = PresenceSession::where('status', 'open')
            ->where('is_auto_close', true)
            ->get();

        $count = 0;
        foreach ($sessions as $session) {
            $endDateTime = Carbon::parse($session->date->toDateString() . ' ' . $session->end_time);
            
            if ($now->greaterThan($endDateTime)) {
                $session->update(['status' => 'closed']);
                $count++;
            }
        }

        $this->info("Closed {$count} presence sessions automatically.");
    }
}
