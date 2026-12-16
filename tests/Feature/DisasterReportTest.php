<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DisasterReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_form_starts_with_unknown_casualty_counts(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('report'));
        $response->assertOk();

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new DOMXPath($document);
        foreach (['injured', 'deceased'] as $field) {
            $input = $xpath->query("//form[@id='report-form']//input[@name='{$field}']")->item(0);
            $this->assertNotNull($input, $field);
            $this->assertFalse($input->hasAttribute('value'), $field);
        }
        $this->assertSame(0, $xpath->query("//form[@id='report-form']//button[@id='cancel-report']")->length);
        $submitButton = $xpath->query("//form[@id='report-form']//button[@id='submit-report']")->item(0);
        $this->assertSame('submit', $submitButton?->getAttribute('type'));
        $response->assertSee('Kosongkan kolom jika jumlah korban belum diketahui. Isi 0 hanya jika dipastikan tidak ada korban.');
    }

    #[DataProvider('casualtyCounts')]
    public function test_web_report_persists_casualty_counts(array $counts, ?int $injured, ?int $deceased): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->post(route('report.store'), $this->reportFields() + $counts, [
            'Accept' => 'application/json',
            'Content-Type' => 'multipart/form-data',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.status_url', route('report.status'));

        $report = DB::table('disaster_reports')->where('id', $response->json('data.id'))->first();
        $this->assertNotNull($report);
        $this->assertSame($user->id, $report->user_id);
        $this->assertSame($injured, $report->injured);
        $this->assertSame($deceased, $report->deceased);
    }

    public static function casualtyCounts(): array
    {
        return [
            'both blank' => [['injured' => '', 'deceased' => ''], null, null],
            'both omitted' => [[], null, null],
            'blank injured with zero deceased' => [['injured' => '', 'deceased' => '0'], null, 0],
            'zero injured with blank deceased' => [['injured' => '0', 'deceased' => ''], 0, null],
            'omitted injured with positive deceased' => [['deceased' => '7'], null, 7],
            'maximum injured with omitted deceased' => [['injured' => '100000'], 100000, null],
        ];
    }

    #[DataProvider('invalidCasualtyCounts')]
    public function test_web_report_rejects_invalid_casualty_counts(string $field, string $value): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('report.store'), $this->reportFields() + [$field => $value], [
                'Accept' => 'application/json',
                'Content-Type' => 'multipart/form-data',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('disaster_reports', 0);
    }

    public static function invalidCasualtyCounts(): array
    {
        return [
            'negative injured' => ['injured', '-1'],
            'fractional injured' => ['injured', '1.5'],
            'over-limit injured' => ['injured', '100001'],
            'negative deceased' => ['deceased', '-1'],
            'fractional deceased' => ['deceased', '1.5'],
            'over-limit deceased' => ['deceased', '100001'],
        ];
    }

    private function reportFields(): array
    {
        return [
            'title' => 'Laporan banjir sintetis',
            'latitude' => '-0.75',
            'longitude' => '100.32',
            'event_date' => now()->toDateString(),
            'event_time' => '09:30',
            'event_type' => 'Banjir',
            'damage_level' => 'Sedang',
            'description' => 'Data sintetis untuk pengujian jumlah korban.',
        ];
    }

    public function test_guest_cannot_submit_a_disaster_report(): void
    {
        $this->post('/report', [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_submit_and_view_their_report(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/report', [
            'title' => 'Banjir di Koto Tangah',
            'latitude' => -0.75,
            'longitude' => 100.32,
            'event_date' => now()->toDateString(),
            'event_time' => '09:30',
            'event_type' => 'Banjir',
            'injured' => 0,
            'deceased' => 0,
            'damage_level' => 'Sedang',
            'description' => 'Air menggenang di jalan utama. Informasi ini perlu diperiksa petugas.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.status_url', route('report.status'));

        $this->assertDatabaseHas('disaster_reports', [
            'user_id' => $user->id,
            'title' => 'Banjir di Koto Tangah',
            'status' => 'submitted',
        ]);

        $this->actingAs($user)->get(route('report.status'))
            ->assertOk()
            ->assertSee('Banjir di Koto Tangah')
            ->assertSee('Dikirim');
    }

    public function test_invalid_report_does_not_create_a_record(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/report', [
            'title' => '',
            'latitude' => 120,
            'longitude' => 0,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('disaster_reports', 0);
    }
}
