<?php

namespace Tests\Feature;

use App\Mail\KodeResetPassword;
use App\Models\Kurir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// O5: reset password kurir lewat email (Mailpit saat demo, di test dipalsukan dengan Mail::fake)
class ResetPasswordEmailTest extends TestCase
{
    use RefreshDatabase;

    private function kurirDenganEmail(string $email = 'kurir@pke.test'): Kurir
    {
        $kurir = Kurir::factory()->create();
        $kurir->user->update(['email' => $email]);

        return $kurir;
    }

    // minta kode lewat API, lalu ambil kode 6 angka dari email yang terkirim
    private function mintaKode(Kurir $kurir): string
    {
        Mail::fake();
        $this->postJson('/api/v1/lupa-password', ['kode' => $kurir->kode])->assertOk();

        $kode = '';
        Mail::assertSent(KodeResetPassword::class, function ($mail) use (&$kode, $kurir) {
            $kode = $mail->kode;

            return $mail->hasTo($kurir->user->email);
        });

        return $kode;
    }

    public function test_kurir_dengan_email_menerima_kode_6_angka_dan_yang_tersimpan_hanya_hash(): void
    {
        $kurir = $this->kurirDenganEmail();

        $kode = $this->mintaKode($kurir);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        $user = $kurir->user->fresh();
        $this->assertNotSame($kode, $user->reset_kode_hash);
        $this->assertTrue(Hash::check($kode, $user->reset_kode_hash));
    }

    public function test_respons_sama_untuk_kode_tidak_dikenal_dan_akun_tanpa_email(): void
    {
        Mail::fake();
        $tanpaEmail = Kurir::factory()->create();

        $a = $this->postJson('/api/v1/lupa-password', ['kode' => 'KUR-99'])->assertOk()->json('message');
        $b = $this->postJson('/api/v1/lupa-password', ['kode' => $tanpaEmail->kode])->assertOk()->json('message');

        $this->assertSame($a, $b);
        Mail::assertNothingSent();
    }

    public function test_kode_benar_mengganti_password_dan_hanya_sekali_pakai(): void
    {
        $kurir = $this->kurirDenganEmail();
        $kode = $this->mintaKode($kurir);
        $kurir->user->update(['wajib_ganti_password' => true]);
        $token = $kurir->user->createToken('apk-kurir');

        $this->postJson('/api/v1/reset-password', [
            'kode' => $kurir->kode, 'kode_reset' => $kode,
            'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1',
        ])->assertOk();

        $user = $kurir->user->fresh();
        $this->assertTrue(Hash::check('PasswordBaru1', $user->password_hash));
        $this->assertFalse($user->wajib_ganti_password);
        $this->assertNull($user->reset_kode_hash);
        $this->assertSame(0, $user->tokens()->count());      // sesi lama dicabut

        $this->postJson('/api/v1/login', ['kode' => $kurir->kode, 'password' => 'PasswordBaru1'])->assertOk();

        // kode yang sama tidak bisa dipakai dua kali
        $this->postJson('/api/v1/reset-password', [
            'kode' => $kurir->kode, 'kode_reset' => $kode,
            'password_baru' => 'LainLagi123', 'password_baru_confirmation' => 'LainLagi123',
        ])->assertUnprocessable()->assertJsonPath('kode', 'KODE_RESET_TIDAK_VALID');
    }

    public function test_kode_salah_5_kali_membuat_kode_benar_pun_hangus(): void
    {
        $kurir = $this->kurirDenganEmail();
        $kode = $this->mintaKode($kurir);
        $salah = $kode === '123456' ? '654321' : '123456';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/reset-password', [
                'kode' => $kurir->kode, 'kode_reset' => $salah,
                'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/reset-password', [
            'kode' => $kurir->kode, 'kode_reset' => $kode,
            'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1',
        ])->assertUnprocessable()->assertJsonPath('kode', 'KODE_RESET_TIDAK_VALID');

        $this->assertFalse(Hash::check('PasswordBaru1', $kurir->user->fresh()->password_hash));
    }

    public function test_kode_kedaluwarsa_setelah_15_menit(): void
    {
        $kurir = $this->kurirDenganEmail();
        $kode = $this->mintaKode($kurir);

        $this->travel(16)->minutes();

        $this->postJson('/api/v1/reset-password', [
            'kode' => $kurir->kode, 'kode_reset' => $kode,
            'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1',
        ])->assertUnprocessable()->assertJsonPath('kode', 'KODE_RESET_TIDAK_VALID');
    }

    public function test_password_baru_minimal_8_karakter(): void
    {
        $kurir = $this->kurirDenganEmail();
        $kode = $this->mintaKode($kurir);

        $this->postJson('/api/v1/reset-password', [
            'kode' => $kurir->kode, 'kode_reset' => $kode,
            'password_baru' => 'pendek', 'password_baru_confirmation' => 'pendek',
        ])->assertUnprocessable()->assertJsonValidationErrors('password_baru');
    }

    public function test_kurir_menyimpan_dan_mengosongkan_email_sendiri_di_apk(): void
    {
        $kurir = Kurir::factory()->create();
        Sanctum::actingAs($kurir->user);

        $this->putJson('/api/v1/email', ['email' => ' Kurir@PKE.test '])->assertOk()->assertJsonPath('email', 'kurir@pke.test');
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('email', 'kurir@pke.test');

        $this->putJson('/api/v1/email', ['email' => 'bukan-email'])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->putJson('/api/v1/email', ['email' => ''])->assertOk()->assertJsonPath('email', null);
        $this->assertNull($kurir->user->fresh()->email);
    }

    public function test_email_tidak_boleh_sama_dengan_akun_lain(): void
    {
        $this->kurirDenganEmail('sama@pke.test');
        $kurir2 = Kurir::factory()->create();
        Sanctum::actingAs($kurir2->user);

        $this->putJson('/api/v1/email', ['email' => 'sama@pke.test'])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_admin_mengisi_email_kurir_lewat_form_dan_boleh_dikosongkan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/kurir', ['nama' => 'Budi Santoso', 'telepon' => '081234567890', 'email' => 'budi@pke.test'])
            ->assertRedirect(route('kurir.index'));
        $this->assertDatabaseHas('users', ['nama' => 'Budi Santoso', 'email' => 'budi@pke.test']);

        $kurir = Kurir::whereHas('user', fn ($q) => $q->where('email', 'budi@pke.test'))->firstOrFail();
        $this->actingAs($admin)->put("/kurir/{$kurir->id}", ['nama' => 'Budi Santoso', 'telepon' => '081234567890', 'email' => ''])
            ->assertRedirect(route('kurir.index'));
        $this->assertNull($kurir->user->fresh()->email);       // akun tanpa email tetap sah
    }
}
