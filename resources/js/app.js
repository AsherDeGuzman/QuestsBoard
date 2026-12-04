import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { initQuestCompanion } from './companion';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initQuestCompanion);
} else {
    initQuestCompanion();
}
