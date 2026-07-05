'use strict';

Chart.defaults.color = '#5C7088';
Chart.defaults.borderColor = '#1B2D4F';
Chart.defaults.font.family = "'Montserrat', system-ui, sans-serif";

const FMT = {
    price: v => v >= 1000000 ? '$' + (v/1000000).toFixed(2) + 'M' : '$' + Math.round(v/1000) + 'K',
    num:   v => v ? v.toLocaleString() : '—',
    pct:   v => (v > 0 ? '+' : '') + v + '%',
};

// Timestamp
setInterval(() => {
    const d = new Date();
    const el = document.getElementById('timestamp');
    if (el) el.textContent = d.toTimeString().slice(0,8);
}, 1000);

async function loadData() {
    const landUse = document.getElementById('landUseFilter')?.value || '';
    const res  = await fetch('api/data.php?land_use=' + encodeURIComponent(landUse));
    const data = await res.json();
    if (!data.success) { console.error(data.error); return; }

    renderKPIs(data.summary, data.annual);
    renderChart01(data.quarterly);
    renderChart02(data.annual);
    renderChart03(data.tierShift);
    renderChart04(data.cityData);
    renderChart05(data.waterfront);
    renderChart06(data.homestead);
    renderChart07(data.monthly);
}

function renderKPIs(summary, annual) {
    document.getElementById('kpiTotal').textContent    = FMT.num(summary.total_transactions);
    document.getElementById('kpiDrop').textContent     = FMT.pct(summary.correction_pct);
    document.getElementById('kpiPeak').textContent     = FMT.price(summary.peak_price);
    document.getElementById('kpiPeakQtr').textContent  = summary.peak_quarter;
    document.getElementById('kpiCurrent').textContent  = FMT.price(summary.latest_price);
    document.getElementById('kpiStress').textContent   = summary.avg_stress_2025 + '%';
    document.getElementById('kpiParcels').textContent  = FMT.num(summary.unique_parcels);
}

// S/R levels for chart overlay
const SR_LEVELS = {
    supports: [
        { price: 385000, label: 'S4 · $385K — 2021 Q1 Floor',    color: 'rgba(16,185,129,0.5)',  dash: [6,4] },
        { price: 400000, label: 'S3 · $400K — Early Recovery',    color: 'rgba(16,185,129,0.5)',  dash: [6,4] },
        { price: 483000, label: 'S2 · $483K — 2022/2023 Base',    color: 'rgba(16,185,129,0.7)',  dash: [4,3] },
        { price: 510000, label: 'S1 · $510K — Current Support',   color: 'rgba(16,185,129,1.0)',  dash: [2,2] },
    ],
    resistances: [
        { price: 545000, label: 'R1 · $545K — 2024 Q2 High',     color: 'rgba(239,68,68,0.7)',   dash: [4,3] },
        { price: 580000, label: 'R3 · $580K — Breakout Target',   color: 'rgba(239,68,68,0.5)',   dash: [6,4] },
        { price: 632000, label: 'R4 · $632K — 2021 Peak Avg',     color: 'rgba(239,68,68,0.4)',   dash: [8,4] },
    ],
    pivot: { price: 531000, label: 'PP · $531K — 2024 Pivot', color: 'rgba(212,160,23,0.8)', dash: [3,3] },
};

