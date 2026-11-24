export interface Paket {
  id: number; no_resi: string; status: string;
  penerima_nama: string; penerima_telepon: string; penerima_alamat: string; kota_tujuan: string;
  berat_tagih: number | null; layanan: 'reguler' | 'express';
  cod: boolean; nilai_cod?: number; sudah_disetor?: boolean;
  jumlah_gagal_kirim: number;     // tanda "pernah gagal N kali kirim"
}
export interface Profil {
  kode: string; nama: string; jumlah_dikirim: number;
  total_cod_belum_disetor: number; wajib_ganti_password: boolean;
  email: string | null;
}
export interface RespLogin {
  token: string; wajib_ganti_password: boolean; kurir: { kode: string; nama: string };
}

export const rupiah = (n: number) => 'Rp' + new Intl.NumberFormat('id-ID').format(n);

export const labelStatus = (s: string): string =>
  (({
    diterima: 'Diterima', transit: 'Transit', dikirim: 'Dikirim',
    terkirim: 'Terkirim', gagal_kirim: 'Gagal Kirim', retur: 'Retur',
  }) as Record<string, string>)[s] ?? s;