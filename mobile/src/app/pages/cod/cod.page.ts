import { Component, inject, signal } from '@angular/core';
import {
  IonBadge, IonButton, IonContent, IonHeader, IonItem, IonLabel, IonList, IonRefresher, IonRefresherContent,
  IonTitle, IonToolbar,
} from '@ionic/angular';
import { Paket, rupiah } from '../../models/paket';
import { KurirApi } from '../../services/kurir-api';
import { Ui } from '../../services/ui';

type Penyegar = { target?: { complete?: () => void } };

@Component({
  selector: 'app-cod',
  imports: [
    IonHeader, IonToolbar, IonTitle, IonContent, IonRefresher, IonRefresherContent, IonList, IonItem, IonLabel,
    IonBadge, IonButton,
  ],
  styles: [
    `
      .total { margin: 16px; padding: 16px; border-radius: 14px; background: var(--ion-color-light); }
      .total .label { font-size: 13px; color: var(--ion-color-medium); }
      .total .nilai { font-size: 30px; font-weight: 600; }
      .kosong { text-align: center; color: var(--ion-color-medium); margin-top: 10vh; }
      .galat { color: var(--ion-color-danger); padding: 0 16px; }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar><ion-title>COD</ion-title></ion-toolbar>
    </ion-header>

    <ion-content>
      <ion-refresher slot="fixed" (ionRefresh)="muat($any($event))">
        <ion-refresher-content></ion-refresher-content>
      </ion-refresher>

      @if (galat()) {
        <p class="galat">{{ galat() }}</p>
        <ion-button fill="outline" class="ion-margin-start" (click)="muat()">Coba lagi</ion-button>
      }

      <div class="total">
        <div class="label">Total COD belum disetor</div>
        <div class="nilai">{{ rupiah(total()) }}</div>
      </div>

      <ion-list>
        @for (p of daftar(); track p.id) {
          <ion-item>
            <ion-label>
              <h2>{{ p.no_resi }}</h2>
              <p>{{ p.penerima_nama }} · {{ p.kota_tujuan }}</p>
              <p>{{ rupiah(p.nilai_cod ?? 0) }}</p>
            </ion-label>
            <ion-badge slot="end" [color]="p.sudah_disetor ? 'success' : 'warning'">
              {{ p.sudah_disetor ? 'Sudah disetor' : 'Belum disetor' }}
            </ion-badge>
          </ion-item>
        }
      </ion-list>

      @if (!memuat() && !galat() && daftar().length === 0) {
        <p class="kosong">Belum ada paket COD yang terkirim.</p>
      }
    </ion-content>
  `,
})
export class CodPage {
  private ui = inject(Ui);

  total = signal(0);
  daftar = signal<Paket[]>([]);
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
      const r = await KurirApi.cod();
      this.total.set(r.total_belum_disetor);
      this.daftar.set(r.paket);
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
      penyegar?.target?.complete?.();
    }
  }
}