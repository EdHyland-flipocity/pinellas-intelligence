'use strict';

var rdPage = 1;
var rdPerPage = 15;

function fmtK(n) {
  var v = parseFloat(n) || 0;
  if (!v) return '-';
  if (v >= 1e9) return '$' + (v/1e9).toFixed(1) + 'B';
  if (v >= 1e6) return '$' + (v/1e6).toFixed(1) + 'M';
  return '$' + (v/1000).toFixed(0) + 'K';
}
function fmtNum(n) { return Math.round(parseFloat(n)||0).toLocaleString(); }
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function scoreClass(s) { return s>=80?'hot':s>=60?'warm':'mod'; }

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

function loadRadarSummary() {
  fetch('api/records.php?mode=summary')
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.success) return;
      var s = data.summary;
      document.getElementById('rd-total').textContent   = fmtNum(s.total);
      document.getElementById('rd-hot').textContent     = fmtNum(s.hot);
      document.getElementById('rd-warm').textContent    = fmtNum(s.warm);
      document.getElementById('rd-price').textContent   = fmtK(s.avg_price);
      document.getElementById('rd-hold').textContent    = (s.avg_hold_yrs||0)+'yr';
      document.getElementById('rd-premium').textContent = '+'+(s.avg_premium||0)+'%';
    });
}

function loadRadar(page) {
  page = page || 1;
  rdPage = page;
  var minScore = document.getElementById('rd-score').value;
  var ownType  = document.getElementById('rd-owntype').value;
  var tier     = document.getElementById('rd-tier').value.trim();
  var yrBought = document.getElementById('rd-yrbought').value;
  var city     = document.getElementById('rd-city').value.trim();

  var params = new URLSearchParams();
  params.set('min_score', minScore);
  if (ownType)  params.set('own_type', ownType);
  if (tier)     params.set('tier', tier);
  if (yrBought) params.set('yr_bought', yrBought);
  if (city)     params.set('city', city);
  params.set('page', page);
  params.set('per_page', rdPerPage);

  fetch('api/records.php?' + params.toString())
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.success) {
        document.getElementById('rd-info').textContent = 'Error: ' + (data.error || 'Unknown error');
        return;
      }
      document.getElementById('rd-info').textContent = fmtNum(data.total) + ' candidates';

      document.getElementById('rd-cards').innerHTML = data.records.map(function(r) {
        var sc   = scoreClass(parseInt(r.score));
        var yrs  = ((parseInt(r.days_held)||0)/365).toFixed(1);
        var prem = parseFloat(r.PremiumPaid)||0;
        var isOOS = r.MailState && r.MailState !== 'FL';
        var badges = '';
        if (r.is_llc_owner) badges += '<span class="badge llc">LLC</span>';
        if (r.Homestead === 'Y') badges += '<span class="badge homestead">Homestead</span>';
        if (isOOS) badges += '<span class="badge oos">OOS · ' + esc(r.MailState) + '</span>';
        if (r.WaterfrontYN === 'Y') badges += '<span class="badge waterfront">Waterfront</span>';

        return '<div class="radar-card ' + sc + '">' +
          '<div class="radar-card-header"><div>' +
          '<div class="radar-owner">' + esc(r.Grantee||'Unknown') + '</div>' +
          '<div class="radar-address">' + esc(r.SiteAddress||'') + ' - ' + esc(r.SiteCity||'') + '</div>' +
          '</div><div class="score-badge ' + sc + '">Score ' + r.score + '</div></div>' +
          '<div class="radar-metrics">' +
          '<div class="radar-metric"><div class="radar-metric-label">Peak Price</div><div class="radar-metric-val" style="color:var(--gold)">' + fmtK(r.Price) + '</div></div>' +
          '<div class="radar-metric"><div class="radar-metric-label">Premium</div><div class="radar-metric-val" style="color:var(--red)">' + (prem>0?'+'+prem.toFixed(0)+'%':'-') + '</div></div>' +
          '<div class="radar-metric"><div class="radar-metric-label">Hold</div><div class="radar-metric-val">' + yrs + 'yr</div></div>' +
          '</div><div class="radar-reasons">' + esc(r.score_reasons||'') + '</div>' +
          '<div class="badge-row">' + badges + '</div></div>';
      }).join('');

      renderPagination('rd-pages', data.total, rdPerPage, page, 'loadRadar');
    })
    .catch(function(e) {
      document.getElementById('rd-info').textContent = 'Request failed: ' + e.message;
    });
}

function clearRadar() {
  document.getElementById('rd-score').value    = '40';
  document.getElementById('rd-owntype').value  = '';
  document.getElementById('rd-tier').value     = '';
  document.getElementById('rd-yrbought').value = '';
  document.getElementById('rd-city').value     = '';
  loadRadar(1);
}

window.addEventListener('DOMContentLoaded', function() {
  loadRadarSummary();
  loadRadar(1);
});
