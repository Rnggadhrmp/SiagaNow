<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiErrorContractTest extends TestCase
{
    public function test_shelter_database_failure_is_unavailable_not_an_empty_success(): void
    {
        config(['siaganow.demo_mode' => false]);
        // This test deliberately has no migrated tables in its isolated SQLite connection.
        $this->getJson('/api/shelters')->assertStatus(503)
            ->assertJsonPath('data_type', 'unavailable')->assertJsonPath('data', []);
    }

    public function test_debug_server_errors_do_not_expose_internal_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/contract-test-error', fn () => throw new \RuntimeException('private SQL detail'));

        $this->getJson('/api/contract-test-error')->assertStatus(500)
            ->assertExactJson(['message' => 'Terjadi kesalahan server. Silakan coba lagi.']);
    }

    public function test_validation_details_remain_available(): void
    {
        $this->postJson('/api/login', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier', 'password']);
    }
}
