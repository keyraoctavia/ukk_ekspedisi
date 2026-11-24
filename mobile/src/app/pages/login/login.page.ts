import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { IonButton, IonContent, IonInput, IonSpinner } from '@ionic/angular';
import { KurirApi } from '../../services/kurir-api';
import { Sesi } from '../../services/sesi';
import { Ui } from '../../services/ui';

@Component({
  selector: 'app-login',
  imports: [FormsModule, IonContent, IonInput, IonButton, IonSpinner],
  styles: [
    `
      .kotak { max-width: 420px; margin: 0 auto; padding-top: 8vh; }
      h1 { margin: 0; color: var(--ion-color-primary); }
      .sub { margin: 4px 0 24px; color: var(--ion-color-medium); }
      ion-input { margin-bottom: 14px; }
      .galat { color: var(--ion-color-danger); margin: 0 0 12px; }
      .catatan { font-size: 12px; color: var(--ion-color-medium); margin-top: 16px; }
    `,
  ],
  template: `
    <ion-content class="ion-padding">
      <div class="kotak">
        <h1>PKE Kurir</h1>
        <p class="sub">Priangan Kilat Express</p>

        <ion-input
          label="Alamat server"
          labelPlacement="stacked"
          fill="outline"
          type="url"
          inputmode="url"
          placeholder="http://192.168.1.10:8000"
          [ngModel]="server()"
          (ngModelChange)="server.set($event ?? '')"
        ></ion-input>

        <ion-input
          label="Kode kurir"
          labelPlacement="stacked"
          fill="outline"
          autocapitalize="characters"
          placeholder="KUR-01"
          [ngModel]="kode()"
          (ngModelChange)="kode.set($event ?? '')"
        ></ion-input>

        <ion-input
          label="Password"
          labelPlacement="stacked"
          fill="outline"
          type="password"
          [ngModel]="password()"
          (ngModelChange)="password.set($event ?? '')"
          (keyup.enter)="masuk()"
        ></ion-input>

        @if (galat()) {
          <p class="galat">{{ galat() }}</p>
        }

        <ion-button expand="block" [disabled]="memuat()" (click)="masuk()">
          @if (memuat()) {
            <ion-spinner name="crescent"></ion-spinner>
          } @else {
            Masuk
          }
        </ion-button>

        <ion-button expand="block" fill="clear" (click)="lupa()">Lupa password?</ion-button>

        <p class="catatan">
          Isi alamat server dengan IP laptop yang menjalankan server (bukan localhost), contoh
          http://192.168.1.10:8000. HP dan laptop harus satu jaringan Wi-Fi.
        </p>
      </div>
    </ion-content>
  `,
})
export class LoginPage {
  private router = inject(Router);
  private ui = inject(Ui);

  server = signal('');
  kode = signal('');
  password = signal('');
  memuat = signal(false);
  galat = signal('');

  async ionViewWillEnter(): Promise<void> {
    this.server.set((await Sesi.ambilServer()) ?? '');
  }

  // Buka layar lupa password. Alamat server ikut disimpan supaya layar itu bisa memanggil API.
  async lupa(): Promise<void> {
    const server = this.server().trim();
    if (/^https?:\/\/.+/i.test(server)) {
      await Sesi.simpanServer(server);
    }
    await this.router.navigate(['/lupa-password'], { queryParams: { kode: this.kode().trim() || null } });
  }

  async masuk(): Promise<void> {
    this.galat.set('');
    const server = this.server().trim();
    const kode = this.kode().trim();

    if (!/^https?:\/\/.+/i.test(server)) {
      this.galat.set('Alamat server harus diawali http:// atau https://');
      return;
    }
    if (!kode || !this.password()) {
      this.galat.set('Kode kurir dan password wajib diisi.');
      return;
    }

    this.memuat.set(true);
    try {
      await Sesi.simpanServer(server);
      const r = await KurirApi.login(kode, this.password());
      await Sesi.simpanToken(r.token);
      this.password.set('');
      await this.router.navigateByUrl(r.wajib_ganti_password ? '/ganti-password' : '/tabs/beranda', {
        replaceUrl: true,
      });
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
    }
  }
}