import {
    Chart, DoughnutController, BarController, LineController, ArcElement, BarElement,
    LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(DoughnutController, BarController, LineController, ArcElement, BarElement,
    LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);

const WARNA_STATUS = {
    diterima: '#94a3b8', transit: '#f59e0b', dikirim: '#3b82f6',
    terkirim: '#22c55e', gagal_kirim: '#ef4444', retur: '#a855f7',
};

export function inisialisasiGrafik() {
    document.querySelectorAll('canvas[data-grafik]').forEach((el) => {
        const cfg = JSON.parse(el.dataset.grafik);
        new Chart(el, {
            type: cfg.jenis,
            data: {
                labels: cfg.label,
                datasets: [{
                    label: cfg.judul,
                    data: cfg.data,
                    backgroundColor: cfg.kunciStatus ? cfg.kunciStatus.map((k) => WARNA_STATUS[k]) : '#2f5fd0',
                    borderColor: '#2f5fd0',
                    tension: 0.3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: cfg.jenis === 'doughnut', position: 'bottom' } },
                scales: cfg.jenis === 'doughnut' ? {} : { y: { beginAtZero: true } },
            },
        });
    });
}