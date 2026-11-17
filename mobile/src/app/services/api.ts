import { Sesi } from './sesi';

export class ApiError extends Error {
  constructor(public status: number, message: string, public kode?: string, public errors?: Record<string, string[]>) {
    super(message);
  }
}

export async function api<T>(path: string, opsi: { method?: string; body?: unknown } = {}): Promise<T> {
  const server = await Sesi.ambilServer();
  if (!server) throw new ApiError(0, 'Alamat server belum diisi.');

  const token = await Sesi.ambilToken();
  let res: Response;
  try {
    res = await fetch(`${server}/api/v1${path}`, {
      method: opsi.method ?? 'GET',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: opsi.body ? JSON.stringify(opsi.body) : undefined,
    });
  } catch {
    throw new ApiError(0, 'Tidak dapat menghubungi server. Periksa alamat server dan koneksi.');
  }

  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new ApiError(res.status, data.message ?? 'Terjadi kesalahan.', data.kode, data.errors);
  return data as T;
}

export async function tanganiGalat(e: unknown, arahkan: (rute: string) => void): Promise<string> {
  if (e instanceof ApiError) {
    if (e.kode === 'WAJIB_GANTI_PASSWORD') { arahkan('/ganti-password'); return e.message; }
    if (e.kode === 'AKUN_NONAKTIF' || (e.status === 401 && e.kode !== 'KREDENSIAL_SALAH')) {
      await Sesi.hapusToken(); arahkan('/login'); return e.message;
    }
    return e.message;
  }
  return 'Terjadi kesalahan.';
}