function renderChart01(quarterly) {
    const labels = quarterly.map(q => q.label);
    const prices = quarterly.map(q => q.avg_price !== null ? parseFloat(q.avg_price) : null);
    const vols   = quarterly.map(q => parseInt(q.transactions) || 0);
    const peak   = Math.max(...prices.filter(Boolean));
    const peakIdx = prices.findIndex(p => p === peak);
    const peakQ  = peakIdx >= 0 ? quarterly[peakIdx].label : '—';

    // Build annotation objects
    const annotations = {};

    SR_LEVELS.supports.forEach((s, i) => {
        annotations[`s${i}`] = {
            type: 'line', scaleID: 'y1', value: s.price,
            borderColor: s.color, borderWidth: 1.5, borderDash: s.dash,
            label: { content: s.label, enabled: true, position: 'start', backgroundColor: 'rgba(6,13,26,0.8)', color: '#10B981', font: { size: 9 }, padding: 3 }
        };
    });

    SR_LEVELS.resistances.forEach((r, i) => {
        annotations[`r${i}`] = {
            type: 'line', scaleID: 'y1', value: r.price,
            borderColor: r.color, borderWidth: 1.5, borderDash: r.dash,
            label: { content: r.label, enabled: true, position: 'end', backgroundColor: 'rgba(6,13,26,0.8)', color: '#EF4444', font: { size: 9 }, padding: 3 }
        };
    });

    annotations['pivot'] = {
        type: 'line', scaleID: 'y1', value: SR_LEVELS.pivot.price,
        borderColor: SR_LEVELS.pivot.color, borderWidth: 2, borderDash: SR_LEVELS.pivot.dash,
        label: { content: SR_LEVELS.pivot.label, enabled: true, position: 'center', backgroundColor: 'rgba(6,13,26,0.85)', color: '#D4A017', font: { size: 9, weight: 'bold' }, padding: 3 }
    };

    // ── Accumulation / Distribution zones ──
    // Accumulation: volume rising + price flat-or-falling + NO prior uptrend (base-building)
    // Distribution: volume rising + price flat-or-falling + prior quarter WAS rising (topping out after a rally)
    let zoneCount = 0;
    let accumCount = 0, distCount = 0;
    for (let i = 2; i < prices.length; i++) {
        if (!prices[i] || !prices[i-1] || !prices[i-2] || !vols[i] || !vols[i-1]) continue;

        const volRising          = vols[i] > vols[i-1];
        const priceMomentum      = prices[i] - prices[i-1];
        const priorMomentum      = prices[i-1] - prices[i-2];
        const priceFlatOrFalling = priceMomentum <= 0;
        const priorWasRising     = priorMomentum > 0;

        if (volRising && priceFlatOrFalling) {
            const isDistribution = priorWasRising;
            annotations[`zone${zoneCount++}`] = {
                type: 'box', xScaleID: 'x', xMin: i - 0.5, xMax: i + 0.5,
                yScaleID: 'y1', yMin: 'min', yMax: 'max',
                backgroundColor: isDistribution ? 'rgba(239,68,68,0.10)' : 'rgba(16,185,129,0.10)',
                borderColor: isDistribution ? 'rgba(239,68,68,0.3)' : 'rgba(16,185,129,0.3)',
                borderWidth: 1,
                label: {
                    content: isDistribution ? 'DIST' : 'ACCUM',
                    enabled: true, position: 'start',
                    backgroundColor: isDistribution ? 'rgba(239,68,68,0.85)' : 'rgba(16,185,129,0.85)',
                    color: '#fff', font: { size: 8, weight: 'bold' }, padding: 2,
                }
            };
            if (isDistribution) distCount++; else accumCount++;
        }
    }

    document.getElementById('insight01').textContent =
        `● Peak: ${FMT.price(peak)} (${peakQ}) — ${accumCount} accumulation zone(s), ${distCount} distribution zone(s) detected`;

    new Chart(document.getElementById('chart01'), {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar', label: 'Transaction Volume', data: vols,
                    backgroundColor: 'rgba(201,168,76,0.25)', borderColor: 'rgba(201,168,76,0.5)',
                    borderWidth: 1, yAxisID: 'y2',
                },
                {
                    type: 'line', label: 'Avg Sale Price', data: prices,
                    borderColor: '#E8823A', backgroundColor: 'rgba(232,130,58,0.08)',
                    borderWidth: 2.5, pointRadius: 5, pointBackgroundColor: '#E8823A',
                    tension: 0.3, yAxisID: 'y1', fill: true,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                annotation: { annotations }
            },
            scales: {
                y1: { type: 'linear', position: 'left', ticks: { callback: v => FMT.price(v) }, grid: { color: '#1B2D4F' }, min: 300000 },
                y2: { type: 'linear', position: 'right', grid: { display: false }, ticks: { callback: v => v.toLocaleString() } },
                x:  { grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart02(annual) {
    const labels = annual.map(a => a.yr);
    const prices = annual.map(a => a.avg_price);
    const stress = annual.map(a => a.stress_index);

    const minPrice = Math.min(...prices.filter(p => p));
    const maxPrice = Math.max(...prices.filter(p => p));

    document.getElementById('insight02').textContent =
        `● Price range: ${FMT.price(minPrice)} – ${FMT.price(maxPrice)} over 5 years`;

    new Chart(document.getElementById('chart02'), {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar', label: 'Stress Index %', data: stress,
                    backgroundColor: stress.map(s => s > 15 ? 'rgba(239,68,68,0.4)' : 'rgba(201,168,76,0.2)'),
                    borderColor: stress.map(s => s > 15 ? '#EF4444' : '#C9A84C'),
                    borderWidth: 1, yAxisID: 'y2',
                },
                {
                    type: 'line', label: 'Avg Sale Price', data: prices,
                    borderColor: '#C9A84C', backgroundColor: 'rgba(201,168,76,0.1)',
                    borderWidth: 2.5, pointRadius: 6, pointBackgroundColor: '#C9A84C',
                    tension: 0.3, yAxisID: 'y1', fill: true,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                y1: { position: 'left', ticks: { callback: v => FMT.price(v) }, grid: { color: '#1B2D4F' } },
                y2: { position: 'right', grid: { display: false }, ticks: { callback: v => v + '%' }, max: 30 },
                x:  { grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart03(tierShift) {
    const labels = tierShift.map(t => t.yr);
    const colors = ['#2ABFB0','#C9A84C','#E8823A','#EF4444','#8B5CF6','#EC4899'];
    const tiers  = ['under_300k','t300_500k','t500_750k','t750k_1m','t1m_3m','over_3m'];
    const names  = ['Under $300K','$300K–$500K','$500K–$750K','$750K–$1M','$1M–$3M','Over $3M'];

    document.getElementById('insight03').textContent =
        `● $1M+ share growing — luxury tier expanding as affordable inventory shrinks`;

    new Chart(document.getElementById('chart03'), {
        type: 'bar',
        data: {
            labels,
            datasets: tiers.map((key, i) => ({
                label: names[i],
                data: tierShift.map(t => t.total > 0 ? Math.round(t[key] / t.total * 100) : 0),
                backgroundColor: colors[i] + 'CC',
                borderColor: colors[i],
                borderWidth: 1,
            }))
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: {
                x: { stacked: true, grid: { color: '#1B2D4F' } },
                y: { stacked: true, ticks: { callback: v => v + '%' }, max: 100, grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart04(cityData) {
    const sorted = [...cityData].sort((a,b) => b.sales - a.sales).slice(0, 12);
    const labels = sorted.map(c => c.city.split(' ').map(w => w[0]+w.slice(1).toLowerCase()).join(' '));
    const sales  = sorted.map(c => c.sales);
    const prices = sorted.map(c => c.avg_price);

    document.getElementById('insight04').textContent =
        `● St. Petersburg dominates volume — Gulf Coast cities command premium pricing`;

    new Chart(document.getElementById('chart04'), {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar', label: 'Total Sales', data: sales,
                    backgroundColor: 'rgba(42,191,176,0.3)', borderColor: '#2ABFB0', borderWidth: 1, yAxisID: 'y2',
                },
                {
                    type: 'line', label: 'Avg Price', data: prices,
                    borderColor: '#C9A84C', backgroundColor: 'transparent',
                    borderWidth: 2, pointRadius: 5, pointBackgroundColor: '#C9A84C',
                    tension: 0.2, yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                y1: { position: 'left', ticks: { callback: v => FMT.price(v) }, grid: { color: '#1B2D4F' } },
                y2: { position: 'right', grid: { display: false } },
                x:  { grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart05(waterfront) {
    const years = [...new Set(waterfront.map(w => w.yr))].sort();
    const wfData  = years.map(yr => waterfront.find(w => w.yr == yr && w.waterfront === 'Y')?.avg_price || null);
    const nwfData = years.map(yr => waterfront.find(w => w.yr == yr && w.waterfront === 'N')?.avg_price || null);

    const premiums = wfData.map((w, i) => nwfData[i] ? Math.round((w - nwfData[i]) / nwfData[i] * 100) : null);
    const avgPrem  = Math.round(premiums.filter(Boolean).reduce((a,b) => a+b, 0) / premiums.filter(Boolean).length);

    document.getElementById('insight05').textContent =
        `● Average waterfront premium: +${avgPrem}% over non-waterfront — Gulf Coast advantage`;

    new Chart(document.getElementById('chart05'), {
        type: 'line',
        data: {
            labels: years,
            datasets: [
                {
                    label: 'Waterfront', data: wfData,
                    borderColor: '#2ABFB0', backgroundColor: 'rgba(42,191,176,0.1)',
                    borderWidth: 2.5, pointRadius: 6, pointBackgroundColor: '#2ABFB0', tension: 0.3, fill: true,
                },
                {
                    label: 'Non-Waterfront', data: nwfData,
                    borderColor: '#C9A84C', backgroundColor: 'rgba(201,168,76,0.1)',
                    borderWidth: 2, pointRadius: 5, pointBackgroundColor: '#C9A84C', tension: 0.3, fill: true,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { ticks: { callback: v => FMT.price(v) }, grid: { color: '#1B2D4F' } },
                x: { grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart06(homestead) {
    const labels = homestead.map(h => h.yr);
    const homeSales = homestead.map(h => h.homestead_sales);
    const invSales  = homestead.map(h => h.investor_sales);
    const total     = homestead.map(h => h.homestead_sales + h.investor_sales);
    const invPct    = homestead.map((h, i) => total[i] > 0 ? Math.round(h.investor_sales / total[i] * 100) : 0);

    document.getElementById('insight06').textContent =
        `● Investor share: ${invPct[0]}% (2021) → ${invPct[invPct.length-1]}% (2025) — demand shift visible`;

    new Chart(document.getElementById('chart06'), {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar', label: 'Homestead (Owner)', data: homeSales,
                    backgroundColor: 'rgba(42,191,176,0.4)', borderColor: '#2ABFB0', borderWidth: 1,
                },
                {
                    type: 'bar', label: 'Investor / Non-Homestead', data: invSales,
                    backgroundColor: 'rgba(232,130,58,0.4)', borderColor: '#E8823A', borderWidth: 1,
                },
                {
                    type: 'line', label: 'Investor %', data: invPct,
                    borderColor: '#EF4444', backgroundColor: 'transparent',
                    borderWidth: 2, pointRadius: 5, pointBackgroundColor: '#EF4444',
                    tension: 0.3, yAxisID: 'y2',
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                y:  { stacked: false, grid: { color: '#1B2D4F' } },
                y2: { position: 'right', grid: { display: false }, ticks: { callback: v => v + '%' }, max: 60 },
                x:  { grid: { color: '#1B2D4F' } }
            }
        }
    });
}

function renderChart07(monthly) {
    const labels = monthly.map(m => m.month);
    const vols   = monthly.map(m => parseInt(m.transactions));
    const prices = monthly.map(m => parseFloat(m.avg_price));
    const n = prices.length;

    // ── Moving Averages ──
    function sma(data, period) {
        return data.map((_, i) =>
            i < period - 1 ? null :
            Math.round(data.slice(i - period + 1, i + 1).reduce((a,b) => a+b,0) / period)
        );
    }
    const ma3  = sma(prices, 3);   // 3-month fast MA
    const ma6  = sma(prices, 6);   // 6-month slow MA
    const ma12 = sma(prices, 12);  // 12-month trend MA

    // ── Bollinger Bands (20-period, 2 std dev) ──
    const period = 12;
    const upper = [], lower = [], middle = [];
    for (let i = 0; i < n; i++) {
        if (i < period - 1) { upper.push(null); lower.push(null); middle.push(null); continue; }
        const slice = prices.slice(i - period + 1, i + 1);
        const avg   = slice.reduce((a,b) => a+b,0) / period;
        const std   = Math.sqrt(slice.reduce((a,b) => a + Math.pow(b-avg,2), 0) / period);
        upper.push(Math.round(avg + 2 * std));
        lower.push(Math.round(avg - 2 * std));
        middle.push(Math.round(avg));
    }

    // ── Seasonal annotations: mark Q2 peaks and Q4 troughs ──
    const annotations = {};
    labels.forEach((label, i) => {
        const month = label.split('-')[1];
        if (month === '04' || month === '05') {
            annotations[`peak_${i}`] = {
                type: 'line', scaleID: 'x', value: i,
                borderColor: 'rgba(239,68,68,0.2)', borderWidth: 1, borderDash: [4,4],
                label: { content: 'Q2 Peak', enabled: i % 12 < 2, position: 'start',
                    backgroundColor: 'rgba(239,68,68,0.7)', color: '#fff', font: { size: 8 }, padding: 2 }
            };
        }
        if (month === '11' || month === '12') {
            annotations[`trough_${i}`] = {
                type: 'line', scaleID: 'x', value: i,
                borderColor: 'rgba(42,191,176,0.2)', borderWidth: 1, borderDash: [4,4],
                label: { content: 'Q4 Dip', enabled: i % 12 < 2, position: 'end',
                    backgroundColor: 'rgba(42,191,176,0.7)', color: '#fff', font: { size: 8 }, padding: 2 }
            };
        }
    });

    // ── Entry/Exit signal annotations ──
    // MA crossover: 3mo crosses above 6mo = BUY signal
    for (let i = 1; i < n; i++) {
        if (ma3[i] && ma6[i] && ma3[i-1] && ma6[i-1]) {
            if (ma3[i-1] < ma6[i-1] && ma3[i] >= ma6[i]) {
                annotations[`buy_${i}`] = {
                    type: 'point', scaleID: 'y1', xValue: i, yValue: prices[i],
                    backgroundColor: '#10B981', radius: 8, borderColor: '#fff', borderWidth: 2,
                    label: { content: '▲ BUY', enabled: true, position: 'top',
                        backgroundColor: 'rgba(16,185,129,0.9)', color: '#fff', font: { size: 9, weight: 'bold' }, padding: 3 }
                };
            }
            if (ma3[i-1] > ma6[i-1] && ma3[i] <= ma6[i]) {
                annotations[`sell_${i}`] = {
                    type: 'point', scaleID: 'y1', xValue: i, yValue: prices[i],
                    backgroundColor: '#EF4444', radius: 8, borderColor: '#fff', borderWidth: 2,
                    label: { content: '▼ SELL', enabled: true, position: 'bottom',
                        backgroundColor: 'rgba(239,68,68,0.9)', color: '#fff', font: { size: 9, weight: 'bold' }, padding: 3 }
                };
            }
        }
    }

    // ── Insight: detect current momentum ──
    const lastMA3 = ma3.filter(Boolean).slice(-1)[0];
    const lastMA6 = ma6.filter(Boolean).slice(-1)[0];
    const trend   = lastMA3 > lastMA6 ? '▲ BULLISH momentum' : '▼ BEARISH momentum';
    const bbWidth = upper.filter(Boolean).slice(-1)[0] - lower.filter(Boolean).slice(-1)[0];
    document.getElementById('insight07').textContent =
        `● ${trend} — 3mo MA ${lastMA3 > lastMA6 ? 'above' : 'below'} 6mo MA · BB width $${Math.round(bbWidth/1000)}K · Seasonality: Q2 peaks, Q4 troughs`;

    new Chart(document.getElementById('chart07'), {
        data: {
            labels,
            datasets: [
                // Volume bars
                {
                    type: 'bar', label: 'Monthly Volume', data: vols,
                    backgroundColor: 'rgba(139,92,246,0.2)', borderColor: 'rgba(139,92,246,0.4)',
                    borderWidth: 1, yAxisID: 'y2', order: 10,
                },
                // Bollinger Band upper/lower fill
                {
                    type: 'line', label: 'BB Upper', data: upper,
                    borderColor: 'rgba(201,168,76,0.3)', backgroundColor: 'rgba(201,168,76,0.06)',
                    borderWidth: 1, borderDash: [3,3], pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', fill: '+1', order: 5,
                },
                {
                    type: 'line', label: 'BB Lower', data: lower,
                    borderColor: 'rgba(201,168,76,0.3)', backgroundColor: 'rgba(201,168,76,0.06)',
                    borderWidth: 1, borderDash: [3,3], pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', fill: false, order: 5,
                },
                // BB Middle (20 SMA)
                {
                    type: 'line', label: 'BB Mid (12mo)', data: middle,
                    borderColor: 'rgba(201,168,76,0.5)', backgroundColor: 'transparent',
                    borderWidth: 1, borderDash: [2,2], pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', order: 4,
                },
                // 12-month MA
                {
                    type: 'line', label: '12mo MA', data: ma12,
                    borderColor: '#8B5CF6', backgroundColor: 'transparent',
                    borderWidth: 1.5, borderDash: [5,3], pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', order: 3,
                },
                // 6-month MA
                {
                    type: 'line', label: '6mo MA', data: ma6,
                    borderColor: '#E8823A', backgroundColor: 'transparent',
                    borderWidth: 2, pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', order: 2,
                },
                // 3-month MA
                {
                    type: 'line', label: '3mo MA', data: ma3,
                    borderColor: '#2ABFB0', backgroundColor: 'transparent',
                    borderWidth: 2, pointRadius: 0, tension: 0.3,
                    yAxisID: 'y1', order: 2,
                },
                // Raw price
                {
                    type: 'line', label: 'Avg Sale Price', data: prices,
                    borderColor: '#C9A84C', backgroundColor: 'transparent',
                    borderWidth: 1.5, pointRadius: 2, pointBackgroundColor: '#C9A84C',
                    tension: 0.2, yAxisID: 'y1', order: 1,
                },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', labels: { font: { size: 10 }, boxWidth: 20 } },
                annotation: { annotations },
                tooltip: {
                    callbacks: {
                        label: ctx => {
                            if (ctx.dataset.yAxisID === 'y2') return ` Volume: ${ctx.parsed.y.toLocaleString()}`;
                            return ` ${ctx.dataset.label}: ${FMT.price(ctx.parsed.y)}`;
                        }
                    }
                }
            },
            scales: {
                y1: { position: 'left', ticks: { callback: v => FMT.price(v) }, grid: { color: '#1B2D4F' } },
                y2: { position: 'right', grid: { display: false }, ticks: { callback: v => v.toLocaleString() } },
                x:  { grid: { color: '#1B2D4F' }, ticks: { maxTicksLimit: 18 } }
            }
        }
    });
}

loadData();

// Force Chart.js to recompute canvas size for print layout, then restore after
const PRINT_CHART_IDS = ['chart01','chart02','chart03','chart04','chart05','chart06','chart07'];
window.addEventListener('beforeprint', () => {
  PRINT_CHART_IDS.forEach(id => {
    const el = document.getElementById(id);
    const chart = el && Chart.getChart(el);
    if (chart) chart.resize();
  });
});
window.addEventListener('afterprint', () => {
  PRINT_CHART_IDS.forEach(id => {
    const el = document.getElementById(id);
    const chart = el && Chart.getChart(el);
    if (chart) chart.resize();
  });
});
