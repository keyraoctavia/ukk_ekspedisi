import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { Sesi } from '../services/sesi';

// Layar yang butuh login: tanpa token atau alamat server, arahkan ke login /
export const butuhLogin: CanActivateFn = async () => {
  const router = inject(Router);                      // inject() harus dipanggil sebelum await
  const [token, server] = await Promise.all([Sesi.ambilToken(), Sesi.ambilServer()]);

  return token && server ? true : router.createUrlTree(['/login']);
};

// Layar login: bila sudah punya token, langsung ke beranda /
export const tamu: CanActivateFn = async () => {
  const router = inject(Router);
  const token = await Sesi.ambilToken();

  return token ? router.createUrlTree(['/tabs/beranda']) : true;
};

