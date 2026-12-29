<?php

namespace Tests\Feature\Dosya;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Folder;
use App\Models\Permission;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use CreatesUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_upload_stores_in_local_private_disk_not_public_and_supports_preview_download_versions(): void
    {
        $this->actingAsRole('yonetici');

        $this->get(route('dosya.index'))->assertOk();

        $pdf = UploadedFile::fake()->create('sozlesme.pdf', 120, 'application/pdf');

        $this->post(route('dosya.store'), [
            'files' => [$pdf],
            'description' => 'TÜBİTAK sözleşmesi',
        ])->assertRedirect();

        $doc = Document::firstOrFail();
        $this->assertSame('sozlesme', $doc->name);
        $this->assertSame('pdf', $doc->extension);
        $this->assertSame(1, $doc->current_version);
        $this->assertStringStartsWith('documents/', $doc->path);

        // Fiziksel dosya local diskte, public diskte YOK
        Storage::disk('local')->assertExists($doc->path);
        Storage::disk('public')->assertMissing($doc->path);
        $this->assertTrue(AuditLog::where('module', 'dosya')->where('action', 'upload')->exists());

        // Detay sayfası
        $this->get(route('dosya.show', $doc))->assertOk()->assertSee('sozlesme');

        // Önizleme (inline + X-Content-Type-Options: nosniff)
        $preview = $this->get(route('dosya.onizle', $doc));
        $preview->assertOk();
        $preview->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));

        // İndirme + AuditLog
        $this->get(route('dosya.indir', $doc))->assertOk();
        $this->assertTrue(AuditLog::where('module', 'dosya')->where('action', 'download')->exists());

        // Yeni sürüm yükleme
        $pdfV2 = UploadedFile::fake()->create('sozlesme_rev2.pdf', 150, 'application/pdf');
        $this->post(route('dosya.surum.store', $doc), [
            'file' => $pdfV2,
            'note' => 'İmzalı revizyon',
        ])->assertRedirect();

        $doc->refresh();
        $this->assertSame(2, $doc->current_version);
        $this->assertSame(2, $doc->versions()->count());

        // Eski sürüm indirme
        $v1 = $doc->versions()->where('version', 1)->firstOrFail();
        $this->get(route('dosya.surum.indir', [$doc, $v1]))->assertOk();

        // Arşivle / Geri Al
        $this->post(route('dosya.arsivle', $doc))->assertRedirect();
        $this->assertSame('arsiv', $doc->fresh()->status);
        $this->assertTrue(AuditLog::where('module', 'dosya')->where('action', 'archive')->exists());

        // Silme fiziksel tüm sürümleri de temizler
        $allPaths = $doc->versions()->pluck('path')->all();
        $this->delete(route('dosya.destroy', $doc))->assertRedirect();
        $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
        foreach ($allPaths as $p) {
            Storage::disk('local')->assertMissing($p);
        }
        $this->assertTrue(AuditLog::where('module', 'dosya')->where('action', 'delete')->exists());
    }

    public function test_disallowed_extensions_php_and_svg_are_rejected(): void
    {
        $this->actingAsRole('yonetici');

        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->post(route('dosya.store'), ['files' => [$phpFile]])
            ->assertSessionHasErrors('files');

        $svgFile = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post(route('dosya.store'), ['files' => [$svgFile]])
            ->assertSessionHasErrors('files');

        $exeFile = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');
        $this->post(route('dosya.store'), ['files' => [$exeFile]])
            ->assertSessionHasErrors('files');

        $this->assertSame(0, Document::count());
    }

    public function test_unauthorized_download_and_mutations_are_blocked(): void
    {
        $admin = $this->userWithRole('yonetici');
        $this->actingAs($admin);

        $file = UploadedFile::fake()->create('gizli.pdf', 50, 'application/pdf');
        $this->post(route('dosya.store'), ['files' => [$file]])->assertRedirect();
        $doc = Document::firstOrFail();

        // Sadece dosya.view yetkisi olan (dosya.download YOK) kullanıcı
        $viewOnlyRole = Role::create(['name' => 'Sadece Liste', 'slug' => 'sadece-liste']);
        $viewPerm = Permission::where('key', 'dosya.view')->firstOrFail();
        $viewOnlyRole->permissions()->sync([$viewPerm->id]);

        $viewOnlyUser = User::factory()->create(['role_id' => $viewOnlyRole->id, 'is_active' => true]);
        $this->actingAs($viewOnlyUser);

        $this->get(route('dosya.index'))->assertOk();
        $this->get(route('dosya.indir', $doc))->assertForbidden();
        $this->post(route('dosya.store'), ['files' => [$file]])->assertForbidden();
        $this->put(route('dosya.update', $doc), ['name' => 'Hack'])->assertForbidden();
        $this->post(route('dosya.arsivle', $doc))->assertForbidden();
        $this->delete(route('dosya.destroy', $doc))->assertForbidden();

        // goruntuleme rolü de upload/update/delete yapamaz
        $this->actingAsRole('goruntuleme');
        $this->post(route('dosya.store'), ['files' => [$file]])->assertForbidden();
        $this->post(route('dosya.klasor.store'), ['name' => 'Yeni'])->assertForbidden();
        $this->delete(route('dosya.destroy', $doc))->assertForbidden();
    }

    public function test_folder_crud_non_empty_block_cycle_and_depth_limit(): void
    {
        $this->actingAsRole('yonetici');

        // Kök klasör oluştur
        $this->post(route('dosya.klasor.store'), ['name' => 'Projeler'])->assertRedirect();
        $root = Folder::where('name', 'Projeler')->firstOrFail();

        // Aynı üst klasörde aynı ad engeli
        $this->post(route('dosya.klasor.store'), ['name' => 'projeler'])->assertSessionHasErrors('name');

        // Alt klasör
        $this->post(route('dosya.klasor.store'), ['name' => '2026', 'parent_id' => $root->id])->assertRedirect();
        $child = Folder::where('name', '2026')->firstOrFail();

        // Boş olmayan klasör silinemez
        $this->delete(route('dosya.klasor.destroy', $root))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('folders', ['id' => $root->id]);

        // Döngü koruması: root'u kendi alt klasörü child içine taşıma engeli
        $this->put(route('dosya.klasor.update', $root), [
            'name' => 'Projeler',
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
        $this->assertNull($root->fresh()->parent_id);

        // Derinlik sınırı (8) testi: mevcut root(1) -> child(2), 3..8 oluştur, 9. engellenmeli
        $parent = $child;
        for ($level = 3; $level <= Folder::MAX_DEPTH; $level++) {
            $parent = Folder::create(['name' => "Seviye {$level}", 'parent_id' => $parent->id]);
        }
        $this->assertSame(8, $parent->depth());

        $this->post(route('dosya.klasor.store'), [
            'name' => 'Seviye 9 Yasak',
            'parent_id' => $parent->id,
        ])->assertSessionHasErrors('name');

        // Boş alt klasör silinebilir
        $this->delete(route('dosya.klasor.destroy', $parent))->assertRedirect();
        $this->assertDatabaseMissing('folders', ['id' => $parent->id]);
    }

    public function test_attachable_filter_global_search_and_notification_alerts(): void
    {
        $this->actingAsRole('yonetici');

        $personnel = Personnel::create([
            'employee_no' => 'TTO-001',
            'first_name' => 'Ayşe',
            'last_name' => 'Demir',
            'email' => 'ayse@tto.local',
            'department' => 'Proje Ofisi',
            'title' => 'Uzman',
            'status' => 'aktif',
        ]);

        $file = UploadedFile::fake()->create('ozgecmis.pdf', 80, 'application/pdf');

        $this->post(route('dosya.store'), [
            'files' => [$file],
            'attachable_type' => 'personel',
            'attachable_id' => $personnel->id,
        ])->assertRedirect();

        $doc = Document::firstOrFail();
        $this->assertSame('personel', $doc->attachable_type);
        $this->assertSame($personnel->id, $doc->attachable_id);

        // Filtre ile listeleme
        $this->get(route('dosya.index', ['attachable_type' => 'personel', 'attachable_id' => $personnel->id]))
            ->assertOk()
            ->assertSee('ozgecmis');

        // Global arama ve bildirim kancaları
        $search = Document::globalSearch('ozgecmis');
        $this->assertCount(1, $search);

        $alerts = Document::notificationAlerts();
        $this->assertCount(1, $alerts);
        $this->assertSame("belge-{$doc->id}", $alerts[0]['key']);
        $this->assertSame('dosya.view', $alerts[0]['permission']);
    }
}
