<?php

use App\Models\User;
use App\Models\Branch;
use App\Models\PresenceSchedule;
use App\Models\PresenceSession;
use App\Models\PresenceLog;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    $this->branch = Branch::first();
});

it('tests the procedural flow of Presence (Schedule -> Session -> Clock in -> Cancel)', function () {
    // 1. Create Schedule
    $scheduleData = [
        'branch_id' => $this->branch->id,
        'name' => 'Shift Pagi',
        'type' => 'regular',
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_active' => true,
        'day_of_week' => 1 // 1 for Monday
    ];

    $response = $this->post(route('admin.presence-schedules.store'), $scheduleData);
    $response->assertSessionHasNoErrors();
    
    $schedule = PresenceSchedule::where('name', 'Shift Pagi')->first();
    expect($schedule)->not->toBeNull();

    // 2. Create Session (Hari Ini)
    $today = Carbon::today()->toDateString();
    
    $sessionData = [
        'branch_id' => $this->branch->id,
        'name' => 'Sesi Shift Pagi ' . $today,
        'date' => $today,
        'start_time' => '07:30',
        'end_time' => '08:15',
        'is_auto_close' => false,
        'status' => 'open'
    ];

    $response = $this->post(route('admin.presence-sessions.store'), $sessionData);
    $response->assertSessionHasNoErrors();

    $session = PresenceSession::where('name', 'Sesi Shift Pagi ' . $today)->first();
    expect($session)->not->toBeNull();
    expect($session->status)->toBe('open');

    // 3. User Clock In
    // Mock the time so it is inside the session window (07:45)
    Carbon::setTestNow(Carbon::parse($today . ' 07:45:00'));
    
    $response = $this->post(route('admin.my-presence.store'), [
        'presence_session_id' => $session->id
    ]);
    $response->assertSessionHasNoErrors();

    $log = PresenceLog::where('presence_session_id', $session->id)
        ->where('employee_id', $this->superadmin->employee->id)
        ->first();
    
    expect($log)->not->toBeNull();
    expect($log->status)->toBe('on_time');

    // Reset Time
    Carbon::setTestNow();

    // 4. Cancel Log (Oleh Admin)
    $response = $this->patch(route('admin.presence-logs.cancel', $log->id), [
        'cancel_reason' => 'Batal presensi karena mesin rusak'
    ]);
    $response->assertSessionHasNoErrors();

    $log->refresh();
    expect($log->status)->toBe('cancelled');
});
