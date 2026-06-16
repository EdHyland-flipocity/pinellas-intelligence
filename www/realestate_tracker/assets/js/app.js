'use strict';

const State = {
    name: '', propUse: '', page: 1, perPage: 25, sort: 'Name', dir: 'ASC',
    total: 0, pages: 0, loading: false,
};

const $ = id => document.getElementById(id);
const nameInput        = $('nameInput');
const acDropdown       = $('acDropdown');
const filterBtn        = $('filterBtn');
const clearBtn         = $('clearBtn');
const perPageSelect    = $('perPageSelect');
const activeBadgeBar   = $('activeBadgeBar');
const badgeName        = $('badgeName');
const badgeRemove      = $('badgeRemove');
const propUseBadgeBar  = $('propUseBadgeBar');
const propUseBadgeName = $('propUseBadgeName');
const propUseBadgeRemove = $('propUseBadgeRemove');
const tableBody        = $('tableBody');
const resultsPanel     = $('resultsPanel');
const resultsCount     = $('resultsCount');
const paginationBar    = $('paginationBar');
const paginationInfo   = $('paginationInfo');
const paginationCtrls  = $('paginationCtrls');
const timestampEl      = $('timestamp');
const statTotal        = $('statTotal');
const statOwners       = $('statOwners');
const statDistricts    = $('statDistricts');
const statPropTypes    = $('statPropTypes');
const sortHeaders      = document.querySelectorAll('[data-sort]');

let acFiltered = [], acHighIdx = -1, acTimer = null;

