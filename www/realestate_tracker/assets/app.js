/**
 * Realtime Real Estate Tracker — Main JS
 * LAMP Stack frontend logic
 */

'use strict';

/* ─── State ─── */
const State = {
    name:      '',
    page:      1,
    perPage:   25,
    sort:      'Name',
    dir:       'ASC',
    total:     0,
    pages:     0,
    loading:   false,
};

/* ─── DOM refs ─── */
const $ = id => document.getElementById(id);

const nameInput        = $('nameInput');
const acDropdown       = $('acDropdown');
const filterBtn        = $('filterBtn');
const clearBtn         = $('clearBtn');
const perPageSelect    = $('perPageSelect');
const activeBadgeBar   = $('activeBadgeBar');
const badgeName        = $('badgeName');
const badgeRemove      = $('badgeRemove');
const tableBody        = $('tableBody');
const resultsPanel     = $('resultsPanel');
const resultsCount     = $('resultsCount');
const paginationBar    = $('paginationBar');
const paginationInfo   = $('paginationInfo');
const paginationCtrls  = $('paginationCtrls');
const timestampEl      = $('timestamp');

/* ─── Stat cells ─── */
const statTotal     = $('statTotal');
const statOwners    = $('statOwners');
const statDistricts = $('statDistricts');
const statPropTypes = $('statPropTypes');

/* ─── Sortable column headers ─── */
const sortHeaders = document.querySelectorAll('[data-sort]');

/* ─────────────────────────────────────────────
   AUTOCOMPLETE
─────────────────────────────────────────────── */
let acNames    = [];
let acFiltered = [];
let acHighIdx  = -1;
let acTimer    = null;

