<?php

namespace Tests\Feature\Yazisma;

use App\Jobs\SendCorrespondenceEmailJob;
use App\Models\Document;
use App\Models\DocumentRegister;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\InvitationLetter;
use App\Models\InvitationRecipient;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Services\Correspondence\CorrespondenceReminderService;
use App\Services\Correspondence\DocumentNumberService;
use App\Services\Correspondence\EmailProviderInterface;
use App\Services\Correspondence\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class CorrespondenceTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_email_account_requires_permission_and_encrypts_password(): void
    {
        $this->actingAsRole('personel');
        $this->get('/yazisma/hesaplar')->assertForbidden();
        $this->post('/yazisma/hesaplar', ['name' => 'X', 'email' => 'x@tto.test'])->assertForbidden();

        $this->actingAsRole('yonetici');
        $this->get('/yazisma/hesaplar')->assertOk();
        $this->post('/yazisma/hesaplar', [
            'name' => 'TTO Kurumsal',
            'email' => 'info@tto.test',
            'provider' => 'imap_smtp',
            'imap_host' => 'imap.tto.test',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'smtp_host' => 'smtp.tto.test',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'username' => 'info@tto.test',
            'password' => 'CokGizliSifre123!',
            'is_active' => 1,
            'sync_interval_minutes' => 15,
        ])->assertRedirect(route('yazisma.hesaplar.index'));

        $account = EmailAccount::where('email', 'info@tto.test')->firstOrFail();
        // Veritabanında düz metin saklanmamalı
        $this->assertNotSame('CokGizliSifre123!', $account->getRawOriginal('encrypted_password'));
        $this->assertSame('CokGizliSifre123!', $account->encrypted_password);
        $this->assertArrayNotHasKey('encrypted_password', $account->toArray());
    }

    public function test_private_email_is_hidden_from_unauthorized_users(): void
    {
        $admin = $this->actingAsRole('super-admin');
        $email = Email::create([
            'direction' => 'incoming',
            'from_address' => 'rekt@uni.edu.tr',
            'to_addresses' => ['tto@uni.edu.tr'],
            'subject' => 'Gizli Patent Görüşmesi',
            'body_text' => 'Gizli içerik',
            'is_private' => true,
            'status' => 'okunmadi',
            'created_by' => $admin->id,
        ]);

        // Personel rolünde correspondence.private.view yetkisi yok
        $this->actingAsRole('personel');
        $this->get('/yazisma/epostalar/gelen')->assertOk()->assertDontSee('Gizli Patent Görüşmesi');
        $this->get("/yazisma/epostalar/{$email->id}")->assertForbidden();
        $this->getJson('/arama?q=Patent')->assertOk()->assertDontSee('Gizli Patent Görüşmesi');

        // Super Admin görebilir
        $this->actingAs($admin);
        $this->get("/yazisma/epostalar/{$email->id}")->assertOk()->assertSee('Gizli Patent Görüşmesi');
    }

    public function test_incoming_email_ingestion_and_duplicate_message_id_prevention(): void
    {
        $this->actingAsRole('yonetici');
        $account = EmailAccount::create([
            'name' => 'Ana Hesap', 'email' => 'tto@uni.test', 'provider' => 'imap_smtp', 'is_active' => true, 'sync_interval_minutes' => 15,
        ]);

        $service = app(EmailService::class);
        $first = $service->ingestIncoming([
            'message_id' => '<msg-unique-001@uni.test>',
            'from_address' => 'tubitak@tubitak.gov.tr',
            'subject' => 'Proje Çağrısı',
            'body_text' => 'Detaylar ektedir.',
        ], $account);
        $second = $service->ingestIncoming([
            'message_id' => '<msg-unique-001@uni.test>',
            'from_address' => 'tubitak@tubitak.gov.tr',
            'subject' => 'Proje Çağrısı',
        ], $account);

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertSame(1, Email::where('message_id', '<msg-unique-001@uni.test>')->count());
    }

    public function test_outgoing_email_failure_preserves_record_and_queue_retries_idempotently(): void
    {
        Queue::fake();
        $this->actingAsRole('yonetici');
        $account = EmailAccount::create([
            'name' => 'SMTP Test', 'email' => 'tto@uni.test', 'provider' => 'imap_smtp', 'is_active' => true, 'sync_interval_minutes' => 15,
        ]);

        $this->post('/yazisma/epostalar', [
            'email_account_id' => $account->id,
            'to' => 'kurum@example.com',
            'subject' => 'Resmî Bilgilendirme',
            'body_text' => 'Merhaba',
            'submit_action' => 'send',
        ])->assertRedirect();

        $email = Email::where('subject', 'Resmî Bilgilendirme')->firstOrFail();
        $this->assertSame('kuyrukta', $email->status);
        Queue::assertPushed(SendCorrespondenceEmailJob::class, 1);

        // Sağlayıcı başarısız dönerse kayıt korunur, hata kaydedilir
        $this->app->bind(EmailProviderInterface::class, fn () => new class implements EmailProviderInterface {
            public function testConnection(EmailAccount $a): array { return ['ok' => false, 'message' => 'Hata']; }
            public function fetchMessages(EmailAccount $a): array { return []; }
            public function sendMessage(EmailAccount $a, Email $e): array {
                return ['ok' => false, 'delivery_status' => 'basarisiz', 'error' => 'SMTP 550 Reddedildi'];
            }
        });

        app(EmailService::class)->processSend($email);
        $email->refresh();
        $this->assertSame('basarisiz', $email->status);
        $this->assertSame('basarisiz', $email->delivery_status);
        $this->assertStringContainsString('SMTP 550', $email->last_error);
        $this->assertSame(1, $email->send_attempts);

        // Başarılı sağlayıcı ile tekrar gönderim ve idempotency kontrolü
        $this->app->bind(EmailProviderInterface::class, fn () => new class implements EmailProviderInterface {
            public function testConnection(EmailAccount $a): array { return ['ok' => true, 'message' => 'OK']; }
            public function fetchMessages(EmailAccount $a): array { return []; }
            public function sendMessage(EmailAccount $a, Email $e): array {
                return ['ok' => true, 'delivery_status' => 'gonderildi', 'message_id' => '<sent-1@uni.test>'];
            }
        });

        app(EmailService::class)->processSend($email);
        $email->refresh();
        $this->assertSame('gonderildi', $email->status);
        $this->assertSame('gonderildi', $email->delivery_status);
        $this->assertSame(2, $email->send_attempts);

        // İkinci kez çağrılsa bile idempotent olduğu için send_attempts artmaz
        app(EmailService::class)->processSend($email);
        $this->assertSame(2, $email->fresh()->send_attempts);
    }

    public function test_email_attachment_security_private_disk_and_disallowed_extension(): void
    {
        Storage::fake('local');
        $this->actingAsRole('yonetici');

        // Yasaklı uzantı (.php) reddedilir
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->post('/yazisma/epostalar', [
            'to' => 'test@example.com',
            'subject' => 'Kötü Ek',
            'body_text' => 'Test',
            'attachments' => [$badFile],
        ])->assertSessionHasErrors('attachments.0');

        // Geçerli PDF yalnızca private local diskte saklanır ve Document arşivine bağlanır
        $pdf = UploadedFile::fake()->create('sozlesme.pdf', 120, 'application/pdf');
        $this->post('/yazisma/epostalar', [
            'to' => 'test@example.com',
            'subject' => 'Geçerli Ek',
            'body_text' => 'Test',
            'attachments' => [$pdf],
        ])->assertRedirect();

        $email = Email::where('subject', 'Geçerli Ek')->firstOrFail();
        $this->assertSame(1, $email->attachments()->count());
        $doc = $email->attachments()->first();
        Storage::disk('local')->assertExists($doc->path);
        $this->assertFileDoesNotExist(public_path($doc->path));
    }

    public function test_official_correspondence_crud_transitions_reply_link_and_overdue_calculation(): void
    {
        $this->actingAsRole('yonetici');
        $person = Personnel::create(['first_name' => 'Ahmet', 'last_name' => 'Yılmaz', 'status' => 'aktif']);

        $this->post('/yazisma/resmi-yazilar', [
            'direction' => 'expected',
            'institution' => 'TÜBİTAK',
            'subject' => '1513 Destek Sonuç Yazısı',
            'letter_date' => now()->subDays(10)->format('Y-m-d'),
            'due_date' => now()->subDays(3)->format('Y-m-d'),
            'priority' => 'yuksek',
            'responsible_personnel_id' => $person->id,
        ])->assertRedirect();

        $item = OfficialCorrespondence::where('institution', 'TÜBİTAK')->firstOrFail();
        $this->assertTrue($item->is_overdue);
        $this->assertSame(3, $item->overdue_days);

        // Geçersiz geçiş engellenir (hazirlik -> sonuclandirildi doğrudan yapılamaz)
        $this->post("/yazisma/resmi-yazilar/{$item->id}/gecis", ['status' => 'sonuclandirildi'])
            ->assertSessionHas('error');

        // Geçerli geçişler: hazirlik -> cevap_bekleniyor -> cevap_alindi (gelen e-posta ile ilişkilendir)
        $this->post("/yazisma/resmi-yazilar/{$item->id}/gecis", ['status' => 'cevap_bekleniyor'])->assertSessionHas('success');

        $replyEmail = Email::create([
            'direction' => 'incoming', 'from_address' => 'sonuc@tubitak.gov.tr',
            'to_addresses' => ['tto@uni.test'], 'subject' => '1513 Cevap', 'status' => 'okunmadi',
        ]);

        $this->post("/yazisma/resmi-yazilar/{$item->id}/gecis", [
            'status' => 'cevap_alindi',
            'related_email_id' => $replyEmail->id,
            'result_note' => 'Olumlu sonuç alındı.',
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertSame('cevap_alindi', $item->status);
        $this->assertNotNull($item->response_date);
        $this->assertFalse($item->is_overdue);
        $this->assertSame($item->id, $replyEmail->fresh()->official_correspondence_id);
        $this->assertDatabaseHas('audit_logs', ['module' => 'yazisma', 'record_id' => $item->id]);
    }

    public function test_document_register_prevents_number_collision(): void
    {
        $this->actingAsRole('yonetici');
        $numService = app(DocumentNumberService::class);

        $n1 = $numService->nextForRegister('incoming');
        $n2 = $numService->nextForRegister('incoming');
        $this->assertNotSame($n1, $n2);

        $this->post('/yazisma/evrak', [
            'direction' => 'incoming',
            'register_no' => 'OZEL-2026-001',
            'document_date' => now()->format('Y-m-d'),
            'institution' => 'Sanayi Bakanlığı',
            'subject' => 'Resmî Yazı 1',
        ])->assertRedirect();

        // Aynı numara ile ikinci kayıt reddedilir
        $this->post('/yazisma/evrak', [
            'direction' => 'incoming',
            'register_no' => 'OZEL-2026-001',
            'document_date' => now()->format('Y-m-d'),
            'institution' => 'Sanayi Bakanlığı',
            'subject' => 'Çakışan Yazı',
        ])->assertSessionHasErrors('register_no');
    }

    public function test_reminder_notifications_are_deduplicated(): void
    {
        $user = $this->actingAsRole('yonetici');
        OfficialCorrespondence::create([
            'direction' => 'expected',
            'tracking_no' => 'BKL-2026-00999',
            'institution' => 'KOSGEB',
            'subject' => 'Gecikmiş Belge',
            'due_date' => now()->subDays(2),
            'priority' => 'acil',
            'status' => 'cevap_bekleniyor',
            'created_by' => $user->id,
        ]);

        $service = app(CorrespondenceReminderService::class);
        $firstRun = $service->run();
        $secondRun = $service->run();

        $this->assertGreaterThan(0, $firstRun);
        $this->assertSame(0, $secondRun); // Aynı gün tekrar bildirim üretilmez
    }

    public function test_invitation_batch_confirmation_pdf_and_rsvp_token_security(): void
    {
        Queue::fake();
        Storage::fake('local');
        Mail::fake();
        $this->actingAsRole('yonetici');

        $this->post('/yazisma/davetler', [
            'title' => 'TTO Teknoloji Günü',
            'event_name' => 'Teknoloji Transfer Zirvesi',
            'event_date' => now()->addDays(20)->format('Y-m-d'),
            'subject' => 'Zirve Daveti',
            'body' => 'Etkinliğimize davetlisiniz.',
        ])->assertRedirect();

        $letter = InvitationLetter::where('title', 'TTO Teknoloji Günü')->firstOrFail();

        $this->post("/yazisma/davetler/{$letter->id}/davetli", [
            'full_name' => 'Prof. Dr. Mehmet Ak',
            'institution' => 'ABC Üniversitesi',
            'email' => 'mehmet@abc.edu.tr',
        ])->assertRedirect();

        $recipient = InvitationRecipient::where('email', 'mehmet@abc.edu.tr')->firstOrFail();
        $this->assertGreaterThanOrEqual(64, strlen($recipient->rsvp_token));

        // PDF indirme 200
        $this->get("/yazisma/davetler/{$letter->id}/davetli/{$recipient->id}/pdf")
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        // Toplu gönderim onay kutusu işaretlenmeden engellenir
        $this->post("/yazisma/davetler/{$letter->id}/gonder", [])->assertSessionHasErrors('confirm_send');

        // Onayla gönder
        $this->post("/yazisma/davetler/{$letter->id}/gonder", ['confirm_send' => 1])->assertRedirect();
        $this->assertSame('katilim_bekleniyor', $recipient->fresh()->status);

        // Geçersiz RSVP token 404 döner
        $this->get('/davet-yanit/gecersiz-token-123')->assertNotFound();
        $this->post('/davet-yanit/'.str_repeat('a', 64), ['response' => 'katilim_onaylandi'])->assertNotFound();

        // Geçerli RSVP token ile katılım onayı
        $this->get("/davet-yanit/{$recipient->rsvp_token}")->assertOk()->assertSee('Prof. Dr. Mehmet Ak');
        $this->post("/davet-yanit/{$recipient->rsvp_token}", [
            'response' => 'katilim_onaylandi',
            'rsvp_note' => 'Katılacağım, teşekkürler.',
        ])->assertRedirect();

        $this->assertSame('katilim_onaylandi', $recipient->fresh()->status);
    }

    public function test_global_search_and_correspondence_reports_pdf_xlsx_csv(): void
    {
        $this->actingAsRole('yonetici');
        OfficialCorrespondence::create([
            'direction' => 'outgoing',
            'tracking_no' => 'YAZ-2026-00777',
            'institution' => 'ASELSAN',
            'subject' => 'Ar-Ge İş Birliği Protokolü',
            'priority' => 'normal',
            'status' => 'gonderildi',
        ]);

        // Global arama
        $this->getJson('/arama?q=ASELSAN')
            ->assertOk()
            ->assertSee('YAZ-2026-00777');

        // Raporlar (PDF / Excel / CSV)
        $this->get('/raporlar?tur=yazisma_kurum')->assertOk()->assertSee('ASELSAN');
        $this->get('/raporlar/yazisma_kurum/disa-aktar/csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/raporlar/yazisma_kurum/disa-aktar/xlsx')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get('/raporlar/yazisma_kurum/disa-aktar/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        // Yazışma dashboard ve tüm alt sayfalar 200
        foreach ([
            '/yazisma', '/yazisma/epostalar/gelen', '/yazisma/epostalar/giden',
            '/yazisma/beklenen-yazilar', '/yazisma/gonderilen-yazilar',
            '/yazisma/davetler', '/yazisma/evrak/gelen', '/yazisma/evrak/giden',
            '/yazisma/cevap-bekleyen', '/yazisma/geciken', '/yazisma/arsiv', '/yazisma/hesaplar',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
