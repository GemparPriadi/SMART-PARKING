<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="fas fa-table me-2"></i>Riwayat Parkiran</h3>

  <div class="d-flex gap-2 align-items-center">
    <!-- Filter bulan -->
    <div style="width: 220px;">
      <select id="bulanSelect" class="form-select">
        <option value="">Semua Bulan</option>
      </select>
    </div>

    <!-- Admin-only: filter UID (opsional, untuk CSV) -->
    @if (($role ?? '') === 'admin')
      <input id="uidFilter" class="form-control" placeholder="Filter UID (opsional)" style="width:220px">
    @endif

    <!-- Tombol download -->
    <button id="btnDownloadCsv" class="btn btn-outline-primary">
      <i class="fas fa-download me-1"></i> Download CSV
    </button>
  </div>
</div>

<canvas id="riwayatChart" height="100"></canvas>

<!-- libs -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
  th.can-sort { cursor: pointer; user-select: none; }
  th.can-sort .sort-ind { font-size: .85em; opacity:.7; margin-left:.35rem; }
</style>

<div class="table-responsive mt-3">
  <table class="table table-bordered table-striped align-middle">
    <thead class="table-dark text-start">
      <tr>
        <th style="width:70px">No</th>
        <th class="can-sort" data-sort-key="name">Name <span class="sort-ind"></span></th>
        <th class="can-sort" data-sort-key="uid">UID <span class="sort-ind"></span></th>
        <th class="can-sort" data-sort-key="status">Status <span class="sort-ind"></span></th>
        <th class="can-sort" data-sort-key="durasi">Durasi <span class="sort-ind"></span></th>
        <th class="can-sort" data-sort-key="date">Date <span class="sort-ind"></span></th>
      </tr>
    </thead>
    <tbody id="cardTableBody"></tbody>
  </table>
</div>

