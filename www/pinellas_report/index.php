<?php $pageTitle = 'Pinellas County · Post-Pandemic Market Analysis'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Montserrat:wght@300;400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">

    <!-- Top Nav -->
    <nav class="topnav">
        <div class="topnav-brand">
            <div class="brand-emblem">⬡</div>
            <div class="brand-text">
                <span class="brand-title">Pinellas County Market Analysis</span>
                <span class="brand-sub">152,416 Transactions · 2021–2026 · Institutional-Grade Intelligence</span>
            </div>
        </div>
        <div class="topnav-meta">
            <div class="live-indicator"><div class="live-dot"></div><span>Live</span></div>
            <div class="topnav-timestamp" id="timestamp">00:00:00</div>
        </div>
    </nav>

    <!-- Hero -->
    <header class="page-hero">
        <div class="hero-eyebrow">Pinellas County · Florida · Post-Pandemic Correction Analysis</div>
        <h1 class="hero-title">Post-Pandemic <span>Price Correction</span></h1>
        <p class="hero-desc">The complete Pinellas real estate market from the 2021 peak through the current rate correction — 152,416 transactions across St. Petersburg, Clearwater, and 13 municipalities — data no MLS publishes</p>
        <div class="hero-tags">
            <span class="hero-tag">152,416 TRANSACTIONS</span>
            <span class="hero-tag">118,901 UNIQUE PARCELS</span>
            <span class="hero-tag">2021–2026</span>
            <span class="hero-tag">15 CITIES</span>
            <span class="hero-tag">PROPRIETARY ANALYTICS</span>
        </div>
    </header>

    <!-- KPI Strip -->
    <div class="filter-card" style="max-width:400px;margin-bottom:16px;">
  <label class="filter-label" style="font-size:10px;text-transform:uppercase;letter-spacing:0.08em;color:var(--text3, #4A6080);margin-bottom:4px;display:block;">Property Type</label>
  <select class="filter-input" id="landUseFilter" onchange="loadData()" style="width:100%;background:var(--bg3,#0F1E35);border:1px solid var(--border,#1A2E4A);border-radius:6px;color:var(--text,#EDF2F7);padding:9px 12px;font-size:14px;">
    <option value="">All Property Types</option>
    <option value="01">Single Family</option>
    <option value="04">Condominium</option>
    <option value="02">Mobile Home</option>
    <option value="08">Multi-Family</option>
    <option value="00">Vacant Residential</option>
    <option value="09">Multi-Family (10+)</option>
  </select>
