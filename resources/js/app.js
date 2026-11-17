import Alpine from 'alpinejs';
import './komponen';
import { renderIkon } from './icons';
import { inisialisasiGrafik } from './charts';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    renderIkon();
});

document.addEventListener('DOMContentLoaded', () => {
    inisialisasiGrafik();
});