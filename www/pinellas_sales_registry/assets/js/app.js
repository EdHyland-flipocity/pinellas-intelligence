'use strict';

var srPage = 1;
var srPerPage = 25;

var LAND_USE_LABELS = {
  '00': 'Vacant Residential', '01': 'Single Family', '02': 'Mobile Home',
  '04': 'Condominium', '08': 'Multi-Family', '09': 'Multi-Family (10+)'
};

function fmtK(n) {
  var v = parseFloat(n) || 0;
  if (!v) return '-';
  if (v >= 1e9) return '$' + (v/1e9).toFixed(1) + 'B';
  if (v >= 1e6) return '$' + (v/1e6).toFixed(1) + 'M';
  return '$' + (v/1000).toFixed(0) + 'K';
}
function fmtNum(n) { return Math.round(parseFloat(n)||0).toLocaleString(); }
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function renderPagination(elId, total, perPage, current, callbackName) {
  var el = document.getElementById(elId);
  if (!el) return;
  var pages = Math.ceil(total / perPage);
  if (pages <= 1) { el.innerHTML = ''; return; }
  var html = '<div class="page-info">Page ' + current + ' of ' + pages + ' - ' + fmtNum(total) + ' records</div>';
  html += '<div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:center;margin-top:6px">';
  if (current > 1) html += '<button class="page-btn" onclick="' + callbackName + '(' + (current-1) + ')">prev</button>';
  for (var p = Math.max(1, current-2); p <= Math.min(pages, current+2); p++) {
    html += '<button class="page-btn' + (p===current?' active':'') + '" onclick="' + callbackName + '(' + p + ')">' + p + '</button>';
  }
  if (current < pages) html += '<button class="page-btn" onclick="' + callbackName + '(' + (current+1) + ')">next</button>';
  html += '</div>';
  el.innerHTML = html;
}

function loadSalesRegistry(page) {
  page = page || 1;
  srPage = page;
  var street   = document.getElementById('sr-street').value.trim();
  var city     = document.getElementById('sr-city').value.trim();
  var landUse  = document.getElementById('sr-landuse').value;

  var params = new URLSearchParams();
  if (street)  params.set('street', street);
  if (city)    params.set('city', city);
  if (landUse) params.set('land_use', landUse);
  params.set('page', page);
  params.set('per_page', srPerPage);

  fetch('api/records.php?' + params.toString())
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.success) {
        document.getElementById('sr-info').textContent = 'Error: ' + (data.error || 'Unknown error');
        return;
      }
      document.getElementById('sr-info').textContent = fmtNum(data.total) + ' records';
      document.getElementById('sr-body').innerHTML = data.records.map(function(r) {
        return '<tr>' +
          '<td>' + esc(r.Grantor||'-') + '</td>' +
          '<td>' + esc(r.Grantee||'-') + '</td>' +
          '<td>' + esc(r.SiteAddress||'-') + '</td>' +
          '<td>' + esc(r.SiteCity||'-') + '</td>' +
          '<td style="color:var(--gold)">' + fmtK(r.Price) + '</td>' +
          '<td style="color:var(--text2)">' + String(r.SaleDate||'').substring(0,10) + '</td>' +
          '<td style="font-size:10px;color:var(--text3)">' + esc(LAND_USE_LABELS[r.LandUseCd] || r.PropertyUse || '-') + '</td>' +
          '</tr>';
      }).join('');
      renderPagination('sr-pages', data.total, srPerPage, page, 'loadSalesRegistry');
    })
    .catch(function(e) {
      document.getElementById('sr-info').textContent = 'Request failed: ' + e.message;
    });
}

function clearSalesRegistry() {
  document.getElementById('sr-street').value = '';
  document.getElementById('sr-city').value = '';
  document.getElementById('sr-landuse').value = '';
  loadSalesRegistry(1);
}

window.addEventListener('DOMContentLoaded', function() {
  loadSalesRegistry(1);
});
