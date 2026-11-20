import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import {
  IonBackButton, IonBadge, IonButton, IonButtons, IonContent, IonHeader, IonItem, IonLabel, IonList,
  IonTextarea, IonTitle, IonToolbar,
} from '@ionic/angular';
import { Paket, labelStatus, rupiah } from '../../models/paket';
import { KurirApi } from '../../services/kurir-api';
import { Ui } from '../../services/ui';

@Component({
  selector: 'app-paket-detail',
  imports: [
    FormsModule, IonHeader, IonToolbar, IonTitle, IonContent, IonButtons, IonBackButton, IonList, IonItem, IonLabel,
    IonBadge, IonButton, IonTextarea,
  ],
  styles: [
    `
      .aksi { padding: 16px; }
      .aksi ion-button { margin-bottom: 8px; }
      .info { padding: 0 16px; color: var(--ion-color-medium); }
      .cod { margin: 12px 16px 0; padding: 12px; border-radius: 12px; background: var(--ion-color-light); }
      .gagal { margin: 12px 16px 0; display: flex; gap: 8px; align-items: center; font-size: 13px; color: var(--ion-color-medium); }
      .galat { color: var(--ion-color-danger); padding: 0 16px; }
      a { color: var(--ion-color-primary); }
    `,
  ],
  template: `
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button defaultHref="/tabs/paket"></ion-back-button></ion-buttons>
        <ion-title>Detail Paket</ion-title>
      </ion-toolbar>
    </ion-header>

    <ion-content>
      @if (galat()) {
        <p class="galat">{{ galat() }}</p>
      }

      @if (paket(); as p) {
        <ion-list lines="full">
          <ion-item>
            <ion-label>
              <p>Nomor resi</p>
              <h2>{{ p.no_resi }}</h2>
            </ion-label>
            <ion-badge slot="end">{{ labelStatus(p.status) }}</ion-badge>
          </ion-item>
          <ion-item>
            <ion-label>
              <p>Penerima</p>
              <h3>{{ p.penerima_nama }}</h3>
            </ion-label>
          </ion-item>
          <ion-item>
            <ion-label>
              <p>Telepon</p>
              <h3><a [href]="'tel:' + p.penerima_telepon">{{ p.penerima_telepon }}</a></h3>
            </ion-label>
          </ion-item>
          <ion-item>
            <ion-label class="ion-text-wrap">
              <p>Alamat</p>
              <h3>{{ p.penerima_alamat }}, {{ p.kota_tujuan }}</h3>
            </ion-label>
          </ion-item>
          <ion-item>
            <ion-label>
              <p>Berat dan layanan</p>
              <h3>{{ p.berat_tagih ?? '-' }} kg · {{ p.layanan === 'express' ? 'Express' : 'Reguler' }}</h3>
            </ion-label>
          </ion-item>
        </ion-list>

        @if (p.cod) {
          <div class="cod">
            <strong>Paket COD.</strong> Tagih dari penerima: <strong>{{ rupiah(p.nilai_cod ?? 0) }}</strong>
          </div>
        }

        @if (p.jumlah_gagal_kirim > 0) {
          <div class="gagal">
            <ion-badge [color]="p.jumlah_gagal_kirim >= 2 ? 'danger' : 'warning'">
              Pernah gagal {{ p.jumlah_gagal_kirim }}x kirim
            </ion-badge>
            <span>Paket ini pernah gagal diantar. Pastikan penerima bisa ditemui.</span>
          </div>
        }

        @if (p.status === 'dikirim') {
          @if (!modeGagal()) {
            <div class="aksi">
              <ion-button expand="block" color="success" [disabled]="proses()" (click)="terkirim()">Terkirim</ion-button>
              <ion-button expand="block" color="danger" fill="outline" [disabled]="proses()" (click)="modeGagal.set(true)">
                Gagal Kirim
              </ion-button>
            </div>
          } @else {
            <div class="aksi">
              <ion-textarea
                label="Catatan gagal kirim (wajib)"
                labelPlacement="stacked"
                fill="outline"
                rows="3"
                placeholder="Contoh: penerima tidak di tempat"
                [ngModel]="catatan()"
                (ngModelChange)="catatan.set($event ?? '')"
              ></ion-textarea>
              <ion-button expand="block" color="danger" class="ion-margin-top" [disabled]="proses()" (click)="kirimGagal()">
                Kirim Laporan Gagal Kirim
              </ion-button>
              <ion-button expand="block" fill="clear" [disabled]="proses()" (click)="modeGagal.set(false)">Batal</ion-button>
            </div>
          }
        } @else {
          <p class="info">Paket berstatus {{ labelStatus(p.status) }}. Tidak ada aksi yang tersedia.</p>
        }
      }
    </ion-content>
  `,
})
export class PaketDetailPage {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private ui = inject(Ui);

  paket = signal<Paket | null>(null);
  galat = signal('');
  proses = signal(false);
  modeGagal = signal(false);
  catatan = signal('');
  rupiah = rupiah;
  labelStatus = labelStatus;

  async ionViewWillEnter(): Promise<void> {
    this.modeGagal.set(false);
    this.catatan.set('');
    this.galat.set('');
    const id = Number(this.route.snapshot.paramMap.get('id'));
    try {
      this.paket.set(await KurirApi.detailPaket(id));
    } catch (e) {
      this.galat.set(await this.ui.galat(e));       // mis. paket kurir lain: "Paket ini bukan milik Anda."
    }
  }

  async terkirim(): Promise<void> {
    const p = this.paket();
    if (!p) return;

    const pesan = p.cod
      ? `Pastikan uang COD ${rupiah(p.nilai_cod ?? 0)} sudah Anda tagih dari penerima.`
      : 'Tandai paket ini sudah diterima penerima?';
    if (!(await this.ui.konfirmasi('Konfirmasi Terkirim', pesan, 'Ya, Terkirim'))) return;

    this.proses.set(true);
    try {
      await KurirApi.terkirim(p.id);
      await this.ui.pesan('Paket ditandai Terkirim.', 'success');
      await this.router.navigateByUrl('/tabs/paket', { replaceUrl: true });
    } catch (e) {
      await this.ui.galat(e);
    } finally {
      this.proses.set(false);
    }
  }

  async kirimGagal(): Promise<void> {
    const p = this.paket();
    if (!p) return;

    if (!this.catatan().trim()) {
      await this.ui.pesan('Catatan gagal kirim wajib diisi.', 'danger');
      return;
    }

    this.proses.set(true);
    try {
      await KurirApi.gagalKirim(p.id, this.catatan().trim());
      await this.ui.pesan('Paket ditandai Gagal Kirim.', 'success');
      await this.router.navigateByUrl('/tabs/paket', { replaceUrl: true });
    } catch (e) {
      await this.ui.galat(e);
    } finally {
      this.proses.set(false);
    }
  }
}