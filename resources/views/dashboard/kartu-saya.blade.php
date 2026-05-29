<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0"><i class="fas fa-id-card me-2"></i>Kartu Saya</h3>
</div>

@if (!isset($kartu) || !$kartu)
  <div class="alert alert-warning">
    Kartu untuk akun <strong>{{ $user->email ?? '-' }}</strong> belum terhubung.
    Silakan hubungi admin untuk menambahkan kartu RFID Anda.
  </div>
@else
  <div class="row g-3">
    <div class="col-md-7">
      <div class="card shadow-sm border-0">
        <div class="card-body">
          <h5 class="card-title mb-3">Informasi Kartu</h5>

          <div class="mb-2">
            <small class="text-muted d-block">Nama</small>
            <div class="fw-semibold">{{ $kartu->name }}</div>
          </div>

          <div class="mb-2">
            <small class="text-muted d-block">Email</small>
            <div class="fw-semibold">{{ $kartu->email }}</div>
          </div>

          <div class="mb-3">
            <small class="text-muted d-block">UID</small>
            <div class="d-flex align-items-center gap-2">
              <code class="fs-5" id="uidText">{{ $kartu->uid }}</code>
              <button class="btn btn-sm btn-outline-secondary" id="btnCopyUid" title="Salin UID">
                <i class="fas fa-copy me-1"></i>Copy
              </button>
            </div>
          </div>

          <div class="mb-3">
            <small class="text-muted d-block">Status</small>
            @php
              // Catatan: di sistemmu, "disable = 1" berarti AKTIF
              $aktif = (int)($kartu->disable ?? 0) === 1;
            @endphp
            <span class="badge {{ $aktif ? 'bg-success' : 'bg-danger' }}">
              {{ $aktif ? 'Aktif' : 'Tidak aktif' }}
            </span>
          </div>

          <div class="text-muted">
            <small>Terdaftar sejak: {{ \Carbon\Carbon::parse($kartu->created_at)->format('d M Y H:i') }}</small>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-5">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title mb-3">Aksi Cepat</h5>
          <p class="text-muted mb-3">
            Kelola dan lihat aktivitas parkirmu dengan cepat lewat tombol di bawah ini.
          </p>

          <div class="d-grid gap-2 mt-auto">
            <a href="/?view=riwayat" class="btn btn-primary">
              <i class="fas fa-list me-2"></i>Lihat Riwayat Saya
            </a>

            <button class="btn btn-outline-primary" id="btnDownloadCsv">
              <i class="fas fa-download me-2"></i>Download Riwayat (CSV)
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    // Copy UID ke clipboard
    $(function () {
      $('#btnCopyUid').on('click', function () {
        const uid = $('#uidText').text().trim();
        navigator.clipboard.writeText(uid).then(() => {
          const btn = $('#btnCopyUid');
          const html = btn.html();
          btn.html('<i class="fas fa-check me-1"></i>Tersalin!');
          setTimeout(() => btn.html(html), 1200);
        });
      });

      // Download CSV (untuk user biasa, backend otomatis pakai UID miliknya)
      $('#btnDownloadCsv').on('click', function () {
        const params = new URLSearchParams();
        // opsi: tambahkan ?bulan=YYYY-MM kalau mau filter bulan tertentu
        // params.set('bulan','2025-08');

        let url = '/export/riwayat';
        if ([...params.keys()].length) url += `?${params.toString()}`;
        window.location.href = url;
      });
    });
  </script>
@endif
