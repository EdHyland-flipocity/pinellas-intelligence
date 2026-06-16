<?php
$pageTitle = 'Realtime Real Estate Tracker';
$dbName    = 'rt_realestate · llc_pinellis';
?>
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

    <!-- Portfolio Navigation -->
    <nav class="portfolio-nav">
        <span class="portfolio-nav-label">Portfolio</span>
        <a href="http://localhost:8080/realestate_tracker/" class="portfolio-nav-link active">
            <span class="nav-dot"></span>Pinellas &middot; LLC
        </a>
        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/stlucie/" class="portfolio-nav-link">
            <span class="nav-dot"></span>St. Lucie &middot; Single Family
        </a>
        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/hillsborough/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Hillsborough &middot; Property
        </a>
        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/sarasota/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Sarasota &middot; Parcel Sales
        </a>
        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/crossref/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Cross Reference
        </a>

        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/intelligence/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Market Intelligence
        </a>

        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/fliptracker/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Flip Velocity
        </a>

        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/brevard/" class="portfolio-nav-link">
            <span class="nav-dot"></span>Brevard &middot; Business
        </a>

        <div class="portfolio-nav-divider"></div>
        <a href="http://localhost:8080/charlotte/" class="portfolio-nav-link lime-active">
            <span class="nav-dot"></span>Charlotte Sales
        </a>
    </nav>

    <!-- Top Navigation -->
    <nav class="topnav">
        <div class="topnav-brand">
            <div class="brand-emblem"></div>
            <div class="brand-text">
                <span class="brand-title">Realtime Real Estate Tracker</span>
                <span class="brand-sub">Pinellas County &middot; LLC Portfolio Intelligence</span>
            </div>
        </div>
        <div class="topnav-meta">
            <div class="live-indicator">
                <div class="live-dot"></div>
                <span>Live</span>
            </div>
            <div class="topnav-timestamp" id="timestamp">00:00:00</div>
        </div>
    </nav>

    <!-- Hero -->
    <header class="page-hero">
        <div class="hero-eyebrow">LLC Property Intelligence</div>
        <h1 class="hero-title">Pinellas County <span>Property Portfolio</span></h1>
        <p class="hero-desc">Search &middot; Filter &middot; Analyze LLC-owned real estate holdings across Pinellas County tax districts</p>
    </header>

    <!-- Stats Bar -->
    <div class="stats-bar">
        <div class="stat-cell">
            <div class="stat-label">Total Records</div>
            <div class="stat-value loading" id="statTotal">—</div>
        </div>
        <div class="stat-cell">
            <div class="stat-label">Unique Owners</div>
            <div class="stat-value loading" id="statOwners">—</div>
        </div>
        <div class="stat-cell">
            <div class="stat-label">Tax Districts</div>
            <div class="stat-value loading" id="statDistricts">—</div>
        </div>
        <div class="stat-cell">
            <div class="stat-label">Property Types</div>
            <div class="stat-value loading" id="statPropTypes">—</div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Filter Panel -->
        <section class="filter-panel">
            <div class="filter-header">
                <span class="filter-header-icon">&#x2B21;</span>
                <span class="filter-header-text">Filter by LLC Name</span>
            </div>
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label" for="nameInput">Owner / Entity Name</label>
                    <div class="autocomplete-wrap">
                        <span class="input-icon">&#x25C8;</span>
                        <input type="text" id="nameInput" class="filter-input"
                            placeholder="Search LLC name… (e.g. A A C PROPERTY TRUST LLC)"
                            autocomplete="off" spellcheck="false">
                        <div class="autocomplete-dropdown" id="acDropdown"></div>
                    </div>
                </div>
                <div class="per-page-wrap">
                    <label class="filter-label" for="perPageSelect">Rows / Page</label>
                    <select id="perPageSelect" class="select-input">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" id="filterBtn">
                        <span>&#x2B21;</span> Search
                    </button>
                    <button class="btn btn-ghost" id="clearBtn">&#x2715; Clear</button>
                </div>
            </div>
        </section>

        <!-- Active name filter badge -->
        <div class="active-filter-bar" id="activeBadgeBar">
            <span class="filter-badge-label">Active Filter:</span>
            <div class="filter-badge">
                <span id="badgeName"></span>
                <span class="filter-badge-remove" id="badgeRemove" title="Remove filter">&#x00D7;</span>
            </div>
        </div>

        <!-- Active property use filter badge -->
        <div class="prop-use-badge-bar" id="propUseBadgeBar">
            <span class="filter-badge-label">Property Use Filter:</span>
            <div class="prop-use-badge">
                <span id="propUseBadgeName"></span>
                <span class="prop-use-badge-remove" id="propUseBadgeRemove" title="Remove filter">&#x00D7;</span>
            </div>
        </div>

        <!-- Results Panel -->
        <section class="results-panel" id="resultsPanel">
            <div class="results-header">
                <div class="results-count" id="resultsCount">Loading records…</div>
                <div class="results-sort-info">Double-click property type to filter &middot; Click headers to sort</div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-sort="Name">Owner / Entity Name <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="Parcel Number">Parcel Number <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="Address">Property Address <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="Property Use">Property Use <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="Tax Dist">Tax Dist <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="Last Deed">Last Deed <span class="sort-icon">&#x21C5;</span></th>
                            <th data-sort="source_table">Source <span class="sort-icon">&#x21C5;</span></th>
                            <th>Links</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody"></tbody>
                </table>
            </div>

            <div class="pagination-bar" id="paginationBar" style="display:none;">
                <div class="pagination-info" id="paginationInfo"></div>
                <div class="pagination-controls" id="paginationCtrls"></div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="app-footer">
        <span class="footer-text">Realtime Real Estate Tracker &mdash; Pinellas County LLC Portfolio Intelligence</span>
        <span class="footer-db"><?= htmlspecialchars($dbName) ?></span>
    </footer>

</div>
<script src="assets/js/app.js"></script>
</body>
</html>
