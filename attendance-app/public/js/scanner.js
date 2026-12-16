document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('start-scan-btn');
    const stopBtn = document.getElementById('stop-scan-btn');
    const readerEl = document.getElementById('qr-reader');
    const resultEl = document.getElementById('scan-result');
    const scanUrl = readerEl ? readerEl.dataset.scanUrl : null;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    let html5QrCode = null;
    let isScanning = false;
    let isSubmitting = false;

    const showResult = (type, message) => {
        if (!resultEl) return;
        resultEl.className = `alert alert-${type} mt-2`;
        resultEl.textContent = message;
        resultEl.classList.remove('hidden');
    };

    const stopScanner = async () => {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
                await html5QrCode.clear();
            } catch (err) {
                console.warn('Scanner stop warning:', err);
            }
        }
        isScanning = false;
        if (startBtn) startBtn.classList.remove('hidden');
        if (stopBtn) stopBtn.classList.add('hidden');
    };

    const submitScan = async (decodedText) => {
        if (isSubmitting || !scanUrl) return;
        isSubmitting = true;

        // Lock exact timestamp the millisecond the QR is detected
        const scannedAt = new Date().toISOString();

        await stopScanner();
        showResult('info', 'QR detected! Recording your attendance...');

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    token: decodedText.trim(),
                    scanned_at: scannedAt,
                }),
            });

            const data = await response.json();

            if (response.ok && data.status === 'success') {
                showResult('success', data.message);
                setTimeout(() => window.location.reload(), 1400);
            } else if (data.status === 'info') {
                showResult('info', data.message);
            } else {
                showResult('error', data.message || 'Scan failed. Please try again.');
            }
        } catch (error) {
            showResult('error', 'Network error while sending scan. Please check your connection and try again.');
        } finally {
            isSubmitting = false;
        }
    };

    if (startBtn && readerEl) {
        startBtn.addEventListener('click', async () => {
            if (!window.Html5Qrcode) {
                showResult('error', 'QR scanner library failed to load. Check your internet connection.');
                return;
            }

            resultEl?.classList.add('hidden');
            startBtn.classList.add('hidden');
            stopBtn?.classList.remove('hidden');

            html5QrCode = new Html5Qrcode('qr-reader');

            try {
                await html5QrCode.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 240, height: 240 } },
                    (decodedText) => submitScan(decodedText),
                    () => {} // Ignore per-frame "no QR found" noise
                );
                isScanning = true;
            } catch (err) {
                await stopScanner();
                showResult(
                    'error',
                    'Camera access blocked or unavailable. Make sure you allow camera permissions and use HTTPS (VS Code Port Forwarding) on mobile.'
                );
            }
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', () => stopScanner());
    }

    // Live Search Filter for Attendance History Table
    const globalSearch = document.getElementById('global-quick-search');
    const historyRows = document.querySelectorAll('#history-table tbody tr[data-search]');

    if (globalSearch && historyRows.length > 0) {
        globalSearch.addEventListener('input', (e) => {
            const q = e.target.value.trim().toLowerCase();
            historyRows.forEach((row) => {
                row.style.display = row.dataset.search.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});