import { Component, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import {
  IonButton, IonContent, IonHeader, IonRefresher, IonRefresherContent, IonTitle, IonToolbar,
} from '@ionic/angular';
import { Profil, rupiah } from '../../models/paket';
import { KurirApi } from '../../services/kurir-api';
import { Ui } from '../../services/ui';

type Penyegar = { target?: { complete?: () => void } };

@Component({
  selector: 'app-beranda',
  imports: [IonHeader, IonToolbar, IonTitle, IonContent, IonRefresher, IonRefresherContent, IonButton],
  styles: [
    `
      .sapa h2 { margin: 0; }
      .sapa p { margin: 2px 0 16px; color: var(--ion-color-medium); }
      .kartu { border: 1px solid var(--ion-color-light-shade); border-radius: 14px; padding: 16px; margin-bottom: 12px; }
      .kartu .label { font-size: 13px; color: var(--ion-color-medium); }
      .kartu .nilai { font-size: 30px; font-weight: 600; margin: 4px 0 8px; }
      .galat { color: var(--ion-color-danger); }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar><ion-title>Beranda</ion-title></ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" (ionRefresh)="muat($any($event))">
        <ion-refresher-content></ion-refresher-content>
      </ion-refresher>

      @if (galat()) {
        <p class="galat">{{ galat() }}</p>
        <ion-button fill="outline" (click)="muat()">Coba lagi</ion-button>
      }

      @if (profil(); as p) {
        <div class="sapa">
          <h2>Halo, {{ p.nama }}</h2>
          <p>{{ p.kode }}</p>
        </div>

        <div class="kartu">
          <div class="label">Paket yang harus diantar</div>
          <div class="nilai">{{ p.jumlah_dikirim }}</div>
          <ion-button size="small" (click)="buka('/tabs/paket')">Lihat paket</ion-button>
        </div>

        <div class="kartu">
          <div class="label">COD belum disetor</div>
          <div class="nilai">{{ rupiah(p.total_cod_belum_disetor) }}</div>
          <ion-button size="small" fill="outline" (click)="buka('/tabs/cod')">Lihat COD</ion-button>
        </div>
      } @else if (memuat()) {
        <p>Memuat...</p>
      }
    </ion-content>
  `,
})
export class BerandaPage {
  private ui = inject(Ui);
  private router = inject(Router);

  profil = signal<Profil | null>(null);
  memuat = signal(false);
  galat = signal('');
  rupiah = rupiah;

  async ionViewWillEnter(): Promise<void> {
    await this.muat();
  }

  async muat(penyegar?: Penyegar): Promise<void> {
    this.memuat.set(true);
    this.galat.set('');
    try {
      const p = await KurirApi.me();
      if (p.wajib_ganti_password) {
        await this.router.navigateByUrl('/ganti-password', { replaceUrl: true });
        return;
      }
      this.profil.set(p);
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
      penyegar?.target?.complete?.();
    }
  }

  buka(rute: string): void {
    void this.router.navigateByUrl(rute);
  }
}