document.addEventListener('DOMContentLoaded', () => {
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('attendance-theme') || 'dark';
    html.setAttribute('data-theme', savedTheme);

    const updateThemeIcons = (theme) => {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.innerHTML = theme === 'dark'
                ? '<i data-lucide="sun"></i>'
                : '<i data-lucide="moon"></i>';
        });
        if (window.lucide) {
            window.lucide.createIcons();
        }
    };

    updateThemeIcons(savedTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const current = html.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            localStorage.setItem('attendance-theme', next);
            updateThemeIcons(next);
            window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: next } }));
        });
    });

    // Live Realtime Insight Clock (Asia/Manila)
    const clockEl = document.getElementById('live-clock');
    const dateEl = document.getElementById('live-date');

    const tickClock = () => {
        const now = new Date();
        if (clockEl) {
            clockEl.textContent = now.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
            });
        }
        if (dateEl) {
            const day = now.getDate();
            const suffix = (day % 10 === 1 && day !== 11) ? 'st'
                : (day % 10 === 2 && day !== 12) ? 'nd'
                : (day % 10 === 3 && day !== 13) ? 'rd' : 'th';
            const monthYear = now.toLocaleDateString('en-US', {
                month: 'long',
                year: 'numeric',
            });
            dateEl.textContent = `${day}${suffix} ${monthYear}`;
        }
    };

    if (clockEl || dateEl) {
        tickClock();
        setInterval(tickClock, 1000);
    }

    if (window.lucide) {
        window.lucide.createIcons();
    }
});