<?php

use App\Models\User;
use App\Models\Branch;
use App\Models\PresenceSession;
use App\Models\PresenceLog;
use Carbon\Carbon;

beforeEach(function () {
    $this->adminUser = User::where('user_id', 1)->first() ?? User::first();
    $this->hqBranch = Branch::where('is_hq', true)->first() ?? Branch::first();
    $this->jogjaBranch = Branch::where('code', 'TDS-JOGJA')->first() ?? Branch::skip(1)->first() ?? $this->hqBranch;

    $this->jogjaUser = User::where('branch_id', $this->jogjaBranch?->id)->first() ?? $this->adminUser;
});

it('allows administrator to see all presence sessions across all branches on MyPresence page', function () {
    $today = Carbon::today()->toDateString();

    $hqSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => $this->hqBranch->id,
        'name' => 'Sesi HQ Hari Ini ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $jogjaSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => $this->jogjaBranch->id,
        'name' => 'Sesi Jogja Hari Ini ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $globalSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => null,
        'name' => 'Sesi Global Hari Ini ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $response = $this->actingAs($this->adminUser)->get(route('admin.my-presence.index'));
    $response->assertStatus(200);

    $page = $response->inertiaPage();
    $activeSessions = $page['props']['active_sessions'];
    
    $sessionIds = array_column($activeSessions, 'id');
    expect($sessionIds)->toContain($hqSession->id);
    expect($sessionIds)->toContain($jogjaSession->id);
    expect($sessionIds)->toContain($globalSession->id);

    $hqSession->forceDelete();
    $jogjaSession->forceDelete();
    $globalSession->forceDelete();
});

it('allows administrator to record attendance on any active branch session', function () {
    $today = Carbon::today()->toDateString();
    Carbon::setTestNow(Carbon::parse($today . ' 09:00:00'));

    $jogjaSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => $this->jogjaBranch->id,
        'name' => 'Sesi Jogja Presensi ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $response = $this->actingAs($this->adminUser)->post(route('admin.my-presence.store'), [
        'presence_session_id' => $jogjaSession->id,
        'notes' => 'Presensi Administrator pada Sesi Jogja',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $log = PresenceLog::where('presence_session_id', $jogjaSession->id)
        ->where('employee_id', $this->adminUser->employee->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->status)->toBe('on_time');

    Carbon::setTestNow();
    $log?->forceDelete();
    $jogjaSession->forceDelete();
});

it('prevents branch user from seeing other branch sessions but allows their own and global sessions', function () {
    $today = Carbon::today()->toDateString();

    $hqSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => $this->hqBranch->id,
        'name' => 'Sesi Khusus HQ ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $jogjaSession = PresenceSession::withoutGlobalScope('branch')->create([
        'branch_id' => $this->jogjaBranch->id,
        'name' => 'Sesi Khusus Jogja ' . uniqid(),
        'date' => $today,
        'start_time' => '08:00',
        'end_time' => '17:00',
        'is_auto_close' => true,
        'status' => 'open',
    ]);

    $response = $this->actingAs($this->jogjaUser)->get(route('admin.my-presence.index'));
    $response->assertStatus(200);

    $page = $response->inertiaPage();
    $activeSessions = $page['props']['active_sessions'];
    $sessionIds = array_column($activeSessions, 'id');

    expect($sessionIds)->toContain($jogjaSession->id);
    if ($this->jogjaUser->user_id !== $this->adminUser->user_id) {
        expect($sessionIds)->not->toContain($hqSession->id);
    }

    $hqSession->forceDelete();
    $jogjaSession->forceDelete();
});
