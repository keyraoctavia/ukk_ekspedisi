import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import {
  IonBackButton, IonButton, IonButtons, IonContent, IonHeader, IonInput, IonSpinner, IonTitle, IonToolbar,
} from '@ionic/angular';
import { KurirApi } from '../../services/kurir-api';
import { Ui } from '../../services/ui';

@Component({
  selector: 'app-ganti-password',
  imports: [
    FormsModule, IonHeader, IonToolbar, IonTitle, IonContent, IonButtons, IonBackButton, IonButton, IonInput, IonSpinner,
  ],
  styles: [
    `
      .kotak { max-width: 420px; margin: 0 auto; }
      ion-input { margin-bottom: 14px; }
      .info { color: var(--ion-color-medium); font-size: 14px; }
      .galat { color: var(--ion-color-danger); margin: 0 0 12px; }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar>
        @if (!wajib()) {
          <ion-buttons slot="start"><ion-back-button defaultHref="/tabs/profil"></ion-back-button></ion-buttons>
        } @else {
          <ion-buttons slot="end"><ion-button (click)="ui.keluar()">Keluar</ion-button></ion-buttons>
        }
        <ion-title>Ganti Password</ion-title>
      </ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      <div class="kotak">
        @if (wajib()) {
          <p class="info">Anda wajib mengganti password sementara sebelum memakai aplikasi.</p>
        }

        <ion-input label="Password lama" labelPlacement="stacked" fill="outline" type="password"
          [ngModel]="lama()" (ngModelChange)="lama.set($event ?? '')"></ion-input>
        <ion-input label="Password baru (minimal 8 karakter)" labelPlacement="stacked" fill="outline" type="password"
          [ngModel]="baru()" (ngModelChange)="baru.set($event ?? '')"></ion-input>
        <ion-input label="Ulangi password baru" labelPlacement="stacked" fill="outline" type="password"
          [ngModel]="konfirmasi()" (ngModelChange)="konfirmasi.set($event ?? '')"></ion-input>

        @if (galat()) {
          <p class="galat">{{ galat() }}</p>
        }

        <ion-button expand="block" [disabled]="memuat()" (click)="simpan()">
          @if (memuat()) {
            <ion-spinner name="crescent"></ion-spinner>
          } @else {
            Simpan Password
          }
        </ion-button>
      </div>
    </ion-content>
  `,
})
export class GantiPasswordPage {
  private router = inject(Router);
  protected readonly ui = inject(Ui);

  wajib = signal(false);
  lama = signal('');
  baru = signal('');
  konfirmasi = signal('');
  memuat = signal(false);
  galat = signal('');

  async ionViewWillEnter(): Promise<void> {
    this.lama.set('');
    this.baru.set('');
    this.konfirmasi.set('');
    this.galat.set('');
    try {
      this.wajib.set((await KurirApi.me()).wajib_ganti_password);
    } catch (e) {
      await this.ui.galat(e);
    }
  }

  async simpan(): Promise<void> {
    this.galat.set('');

    if (!this.lama() || !this.baru()) {
      this.galat.set('Password lama dan password baru wajib diisi.');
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
    if (this.baru() === this.lama()) {
      this.galat.set('Password baru tidak boleh sama dengan password lama.');
      return;
    }

    this.memuat.set(true);
    try {
      await KurirApi.ubahPassword(this.lama(), this.baru(), this.konfirmasi());
      await this.ui.pesan('Password berhasil diganti.', 'success');
      await this.router.navigateByUrl('/tabs/beranda', { replaceUrl: true });
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
    }
  }
}