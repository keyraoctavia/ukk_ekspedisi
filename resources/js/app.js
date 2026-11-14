import Alpine from 'alpinejs';
import './komponen';
import { renderIkon } from './icons';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    renderIkon();
});