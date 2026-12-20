/**
 * Spice Garden — Admin Panel JavaScript
 * Sidebar toggle, image upload preview, confirmation modals, and Chart.js rendering.
 */
(function () {
    'use strict';

    // 1. Mobile Admin Sidebar Toggle
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (sidebar && toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('is-open');
        });
    }

    // 2. Live Image Preview on Food Add / Edit Forms
    const fileInput = document.getElementById('foodImageInput');
    const previewImg = document.getElementById('foodImagePreview');
    if (fileInput && previewImg) {
        fileInput.addEventListener('change', () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                if (window.showToast) window.showToast('Please select a JPG, PNG, or WEBP image.', 'error');
                fileInput.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                if (window.showToast) window.showToast('Image must be under 2 MB.', 'error');
                fileInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => {
                previewImg.src = String(ev.target.result || '');
            };
            reader.readAsDataURL(file);
        });
    }

    // 3. Dashboard Charts (powered by Chart.js if present)
    const chartDataEl = document.getElementById('dashboardChartData');
    if (chartDataEl && typeof Chart !== 'undefined') {
        try {
            const payload = JSON.parse(chartDataEl.textContent || '{}');

            const salesCanvas = document.getElementById('salesTrendChart');
            if (salesCanvas && payload.salesLabels) {
                new Chart(salesCanvas, {
                    type: 'line',
                    data: {
                        labels: payload.salesLabels,
                        datasets: [{
                            label: 'Daily Revenue (LKR)',
                            data: payload.salesValues,
                            borderColor: '#245B43',
                            backgroundColor: 'rgba(36, 91, 67, 0.14)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#E5A04B',
                            pointBorderColor: '#245B43',
                            pointRadius: 5,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: (val) => 'LKR ' + Number(val).toLocaleString(),
                                },
                            },
                        },
                    },
                });
            }

            const statusCanvas = document.getElementById('orderStatusChart');
            if (statusCanvas && payload.statusLabels) {
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: payload.statusLabels,
                        datasets: [{
                            data: payload.statusValues,
                            backgroundColor: [
                                '#E5A04B',
                                '#2B6CB0',
                                '#245B43',
                                '#38A169',
                                '#319795',
                                '#1E7E52',
                                '#C0392B',
                            ],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: { position: 'bottom' },
                        },
                    },
                });
            }
        } catch (err) {
            console.error('Chart initialization failed:', err);
        }
    }
})();

