<?php

namespace Tests\Feature;

use App\Models\FamilyGroup;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FamilyGroupCreationConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_insert_race_returns_the_existing_domain_conflict_and_preserves_the_winner(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner,['mobile']);
        $winnerId = null;
        FamilyGroup::creating(function (FamilyGroup $candidate) use ($owner,&$winnerId) {
            $this->assertSame($owner->id,$candidate->user_id);
            $this->assertFalse($owner->familyGroups()->exists());
            $winnerId = DB::table('family_groups')->insertGetId([
                'user_id'=>$owner->id,'name'=>'Grup pemenang sintetis',
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        $violation = null;
        app(ExceptionHandler::class)->reportable(function (UniqueConstraintViolationException $exception) use (&$violation) {
            $violation = [
                'columns'=>$exception->columns, 'sqlstate'=>(string) ($exception->errorInfo[0] ?? ''),
                'target_constraint'=>($exception->errorInfo[2] ?? '')==='UNIQUE constraint failed: family_groups.user_id',
            ];

            return false;
        });

        $response = $this->postJson('/api/family-groups',['name'=>'Grup yang kalah']);
        $this->assertDatabaseCount('family_groups',1);
        $this->assertDatabaseHas('family_groups',['id'=>$winnerId,'user_id'=>$owner->id,'name'=>'Grup pemenang sintetis']);
        $this->record('owner_race',$response,['winner_id'=>$winnerId,'winner_preserved'=>true,'reported_violation'=>$violation]);
        $response->assertConflict()->assertExactJson(['message'=>'Akun ini sudah memiliki grup keluarga.']);
    }

    public function test_first_sequential_duplicate_separate_owner_and_recreation_contracts(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        Sanctum::actingAs($first,['mobile']);
        $original = $this->postJson('/api/family-groups',['name'=>'Nama grup sama'])->assertCreated()
            ->assertJsonPath('data.user_id',$first->id)->assertJsonPath('data.name','Nama grup sama')
            ->assertJsonPath('data.members',[]);
        $id = $original->json('data.id');
        $this->record('first_create',$original);
        $duplicate = $this->postJson('/api/family-groups',['name'=>'Nama yang tidak boleh mengganti'])
            ->assertConflict()->assertExactJson(['message'=>'Akun ini sudah memiliki grup keluarga.']);
        $this->record('sequential_duplicate',$duplicate);
        $this->assertDatabaseHas('family_groups',['id'=>$id,'user_id'=>$first->id,'name'=>'Nama grup sama']);

        Sanctum::actingAs($second,['mobile']);
        $other = $this->postJson('/api/family-groups',['name'=>'Nama grup sama'])->assertCreated()
            ->assertJsonPath('data.user_id',$second->id);
        $this->assertNotSame($id,$other->json('data.id'));
        $this->deleteJson('/api/family-groups/'.$id)->assertNotFound();
        $this->record('independent_owner',$other);

        Sanctum::actingAs($first,['mobile']);
        $this->deleteJson('/api/family-groups/'.$id)->assertOk();
        $recreated = $this->postJson('/api/family-groups',['name'=>'Grup baru'])->assertCreated()
            ->assertJsonPath('data.user_id',$first->id);
        $this->assertNotSame($id,$recreated->json('data.id'));
        $this->assertDatabaseCount('family_groups',2);
        $this->record('recreated',$recreated);
    }

    public function test_unrelated_unique_with_identical_column_name_and_other_sql_errors_remain_safe_500(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner,['mobile']);
        $this->assertSame('sqlite',DB::connection()->getDriverName());
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Log::spy();
        DB::unprepared('CREATE TEMP TABLE synthetic_other_owner (user_id INTEGER UNIQUE)');
        DB::table('synthetic_other_owner')->insert(['user_id'=>$owner->id]);
        DB::unprepared('CREATE TEMP TRIGGER synthetic_family_insert_block BEFORE INSERT ON family_groups
            BEGIN INSERT INTO synthetic_other_owner (user_id) VALUES (NEW.user_id); END');
        try {
            $response = $this->postJson('/api/family-groups',['name'=>'synthetic_name_canary'])->assertInternalServerError()
                ->assertExactJson(['message'=>'Terjadi kesalahan server. Silakan coba lagi.']);
            $this->record('other_table_unique_same_column',$response);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS temp.synthetic_family_insert_block');
        }
        DB::unprepared("CREATE TEMP TRIGGER synthetic_family_insert_block BEFORE INSERT ON family_groups
            BEGIN SELECT RAISE(ABORT, 'synthetic_raw_database_error'); END");
        try {
            $response = $this->postJson('/api/family-groups',['name'=>'synthetic_name_canary'])->assertInternalServerError()
                ->assertExactJson(['message'=>'Terjadi kesalahan server. Silakan coba lagi.']);
            $this->record('other_query_error',$response);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS temp.synthetic_family_insert_block');
            DB::unprepared('DROP TABLE IF EXISTS temp.synthetic_other_owner');
        }
        Log::shouldHaveReceived('error')->with('Pembuatan grup keluarga gagal',['reason'=>'database_write_failed'])->twice();
        $this->assertDatabaseCount('family_groups',0);
    }

    public function test_guest_inactive_wrong_ability_and_invalid_name_are_rejected_before_creation(): void
    {
        $this->postJson('/api/family-groups',['name'=>'Grup'])->assertUnauthorized();
        $active = User::factory()->create();
        Sanctum::actingAs($active,['not-mobile']);
        $this->postJson('/api/family-groups',['name'=>'Grup'])->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['account_status'=>'inactive']),['mobile']);
        $this->postJson('/api/family-groups',['name'=>'Grup'])->assertForbidden();
        Sanctum::actingAs($active,['mobile']);
        foreach ([[],['name'=>[]],['name'=>str_repeat('a',121)]] as $body) {
            $this->postJson('/api/family-groups',$body)->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->assertDatabaseCount('family_groups',0);
    }

    public function test_invited_member_can_still_create_an_owned_group(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        Sanctum::actingAs($owner,['mobile']);
        $host = $this->postJson('/api/family-groups',['name'=>'Keluarga tuan rumah'])->assertCreated()->json('data.id');
        $memberId = $this->postJson("/api/family-groups/{$host}/members",['name'=>'Anggota sintetis'])
            ->assertCreated()->json('data.id');
        $code = $this->postJson("/api/family-groups/{$host}/members/{$memberId}/invitation")
            ->assertCreated()->json('data.code');
        Sanctum::actingAs($member,['mobile']);
        $this->postJson('/api/family-invitations/accept',['code'=>$code])->assertOk();
        $own = $this->postJson('/api/family-groups',['name'=>'Keluarga milik anggota'])->assertCreated()
            ->assertJsonPath('data.user_id',$member->id);
        $this->assertDatabaseHas('family_members',['family_group_id'=>$host,'user_id'=>$member->id]);
        $this->assertDatabaseCount('family_groups',2);
        $this->record('member_creates_owned_group',$own);
    }

    private function record(string $fixture,TestResponse $response,array $extra=[]): void
    {
        if ($path = getenv('IMP_FAMILY_RACE_EVIDENCE')) {
            file_put_contents($path,json_encode([
                'fixture'=>$fixture,'http'=>$response->getStatusCode(),
                'message'=>$response->json('message'),'returned_group_id'=>$response->json('data.id'),
                'owned_rows'=>FamilyGroup::count(),
            ]+$extra)."\n",FILE_APPEND | LOCK_EX);
        }
    }
}