<script>
$(function () {
  const isAdmin = "{{ $role ?? '' }}" === 'admin';
  const userUid = "{{ $uid ?? '' }}";

  // 🚫 User tanpa kartu: jangan fetch API
  if (!isAdmin && !userUid) {
    $("#cardTableBody").html(`
      <tr>
        <td colspan="6" class="text-center text-muted">
          Akun Anda belum terhubung dengan kartu RFID. Silakan hubungi admin untuk menautkan kartu.
        </td>
      </tr>
    `);
    $("#bulanSelect, #btnDownloadCsv").prop("disabled", true);
    return;
  }

  // Admin → boleh tarik semua (pakai all=1)
  // User → hanya UID sendiri (pakai scope=user, aman di server)
  const baseApi = isAdmin ? '/api/riwayat?all=1' : `/api/riwayat/${userUid}?scope=user`;

  // ===== State data & sorting =====
  let originalData = [];
  let currentData  = [];
  const sortState  = { key:null, dir:null }; // dir: 'asc'|'desc'|null

  const DUR_MIN_TO_SEC = 60;

  function durasiSeconds(item) {
    if (item.durasi_detik != null) return Number(item.durasi_detik);
    if (item.durasi_menit != null) return Number(item.durasi_menit) * DUR_MIN_TO_SEC;
    return null; // artinya '-' (tidak ada)
  }

  function formatDurasi(item) {
    if (item.status !== 'keluar') return '-';
    if (item.durasi_detik != null) {
      const d = Number(item.durasi_detik);
      const h = Math.floor(d/3600), m = Math.floor((d%3600)/60), s = d%60;
      return (h ? `${h}j ` : '') + `${m}m ${s}d`;
    }
    if (item.durasi_menit != null) {
      const m = Number(item.durasi_menit);
      return `${Math.floor(m/60)}j ${m%60}m`;
    }
    return '-';
  }

  function cmp(a, b) { return a < b ? -1 : a > b ? 1 : 0; }

  function getSortValue(item, key) {
    switch (key) {
      case 'name':   return (item.name ?? '').toString().toLowerCase();
      case 'uid':    return (item.uid  ?? '').toString().toLowerCase();
      case 'status': return (item.status ?? '').toString().toLowerCase();
      case 'durasi': {
        const s = durasiSeconds(item);
        return s == null ? Number.POSITIVE_INFINITY : s; // '-' taruh di akhir saat ASC
      }
      case 'date':   return new Date(item.created_at).getTime() || 0;
      default:       return '';
    }
  }

  function applySort(data) {
    if (!sortState.key || !sortState.dir) return data.slice(); // no sort
    const k = sortState.key, d = sortState.dir;
    const arr = data.slice().sort((A, B) => {
      const a = getSortValue(A, k), b = getSortValue(B, k);
      const c = (typeof a === 'string' && typeof b === 'string')
        ? a.localeCompare(b)
        : cmp(a, b);
      return d === 'asc' ? c : -c;
    });
    return arr;
  }

  function updateSortIndicators() {
    $('th.can-sort .sort-ind').text('');
    if (!sortState.key || !sortState.dir) return;
    const icon = sortState.dir === 'asc' ? '▲' : '▼';
    $(`th.can-sort[data-sort-key="${sortState.key}"] .sort-ind`).text(icon);
  }

  function renderTable(data) {
    const tbody = $("#cardTableBody").empty();
    if (!data || data.length === 0) {
      tbody.html(`<tr><td colspan="6" class="text-center text-muted">Tidak ada data</td></tr>`);
      return;
    }
    data.forEach((item, idx) => {
      const badge =
        item.status === 'masuk'  ? 'success' :
        item.status === 'keluar' ? 'danger'  : 'warning';
      const durasi = formatDurasi(item);
      tbody.append(`
        <tr>
          <td>${idx + 1}</td>
          <td>${item.name ?? '-'}</td>
          <td>${item.uid}</td>
          <td><span class="badge bg-${badge}">${item.status}</span></td>
          <td>${durasi}</td>
          <td>${new Date(item.created_at).toLocaleString()}</td>
        </tr>
      `);
    });
  }

  function setData(newData) {
    originalData = newData.slice(); // simpan urutan asli untuk reset
    currentData  = applySort(originalData);
    renderTable(currentData);
    updateSortIndicators();
  }

  // Klik header -> 3 state: ASC -> DESC -> RESET
  $('thead').on('click', 'th.can-sort', function () {
    const key = $(this).data('sortKey');
    if (sortState.key !== key) {
      sortState.key = key; sortState.dir = 'asc';    // 1x klik
    } else if (sortState.dir === 'asc') {
      sortState.dir = 'desc';                        // 2x klik
    } else if (sortState.dir === 'desc') {
      sortState.key = null; sortState.dir = null;    // 3x klik -> reset
    } else {
      sortState.dir = 'asc';
    }
    currentData = applySort(originalData);
    renderTable(currentData);
    updateSortIndicators();
  });

  function fillMonthOptions(allDates) {
    if (!allDates.length) return;
    allDates.sort((a,b) => a - b);
    let first = allDates[0], last = allDates[allDates.length - 1];
    let cur = new Date(first.getFullYear(), first.getMonth(), 1);

    const bulanSelect = $("#bulanSelect").empty().append(`<option value="">Semua Bulan</option>`);
    while (cur <= last) {
      const val = `${cur.getFullYear()}-${String(cur.getMonth()+1).padStart(2,'0')}`;
      const lab = cur.toLocaleString('id-ID', { month: 'long', year: 'numeric' });
      bulanSelect.append(`<option value="${val}">${lab}</option>`);
      cur.setMonth(cur.getMonth()+1);
    }
  }

  function countStats(data) {
    const counts = { masuk: 0, keluar: 0 };
    let dates = [];
    if (Array.isArray(data)) {
      data.forEach(item => {
        if (counts[item.status] !== undefined) counts[item.status]++;
        if (item.created_at) dates.push(new Date(item.created_at));
      });
    }
    return { counts, dates };
  }

  // ---- Load awal
  $.getJSON(baseApi, function (result) {
    if (!result.success) { setData([]); return; }

    const data = result.data || [];
    const { counts, dates } = countStats(data);

    setData(data);                // render + siap sorting
    fillMonthOptions(dates);

    const ctx = document.getElementById('riwayatChart').getContext('2d');
    const riwayatChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Masuk', 'Keluar'],
        datasets: [{
          label: 'Jumlah',
          data: [counts.masuk, counts.keluar],
          backgroundColor: ['#28a745', '#dc3545']
        }]
      },
      options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // ---- Filter bulan (ambil data baru, reset urutan asli, pertahankan sort aktif)
    $("#bulanSelect").on('change', function () {
      const b = $(this).val();
      const sep = baseApi.includes('?') ? '&' : '?';
      const url = b ? `${baseApi}${sep}bulan=${b}` : baseApi;

      $.getJSON(url, function (res) {
        const d = res.data || [];
        const { counts: c2 } = countStats(d);

        setData(d);
        riwayatChart.data.datasets[0].data = [c2.masuk, c2.keluar];
        riwayatChart.update();
      });
    });

    // ---- Download CSV (admin bisa tambah filter UID opsional)
    $('#btnDownloadCsv').on('click', function () {
      const bulan = $('#bulanSelect').val() || '';
      let url = '/export/riwayat';

      const params = new URLSearchParams();
      if (bulan) params.set('bulan', bulan);

      if (isAdmin) {
        const uid = ($('#uidFilter').val() || '').trim();
        if (uid) params.set('uid', uid);
      }
      const qs = params.toString();
      if (qs) url += `?${qs}`;

      window.location.href = url; // trigger download
    });
  });
});
</script>
