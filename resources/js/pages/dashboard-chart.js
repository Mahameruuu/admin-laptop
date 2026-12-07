/*
 * Grafik penjualan dashboard. Data diambil dari API /api/dashboard/sales-chart
 * (data database, bukan dummy) dengan state: loading, kosong, error.
 */
import { formatRupiah } from '../ui';

export async function initDashboardChart() {
    const box = document.getElementById('sales-chart-box');
    if (!box) return;

    const chartEl = box.querySelector('[data-chart]');
    const state = box.querySelector('[data-state]');
    const totalEl = box.querySelector('[data-chart-total]');
    const { default: ApexCharts } = await import('apexcharts');
    let chart = null;
    let period = 'daily';

    const tampilState = (teks, isError = false) => {
        state.textContent = teks;
        state.classList.toggle('hidden', !teks);
        state.classList.toggle('text-error', isError);
        chartEl.classList.toggle('invisible', !!teks);
    };

    const warnaTeks = () => (document.documentElement.classList.contains('dark') ? '#7c8fac' : '#5a6a85');

    const render = (data) => {
        const options = {
            chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit', foreColor: warnaTeks(),
                animations: { enabled: true, speed: 400 } },
            series: [
                { name: 'Nilai Penjualan', data: data.sales },
                { name: 'Pendapatan Diterima', data: data.revenue },
            ],
            colors: ['#5d87ff', '#13deb9'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: period === 'daily' ? '60%' : '45%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: data.labels, labels: { rotate: -45, hideOverlappingLabels: true } },
            yaxis: { labels: { formatter: (v) => (v >= 1e6 ? (v / 1e6).toLocaleString('id-ID') + ' jt' : v.toLocaleString('id-ID')) } },
            tooltip: {
                theme: 'dark',
                y: { formatter: (v, { seriesIndex, dataPointIndex }) => formatRupiah(v)
                    + (seriesIndex === 0 ? ` (${data.transactions[dataPointIndex]} transaksi)` : '') },
            },
            grid: { borderColor: 'rgba(133,146,173,.2)' },
            legend: { position: 'top', horizontalAlign: 'right' },
        };
        chart?.destroy();
        chart = new ApexCharts(chartEl, options);
        chart.render();
    };

    const muat = async () => {
        tampilState('Memuat data grafik...');
        try {
            const res = await fetch(`${box.dataset.url}?period=${period}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error(res.status);
            const { data } = await res.json();
            const totalPenjualan = data.sales.reduce((a, b) => a + b, 0);
            totalEl.textContent = formatRupiah(totalPenjualan);
            if (!totalPenjualan && !data.revenue.some(Boolean)) {
                chart?.destroy();
                chart = null;
                tampilState('Belum ada penjualan pada periode ini.');
                return;
            }
            tampilState('');
            render(data);
        } catch (e) {
            tampilState('Gagal memuat grafik. Muat ulang halaman untuk mencoba lagi.', true);
        }
    };

    box.addEventListener('tab-change', (e) => {
        period = e.detail;
        muat();
    });
    document.addEventListener('theme-changed', () => chart?.updateOptions({ chart: { foreColor: warnaTeks() } }));
    // tab-change pertama sudah dikirim saat initTabs(); pastikan grafik termuat.
    if (!chart) muat();
}
