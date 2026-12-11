<?php

namespace Tests\Feature\Models;

use App\Enums\UserRole;
use App\Models\ModelBase;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ModelBaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_051346_create_personal_access_tokens_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }

        $connection->getSchemaBuilder()->create('audit_records', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_audit_lifecycle_preserves_creator_and_tracks_the_last_actor(): void
    {
        $creator = User::factory()->create();
        $editor = User::factory()->create();
        $this->actingAs($creator);

        $record = new AuditRecord(['name' => 'Inicial']);
        $record->forceFill(['created_by' => 999, 'updated_by' => 999, 'deleted_by' => 999, 'deleted_at' => now()])->save();
        $this->assertTrue($record->creador->is($creator));
        $this->assertNull($record->updated_by);
        $this->assertNull($record->deleted_by);
        $this->assertFalse($record->trashed());

        $this->actingAs($editor);
        $record->update(['name' => 'Primera edición']);
        $this->assertSame($editor->id, $record->updated_by);

        $this->actingAs($creator);
        $record->forceFill(['name' => 'Segunda edición', 'created_by' => 999, 'updated_by' => 999, 'deleted_by' => 999, 'deleted_at' => now()])->save();
        $this->assertSame($creator->id, $record->updated_by);
        $this->assertSame($creator->id, $record->created_by);
        $this->assertNull($record->deleted_by);
        $this->assertFalse($record->trashed());

        $this->actingAs($editor);
        $record->name = 'Cambio sin guardar';
        $this->assertTrue($record->delete());
        $this->assertNull(AuditRecord::find($record->id));
        $trashed = AuditRecord::onlyTrashed()->findOrFail($record->id);
        $this->assertSame('Segunda edición', $trashed->name);
        $this->assertTrue($trashed->trashed());
        $this->assertTrue($trashed->creador->is($creator));
        $this->assertTrue($trashed->editor->is($creator));
        $this->assertTrue($trashed->eliminador->is($editor));
        $this->assertSame(1, AuditRecord::withTrashed()->count());

        $this->assertTrue($trashed->restore());
        $restored = AuditRecord::findOrFail($record->id);
        $this->assertNull($restored->deleted_at);
        $this->assertNull($restored->deleted_by);
        $this->assertSame($creator->id, $restored->created_by);
        $this->assertSame($editor->id, $restored->updated_by);
        $this->assertSame(0, AuditRecord::onlyTrashed()->count());
    }

    public function test_web_and_bearer_routes_use_the_authenticated_actor_and_enforce_permissions(): void
    {
        Route::middleware(['web', 'auth'])->post('/__test/audit', function (Request $request) {
            return AuditRecord::create($request->validate(['name' => 'required|string']));
        });
        Route::middleware(['api', 'auth:sanctum', 'can:access-admin'])->patch('/api/__test/audit/{id}', function (Request $request, int $id) {
            $record = AuditRecord::findOrFail($id);
            $record->update($request->validate(['name' => 'required|string']));

            return $record;
        });

        $creator = User::factory()->create(['role' => UserRole::Cliente]);
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->postJson('/__test/audit', ['name' => 'Invitado'])->assertUnauthorized();
        $id = $this->actingAs($creator, 'web')->postJson('/__test/audit', [
            'name' => 'Web',
            'created_by' => $admin->id,
        ])->assertCreated()->assertJsonPath('created_by', $creator->id)->json('id');

        $path = '/api/__test/audit/'.$id;
        $this->patchJson($path, ['name' => 'Sesión'])->assertUnauthorized();
        $this->patchJson($path, ['name' => 'Sin permiso'], $this->bearer($creator))->assertForbidden();
        $this->assertDatabaseHas('audit_records', ['id' => $id, 'name' => 'Web', 'updated_by' => null]);

        $this->patchJson($path, ['name' => 'API', 'updated_by' => $creator->id], $this->bearer($admin))
            ->assertOk()->assertJsonPath('updated_by', $admin->id)
            ->assertJsonPath('created_by', $creator->id);
    }

    #[DataProvider('rejectedWrites')]
    public function test_unsupported_instance_writes_are_rejected(string $method, bool $withoutActor): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $record = AuditRecord::create(['name' => 'Original']);

        if (str_starts_with($method, 'restore')) {
            $record->delete();
        }

        if ($withoutActor) {
            Auth::guard()->forgetUser();
        }

        $before = DB::table('audit_records')->where('id', $record->id)->first();
        $record->name = 'Cambio';

        try {
            $record->{$method}();
            $this->fail('La operación debió ser rechazada.');
        } catch (LogicException) {
            $this->assertEquals($before, DB::table('audit_records')->where('id', $record->id)->first());
        }
    }

    public static function rejectedWrites(): array
    {
        return [
            'update without actor' => ['save', true],
            'delete without actor' => ['delete', true],
            'restore without actor' => ['restore', true],
            'quiet save' => ['saveQuietly', false],
            'quiet delete' => ['deleteQuietly', false],
            'quiet restore' => ['restoreQuietly', false],
            'physical delete' => ['forceDelete', false],
            'quiet physical delete' => ['forceDeleteQuietly', false],
        ];
    }

    public function test_creating_without_an_actor_does_not_insert_a_row(): void
    {
        try {
            AuditRecord::create(['name' => 'Sin actor']);
            $this->fail('La creación debió ser rechazada.');
        } catch (LogicException) {
            $this->assertDatabaseCount('audit_records', 0);
        }
    }

    public function test_cancelled_delete_and_failed_restore_leave_the_database_unchanged(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $record = AuditRecord::create(['name' => 'Original']);
        AuditRecord::deleting(fn (AuditRecord $candidate) => $candidate->name === 'Cancelar' ? false : null);
        $record->name = 'Cancelar';
        $this->assertFalse($record->delete());
        $this->assertDatabaseHas('audit_records', ['id' => $record->id, 'deleted_at' => null, 'deleted_by' => null]);

        $record->refresh()->delete();
        AuditRecord::restoring(fn () => false);
        $this->assertFalse($record->restore());
        $this->assertSame($user->id, AuditRecord::onlyTrashed()->findOrFail($record->id)->deleted_by);
    }

    public function test_transaction_rolls_back_when_an_event_fails_after_the_write(): void
    {
        $this->actingAs(User::factory()->create());
        $record = AuditRecord::create(['name' => 'Original']);
        AuditRecord::softDeleted(fn () => throw new RuntimeException('Fallo simulado'));

        try {
            $record->delete();
            $this->fail('La excepción del evento debió propagarse.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fallo simulado', $exception->getMessage());
            $this->assertDatabaseHas('audit_records', ['id' => $record->id, 'deleted_at' => null, 'deleted_by' => null]);
        }
    }

    private function bearer(User $user): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$user->createToken('audit-test')->plainTextToken];
    }
}

class AuditRecord extends ModelBase
{
    protected $table = 'audit_records';

    protected $fillable = ['name'];
}
