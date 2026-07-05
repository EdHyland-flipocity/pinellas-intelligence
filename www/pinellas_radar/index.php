<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pinellas Motivated Seller Radar</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="page-hero">
  <div class="hero-eyebrow">Pinellas County · Peak Buyers</div>
  <h1 class="hero-title">Motivated Seller <span>Radar</span></h1>
  <div class="hero-desc">Owners scored by motivation level based on hold time, premium paid, and ownership type</div>
</div>

<div class="kpi-strip">
  <div class="kpi-card"><div class="kpi-label">Candidates</div><div class="kpi-val teal" id="rd-total">—</div></div>
  <div class="kpi-card"><div class="kpi-label">HOT (80+)</div><div class="kpi-val red" id="rd-hot">—</div></div>
  <div class="kpi-card"><div class="kpi-label">WARM (60+)</div><div class="kpi-val amber" id="rd-warm">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Avg Price</div><div class="kpi-val gold" id="rd-price">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Avg Hold</div><div class="kpi-val violet" id="rd-hold">—</div></div>
  <div class="kpi-card"><div class="kpi-label">Avg Premium</div><div class="kpi-val red" id="rd-premium">—</div></div>
</div>

<div class="filter-card">
  <div class="filter-row">
    <div>
      <label class="filter-label">Min Heat Score</label>
      <select class="filter-input" id="rd-score">
        <option value="0">All Scores</option>
        <option value="40" selected>Moderate (40+)</option>
        <option value="60">Warm (60+)</option>
        <option value="80">Hot (80+)</option>
      </select>
    </div>
    <div>
      <label class="filter-label">Ownership Type</label>
      <select class="filter-input" id="rd-owntype">
        <option value="">All</option>
        <option value="llc">LLC / Investor</option>
        <option value="homestead">Homestead</option>
      </select>
    </div>
  </div>
  <div class="filter-row">
    <div>
      <label class="filter-label">Price Tier</label>
      <input type="text" class="filter-input" id="rd-tier" placeholder="e.g. Mid, Luxury...">
    </div>
    <div>
      <label class="filter-label">Year Bought</label>
      <input type="number" class="filter-input" id="rd-yrbought" placeholder="e.g. 2022" min="2000" max="2026">
    </div>
  </div>
  <label class="filter-label">City / Address</label>
  <input type="text" class="filter-input" id="rd-city" placeholder="Search city or address...">
  <div class="filter-actions">
    <button class="btn-apply" onclick="loadRadar(1)">Search</button>
    <button class="btn-clear" onclick="clearRadar()">Clear</button>
  </div>
</div>

<div class="page-info" id="rd-info"></div>
<div id="rd-cards"></div>
<div class="pagination" id="rd-pages"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
