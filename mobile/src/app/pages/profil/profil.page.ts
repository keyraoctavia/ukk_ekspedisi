import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { IonButton, IonContent, IonHeader, IonInput, IonTitle, IonToolbar } from '@ionic/angular';
import { Profil } from '../../models/paket';
import { KurirApi } from '../../services/kurir-api';
import { Sesi } from '../../services/sesi';
import { Ui } from '../../services/ui';

@Component({
  selector: 'app-profil',
  imports: [FormsModule, IonHeader, IonToolbar, IonTitle, IonContent, IonInput, IonButton],
  styles: [
    `
      .identitas h2 { margin: 0; }
      .identitas p { margin: 2px 0 20px; color: var(--ion-color-medium); }
      h3 { margin: 24px 0 8px; font-size: 15px; }
      ion-button { margin-top: 8px; }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar><ion-title>Profil</ion-title></ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      @if (profil(); as p) {
        <div class="identitas">
          <h2>{{ p.nama }}</h2>
          <p>{{ p.kode }}</p>
        </div>
      }

      <h3>Alamat server</h3>
      <ion-input
        fill="outline"
        type="url"
        inputmode="url"
        placeholder="http://192.168.1.10:8000"
        aria-label="Alamat server"
        [ngModel]="server()"
        (ngModelChange)="server.set($event ?? '')"
      ></ion-input>
      <ion-button expand="block" fill="outline" (click)="simpanServer()">Simpan alamat server</ion-button>

      <h3>Email untuk reset password</h3>
      <ion-input
        fill="outline"
        type="email"
        inputmode="email"
        placeholder="nama@email.com (boleh dikosongkan)"
        aria-label="Email"
        [ngModel]="email()"
        (ngModelChange)="email.set($event ?? '')"
      ></ion-input>
      <ion-button expand="block" fill="outline" (click)="simpanEmail()">Simpan email</ion-button>

      <h3>Akun</h3>
      <ion-button expand="block" fill="outline" (click)="gantiPassword()">Ganti Password</ion-button>
      <ion-button expand="block" color="danger" (click)="keluar()">Keluar</ion-button>
    </ion-content>
  `,
})
export class ProfilPage {
  private ui = inject(Ui);
  private router = inject(Router);

  profil = signal<Profil | null>(null);
  server = signal('');
  email = signal('');

  async ionViewWillEnter(): Promise<void> {
    this.server.set((await Sesi.ambilServer()) ?? '');
    try {
      const p = await KurirApi.me();
      this.profil.set(p);
      this.email.set(p.email ?? '');
    } catch (e) {
      await this.ui.galat(e);
    }
  }

  async simpanServer(): Promise<void> {
    const alamat = this.server().trim();
    if (!/^https?:\/\/.+/i.test(alamat)) {
      await this.ui.pesan('Alamat server harus diawali http:// atau https://', 'danger');
      return;
    }
    await Sesi.simpanServer(alamat);
    await this.ui.pesan('Alamat server disimpan.', 'success');
    await this.ionViewWillEnter();
  }

  // O5: email boleh kosong. Dipakai untuk menerima kode reset password.
  async simpanEmail(): Promise<void> {
    const nilai = this.email().trim();
    if (nilai && !/^\S+@\S+\.\S+$/.test(nilai)) {
      await this.ui.pesan('Format email tidak valid.', 'danger');
      return;
    }
    try {
      const r = await KurirApi.ubahEmail(nilai || null);
      await this.ui.pesan(r.message, 'success');
    } catch (e) {
      await this.ui.galat(e);
    }
  }

  gantiPassword(): void {
    void this.router.navigateByUrl('/ganti-password');
  }

  async keluar(): Promise<void> {
    if (await this.ui.konfirmasi('Keluar', 'Keluar dari akun ini?', 'Keluar')) {
      await this.ui.keluar();
    }
  }
}