async function fetchNames(q) {
    try {
        const res = await fetch('api/names.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        return data.success ? data.names : [];
    } catch { return []; }
}

function renderDropdown(names, q) {
    acDropdown.innerHTML = '';
    if (!names.length) { acDropdown.classList.remove('open'); return; }
    const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    names.forEach((name, i) => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.innerHTML = name.replace(re, '<mark>$1</mark>');
        item.addEventListener('mousedown', e => { e.preventDefault(); selectName(name); });
        item.addEventListener('mouseover', () => { acHighIdx = i; highlightItem(); });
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
    if (e.key === 'ArrowDown' && acDropdown.classList.contains('open')) {
        e.preventDefault();
        acHighIdx = Math.min(acHighIdx + 1, acDropdown.querySelectorAll('.autocomplete-item').length - 1);
        highlightItem();
        if (acHighIdx >= 0) nameInput.value = acFiltered[acHighIdx];
    } else if (e.key === 'ArrowUp' && acDropdown.classList.contains('open')) {
        e.preventDefault();
        acHighIdx = Math.max(acHighIdx - 1, -1);
        highlightItem();
        if (acHighIdx >= 0) nameInput.value = acFiltered[acHighIdx];
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (acDropdown.classList.contains('open') && acHighIdx >= 0 && acFiltered[acHighIdx]) {
            selectName(acFiltered[acHighIdx]);
        }
        applyFilter();
    } else if (e.key === 'Escape') {
        closeDropdown();
    }
});

nameInput.addEventListener('blur', () => { setTimeout(closeDropdown, 150); });

function applyFilter() {
    closeDropdown();
    State.name = nameInput.value.trim();
    State.page = 1;
    activeBadgeBar.classList.toggle('visible', !!State.name);
    if (State.name) badgeName.textContent = State.name;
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

function applyPropUseFilter(value) {
    if (State.propUse === value) {
        clearPropUseFilter();
        return;
    }
    State.propUse = value;
    State.page = 1;
    propUseBadgeName.textContent = value;
    propUseBadgeBar.classList.add('visible');
    loadData();
    loadStats();
}

function clearPropUseFilter() {
    State.propUse = '';
    State.page = 1;
    propUseBadgeBar.classList.remove('visible');
    document.querySelectorAll('.use-badge.active-filter').forEach(el => el.classList.remove('active-filter'));
    loadData();
    loadStats();
}

filterBtn.addEventListener('click', applyFilter);
clearBtn.addEventListener('click', clearFilter);
badgeRemove.addEventListener('click', clearFilter);
propUseBadgeRemove.addEventListener('click', clearPropUseFilter);

perPageSelect.addEventListener('change', () => {
    State.perPage = parseInt(perPageSelect.value);
    State.page = 1;
    loadData();
});

sortHeaders.forEach(th => {
    th.addEventListener('click', () => {
        const col = th.dataset.sort;
        State.sort = col === State.sort ? State.sort : col;
        State.dir  = col === State.sort && th.classList.contains('sorted-asc') ? 'DESC' : 'ASC';
        if (col !== State.sort) State.dir = 'ASC';
        State.sort = col;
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

async function loadData() {
    if (State.loading) return;
    State.loading = true;
    showLoading();
    const params = new URLSearchParams({
        name: State.name, prop_use: State.propUse, page: State.page,
        per_page: State.perPage, sort: State.sort, dir: State.dir,
    });
    try {
        const res = await fetch('api/records.php?' + params);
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
    try {
        const params = new URLSearchParams({ name: State.name, prop_use: State.propUse });
        const res  = await fetch('api/stats.php?' + params);
        const data = await res.json();
        if (!data.success) return;
        const s = data.stats;
        animateCount(statTotal,     parseInt(s.total_records));
        animateCount(statOwners,    parseInt(s.unique_owners));
        animateCount(statDistricts, parseInt(s.tax_districts));
        animateCount(statPropTypes, parseInt(s.property_types));
    } catch(e) { console.error(e); }
}

function renderTable(records) {
    if (!records || !records.length) { tableBody.innerHTML = ''; showEmpty(); return; }
    const ex = resultsPanel.querySelector('.state-loading, .state-empty');
    if (ex) ex.remove();

    tableBody.innerHTML = records.map(r => {
        const sc = r.source_table === 'a_pinellis' ? 'a' :
                   r.source_table === 'j_pinellis' ? 'j' :
                   r.source_table === 'g_pinellis' ? 'g' : 'p';
        const sl = r.source_table === 'a_pinellis' ? 'A' :
                   r.source_table === 'j_pinellis' ? 'J' :
                   r.source_table === 'g_pinellis' ? 'G' : 'P';
        const isActive = State.propUse === r['Property Use'] ? ' active-filter' : '';
        const parcelLink = r['Parcel URL']
            ? '<a href="' + escHtml(r['Parcel URL']) + '" target="_blank" rel="noopener" class="action-link parcel">⬡ Parcel</a>'
            : '<span style="color:var(--text-muted);font-size:10px;">—</span>';
        const deedLink = r['Deed URL']
            ? '<a href="' + escHtml(r['Deed URL']) + '" target="_blank" rel="noopener" class="action-link deed">📄 Deed</a>'
            : '';
        return '<tr>' +
            '<td class="col-name">'   + escHtml(r['Name'] || '—') + '</td>' +
            '<td class="col-parcel">' + escHtml(r['Parcel Number'] || '—') + '</td>' +
            '<td class="col-address">'+ escHtml(r['Address'] || '—') + '</td>' +
            '<td><span class="use-badge' + isActive + '" title="Double-click to filter by this property type">' + escHtml(r['Property Use'] || '—') + '</span></td>' +
            '<td>' + escHtml(r['Tax Dist'] || '—') + '</td>' +
            '<td>' + escHtml(r['Last Deed'] || '—') + '</td>' +
            '<td class="col-source"><span class="source-badge ' + sc + '">' + sl + '</span></td>' +
            '<td><div class="action-links">' + parcelLink + deedLink + '</div></td>' +
            '</tr>';
    }).join('');

    // Wire up double-click on property use badges
    tableBody.querySelectorAll('.use-badge').forEach(badge => {
        badge.addEventListener('dblclick', () => {
            applyPropUseFilter(badge.textContent.trim());
        });
    });
}

function showLoading() {
    tableBody.innerHTML = '';
    const ex = resultsPanel.querySelector('.state-loading, .state-empty');
    if (ex) ex.remove();
    const div = document.createElement('div');
    div.className = 'state-loading';
    div.innerHTML = '<div class="spinner"></div><div class="state-title">Retrieving Records</div><div class="state-desc">Querying the database…</div>';
    tableBody.closest('.table-wrap').after(div);
}

function showEmpty() {
    const ex = resultsPanel.querySelector('.state-loading, .state-empty');
    if (ex) ex.remove();
    const div = document.createElement('div');
    div.className = 'state-empty';
    div.innerHTML = '<div class="state-icon">◈</div><div class="state-title">No Records Found</div><div class="state-desc">' +
        (State.name || State.propUse ? 'No properties match the current filters.' : 'Begin by searching for an LLC name above.') +
        '</div>';
    tableBody.closest('.table-wrap').after(div);
}

function showError() {
    tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--accent-red);padding:32px;font-size:12px;">⚠ Failed to load records.</td></tr>';
}

function updateResultsCount(total, page, perPage) {
    const from = total === 0 ? 0 : (page - 1) * perPage + 1;
    const to   = Math.min(page * perPage, total);
    resultsCount.innerHTML = 'Showing <strong>' + from + '–' + to + '</strong> of <strong>' + total.toLocaleString() + '</strong> records';
}

function renderPagination() {
    if (State.total === 0) { paginationBar.style.display = 'none'; return; }
    paginationBar.style.display = '';
    paginationInfo.textContent = 'Page ' + State.page + ' of ' + State.pages;
    paginationCtrls.innerHTML = '';
    const addBtn = (label, targetPage, isActive, disabled) => {
        const btn = document.createElement('button');
        btn.className = 'page-btn' + (isActive ? ' active' : '');
        btn.textContent = label;
        btn.disabled = !!disabled;
        btn.addEventListener('click', () => { State.page = targetPage; loadData(); });
        paginationCtrls.appendChild(btn);
    };
    const addEllipsis = () => {
        const span = document.createElement('span');
        span.className = 'page-ellipsis';
        span.textContent = '…';
        paginationCtrls.appendChild(span);
    };
    addBtn('‹', State.page - 1, false, State.page === 1);
    let shown = new Set([1, State.pages]);
    for (let p = Math.max(1, State.page - 2); p <= Math.min(State.pages, State.page + 2); p++) shown.add(p);
    let prev = null;
    [...shown].sort((a,b) => a-b).forEach(p => {
        if (prev !== null && p - prev > 1) addEllipsis();
        addBtn(p, p, p === State.page, false);
        prev = p;
    });
    addBtn('›', State.page + 1, false, State.page === State.pages || State.pages === 0);
}

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function animateCount(el, target) {
    const start = parseInt(el.textContent.replace(/\D/g,'')) || 0;
    const steps = 50, duration = 800, delta = (target - start) / steps;
    let current = start, count = 0;
    const timer = setInterval(() => {
        count++;
        current += delta;
        el.textContent = Math.round(count >= steps ? target : current).toLocaleString();
        if (count >= steps) clearInterval(timer);
    }, duration / steps);
}

function updateTimestamp() {
    if (timestampEl) {
        timestampEl.textContent = new Date().toLocaleTimeString('en-US', {
            hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateSortUI();
    loadData();
    loadStats();
    updateTimestamp();
    setInterval(updateTimestamp, 1000);
});