</div>
<div class="kpi-strip" id="kpiStrip">
        <div class="kpi-cell gold">
            <div class="kpi-label">Total Transactions</div>
            <div class="kpi-value" id="kpiTotal">—</div>
            <div class="kpi-sub">2021–2026 qualified sales</div>
        </div>
        <div class="kpi-cell red">
            <div class="kpi-label">Peak–Trough Price Drop</div>
            <div class="kpi-value" id="kpiDrop">—</div>
            <div class="kpi-sub">2021 peak → 2025 avg</div>
        </div>
        <div class="kpi-cell coral">
            <div class="kpi-label">Peak Avg Price</div>
            <div class="kpi-value" id="kpiPeak">—</div>
            <div class="kpi-sub" id="kpiPeakQtr">Peak quarter</div>
        </div>
        <div class="kpi-cell teal">
            <div class="kpi-label">Current Avg Price</div>
            <div class="kpi-value" id="kpiCurrent">—</div>
            <div class="kpi-sub">2025 average</div>
        </div>
        <div class="kpi-cell amber">
            <div class="kpi-label">Stress Signal 2025</div>
            <div class="kpi-value" id="kpiStress">—</div>
            <div class="kpi-sub">Unqualified deed ratio</div>
        </div>
        <div class="kpi-cell violet">
            <div class="kpi-label">Unique Parcels</div>
            <div class="kpi-value" id="kpiParcels">—</div>
            <div class="kpi-sub">Active in market 2021–2026</div>
        </div>
    </div>

    <!-- Chart 01: Quarterly Price + Volume with S/R overlays -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">01</div>
            <div class="chart-meta">
                <div class="chart-title">Quarterly Price & Volume — 2021 to 2026</div>
                <div class="chart-desc">Average qualified sale price (line) and transaction volume (bars) with support &amp; resistance levels overlaid — tracking the full post-pandemic correction cycle</div>
            </div>
            <div class="chart-insight" id="insight01">● Loading market data…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart01"></canvas></div>
    </div>

    <!-- Section 02: Technical Analysis S/R Panel -->
    <div class="sr-section">
        <div class="sr-header">
            <div class="chart-num">02</div>
            <div class="chart-meta">
                <div class="chart-title">Current Technical Position — Pinellas County Avg Sale Price</div>
                <div class="chart-desc">Derived from 6 years of price structure · Updated from 2024–2025 market data · Not published by any MLS</div>
            </div>
        </div>

        <div class="sr-body">
            <!-- Support Levels -->
            <div class="sr-col support-col">
                <div class="sr-col-title support">&#9650; Support Levels (Buy Zones)</div>
                <div class="sr-level s-major">
                    <div class="sr-dot support"></div>
                    <div class="sr-level-price">$385K</div>
                    <div class="sr-level-label">S4 · 2021 Q1 Market Entry — Historic Low</div>
                    <div class="sr-level-note">Post-COVID baseline — strongest multi-year support floor</div>
                </div>
                <div class="sr-level s-major">
                    <div class="sr-dot support"></div>
                    <div class="sr-level-price">$400K</div>
                    <div class="sr-level-label">S3 · 2021 Q2 Base — Early Recovery</div>
                    <div class="sr-level-note">3-quarter consolidation base — structural demand floor</div>
                </div>
                <div class="sr-level">
                    <div class="sr-dot support"></div>
                    <div class="sr-level-price">$483K</div>
                    <div class="sr-level-label">S2 · 2022 Q2 High / 2023 Base</div>
                    <div class="sr-level-note">Former resistance flipped support — tested and holding</div>
                </div>
                <div class="sr-level current">
                    <div class="sr-dot support pulse"></div>
                    <div class="sr-level-price">$510K</div>
                    <div class="sr-level-label">S1 · Current Primary Support</div>
                    <div class="sr-level-note">2025 Q1–Q2 floor — actively holding as support</div>
                </div>
            </div>

            <!-- Pivot Box -->
            <div class="sr-pivot-col">
                <div class="pivot-box">
                    <div class="pivot-title">2024 Annual Pivot Point</div>
                    <div class="pivot-main">$531K</div>
                    <div class="pivot-levels">
                        <div class="pivot-row r"><span class="pivot-key">R2</span><span class="pivot-val">$580K</span><span class="pivot-desc">Breakout target</span></div>
                        <div class="pivot-row r"><span class="pivot-key">R1</span><span class="pivot-val">$548K</span><span class="pivot-desc">First resistance</span></div>
                        <div class="pivot-row p"><span class="pivot-key">PP</span><span class="pivot-val">$531K</span><span class="pivot-desc">Pivot — current ceiling</span></div>
                        <div class="pivot-row s"><span class="pivot-key">S1</span><span class="pivot-val">$514K</span><span class="pivot-desc">First support</span></div>
                        <div class="pivot-row s"><span class="pivot-key">S2</span><span class="pivot-val">$483K</span><span class="pivot-desc">Second support</span></div>
                    </div>
                    <div class="pivot-signal"><span class="signal-dot ranging"></span>Current Bias: <strong>RANGING</strong> — price between S1 and PP</div>
                </div>

                <div class="pivot-action">
                    <div class="action-row buy">
                        <span class="action-icon">&#128994;</span>
                        <div>
                            <div class="action-label">Wholesale Target Entry</div>
                            <div class="action-val">Below $510K — deep value acquisition zone</div>
                        </div>
                    </div>
                    <div class="action-row hold">
                        <span class="action-icon">&#128993;</span>
                        <div>
                            <div class="action-label">Hold / Fair Value Zone</div>
                            <div class="action-val">$510K – $548K</div>
                        </div>
                    </div>
                    <div class="action-row caution">
                        <span class="action-icon">&#128992;</span>
                        <div>
                            <div class="action-label">Approaching Resistance</div>
                            <div class="action-val">$548K – $580K</div>
                        </div>
                    </div>
                    <div class="action-row sell">
                        <span class="action-icon">&#128308;</span>
                        <div>
                            <div class="action-label">Distribution / Take Profit</div>
                            <div class="action-val">Above $580K — resistance zone</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resistance Levels -->
            <div class="sr-col resist-col">
                <div class="sr-col-title resist">&#9660; Resistance Levels (Sell Zones)</div>
                <div class="sr-level current">
                    <div class="sr-dot resist pulse"></div>
                    <div class="sr-level-price">$545K</div>
                    <div class="sr-level-label">R1 · 2024 Q2 High — Pivot Zone</div>
                    <div class="sr-level-note">Peak price in dataset — now acting as ceiling</div>
                </div>
                <div class="sr-level s-major">
                    <div class="sr-dot resist"></div>
                    <div class="sr-level-price">$548K</div>
                    <div class="sr-level-label">R2 · 2024 Annual Peak ← TESTING NOW</div>
                    <div class="sr-level-note">Current primary resistance — 2025 price clustering here</div>
                </div>
                <div class="sr-level">
                    <div class="sr-dot resist target"></div>
                    <div class="sr-level-price">$580K</div>
                    <div class="sr-level-label">R3 · Projected Breakout Target</div>
                    <div class="sr-level-note">Next resistance if $548K breaks — bull case pivot</div>
                </div>
                <div class="sr-level s-major">
                    <div class="sr-dot resist"></div>
                    <div class="sr-level-price">$632K</div>
                    <div class="sr-level-label">R4 · 2021 Peak Average</div>
                    <div class="sr-level-note">All-time high avg — major long-term resistance target</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 03: Annual Price Trend -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">03</div>
            <div class="chart-meta">
                <div class="chart-title">Annual Market Summary — Price & Stress Index</div>
                <div class="chart-desc">Year-by-year average price with unqualified deed stress indicator — shows correction depth and market health</div>
            </div>
            <div class="chart-insight" id="insight02">● Loading…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart02"></canvas></div>
    </div>

    <!-- Chart 04: Price Tier Distribution -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">04</div>
            <div class="chart-meta">
                <div class="chart-title">Price Tier Distribution Shift — 2021 to 2025</div>
                <div class="chart-desc">How the composition of Pinellas sales changed by price band — luxury expansion vs affordable erosion</div>
            </div>
            <div class="chart-insight" id="insight03">● Loading…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart03"></canvas></div>
    </div>

    <!-- Chart 05: City Intelligence -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">05</div>
            <div class="chart-meta">
                <div class="chart-title">City Market Intelligence — Volume & Avg Price</div>
                <div class="chart-desc">Transaction volume and average price across Pinellas municipalities — which cities lead and which lag</div>
            </div>
            <div class="chart-insight" id="insight04">● Loading…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart04"></canvas></div>
    </div>

    <!-- Chart 06: Waterfront Premium -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">06</div>
            <div class="chart-meta">
                <div class="chart-title">Waterfront Premium Analysis — 2021 to 2025</div>
                <div class="chart-desc">Price differential between waterfront and non-waterfront properties — the Gulf Coast premium over time</div>
            </div>
            <div class="chart-insight" id="insight05">● Loading…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart05"></canvas></div>
    </div>

    <!-- Chart 07: Homestead vs Investor -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">07</div>
            <div class="chart-meta">
                <div class="chart-title">Homestead vs Investor Activity — 2021 to 2025</div>
                <div class="chart-desc">Owner-occupied vs non-homestead (investor/LLC) purchase share — institutional demand signal</div>
            </div>
            <div class="chart-insight" id="insight06">● Loading…</div>
        </div>
        <div class="chart-wrap"><canvas id="chart06"></canvas></div>
    </div>

    <!-- Chart 08: Monthly Recent Trend -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-num">08</div>
            <div class="chart-meta">
                <div class="chart-title">Monthly Velocity — 2023 to 2026</div>
                <div class="chart-desc">Month-by-month transaction count and average price — the most granular view of where the market is heading now</div>
            </div>
            <div class="chart-insight" id="insight07">● Loading…</div>
        </div>
        <div class="chart-wrap tall"><canvas id="chart07"></canvas></div>
    </div>

    <div class="findings-footer">
        <div class="findings-icon">◎</div>
        <div class="findings-text">Proprietary Findings — Not Available in Any MLS Report</div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@3.0.1/dist/chartjs-plugin-annotation.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
