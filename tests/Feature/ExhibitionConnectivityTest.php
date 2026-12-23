<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExhibitionConnectivityTest extends TestCase
{
    public function test_exhibition_check_is_public_stateless_and_database_independent(): void
    {
        DB::enableQueryLog();
        $response = $this->getJson('/api/exhibition');
        $response->assertOk()->assertExactJson([
            'service' => 'SiagaNow', 'api' => '/api', 'version' => 1,
            'message' => 'Koneksi SiagaNow berhasil.',
        ])->assertHeaderMissing('Set-Cookie');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertSame([], DB::getQueryLog());
    }
}