async function fetchNames(q) {
    try {
        const res = await fetch(`api/names.php?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        return data.success ? data.names : [];
    } catch { return []; }
}

function renderDropdown(names, q) {
    acDropdown.innerHTML = '';
    if (!names.length) { acDropdown.classList.remove('open'); return; }

    const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');

    names.forEach((name, i) => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.innerHTML = name.replace(re, '<mark>$1</mark>');
        item.dataset.idx = i;

        item.addEventListener('mousedown', e => {
            e.preventDefault();
            selectName(name);
        });

        item.addEventListener('mouseover', () => {
            acHighIdx = i;
            highlightItem();
        });

        acDropdown.appendChild(item);
    });

    acDropdown.classList.add('open');
    acHighIdx = -1;
}

function highlightItem() {
    acDropdown.querySelectorAll('.autocomplete-item').forEach((el, i) => {
        el.classList.toggle('highlighted', i === acHighIdx);
    });
}

function selectName(name) {
    nameInput.value = name;
    acDropdown.classList.remove('open');
    acHighIdx = -1;
}

function closeDropdown() {
    acDropdown.classList.remove('open');
    acHighIdx = -1;
}

nameInput.addEventListener('input', () => {
    clearTimeout(acTimer);
    const q = nameInput.value.trim();
    if (!q) { closeDropdown(); return; }
    acTimer = setTimeout(async () => {
        acFiltered = await fetchNames(q);
        renderDropdown(acFiltered, q);
    }, 220);
});

nameInput.addEventListener('keydown', e => {
    const items = acDropdown.querySelectorAll('.autocomplete-item');
    if (!acDropdown.classList.contains('open')) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        acHighIdx = Math.min(acHighIdx + 1, items.length - 1);
        highlightItem();
        if (acHighIdx >= 0) nameInput.value = acFiltered[acHighIdx];
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        acHighIdx = Math.max(acHighIdx - 1, -1);
        highlightItem();
        if (acHighIdx >= 0) nameInput.value = acFiltered[acHighIdx];
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (acHighIdx >= 0 && acFiltered[acHighIdx]) {
            selectName(acFiltered[acHighIdx]);
        }
        applyFilter();
    } else if (e.key === 'Escape') {
        closeDropdown();
    }
});

nameInput.addEventListener('blur', () => {
    setTimeout(closeDropdown, 150);
});

/* ─────────────────────────────────────────────
   FILTER ACTIONS
─────────────────────────────────────────────── */
function applyFilter() {
    closeDropdown();
    const raw = nameInput.value.trim();
    State.name = raw;
    State.page = 1;

    if (raw) {
        badgeName.textContent = raw;
        activeBadgeBar.classList.add('visible');
    } else {
        activeBadgeBar.classList.remove('visible');
    }

    loadData();
    loadStats();
}

function clearFilter() {
    nameInput.value = '';
    State.name = '';
    State.page = 1;
    activeBadgeBar.classList.remove('visible');
    loadData();
    loadStats();
}

filterBtn.addEventListener('click', applyFilter);
clearBtn.addEventListener('click', clearFilter);
badgeRemove.addEventListener('click', clearFilter);

nameInput.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !acDropdown.classList.contains('open')) {
        applyFilter();
    }
});

perPageSelect.addEventListener('change', () => {
    State.perPage = parseInt(perPageSelect.value);
    State.page = 1;
    loadData();
});

/* ─────────────────────────────────────────────
   SORTING
─────────────────────────────────────────────── */
sortHeaders.forEach(th => {
    th.addEventListener('click', () => {
        const col = th.dataset.sort;
        if (State.sort === col) {
            State.dir = State.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
            State.sort = col;
            State.dir = 'ASC';
        }
        State.page = 1;
        updateSortUI();
        loadData();
    });
});

function updateSortUI() {
    sortHeaders.forEach(th => {
        const col = th.dataset.sort;
        const icon = th.querySelector('.sort-icon');
        th.classList.remove('sorted-asc', 'sorted-desc');
        if (col === State.sort) {
            th.classList.add(State.dir === 'ASC' ? 'sorted-asc' : 'sorted-desc');
            if (icon) icon.textContent = State.dir === 'ASC' ? '↑' : '↓';
        } else {
            if (icon) icon.textContent = '⇅';
        }
    });
}

/* ─────────────────────────────────────────────
   DATA FETCH
─────────────────────────────────────────────── */
async function loadData() {
    if (State.loading) return;
    State.loading = true;
    showLoading();

    const params = new URLSearchParams({
        name:     State.name,
        page:     State.page,
        per_page: State.perPage,
        sort:     State.sort,
        dir:      State.dir,
    });

    try {
        const res  = await fetch(`api/records.php?${params}`);
        const data = await res.json();

        if (!data.success) throw new Error('API error');

        State.total = data.total;
        State.pages = data.pages;

        renderTable(data.records);
        renderPagination();
        updateResultsCount(data.total, data.page, data.per_page);

    } catch (err) {
        showError();
        console.error(err);
    } finally {
        State.loading = false;
    }
}

async function loadStats() {
    const params = new URLSearchParams({ name: State.name });
    try {
        const res  = await fetch(`api/stats.php?${params}`);
        const data = await res.json();
        if (!data.success) return;

        const s = data.stats;
        animateCount(statTotal,     parseInt(s.total_records));
        animateCount(statOwners,    parseInt(s.unique_owners));
        animateCount(statDistricts, parseInt(s.tax_districts));
        animateCount(statPropTypes, parseInt(s.property_types));

    } catch { /* silent */ }
}

/* ─────────────────────────────────────────────
   RENDER
─────────────────────────────────────────────── */
function renderTable(records) {
    if (!records || records.length === 0) {
        tableBody.innerHTML = '';
        showEmpty();
        return;
    }

    tableBody.innerHTML = records.map(r => {
        const sourceClass = r.source_table === 'a_pinellis' ? 'a' : 'j';
        const sourceLabel = r.source_table === 'a_pinellis' ? 'A' : 'J';

        const parcelLink = r['Parcel URL']
            ? `<a href="${escHtml(r['Parcel URL'])}" target="_blank" rel="noopener" class="action-link parcel">⬡ Parcel</a>`
            : '<span style="color:var(--text-muted);font-size:10px;">—</span>';

        const deedLink = r['Deed URL']
            ? `<a href="${escHtml(r['Deed URL'])}" target="_blank" rel="noopener" class="action-link deed">📄 Deed</a>`
            : '';

        return `<tr>
            <td class="col-name">${escHtml(r['Name'] || '—')}</td>
            <td class="col-parcel">${escHtml(r['Parcel Number'] || '—')}</td>
            <td class="col-address">${escHtml(r['Address'] || '—')}</td>
            <td><span class="use-badge">${escHtml(r['Property Use'] || '—')}</span></td>
            <td>${escHtml(r['Tax Dist'] || '—')}</td>
            <td>${escHtml(r['Last Deed'] || '—')}</td>
            <td class="col-source"><span class="source-badge ${sourceClass}">${sourceLabel}</span></td>
            <td><div class="action-links">${parcelLink}${deedLink}</div></td>
        </tr>`;
    }).join('');

    resultsPanel.querySelector('.state-loading')?.remove();
    resultsPanel.querySelector('.state-empty')?.remove();
}

function showLoading() {
    tableBody.innerHTML = '';
    const existing = resultsPanel.querySelector('.state-loading, .state-empty');
    if (existing) existing.remove();

    const div = document.createElement('div');
    div.className = 'state-loading';
    div.innerHTML = `
        <div class="spinner"></div>
        <div class="state-title">Retrieving Records</div>
        <div class="state-desc">Querying the database…</div>
    `;
    tableBody.closest('.table-wrap').after(div);
}

function showEmpty() {
    const existing = resultsPanel.querySelector('.state-loading, .state-empty');
    if (existing) existing.remove();

    const div = document.createElement('div');
    div.className = 'state-empty';
    div.innerHTML = `
        <div class="state-icon">◈</div>
        <div class="state-title">No Records Found</div>
        <div class="state-desc">
            ${State.name
                ? `No properties are registered under <em>"${escHtml(State.name)}"</em>. Try a different name or clear the filter.`
                : 'Begin by searching for an LLC name above.'}
        </div>
    `;
    tableBody.closest('.table-wrap').after(div);
}

function showError() {
    tableBody.innerHTML = `
        <tr><td colspan="8" style="text-align:center;color:var(--accent-red);padding:32px;font-size:12px;">
            ⚠ Failed to load records. Check your database connection.
        </td></tr>`;
}

function updateResultsCount(total, page, perPage) {
    const from = total === 0 ? 0 : (page - 1) * perPage + 1;
    const to   = Math.min(page * perPage, total);
    resultsCount.innerHTML = `Showing <strong>${from}–${to}</strong> of <strong>${total.toLocaleString()}</strong> records`;
}

/* ─────────────────────────────────────────────
   PAGINATION
─────────────────────────────────────────────── */
function renderPagination() {
    const { page, pages, total, perPage } = State;
    if (total === 0) { paginationBar.style.display = 'none'; return; }
    paginationBar.style.display = '';

    const from = (page - 1) * perPage + 1;
    const to   = Math.min(page * perPage, total);
    paginationInfo.textContent = `Page ${page} of ${pages}`;

    paginationCtrls.innerHTML = '';

    const addBtn = (label, targetPage, isActive = false, disabled = false) => {
        const btn = document.createElement('button');
        btn.className = 'page-btn' + (isActive ? ' active' : '');
        btn.textContent = label;
        btn.disabled = disabled;
        btn.addEventListener('click', () => { State.page = targetPage; loadData(); });
        paginationCtrls.appendChild(btn);
    };

    const addEllipsis = () => {
        const span = document.createElement('span');
        span.className = 'page-ellipsis';
        span.textContent = '…';
        paginationCtrls.appendChild(span);
    };

    // Prev
    addBtn('‹', page - 1, false, page === 1);

    // Page numbers: show first, last, and window around current
    const window = 2;
    let shown = new Set();

    [1, pages].forEach(p => shown.add(p));
    for (let p = Math.max(1, page - window); p <= Math.min(pages, page + window); p++) shown.add(p);

    const sortedPages = [...shown].sort((a, b) => a - b);
    let prev = null;

    sortedPages.forEach(p => {
        if (prev !== null && p - prev > 1) addEllipsis();
        addBtn(p, p, p === page);
        prev = p;
    });

    // Next
    addBtn('›', page + 1, false, page === pages || pages === 0);
}

/* ─────────────────────────────────────────────
   UTILITIES
─────────────────────────────────────────────── */
function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function animateCount(el, target) {
    const start    = parseInt(el.textContent.replace(/\D/g, '')) || 0;
    const duration = 800;
    const step     = 16;
    const steps    = duration / step;
    const delta    = (target - start) / steps;
    let current    = start;
    let count      = 0;

    const timer = setInterval(() => {
        count++;
        current += delta;
        el.textContent = Math.round(count >= steps ? target : current).toLocaleString();
        if (count >= steps) clearInterval(timer);
    }, step);
}

function updateTimestamp() {
    const now = new Date();
    if (timestampEl) {
        timestampEl.textContent = now.toLocaleTimeString('en-US', {
            hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
}

/* ─────────────────────────────────────────────
   INIT
─────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    updateSortUI();
    loadData();
    loadStats();
    updateTimestamp();
    setInterval(updateTimestamp, 1000);
});
