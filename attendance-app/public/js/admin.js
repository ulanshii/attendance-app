document.addEventListener('DOMContentLoaded', () => {
    // 1. Render Scannable Workplace QR Code
    const qrBox = document.getElementById('admin-qr-code');
    if (qrBox && qrBox.dataset.token && window.QRCode) {
        new QRCode(qrBox, {
            text: qrBox.dataset.token,
            width: 190,
            height: 190,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H,
        });
    }

    // 2. Print Workplace QR Button
    const printBtn = document.getElementById('print-qr-btn');
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    // 3. Figma-Style Attendance Comparison Line Chart
    const canvas = document.getElementById('attendanceChart');
    let chartInstance = null;

    const getChartColors = () => {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            grid: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 23, 42, 0.06)',
            tick: isDark ? '#94a3b8' : '#64748b',
            line: isDark ? '#3b66ff' : '#335cff',
        };
    };

    const renderChart = () => {
        if (!canvas || !window.Chart) return;

        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const rates = JSON.parse(canvas.dataset.rates || '[]');
        const colors = getChartColors();

        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, 'rgba(51, 92, 255, 0.28)');
        gradient.addColorStop(1, 'rgba(51, 92, 255, 0.0)');

        if (chartInstance) {
            chartInstance.destroy();
        }

        chartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Attendance %',
                    data: rates,
                    borderColor: colors.line,
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.42,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: colors.line,
                    pointBorderWidth: 2.5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) => `${item.raw}% Present`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: colors.grid },
                        ticks: {
                            color: colors.tick,
                            stepSize: 20,
                            callback: (val) => `${val}%`,
                        },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: colors.tick },
                    },
                },
            },
        });
    };

    renderChart();
    window.addEventListener('themechange', renderChart);

    // 4. Live Search Filter for Employee Table (syncs topbar + table search)
    const tableSearch = document.getElementById('employee-search');
    const globalSearch = document.getElementById('global-quick-search');
    const rows = document.querySelectorAll('#employees-table tbody tr[data-search]');

    const filterEmployees = (query) => {
        const q = query.trim().toLowerCase();
        rows.forEach((row) => {
            const haystack = row.dataset.search.toLowerCase();
            row.style.display = haystack.includes(q) ? '' : 'none';
        });
    };

    if (tableSearch) {
        tableSearch.addEventListener('input', (e) => filterEmployees(e.target.value));
    }
    if (globalSearch) {
        globalSearch.addEventListener('input', (e) => {
            if (tableSearch) tableSearch.value = e.target.value;
            filterEmployees(e.target.value);
        });
    }
});