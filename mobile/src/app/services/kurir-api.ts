import { api } from './api';
import { Paket, Profil, RespLogin } from '../models/paket';

// Semua pemanggilan ke REST API Laravel. Header, token, dan alamat server diurus api.ts /
export const KurirApi = {
  login: (kode: string, password: string) =>
    api<RespLogin>('/login', { method: 'POST', body: { kode, password } }),

  logout: () => api<{ message: string }>('/logout', { method: 'POST' }),

  me: () => api<Profil>('/me'),

  ubahPassword: (lama: string, baru: string, konfirmasi: string) =>
    api<{ message: string }>('/password', {
      method: 'POST',
      body: { password_lama: lama, password_baru: baru, password_baru_confirmation: konfirmasi },
    }),

  daftarPaket: async (): Promise<Paket[]> => (await api<{ data: Paket[] }>('/paket')).data,

  detailPaket: async (id: number): Promise<Paket> => (await api<{ data: Paket }>(`/paket/${id}`)).data,

  terkirim: (id: number) =>
    api<{ message: string; data: Paket }>(`/paket/${id}/terkirim`, { method: 'POST', body: {} }),

  gagalKirim: (id: number, catatan: string) =>
    api<{ message: string; data: Paket }>(`/paket/${id}/gagal-kirim`, { method: 'POST', body: { catatan } }),

  cod: () => api<{ total_belum_disetor: number; paket: Paket[] }>('/cod'),

  // O5: email untuk reset password dan alur lupa password (endpoint lupa/reset tidak butuh token)
  ubahEmail: (email: string | null) =>
    api<{ message: string; email: string | null }>('/email', { method: 'PUT', body: { email } }),

  lupaPassword: (kode: string) =>
    api<{ message: string }>('/lupa-password', { method: 'POST', body: { kode } }),

  resetPassword: (kode: string, kodeReset: string, baru: string, konfirmasi: string) =>
    api<{ message: string }>('/reset-password', {
      method: 'POST',
      body: { kode, kode_reset: kodeReset, password_baru: baru, password_baru_confirmation: konfirmasi },
    }),
};