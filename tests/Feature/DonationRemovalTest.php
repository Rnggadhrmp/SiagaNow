<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_donation_ui_and_unused_api_are_removed_without_deleting_historical_tables(): void
    {
        $this->get('/donate')->assertNotFound();
        $this->get('/donate/program/demo')->assertNotFound();
        $this->get('/admin/donations')->assertNotFound();
        $this->getJson('/api/donation-campaigns')->assertNotFound();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('donation_campaigns'));

        $this->get('/')->assertOk()->assertDontSee('Donate')->assertDontSee('Informasi Donasi');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertSee('Notifikasi')->assertDontSee('Donate');
    }
}
