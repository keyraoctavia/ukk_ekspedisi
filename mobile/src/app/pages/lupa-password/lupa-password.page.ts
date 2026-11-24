import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import {
  IonBackButton, IonButton, IonButtons, IonContent, IonHeader, IonInput, IonSpinner, IonTitle, IonToolbar,
} from '@ionic/angular';
import { KurirApi } from '../../services/kurir-api';
import { Sesi } from '../../services/sesi';
import { Ui } from '../../services/ui';

// O5: lupa password lewat email. Langkah 1: minta kode ke email. Langkah 2: isi kode dan password baru.
@Component({
  selector: 'app-lupa-password',
  imports: [
    FormsModule, IonHeader, IonToolbar, IonTitle, IonContent, IonButtons, IonBackButton, IonButton, IonInput, IonSpinner,
  ],
  styles: [
    `
      .kotak { max-width: 420px; margin: 0 auto; }
      ion-input { margin-bottom: 14px; }
      .info { color: var(--ion-color-medium); font-size: 14px; }
      .ok { color: var(--ion-color-success); font-size: 14px; }
      .galat { color: var(--ion-color-danger); margin: 0 0 12px; }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button defaultHref="/login"></ion-back-button></ion-buttons>
        <ion-title>Lupa Password</ion-title>
      </ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      <div class="kotak">
        @if (langkah() === 1) {
          <p class="info">
            Masukkan kode kurir Anda. Kode reset 6 angka akan dikirim ke email yang terdaftar di akun.
            Bila akun belum punya email, minta Admin mereset password Anda.
          </p>

          <ion-input label="Alamat server" labelPlacement="stacked" fill="outline" type="url" inputmode="url"
            placeholder="http://192.168.1.10:8000"
            [ngModel]="server()" (ngModelChange)="server.set($event ?? '')"></ion-input>
          <ion-input label="Kode kurir" labelPlacement="stacked" fill="outline" autocapitalize="characters"
            placeholder="KUR-01"
            [ngModel]="kode()" (ngModelChange)="kode.set($event ?? '')" (keyup.enter)="kirimKode()"></ion-input>

          @if (galat()) {
            <p class="galat">{{ galat() }}</p>
          }

          <ion-button expand="block" [disabled]="memuat()" (click)="kirimKode()">
            @if (memuat()) {
              <ion-spinner name="crescent"></ion-spinner>
            } @else {
              Kirim Kode ke Email
            }
          </ion-button>
          <ion-button expand="block" fill="clear" (click)="langkah.set(2)">Saya sudah punya kode</ion-button>
        } @else {
          @if (info()) {
            <p class="ok">{{ info() }}</p>
          }
          <p class="info">Masukkan kode 6 angka dari email (berlaku 15 menit) dan password baru Anda.</p>

          <ion-input label="Kode kurir" labelPlacement="stacked" fill="outline" autocapitalize="characters"
            [ngModel]="kode()" (ngModelChange)="kode.set($event ?? '')"></ion-input>
          <ion-input label="Kode reset (6 angka)" labelPlacement="stacked" fill="outline" inputmode="numeric" maxlength="6"
            [ngModel]="kodeReset()" (ngModelChange)="kodeReset.set($event ?? '')"></ion-input>
          <ion-input label="Password baru (minimal 8 karakter)" labelPlacement="stacked" fill="outline" type="password"
            [ngModel]="baru()" (ngModelChange)="baru.set($event ?? '')"></ion-input>
          <ion-input label="Ulangi password baru" labelPlacement="stacked" fill="outline" type="password"
            [ngModel]="konfirmasi()" (ngModelChange)="konfirmasi.set($event ?? '')" (keyup.enter)="ganti()"></ion-input>

          @if (galat()) {
            <p class="galat">{{ galat() }}</p>
          }

          <ion-button expand="block" [disabled]="memuat()" (click)="ganti()">
            @if (memuat()) {
              <ion-spinner name="crescent"></ion-spinner>
            } @else {
              Ganti Password
            }
          </ion-button>
          <ion-button expand="block" fill="clear" (click)="kembali()">Minta kode lagi</ion-button>
        }
      </div>
    </ion-content>
  `,
})
export class LupaPasswordPage {
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private ui = inject(Ui);

  langkah = signal<1 | 2>(1);
  server = signal('');
  kode = signal('');
  kodeReset = signal('');
  baru = signal('');
  konfirmasi = signal('');
  memuat = signal(false);
  galat = signal('');
  info = signal('');

  async ionViewWillEnter(): Promise<void> {
    this.langkah.set(1);
    this.kodeReset.set('');
    this.baru.set('');
    this.konfirmasi.set('');
    this.galat.set('');
    this.info.set('');
    this.server.set((await Sesi.ambilServer()) ?? '');
    this.kode.set(this.route.snapshot.queryParamMap.get('kode') ?? '');
  }

  kembali(): void {
    this.galat.set('');
    this.langkah.set(1);
  }

  async kirimKode(): Promise<void> {
    this.galat.set('');
    this.info.set('');

    const server = this.server().trim();
    if (!/^https?:\/\/.+/i.test(server)) {
      this.galat.set('Alamat server harus diawali http:// atau https://');
      return;
    }
    if (!this.kode().trim()) {
      this.galat.set('Kode kurir wajib diisi.');
      return;
    }

    this.memuat.set(true);
    try {
      await Sesi.simpanServer(server);
      const r = await KurirApi.lupaPassword(this.kode().trim());
      this.info.set(r.message);
      this.langkah.set(2);
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
    }
  }

  async ganti(): Promise<void> {
    this.galat.set('');

    if (!this.kode().trim()) {
      this.galat.set('Kode kurir wajib diisi.');
      return;
    }
    if (!/^\d{6}$/.test(this.kodeReset().trim())) {
      this.galat.set('Kode reset terdiri dari 6 angka.');
      return;
    }
    if (this.baru().length < 8) {
      this.galat.set('Password baru minimal 8 karakter.');
      return;
    }
    if (this.baru() !== this.konfirmasi()) {
      this.galat.set('Konfirmasi password tidak sama.');
      return;
    }

    this.memuat.set(true);
    try {
      await KurirApi.resetPassword(this.kode().trim(), this.kodeReset().trim(), this.baru(), this.konfirmasi());
      await this.ui.pesan('Password berhasil diganti. Silakan masuk.', 'success');
      await this.router.navigateByUrl('/login', { replaceUrl: true });
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
    }
  }
}
