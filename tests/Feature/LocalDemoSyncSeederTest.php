<?php

namespace Tests\Feature;

use App\Models\DisasterReport;
use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\Shelter;
use App\Models\User;
use Database\Seeders\LocalDemoSyncSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class LocalDemoSyncSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_non_destructive_idempotent_and_populates_paginated_notifications(): void
    {
        // Pre-existing local user must never be overwritten or deleted.
        $existingLocal = User::factory()->create([
            'name' => 'Rian Lokal',
            'email' => 'rian123@gmail.com',
            'password' => Hash::make('OriginalLocalPass123!'),
            'account_status' => 'active',
        ]);

        $this->artisan('db:seed', ['--class' => LocalDemoSyncSeeder::class])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'rian123@gmail.com', 'name' => 'Rian Lokal']);
        $this->assertTrue(Hash::check('OriginalLocalPass123!', $existingLocal->fresh()->password));

        // Demo accounts & roles exist.
        $resident = User::where('email', 'resident@siaganow.example.test')->firstOrFail();
        $admin = User::where('email', 'admin@siaganow.example.test')->firstOrFail();
        $officer = User::where('email', 'officer@siaganow.example.test')->firstOrFail();
        $content = User::where('email', 'content@siaganow.example.test')->firstOrFail();

        $this->assertTrue($admin->hasAdminPermission('*'));
        $this->assertTrue($officer->hasAdminPermission('flood.simulate'));
        $this->assertTrue($content->hasAdminPermission('news.manage'));
        $this->assertFalse($resident->hasAdminPermission('dashboard.view'));

        $this->assertSame(10, FloodAlertEvent::count());
        $this->assertSame(3, Shelter::count());
        $this->assertSame(2, DisasterReport::count());

        // Re-running must be strictly idempotent with zero duplicate records.
        $this->artisan('db:seed', ['--class' => LocalDemoSyncSeeder::class])->assertSuccessful();

        $this->assertSame(5, User::count());
        $this->assertSame(10, FloodAlertEvent::count());
        $this->assertSame(3, Shelter::count());
        $this->assertSame(2, DisasterReport::count());
        $this->assertSame(3, FloodAlertEventRead::where('user_id', $existingLocal->id)->count());
        $this->assertSame(3, FloodAlertEventRead::where('user_id', $resident->id)->count());

        $page = $this->actingAs($existingLocal)->get(route('notifications.index'))->assertOk();
        $this->assertCount(4, $page->viewData('events'));
        $this->assertSame(3, $page->viewData('unreadCount'));
        $page->assertSee('4 notifikasi')->assertDontSee('Berikutnya')
            ->assertSee('Skenario SiagaNow')->assertSee('Kabupaten Tanah Datar')
            ->assertDontSee('[SIMULASI]')->assertDontSee('dilalui dengan aman');
    }
}
