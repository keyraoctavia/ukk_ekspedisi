@extends('layouts.app')
@section('judul', 'Input Paket')

@section('konten')
<form method="POST" action="{{ route('paket.store') }}"
      class="grid gap-6 lg:grid-cols-3"
      x-data="{
          kota: @js(old('kota_tujuan', '')),
          berat: @js(old('berat_aktual', '')),
          layanan: @js(old('layanan', 'reguler')),
          cod: @js((bool) old('cod')),
          nilaiCod: @js(old('nilai_cod', '')),
          zonaManual: @js(old('zona_manual', '')),
          panjang: @js(old('panjang', '')),
          lebar: @js(old('lebar', '')),
          tinggi: @js(old('tinggi', '')),
          asuransi: @js((bool) old('asuransi')),
          nilaiBarang: @js(old('nilai_barang', '')),
          perluManual: @js(session('kode_galat') === 'ZONA_PERLU_MANUAL'),
          hasil: null, memuat: false, galat: '', timer: null, kirim: false,

          rupiah(n) { return 'Rp' + Number(n).toLocaleString('id-ID'); },
          hitung() {
              clearTimeout(this.timer);
              this.timer = setTimeout(() => this.kirimHitung(), 400);
          },
          async kirimHitung() {
              if (!this.kota || !this.berat) { this.hasil = null; return; }
              this.memuat = true; this.galat = '';
              try {
                  const res = await fetch('{{ route('paket.hitung-ongkir') }}', {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                      body: JSON.stringify({
                          kota_tujuan: this.kota, berat_aktual: this.berat, layanan: this.layanan,
                          nilai_cod: this.cod ? this.nilaiCod : null, zona_manual: this.zonaManual || null,
                          panjang: this.panjang, lebar: this.lebar, tinggi: this.tinggi,
                          asuransi: this.asuransi, nilai_barang: this.asuransi ? this.nilaiBarang : null,
                      }),
                  });
                  const data = await res.json();
                  if (!res.ok) { this.galat = data.message ?? 'Data belum lengkap.'; this.hasil = null; return; }
                  this.hasil = data;
                  this.perluManual = data.perlu_zona_manual || data.zona_manual;
                  if (!this.perluManual) this.zonaManual = '';
              } catch (e) {
                  this.galat = 'Tidak dapat menghitung biaya.';
              } finally {
                  this.memuat = false;
              }
          },
      }"
      x-init="hitung()" @submit="kirim = true">
    @csrf

    <div class="space-y-6 lg:col-span-2">
        {{-- Pengirim --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Pengirim</h2>
            <div class="mb-1 flex items-center justify-between">
                <label for="pengirim_id" class="block text-sm font-medium">Pelanggan <span class="text-red-600">*</span></label>
                <button type="button" @click="$dispatch('buka-pelanggan')"
                        class="text-sm font-medium text-brand-600 hover:text-brand-700 hover:underline">+ Pelanggan baru</button>
            </div>
            <select id="pengirim_id" name="pengirim_id" x-ref="pengirim"
                    @pelanggan-baru.window="$refs.pengirim.add(new Option($event.detail.label, $event.detail.id, true, true))"
                    class="w-full rounded-lg border {{ $errors->has('pengirim_id') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                <option value="">Pilih pelanggan...</option>
                @foreach ($pelanggan as $p)
                    <option value="{{ $p->id }}" @selected(old('pengirim_id') == $p->id)>{{ $p->nama }} ({{ $p->telepon }})</option>
                @endforeach
            </select>
            @error('pengirim_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">Pelanggan belum terdaftar? Klik <span class="font-medium">+ Pelanggan baru</span>, tidak perlu pindah halaman.</p>
        </div>

        {{-- Penerima --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Penerima</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="penerima_nama" class="mb-1 block text-sm font-medium">Nama <span class="text-red-600">*</span></label>
                    <input id="penerima_nama" name="penerima_nama" value="{{ old('penerima_nama') }}"
                           class="w-full rounded-lg border {{ $errors->has('penerima_nama') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                    @error('penerima_nama')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="penerima_telepon" class="mb-1 block text-sm font-medium">Telepon <span class="text-red-600">*</span></label>
                    <input id="penerima_telepon" name="penerima_telepon" value="{{ old('penerima_telepon') }}"
                           class="w-full rounded-lg border {{ $errors->has('penerima_telepon') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                    @error('penerima_telepon')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="penerima_alamat" class="mb-1 block text-sm font-medium">Alamat <span class="text-red-600">*</span></label>
                    <textarea id="penerima_alamat" name="penerima_alamat" rows="2"
                              class="w-full rounded-lg border {{ $errors->has('penerima_alamat') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">{{ old('penerima_alamat') }}</textarea>
                    @error('penerima_alamat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Paket --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Paket</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="kota_tujuan" class="mb-1 block text-sm font-medium">Kota tujuan <span class="text-red-600">*</span></label>
                    <input id="kota_tujuan" name="kota_tujuan" x-model="kota" @input="hitung()"
                           class="w-full rounded-lg border {{ $errors->has('kota_tujuan') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                    @error('kota_tujuan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="berat_aktual" class="mb-1 block text-sm font-medium">Berat (kg) <span class="text-red-600">*</span></label>
                    <input id="berat_aktual" name="berat_aktual" inputmode="decimal" x-model="berat" @input="hitung()"
                           class="w-full rounded-lg border {{ $errors->has('berat_aktual') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                    @error('berat_aktual')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="layanan" class="mb-1 block text-sm font-medium">Layanan <span class="text-red-600">*</span></label>
                    <select id="layanan" name="layanan" x-model="layanan" @change="hitung()"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="reguler">Reguler</option>
                        <option value="express">Express (+50%)</option>
                    </select>
                    @error('layanan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- O1: dimensi untuk berat volumetrik --}}
            <div class="mt-4">
                <p class="mb-1 text-sm font-medium">Dimensi paket (cm) <span class="text-xs font-normal text-slate-500">opsional, untuk berat volumetrik</span></p>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach (['panjang' => 'Panjang', 'lebar' => 'Lebar', 'tinggi' => 'Tinggi'] as $kolom => $label)
                        <div>
                            <label for="{{ $kolom }}" class="mb-1 block text-xs text-slate-500">{{ $label }}</label>
                            <input id="{{ $kolom }}" name="{{ $kolom }}" inputmode="decimal" x-model="{{ $kolom }}" @input="hitung()"
                                   class="w-full rounded-lg border {{ $errors->has($kolom) ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                            @error($kolom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-slate-500">Berat volumetrik = panjang × lebar × tinggi ÷ 6000. Dipakai bila lebih besar dari berat aktual. Isi ketiganya atau kosongkan semua.</p>
            </div>

            {{-- Zona manual: muncul hanya bila layanan zona tidak memberi hasil --}}
            <div x-show="perluManual" x-cloak class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4">
                <p class="text-sm text-amber-900"
                   x-text="hasil && hasil.alasan === 'tidak_dikenal' ? 'Kota tidak dikenali layanan zona. Pilih zona secara manual.' : 'Layanan zona tidak tersedia. Pilih zona secara manual.'"></p>
                <label for="zona_manual" class="mb-1 mt-3 block text-sm font-medium">Zona manual</label>
                <select id="zona_manual" name="zona_manual" x-model="zonaManual" @change="hitung()"
                        class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih zona...</option>
                    <option value="1">Zona 1 (Bandung Raya)</option>
                    <option value="2">Zona 2 (Jawa Barat lainnya)</option>
                    <option value="3">Zona 3 (Luar Jawa Barat)</option>
                </select>
                @error('zona_manual')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- COD --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="cod" value="1" x-model="cod" @change="hitung()" class="rounded border-slate-300">
                Paket COD (bayar di tempat)
            </label>
            <div x-show="cod" x-cloak class="mt-4 max-w-xs">
                <label for="nilai_cod" class="mb-1 block text-sm font-medium">Nilai COD (Rp) <span class="text-red-600">*</span></label>
                <input id="nilai_cod" name="nilai_cod" type="number" min="1" x-model="nilaiCod" @input="hitung()"
                       class="w-full rounded-lg border {{ $errors->has('nilai_cod') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                @error('nilai_cod')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-500">Biaya COD 2% (min. Rp2.000) dibayar pengirim di loket.</p>
            </div>
        </div>

        {{-- O2: Asuransi --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="asuransi" value="1" x-model="asuransi" @change="hitung()" class="rounded border-slate-300">
                Tambah asuransi (0,5% dari nilai barang)
            </label>
            <div x-show="asuransi" x-cloak class="mt-4 max-w-xs">
                <label for="nilai_barang" class="mb-1 block text-sm font-medium">Nilai barang (Rp) <span class="text-red-600">*</span></label>
                <input id="nilai_barang" name="nilai_barang" type="number" min="1" x-model="nilaiBarang" @input="hitung()"
                       class="w-full rounded-lg border {{ $errors->has('nilai_barang') ? 'border-red-500' : 'border-slate-300' }} px-3 py-2 text-sm">
                @error('nilai_barang')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-500">Biaya asuransi 0,5% dari nilai barang dibayar pengirim di loket.</p>
            </div>
        </div>
    </div>

    {{-- Pratinjau biaya --}}
    <div class="lg:col-span-1">
        <div class="sticky top-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Pratinjau biaya</h2>

            <p x-show="galat" x-text="galat" class="mb-3 text-sm text-red-600"></p>
            <p x-show="!hasil && !galat" class="text-sm text-slate-500">Isi kota tujuan dan berat untuk melihat biaya.</p>

            <dl x-show="hasil" x-cloak class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Zona</dt>
                    <dd x-text="hasil && hasil.zona ? ('Zona ' + hasil.zona + (hasil.zona_manual ? ' (manual)' : '')) : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tarif per kg</dt>
                    <dd class="tabular-nums" x-text="hasil && hasil.tarif_per_kg ? rupiah(hasil.tarif_per_kg) : '-'"></dd></div>
                <div x-show="hasil && hasil.berat_volumetrik !== null" class="flex justify-between"><dt class="text-slate-500">Berat volumetrik</dt>
                    <dd class="tabular-nums" x-text="hasil && hasil.berat_volumetrik !== null ? (hasil.berat_volumetrik + ' kg') : '-'"></dd></div>
                <div x-show="hasil && hasil.berat_volumetrik !== null" class="flex justify-between"><dt class="text-slate-500">Dasar berat</dt>
                    <dd x-text="hasil ? (hasil.dasar_berat === 'volumetrik' ? 'Volumetrik' : 'Aktual') : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Berat ditagih</dt>
                    <dd class="tabular-nums" x-text="hasil ? (hasil.berat_tagih + ' kg') : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Ongkir</dt>
                    <dd class="tabular-nums" x-text="hasil && hasil.ongkir !== null ? rupiah(hasil.ongkir) : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Biaya COD</dt>
                    <dd class="tabular-nums" x-text="hasil ? rupiah(hasil.biaya_cod) : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Biaya asuransi</dt>
                    <dd class="tabular-nums" x-text="hasil ? rupiah(hasil.biaya_asuransi) : '-'"></dd></div>
                <div class="flex justify-between border-t pt-2 text-base font-semibold"><dt>Total di loket</dt>
                    <dd class="tabular-nums" x-text="hasil && hasil.total_bayar_loket !== null ? rupiah(hasil.total_bayar_loket) : '-'"></dd></div>
            </dl>
            <p class="mt-3 text-xs text-slate-500">Angka final dihitung ulang oleh server saat disimpan.</p>

            <div class="mt-5 flex justify-end gap-2">
                <a href="{{ route('paket.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
                <x-button type="submit" x-bind:disabled="kirim">Simpan Paket</x-button>
            </div>
        </div>
    </div>
</form>

{{-- Modal tambah pelanggan: tanpa pindah halaman, hasilnya langsung terpilih di form --}}
<div x-data="{
        buka: false, nama: '', telepon: '', galat: {}, memuat: false,
        async simpan() {
            this.memuat = true; this.galat = {};
            try {
                const res = await fetch('{{ route('pelanggan.cepat') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ nama: this.nama, telepon: this.telepon }),
                });
                const data = await res.json();
                if (res.status === 422) { this.galat = data.errors ?? {}; return; }
                if (!res.ok) { this.galat = { umum: [data.message ?? 'Gagal menyimpan pelanggan.'] }; return; }
                this.$dispatch('pelanggan-baru', { id: data.id, label: data.nama + ' (' + data.telepon + ')' });
                this.buka = false;
            } catch (e) {
                this.galat = { umum: ['Tidak dapat terhubung ke server.'] };
            } finally {
                this.memuat = false;
            }
        },
     }"
     @buka-pelanggan.window="buka = true; nama = ''; telepon = ''; galat = {}; $nextTick(() => $refs.nama.focus())"
     @keydown.escape.window="buka = false">
    <div x-show="buka" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4"
         @click.self="buka = false" role="dialog" aria-modal="true" aria-labelledby="judul-pelanggan-baru">
        <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
            <h2 id="judul-pelanggan-baru" class="mb-4 text-lg font-semibold">Pelanggan baru</h2>
            <form @submit.prevent="simpan()" class="space-y-4" novalidate>
                <p x-show="galat.umum" x-text="galat.umum && galat.umum[0]" class="text-sm text-red-600"></p>
                <div>
                    <label for="pelanggan_nama" class="mb-1 block text-sm font-medium">Nama <span class="text-red-600">*</span></label>
                    <input id="pelanggan_nama" x-ref="nama" x-model="nama" autocomplete="off"
                           class="w-full rounded-lg border px-3 py-2 text-sm" :class="galat.nama ? 'border-red-500' : 'border-slate-300'">
                    <p x-show="galat.nama" x-text="galat.nama && galat.nama[0]" class="mt-1 text-sm text-red-600"></p>
                </div>
                <div>
                    <label for="pelanggan_telepon" class="mb-1 block text-sm font-medium">Telepon <span class="text-red-600">*</span></label>
                    <input id="pelanggan_telepon" x-model="telepon" inputmode="tel" autocomplete="off"
                           class="w-full rounded-lg border px-3 py-2 text-sm" :class="galat.telepon ? 'border-red-500' : 'border-slate-300'">
                    <p x-show="galat.telepon" x-text="galat.telepon && galat.telepon[0]" class="mt-1 text-sm text-red-600"></p>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="buka = false"
                            class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</button>
                    <x-button type="submit" x-bind:disabled="memuat">Simpan</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection