import Chart from 'chart.js/auto';

const chartData = document.getElementById('owner-chart-data');

if (chartData) {
    const data = JSON.parse(chartData.textContent);
    const olive = '#546751';
    const sage = '#9FAD96';
    const beige = '#CFC8B5';
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

    for (const canvas of document.querySelectorAll('[data-owner-chart]')) {
        const kind = canvas.dataset.ownerChart;
        const distribution = kind === 'distribution';
        const revenue = kind === 'revenue';

        new Chart(canvas, {
            type: distribution ? 'doughnut' : revenue ? 'line' : 'bar',
            data: {
                labels: distribution ? data.services : data.days,
                datasets: [{
                    label: revenue ? 'Pendapatan' : 'Order',
                    data: data[kind],
                    backgroundColor: distribution ? [olive, sage, beige] : sage,
                    borderColor: olive,
                    borderWidth: distribution ? 1 : 2,
                    borderRadius: kind === 'volume' ? 4 : 0,
                    tension: 0.2,
                    fill: revenue,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { display: distribution, position: 'bottom' },
                    tooltip: revenue ? {
                        callbacks: { label: ({ parsed }) => rupiah.format(parsed.y) },
                    } : {},
                },
                scales: distribution ? {} : {
                    x: { ticks: { maxTicksLimit: 8, maxRotation: 35 } },
                    y: {
                        beginAtZero: true,
                        ticks: revenue ? { callback: (amount) => rupiah.format(amount) } : { precision: 0 },
                    },
                },
            },
        });
    }
}
