import { Component, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import {
  IonBadge, IonButton, IonContent, IonHeader, IonItem, IonLabel, IonList, IonRefresher, IonRefresherContent,
  IonTitle, IonToolbar,
} from '@ionic/angular';
import { Paket, rupiah } from '../../models/paket';
import { KurirApi } from '../../services/kurir-api';
import { Ui } from '../../services/ui';

type Penyegar = { target?: { complete?: () => void } };

@Component({
  selector: 'app-paket-list',
  imports: [
    IonHeader, IonToolbar, IonTitle, IonContent, IonRefresher, IonRefresherContent, IonList, IonItem, IonLabel,
    IonBadge, IonButton,
  ],
  styles: [
    `
      ion-badge { margin-right: 6px; }
      .kosong { text-align: center; color: var(--ion-color-medium); margin-top: 20vh; }
      .galat { color: var(--ion-color-danger); padding: 0 16px; }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar><ion-title>Paket Diantar</ion-title></ion-toolbar>
    </ion-header>

    <ion-content>
      <ion-refresher slot="fixed" (ionRefresh)="muat($any($event))">
        <ion-refresher-content></ion-refresher-content>
      </ion-refresher>

      @if (galat()) {
        <p class="galat">{{ galat() }}</p>
        <ion-button fill="outline" class="ion-margin-start" (click)="muat()">Coba lagi</ion-button>
      }

      <ion-list>
        @for (p of daftar(); track p.id) {
          <ion-item button detail (click)="buka(p.id)">
            <ion-label>
              <h2>{{ p.no_resi }}</h2>
              <p>{{ p.penerima_nama }} · {{ p.kota_tujuan }}</p>
              <p>
                @if (p.layanan === 'express') {
                  <ion-badge color="warning">Express</ion-badge>
                }
                @if (p.cod) {
                  <ion-badge color="tertiary">COD {{ rupiah(p.nilai_cod ?? 0) }}</ion-badge>
                }
                @if (p.jumlah_gagal_kirim > 0) {
                  <ion-badge [color]="p.jumlah_gagal_kirim >= 2 ? 'danger' : 'warning'">
                    Pernah gagal {{ p.jumlah_gagal_kirim }}x kirim
                  </ion-badge>
                }
              </p>
            </ion-label>
          </ion-item>
        }
      </ion-list>

      @if (!memuat() && !galat() && daftar().length === 0) {
        <p class="kosong">Tidak ada paket untuk diantar.</p>
      }
    </ion-content>
  `,
})
export class PaketListPage {
  private ui = inject(Ui);
  private router = inject(Router);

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
      this.daftar.set(await KurirApi.daftarPaket());
    } catch (e) {
      this.galat.set(await this.ui.galat(e));
    } finally {
      this.memuat.set(false);
      penyegar?.target?.complete?.();
    }
  }

  buka(id: number): void {
    void this.router.navigate(['/paket', id]);
  }
}