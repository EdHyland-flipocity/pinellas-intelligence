<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pinellas Sales Registry</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="page-hero">
  <div class="hero-eyebrow">Pinellas County · Florida</div>
  <h1 class="hero-title">Sales <span>Registry</span></h1>
  <div class="hero-desc">Search all recorded property sales by address, city, or property type</div>
</div>

<div class="filter-card">
  <div class="filter-row">
    <div>
      <label class="filter-label">Street Address</label>
      <input type="text" class="filter-input" id="sr-street" placeholder="Search street...">
    </div>
    <div>
      <label class="filter-label">City</label>
      <input type="text" class="filter-input" id="sr-city" placeholder="Search city...">
    </div>
  </div>
  <label class="filter-label">Property Type</label>
  <select class="filter-input" id="sr-landuse">
    <option value="">All Types</option>
    <option value="00">Vacant Residential</option>
    <option value="01">Single Family</option>
    <option value="02">Mobile Home</option>
    <option value="04">Condominium</option>
    <option value="08">Multi-Family</option>
    <option value="09">Multi-Family (10+ units)</option>
  </select>
  <div class="filter-actions">
    <button class="btn-apply" onclick="loadSalesRegistry(1)">Search</button>
    <button class="btn-clear" onclick="clearSalesRegistry()">Clear</button>
  </div>
</div>

<div class="page-info" id="sr-info"></div>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Grantor</th><th>Grantee</th><th>Address</th><th>City</th><th>Price</th><th>Date</th><th>Type</th></tr>
    </thead>
    <tbody id="sr-body"></tbody>
  </table>
</div>
<div class="pagination" id="sr-pages"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
