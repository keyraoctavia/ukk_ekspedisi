<?php

namespace App\Services;

use App\Enums\Peran;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Kurir;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KurirService
{
    // Buat akun users (peran kurir) + data kurir dalam satu transaksi. Kode otomatis KUR-NN. /
    public function buat(array $data): Kurir
    {
        return DB::transaction(function () use ($data) {
            $kode = $this->kodeBerikutnya();

            $user = User::create([
                'username'             => $kode,          // kurir login dengan kode
                'nama'                 => $data['nama'],
                'peran'                => Peran::Kurir,
                'aktif'                => true,
                'wajib_ganti_password' => false,
                'email'                => $data['email'] ?? null,    // O5: boleh kosong
                // password_hash dibiarkan kosong sampai Admin membuat akun
            ]);

            return Kurir::create([
                'user_id' => $user->id,
                'kode'    => $kode,
                'telepon' => $data['telepon'],
            ]);
        });
    }

    public function ubah(Kurir $kurir, array $data): Kurir
    {
        return DB::transaction(function () use ($kurir, $data) {
            $email     = $data['email'] ?? null;
            $perubahan = ['nama' => $data['nama'], 'email' => $email];

            if ($email !== $kurir->user->email) {      // email berganti: kode reset lama tidak berlaku lagi
                $perubahan += ['reset_kode_hash' => null, 'reset_kadaluarsa_pada' => null, 'reset_percobaan' => 0];
            }

            $kurir->user->update($perubahan);
            $kurir->update(['telepon' => $data['telepon']]);

            return $kurir;
        });
    }

    // Ditolak bila kurir masih membawa paket Dikirim. Data dan riwayat tetap ada. /
    public function nonaktifkan(Kurir $kurir): void
    {
        DB::transaction(function () use ($kurir) {
            $k = Kurir::whereKey($kurir->id)->lockForUpdate()->with('user')->firstOrFail();

            if ($k->jumlahPaketDikirim() > 0) {
                throw new AturanBisnisDilanggar(
                    'Kurir masih membawa paket berstatus Dikirim, tidak dapat dinonaktifkan.',
                    'KURIR_MASIH_MEMBAWA_PAKET'
                );
            }

            $k->user->update(['aktif' => false]);
            $k->user->tokens()->delete();   // cabut sesi APK
        });
    }

    // Buat akun: hanya bila belum punya password. /
    public function buatAkun(Kurir $kurir, string $passwordSementara): void
    {
        if ($kurir->user->password_hash) {
            throw new AturanBisnisDilanggar('Akun kurir ini sudah ada. Gunakan Reset Password.', 'AKUN_SUDAH_ADA');
        }

        $kurir->user->update([
            'password_hash'        => $passwordSementara,   // di-hash otomatis oleh cast
            'wajib_ganti_password' => true,
        ]);
    }

    public function resetPassword(Kurir $kurir, string $passwordSementara): void
    {
        $kurir->user->update([
            'password_hash'        => $passwordSementara,
            'wajib_ganti_password' => true,
        ]);
        $kurir->user->tokens()->delete();   // sesi lama tidak berlaku lagi
    }

    private function kodeBerikutnya(): string
    {
        $maks = Kurir::lockForUpdate()->pluck('kode')
            ->map(fn ($k) => (int) substr($k, 4))
            ->max() ?? 0;

        return 'KUR-'.str_pad((string) ($maks + 1), 2, '0', STR_PAD_LEFT);
    }
}