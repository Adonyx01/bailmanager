document.addEventListener('DOMContentLoaded', () => {
    // Filtre de recherche simple sur les tableaux
    document.querySelectorAll('[data-table-filter]').forEach(input => {
        const targetId = input.getAttribute('data-table-filter');
        const table = document.getElementById(targetId);
        if (!table) return;

        input.addEventListener('input', () => {
            const value = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(value) ? '' : 'none';
            });
        });
    });

    // Graphiques tableau de bord (Chart.js)
    if (window.DASHBOARD_DATA) {
        const { months, paid, late, locStatus } = window.DASHBOARD_DATA;
        const labels = (months || []).map(m => m);

        const formatMoney = (v) => {
            const n = Number(v || 0);
            try {
                return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
            } catch {
                return n + ' FCFA';
            }
        };

        // --- Fallback canvas (offline) ---
        const setupCanvas = (canvas) => {
            const wrap = canvas.parentElement;
            const dpr = window.devicePixelRatio || 1;
            const wCss = wrap.clientWidth || 600;
            const hCss = wrap.clientHeight || 260;
            canvas.width = Math.floor(wCss * dpr);
            canvas.height = Math.floor(hCss * dpr);
            canvas.style.width = wCss + 'px';
            canvas.style.height = hCss + 'px';
            const ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            return { ctx, w: wCss, h: hCss };
        };

        const drawGrid = (ctx, w, h, pad) => {
            ctx.strokeStyle = 'rgba(15,23,42,0.06)';
            ctx.lineWidth = 1;
            const lines = 4;
            for (let i = 0; i <= lines; i++) {
                const y = pad + ((h - pad * 2) * i) / lines;
                ctx.beginPath();
                ctx.moveTo(pad, y);
                ctx.lineTo(w - pad, y);
                ctx.stroke();
            }
        };

        const drawBar = (canvas, labels, values) => {
            const { ctx, w, h } = setupCanvas(canvas);
            const pad = 26;
            ctx.clearRect(0, 0, w, h);
            drawGrid(ctx, w, h, pad);

            const maxV = Math.max(1, ...values.map(v => Number(v || 0)));
            const innerW = w - pad * 2;
            const innerH = h - pad * 2;
            const n = Math.max(1, values.length);
            const gap = Math.max(6, innerW * 0.03);
            const barW = (innerW - gap * (n - 1)) / n;

            for (let i = 0; i < n; i++) {
                const v = Number(values[i] || 0);
                const bh = (v / maxV) * innerH;
                const x = pad + i * (barW + gap);
                const y = pad + (innerH - bh);

                // barre
                ctx.fillStyle = 'rgba(15,118,110,0.80)';
                const r = 8;
                ctx.beginPath();
                ctx.moveTo(x, y + r);
                ctx.arcTo(x, y, x + r, y, r);
                ctx.arcTo(x + barW, y, x + barW, y + r, r);
                ctx.lineTo(x + barW, pad + innerH);
                ctx.lineTo(x, pad + innerH);
                ctx.closePath();
                ctx.fill();

                // label x
                ctx.fillStyle = 'rgba(107,114,128,0.95)';
                ctx.font = '11px system-ui, -apple-system, Segoe UI, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                const text = String(labels[i] || '');
                ctx.fillText(text, x + barW / 2, pad + innerH + 6);
            }
        };

        const drawLine = (canvas, labels, a, b) => {
            const { ctx, w, h } = setupCanvas(canvas);
            const pad = 26;
            ctx.clearRect(0, 0, w, h);
            drawGrid(ctx, w, h, pad);

            const values = [...a, ...b].map(v => Number(v || 0));
            const maxV = Math.max(1, ...values);
            const innerW = w - pad * 2;
            const innerH = h - pad * 2;
            const n = Math.max(2, labels.length);
            const step = innerW / (n - 1);

            const series = [
                { data: a, stroke: 'rgba(15,118,110,1)', fill: 'rgba(15,118,110,0.12)' },
                { data: b, stroke: 'rgba(239,68,68,1)', fill: 'rgba(239,68,68,0.10)' },
            ];

            series.forEach(s => {
                // zone
                ctx.beginPath();
                for (let i = 0; i < n; i++) {
                    const v = Number(s.data[i] || 0);
                    const x = pad + i * step;
                    const y = pad + (innerH - (v / maxV) * innerH);
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.lineTo(pad + (n - 1) * step, pad + innerH);
                ctx.lineTo(pad, pad + innerH);
                ctx.closePath();
                ctx.fillStyle = s.fill;
                ctx.fill();

                // ligne
                ctx.beginPath();
                for (let i = 0; i < n; i++) {
                    const v = Number(s.data[i] || 0);
                    const x = pad + i * step;
                    const y = pad + (innerH - (v / maxV) * innerH);
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.strokeStyle = s.stroke;
                ctx.lineWidth = 2;
                ctx.stroke();
            });

            // labels x (1 sur 2 pour éviter surcharge)
            ctx.fillStyle = 'rgba(107,114,128,0.95)';
            ctx.font = '11px system-ui, -apple-system, Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            for (let i = 0; i < n; i++) {
                if (n > 6 && i % 2 === 1) continue;
                const x = pad + i * step;
                ctx.fillText(String(labels[i] || ''), x, pad + innerH + 6);
            }
        };

        const drawDonut = (canvas, values) => {
            const { ctx, w, h } = setupCanvas(canvas);
            ctx.clearRect(0, 0, w, h);
            const cx = w / 2;
            const cy = h / 2;
            const r = Math.min(w, h) * 0.32;
            const thickness = Math.max(18, r * 0.42);

            const data = values.map(v => Math.max(0, Number(v || 0)));
            const total = data.reduce((s, v) => s + v, 0) || 1;
            const colors = ['rgba(16,185,129,0.85)', 'rgba(239,68,68,0.80)', 'rgba(148,163,184,0.90)'];

            let start = -Math.PI / 2;
            for (let i = 0; i < data.length; i++) {
                const slice = (data[i] / total) * Math.PI * 2;
                ctx.beginPath();
                ctx.arc(cx, cy, r, start, start + slice);
                ctx.strokeStyle = colors[i];
                ctx.lineWidth = thickness;
                ctx.lineCap = 'round';
                ctx.stroke();
                start += slice;
            }

            // texte au centre
            ctx.fillStyle = 'rgba(31,41,51,0.95)';
            ctx.font = '700 20px system-ui, -apple-system, Segoe UI, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(total), cx, cy - 6);
            ctx.fillStyle = 'rgba(107,114,128,0.95)';
            ctx.font = '12px system-ui, -apple-system, Segoe UI, sans-serif';
            ctx.fillText('locataires', cx, cy + 14);
        };

        // Si Chart.js dispo => on l’utilise, sinon fallback canvas
        if (window.Chart) {
            const moneyTick = (v) => formatMoney(v);
            const commonOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10 } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const val = ctx.parsed.y ?? ctx.parsed ?? 0;
                                const label = ctx.dataset?.label ? (ctx.dataset.label + ': ') : '';
                                return label + moneyTick(val);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { color: 'rgba(15,23,42,0.06)' }
                    },
                    x: { grid: { display: false } }
                }
            };

            const paidCanvas = document.getElementById('chart-paid');
            if (paidCanvas) {
                new Chart(paidCanvas, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Payé',
                            data: paid,
                            backgroundColor: 'rgba(15, 118, 110, 0.75)',
                            borderRadius: 8,
                            maxBarThickness: 42,
                        }]
                    },
                    options: commonOptions
                });
            }

            const locCanvas = document.getElementById('chart-loc-status');
            if (locCanvas) {
                new Chart(locCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Actif', 'En retard', 'Parti'],
                        datasets: [{
                            data: [locStatus.actif || 0, locStatus.en_retard || 0, locStatus.parti || 0],
                            backgroundColor: ['rgba(16,185,129,0.75)', 'rgba(239,68,68,0.70)', 'rgba(148,163,184,0.85)'],
                            borderWidth: 0,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } },
                        cutout: '68%',
                    }
                });
            }

            const paidLateCanvas = document.getElementById('chart-paid-late');
            if (paidLateCanvas) {
                new Chart(paidLateCanvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Payé',
                                data: paid,
                                borderColor: 'rgba(15, 118, 110, 1)',
                                backgroundColor: 'rgba(15, 118, 110, 0.12)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: 3,
                            },
                            {
                                label: 'En retard',
                                data: late,
                                borderColor: 'rgba(239, 68, 68, 1)',
                                backgroundColor: 'rgba(239, 68, 68, 0.10)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: 3,
                            }
                        ]
                    },
                    options: commonOptions
                });
            }
        } else {
            // fallback offline
            const paidCanvas = document.getElementById('chart-paid');
            if (paidCanvas) drawBar(paidCanvas, labels, (paid || []).map(Number));

            const locCanvas = document.getElementById('chart-loc-status');
            if (locCanvas) {
                drawDonut(locCanvas, [locStatus.actif || 0, locStatus.en_retard || 0, locStatus.parti || 0]);
            }

            const paidLateCanvas = document.getElementById('chart-paid-late');
            if (paidLateCanvas) {
                drawLine(
                    paidLateCanvas,
                    labels,
                    (paid || []).map(Number),
                    (late || []).map(Number)
                );
            }
        }
    }
});

