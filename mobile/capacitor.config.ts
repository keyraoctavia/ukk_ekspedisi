import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'id.pke.kurir',
  appName: 'PKE Kurir',
  webDir: 'www',            // sesuaikan: folder yang LANGSUNG berisi index.html setelah ionic build
  server: {
    androidScheme: 'http',  // cegah mixed content saat server Laravel memakai http
    cleartext: true,
  },
  plugins: {
    CapacitorHttp: { enabled: true },
  },
};

export default config;