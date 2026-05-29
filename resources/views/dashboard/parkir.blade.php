<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="fas fa-table me-2"></i>Slot Parkiran</h3>

</div>
<style>
    #digitalClock {
        background-color: #000000FF;
        /* Bootstrap green */
        color: white;
        padding: 6px 12px;
        border-radius: 8px;
    }
</style>

<table class="table table-bordered table-striped align-middle ">
    <thead class="table-dark text-start">
        <tr>
            <th width="50" class="bg-blue-dark">No</th>
            <th width="280" class="bg-blue-dark">Selot</th>
            <th class="bg-blue-dark">Hari</th>
            <th class="bg-blue-dark">Jam</th>
        </tr>
    </thead>
    <tbody>
    </tbody>
</table>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
    function updateClock() {
        const now = new Date();
        const jam = now.getHours().toString().padStart(2, '0');
        const menit = now.getMinutes().toString().padStart(2, '0');
        const detik = now.getSeconds().toString().padStart(2, '0');
        const waktu = `${jam}:${menit}:${detik}`;
        $('#clockTime').text(waktu);
    }

    setInterval(updateClock, 1000); // Update setiap detik
    updateClock(); // Panggil pertama kali

    $(document).ready(function () {
        loadData();
        setInterval(loadData, 1000);
    });

    function loadData() {
        const apiBaseUrl = `${window.location.protocol}//${window.location.hostname}:8000/api`;
        $.ajax({
            url: apiBaseUrl + '/parkiran',
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.status && res.data.length > 0) {
                    let html = '';
                    res.data.forEach((item, index) => {
                        const created = new Date(item.updated_at);
                        const hari = created.toLocaleDateString('id-ID', { weekday: 'long' });
                        const jam = created.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

                        const statusText = item.status ? 'Terisi' : 'Kosong';
                        const statusBadge = item.status ? 'danger' : 'success'; // bootstrap color

                        html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.selot.toUpperCase()}</td>
                            <td><span class="badge bg-${statusBadge}">${statusText}</span></td>
                            <td>${hari}, ${jam}</td>
                        </tr>
                    `;
                    });
                    $('tbody').html(html);
                } else {
                    $('tbody').html(`<tr><td colspan="4">Belum ada data parkiran.</td></tr>`);
                }
            },
            error: function (xhr) {
                console.error('Gagal ambil data:', xhr.responseText);
                $('tbody').html(`<tr><td colspan="4">Gagal memuat data!</td></tr>`);
            }
        });
    }



</script>