import { Component } from '@angular/core';
import { IonIcon, IonLabel, IonTabBar, IonTabButton, IonTabs } from '@ionic/angular';
import { addIcons } from 'ionicons';
import { cubeOutline, homeOutline, personOutline, walletOutline } from 'ionicons/icons';

@Component({
  selector: 'app-tabs',
  imports: [IonTabs, IonTabBar, IonTabButton, IonIcon, IonLabel],
  template: `
    <ion-tabs>
      <ion-tab-bar slot="bottom">
        <ion-tab-button tab="beranda">
          <ion-icon name="home-outline"></ion-icon>
          <ion-label>Beranda</ion-label>
        </ion-tab-button>
        <ion-tab-button tab="paket">
          <ion-icon name="cube-outline"></ion-icon>
          <ion-label>Paket</ion-label>
        </ion-tab-button>
        <ion-tab-button tab="cod">
          <ion-icon name="wallet-outline"></ion-icon>
          <ion-label>COD</ion-label>
        </ion-tab-button>
        <ion-tab-button tab="profil">
          <ion-icon name="person-outline"></ion-icon>
          <ion-label>Profil</ion-label>
        </ion-tab-button>
      </ion-tab-bar>
    </ion-tabs>
  `,
})
export class TabsPage {
  constructor() {
    addIcons({ homeOutline, cubeOutline, walletOutline, personOutline });
  }
}