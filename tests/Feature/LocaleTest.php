<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_locale_to_english()
    {
        $user = User::factory()->create(['locale' => 'id']);

        $response = $this->actingAs($user)->post('/locale', [
            'locale' => 'en',
        ]);

        $response->assertSessionHas('locale', 'en');
        $this->assertEquals('en', $user->fresh()->locale);
    }

    public function test_user_can_switch_locale_to_indonesian()
    {
        $user = User::factory()->create(['locale' => 'en']);

        $response = $this->actingAs($user)->post('/locale', [
            'locale' => 'id',
        ]);

        $response->assertSessionHas('locale', 'id');
        $this->assertEquals('id', $user->fresh()->locale);
    }

    public function test_invalid_locale_returns_validation_error()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/locale', [
            'locale' => 'invalid_lang',
        ]);

        $response->assertSessionHasErrors('locale');
    }
}
