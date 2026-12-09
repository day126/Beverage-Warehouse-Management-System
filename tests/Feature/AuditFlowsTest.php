<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AuditFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_sends_mail_with_a_valid_link(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()->assertSessionHas('status');

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user): bool {
            $token = basename(parse_url($mail->resetUrl, PHP_URL_PATH));
            $mail->assertSeeInText($mail->resetUrl);

            return $mail->hasTo($user->email)
                && str_contains($mail->resetUrl, urlencode($user->email))
                && app('auth.password.broker')->tokenExists($user, $token);
        });
    }

    public function test_reset_password_log_driver_reports_unavailable_email(): void
    {
        config(['mail.default' => 'log']);
        Log::shouldReceive('warning')->once();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors(['email' => 'Layanan email belum dikonfigurasi. Hubungi administrator.']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_password_reports_delivery_failure_and_allows_retry(): void
    {
        $user = User::factory()->create();
        Mail::shouldReceive('to')->once()->andThrow(new TransportException('SMTP unavailable'));

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors(['email' => 'Email reset gagal dikirim. Silakan coba lagi.']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_dashboard_counts_critical_stock_when_minimum_is_lower(): void
    {
        $this->barang('CRITICAL', 1, 0);
        $this->barang('LOW', 3, 5);
        $this->barang('SAFE', 6, 5);
        $this->barang('INVALID', -1, 0);

        $response = $this->actingAs(User::factory()->create())->get('/')->assertOk();

        $this->assertSame(['Aman' => 1, 'Menipis' => 1, 'Kritis' => 1], $response->viewData('statusStok'));
        $this->assertSame(2, $response->viewData('stokMenipis'));
        $response->assertSee('CRITICAL');

        $this->get('/barang?status=butuh-restock')->assertOk()
            ->assertSee('CRITICAL')->assertSee('LOW')->assertDontSee('SAFE')->assertDontSee('INVALID');
    }

    public function test_user_with_initial_stock_transaction_cannot_be_deleted(): void
    {
        $creator = User::factory()->headBar()->create();
        $this->actingAs($creator)->post('/barang', [
            'kode_barang' => 'INITIAL', 'nama_barang' => 'Initial',
            'kategori' => 'Spirits', 'stok' => 2, 'stok_minimum' => 1, 'ukuran_ml' => 700,
        ])->assertSessionHas('success');

        $this->actingAs(User::factory()->manajer()->create())
            ->delete("/pengguna/{$creator->id}")->assertSessionHas('error');

        $this->assertModelExists($creator);
        $this->assertDatabaseHas('transaksi_stoks', ['user_id' => $creator->id, 'referensi' => 'STOK-AWAL']);
    }

    public function test_database_prevents_deleting_user_with_stock_history(): void
    {
        $user = User::factory()->create();
        $barang = $this->barang('FK-TEST', 1, 1);
        TransaksiStok::create([
            'barang_id' => $barang->id, 'user_id' => $user->id,
            'jenis' => 'masuk', 'jumlah' => 1, 'tanggal' => '2026-12-03',
        ]);

        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $user->id)->delete();
    }

    public function test_stok_fisik_timestamp_changes_only_when_value_changes(): void
    {
        $barang = $this->barang('PHYSICAL', 3, 1);
        $barang->update(['stok_fisik' => 3, 'stok_fisik_at' => '2025-01-01 10:00:00']);
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(12, 0));
        $this->actingAs(User::factory()->manajer()->create());

        $this->post('/laporan-selisih-stok/stok-fisik', ['stok_fisik' => [$barang->id => 3]])
            ->assertSessionHas('success');
        $this->assertSame('2025-01-01 10:00:00', $barang->fresh()->stok_fisik_at->format('Y-m-d H:i:s'));

        $this->post('/laporan-selisih-stok/stok-fisik', ['stok_fisik' => [$barang->id => 0]])
            ->assertSessionHas('success');
        $this->assertSame(0, $barang->fresh()->stok_fisik);
        $this->assertSame('2026-12-03 12:00:00', $barang->fresh()->stok_fisik_at->format('Y-m-d H:i:s'));
    }

    public function test_barang_keluar_retains_input_after_validation_failure(): void
    {
        $barang = $this->barang('OUTGOING', 1, 1);
        $this->actingAs(User::factory()->create())->from('/transaksi/keluar')
            ->post('/transaksi/keluar', [
                'submission_token' => (string) Str::uuid(),
                'barang_id' => $barang->id, 'jumlah' => 2, 'tanggal' => '2026-12-03',
                'divisi' => 'Poolside Bar', 'diambil_oleh' => 'Audit Staff',
                'referensi' => 'AUDIT-123', 'keterangan' => 'Audit note',
            ])->assertSessionHasErrors('jumlah');

        $this->get('/transaksi/keluar')->assertOk()
            ->assertSee('value="'.$barang->id.'" selected', false)
            ->assertSee('value="2"', false)
            ->assertSee('value="2026-12-03"', false)
            ->assertSee('value="Poolside Bar" selected', false)
            ->assertSee('value="Audit Staff"', false)
            ->assertSee('value="AUDIT-123"', false)
            ->assertSee('Audit note');
    }

    private function barang(string $code, int $stock, int $minimum): Barang
    {
        return Barang::create([
            'kode_barang' => $code, 'nama_barang' => $code, 'kategori' => 'Spirits',
            'satuan' => 'Botol', 'stok' => $stock, 'stok_minimum' => $minimum, 'ukuran_ml' => 700,
        ]);
    }
}
