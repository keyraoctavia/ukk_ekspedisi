@php $peran = auth()->user()->peran->value; @endphp
<nav class="space-y-1 p-3 text-sm">
  <x-menu-item route="dashboard" ikon="layout-dashboard">Dashboard</x-menu-item>
  @if ($peran === 'admin')
     <x-menu-item route="paket.index" ikon="package">Data Paket</x-menu-item>
     <x-menu-item route="penugasan.index" ikon="truck">Penugasan Kurir</x-menu-item>
     <x-menu-item route="kurir.index" ikon="users">Data Kurir</x-menu-item>
     <x-menu-item route="cod.index" ikon="wallet">COD / Setoran</x-menu-item>
     <x-menu-item route="pelanggan.index" ikon="contact">Data Pelanggan</x-menu-item>
     <x-menu-item route="akun.index" ikon="user-cog">Akun Pengguna</x-menu-item>
     <x-menu-item route="tarif.index" ikon="tags">Tarif</x-menu-item>
     <x-menu-item route="impor.index" ikon="upload">Impor Data Awal</x-menu-item>
  @else
     <x-menu-item route="laporan.index" ikon="bar-chart-3">Laporan</x-menu-item>
     <x-menu-item route="laporan.rekap-cod" ikon="wallet">Rekap COD</x-menu-item>
     <x-menu-item route="tarif.index" ikon="tags">Tarif</x-menu-item>
     <x-menu-item route="pelanggan.index" ikon="contact">Data Pelanggan</x-menu-item>
     <x-menu-item route="kurir.index" ikon="users">Data Kurir</x-menu-item>
  @endif
</nav>