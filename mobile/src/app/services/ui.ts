import { Injectable, inject } from '@angular/core';
import { Router } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import { tanganiGalat } from './api';
import { KurirApi } from './kurir-api';
import { Sesi } from './sesi';

@Injectable({ providedIn: 'root' })
export class Ui {
  private router = inject(Router);
  private toast = inject(ToastController);
  private alert = inject(AlertController);

  async pesan(teks: string, warna: 'success' | 'danger' | 'dark' = 'dark'): Promise<void> {
    const t = await this.toast.create({ message: teks, duration: 3000, color: warna, position: 'top' });
    await t.present();
  }

  /**
   * Terjemahkan galat API menjadi pesan dan tampilkan.
   * 401 atau akun nonaktif: hapus token lalu ke login. WAJIB_GANTI_PASSWORD: ke layar ganti password.
   */
  async galat(e: unknown): Promise<string> {
    const teks = await tanganiGalat(e, (rute) => this.router.navigateByUrl(rute, { replaceUrl: true }));
    await this.pesan(teks, 'danger');
    return teks;
  }

  async konfirmasi(judul: string, pesan: string, tombol = 'Ya'): Promise<boolean> {
    const a = await this.alert.create({
      header: judul,
      message: pesan,
      buttons: [{ text: 'Batal', role: 'cancel' }, { text: tombol, role: 'confirm' }],
    });
    await a.present();
    const { role } = await a.onDidDismiss();
    return role === 'confirm';
  }

  // Logout: cabut token di server (gagal tidak masalah), hapus token lokal, kembali ke login /
  async keluar(): Promise<void> {
    try {
      await KurirApi.logout();
    } catch {
      // token mungkin sudah tidak berlaku; tetap keluar
    }
    await Sesi.hapusToken();
    await this.router.navigateByUrl('/login', { replaceUrl: true });
  }
}