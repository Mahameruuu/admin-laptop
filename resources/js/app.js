import { initTemplate } from './template';
import { initUi } from './ui';
import { initSaleForm } from './pages/sale-form';
import { initDashboardChart } from './pages/dashboard-chart';

document.addEventListener('DOMContentLoaded', () => {
    initTemplate();
    initSaleForm();      // sebelum initUi supaya event tab-change pertama tertangkap
    initDashboardChart();
    initUi();
});
