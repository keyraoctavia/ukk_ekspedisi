import { Preferences } from '@capacitor/preferences';

export const Sesi = {
  async ambilToken() { return (await Preferences.get({ key: 'token' })).value; },
  async simpanToken(t: string) { await Preferences.set({ key: 'token', value: t }); },
  async hapusToken() { await Preferences.remove({ key: 'token' }); },
  async ambilServer() { return (await Preferences.get({ key: 'server_url' })).value; },
  async simpanServer(u: string) {
    await Preferences.set({ key: 'server_url', value: u.trim().replace(/\/+$/, '') });
  },
};