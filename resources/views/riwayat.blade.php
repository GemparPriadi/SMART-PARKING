<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">
        <i class="fas fa-table me-2"></i>Riwayat Parkiran
    </h3>
    <div style="width: 200px;">
        <select id="bulanSelect" class="form-select">
            <option value="">Semua Bulan</option>
        </select>
    </div>
</div>

<canvas id="riwayatChart" height="100"></canvas>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark text-start">
            <tr>
                <th>No</th>
                <th>Name</th>
                <th>UID</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody id="cardTableBody"></tbody>
    </table>
</div>

<script>
$(function () {
    const isAdmin = "{{ $role ?? '' }}" === 'admin';
    // untuk user kita gunakan endpoint web-protected: /api/riwayat/user
    const apiUrl = isAdmin ? '/api/riwayat' : '/api/riwayat/user';

    // ---- ambil data awal (untuk chart & table) ----
    $.getJSON(apiUrl, function (result) {
        if (!result.success) return;

        let data = result.data || [];
        let statusCount = { masuk: 0, keluar: 0, kendaran_parkir: 0 };
        let tanggalList = [];

        data.forEach(item => {
            if (statusCount[item.status] !== undefined) statusCount[item.status]++;
            if (item.created_at) tanggalList.push(new Date(item.created_at));
        });

        // isi tabel
        const tbody = $("#cardTableBody").empty();
        if (data.length === 0) {
            tbody.html(`<tr><td colspan="5" class="text-center text-muted">Tidak ada data</td></tr>`);
        } else {
            data.forEach((item, idx) => {
                const badge =
                    item.status === 'masuk'  ? 'success' :
                    item.status === 'keluar' ? 'danger'  : 'warning';
                tbody.append(`
                    <tr>
                        <td>${idx + 1}</td>
                        <td>${item.name ?? '-'}</td>
                        <td>${item.uid}</td>
                        <td><span class="badge bg-${badge}">${item.status}</span></td>
                        <td>${new Date(item.created_at).toLocaleString()}</td>
                    </tr>
                `);
            });
        }

        // generate opsi bulan
        if (tanggalList.length > 0) {
            tanggalList.sort((a,b) => a - b);
            let first = tanggalList[0], last = tanggalList[tanggalList.length-1];
            let cur = new Date(first.getFullYear(), first.getMonth(), 1);
            const bulanSelect = $("#bulanSelect").empty().append(`<option value="">Semua Bulan</option>`);
            while (cur <= last) {
                const val = `${cur.getFullYear()}-${String(cur.getMonth()+1).padStart(2,'0')}`;
                const lab = cur.toLocaleString('id-ID', { month: 'long', year: 'numeric' });
                bulanSelect.append(`<option value="${val}">${lab}</option>`);
                cur.setMonth(cur.getMonth()+1);
            }
        }

        // chart
        const ctx = document.getElementById('riwayatChart').getContext('2d');
        const riwayatChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Masuk', 'Keluar', 'Kendaraan Parkir'],
                datasets: [{
                    label: 'Jumlah',
                    data: [statusCount.masuk, statusCount.keluar, statusCount.kendaran_parkir],
                    backgroundColor: ['#28a745', '#dc3545', '#ffc107']
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });

        // filter by bulan -> panggil endpoint dengan query ?bulan=YYYY-MM
        $("#bulanSelect").on('change', function () {
            const b = $(this).val(); // "" atau YYYY-MM
            const url = b ? `${apiUrl}?bulan=${b}` : apiUrl;

            $.getJSON(url, function (res) {
                let d = res.data || [];
                let c = { masuk: 0, keluar: 0, kendaran_parkir: 0 };

                const tb = $("#cardTableBody").empty();
                if (d.length === 0) {
                    tb.html(`<tr><td colspan="5" class="text-center text-muted">Tidak ada data</td></tr>`);
                } else {
                    d.forEach((it, i) => {
                        if (c[it.status] !== undefined) c[it.status]++;
                        const badge =
                            it.status === 'masuk'  ? 'success' :
                            it.status === 'keluar' ? 'danger'  : 'warning';
                        tb.append(`
                            <tr>
                                <td>${i + 1}</td>
                                <td>${it.name ?? '-'}</td>
                                <td>${it.uid}</td>
                                <td><span class="badge bg-${badge}">${it.status}</span></td>
                                <td>${new Date(it.created_at).toLocaleString()}</td>
                            </tr>
                        `);
                    });
                }

                riwayatChart.data.datasets[0].data = [c.masuk, c.keluar, c.kendaran_parkir];
                riwayatChart.update();
            });
        });
    });
});
</script>
