import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import Chart from 'chart.js/auto';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.Alpine = Alpine;
window.Chart = Chart;
window.L = L;
window.renderLucideIcons = () => createIcons({ icons });

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
});

Alpine.start();
