<?php

namespace App\Services;

use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Mail\KodeResetPassword;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// O5: reset password kurir lewat kode 6 angka yang dikirim ke email (Mailpit saat demo)
class ResetPasswordService
{
    public const BERLAKU_MENIT  = 15;
    public const MAKS_PERCOBAAN = 5;

    // Minta kode. Sengaja diam bila akun tidak ada, nonaktif, atau belum punya email,
    // supaya kode kurir tidak bisa ditebak lewat respons.
    public function minta(string $kode): void
    {
        $user = $this->cariKurir($kode);

        if (! $user || ! $user->aktif || blank($user->email)) {
            return;
        }

        $kodeReset = (string) random_int(100000, 999999);

        $user->update([
            'reset_kode_hash'       => Hash::make($kodeReset),     // yang disimpan hanya hash-nya
            'reset_kadaluarsa_pada' => now()->addMinutes(self::BERLAKU_MENIT),
            'reset_percobaan'       => 0,
        ]);

        try {
            Mail::to($user->email)->send(new KodeResetPassword($user->nama, $kodeReset, self::BERLAKU_MENIT));
        } catch (\Throwable $e) {
            Log::warning('Email reset password gagal dikirim: '.$e->getMessage());
        }
    }

    // Cek kode lalu ganti password. Kode sekali pakai, kedaluwarsa 15 menit, salah 5 kali hangus.
    public function reset(string $kode, string $kodeReset, string $passwordBaru): void
    {
        // pelanggaran dilempar SETELAH transaksi, supaya hitungan percobaan salah tidak ikut dibatalkan
        $berhasil = DB::transaction(function () use ($kode, $kodeReset, $passwordBaru) {
            $user = User::where('username', strtoupper(trim($kode)))
                ->where('peran', 'kurir')->lockForUpdate()->first();

            if (! $user || ! $user->aktif || ! $user->reset_kode_hash || ! $user->reset_kadaluarsa_pada) {
                return false;
            }

            if ($user->reset_kadaluarsa_pada->isPast() || $user->reset_percobaan >= self::MAKS_PERCOBAAN) {
                $this->hapusKode($user);

                return false;
            }

            if (! Hash::check($kodeReset, $user->reset_kode_hash)) {
                $user->increment('reset_percobaan');

                if ($user->reset_percobaan >= self::MAKS_PERCOBAAN) {
                    $this->hapusKode($user);
                }

                return false;
            }

            $user->update([
                'password_hash'         => $passwordBaru,          // di-hash otomatis oleh cast
                'wajib_ganti_password'  => false,                  // password ini dipilih kurir sendiri
                'reset_kode_hash'       => null,
                'reset_kadaluarsa_pada' => null,
                'reset_percobaan'       => 0,
            ]);
            $user->tokens()->delete();                             // sesi lama tidak berlaku lagi

            return true;
        });

        if (! $berhasil) {
            throw new AturanBisnisDilanggar(
                'Kode reset salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
                'KODE_RESET_TIDAK_VALID'
            );
        }
    }

    private function cariKurir(string $kode): ?User
    {
        return User::where('username', strtoupper(trim($kode)))->where('peran', 'kurir')->first();
    }

    private function hapusKode(User $user): void
    {
        $user->update(['reset_kode_hash' => null, 'reset_kadaluarsa_pada' => null, 'reset_percobaan' => 0]);
    }
}
