import type { Routes } from '@angular/router';
import { butuhLogin, tamu } from './guards/auth.guard';

export const routes: Routes = [
  {
    path: 'login',
    canActivate: [tamu],
    loadComponent: () => import('./pages/login/login.page').then((m) => m.LoginPage),
  },
  {
    path: 'lupa-password',
    canActivate: [tamu],
    loadComponent: () => import('./pages/lupa-password/lupa-password.page').then((m) => m.LupaPasswordPage),
  },
  {
    path: 'ganti-password',
    canActivate: [butuhLogin],
    loadComponent: () => import('./pages/ganti-password/ganti-password.page').then((m) => m.GantiPasswordPage),
  },
  {
    path: 'tabs',
    canActivate: [butuhLogin],
    loadComponent: () => import('./layout/tabs.page').then((m) => m.TabsPage),
    children: [
      { path: 'beranda', loadComponent: () => import('./pages/beranda/beranda.page').then((m) => m.BerandaPage) },
      { path: 'paket', loadComponent: () => import('./pages/paket-list/paket-list.page').then((m) => m.PaketListPage) },
      { path: 'cod', loadComponent: () => import('./pages/cod/cod.page').then((m) => m.CodPage) },
      { path: 'profil', loadComponent: () => import('./pages/profil/profil.page').then((m) => m.ProfilPage) },
      { path: '', redirectTo: 'beranda', pathMatch: 'full' },
    ],
  },
  {
    path: 'paket/:id',
    canActivate: [butuhLogin],
    loadComponent: () => import('./pages/paket-detail/paket-detail.page').then((m) => m.PaketDetailPage),
  },
  { path: '', redirectTo: 'tabs/beranda', pathMatch: 'full' },
  { path: '**', redirectTo: 'tabs/beranda' },
];