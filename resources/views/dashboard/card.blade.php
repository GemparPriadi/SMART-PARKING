<style>
    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 20px;
    }

    /* Hide default HTML checkbox */
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    /* The slider */
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 20px;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 26px;
        background-color: white;
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 20px;
        border: 1px solid black;
        background-color: orange;
    }

    input:checked+.slider {
        background-color: #2196F3;
    }

    input:focus+.slider {
        box-shadow: 0 0 1px #2196F3;
    }

    input:checked+.slider:before {
        -webkit-transform: translateX(26px);
        -ms-transform: translateX(26px);
        transform: translateX(26px);
    }
</style>
<!-- Tombol dan Modal -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="fas fa-id-card me-2"></i>Kartu</h3>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="fas fa-plus me-1"></i> Tambah
    </button>
</div>
<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Apakah kamu yakin ingin menghapus kartu ini?
                <input type="hidden" id="deleteUid">
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button id="confirmDeleteBtn" class="btn btn-danger">Hapus</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Edit -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editCardForm">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="editModalLabel"><i class="fas fa-edit me-2"></i>Edit Kartu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="editUid" name="uid">
                    <div class="mb-3">
                        <label for="editNewUid" class="form-label">UID Baru (kosongkan jika tidak diubah)</label>
                        <input type="text" class="form-control" id="editNewUid" name="new_uid">
                    </div>
                    <div class="mb-3">
                        <label for="editName" class="form-label">Nama</label>
                        <input type="text" class="form-control" id="editName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="editEmail" class="form-label">Email</label>
                        <input type="email" class="form-control" id="editEmail" name="email" required>
                    </div>
                    <p>Email Pengguna wajib sama.</p>
                    <div class="mb-3">
                        <label for="editStatus" class="form-label">Status</label> <br>
                        <label class="switch">
                            <input type="checkbox" id="editStatusCheckbox" name="disable">
                            <span class="slider"></span>
                        </label>
                        <p>Jika anda menonaktifkan kartu, kartu tidak bisa di gunakan lagi.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addCardForm">
            <div class="modal-content">
                <div class="modal-header bg-blue-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Kartu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="uid" class="form-label">UID</label>
                        <input type="text" class="form-control" id="uid" name="uid" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div id="addErrorMsg" class="text-danger small mt-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- Tabel Data -->
<table class="table table-bordered table-striped align-middle">
    <thead class="table-dark text-start">
        <tr>
            <th class="bg-blue-dark">No</th>
            <th class="bg-blue-dark">UID</th>
            <th class="bg-blue-dark">Name</th>
            <th class="bg-blue-dark">Email</th>
            <th class="bg-blue-dark">Created</th>
            <th class="bg-blue-dark">Status</th>
            <th class="bg-blue-dark">Action</th>
        </tr>
    </thead>
    <tbody class="text-start" id="cardTableBody">
        <!-- Diisi otomatis lewat JS -->
    </tbody>
</table>

<!-- jQuery Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    const apiBaseUrl = `${window.location.protocol}//${window.location.hostname}:8000/api`;


    // Ambil data dari API dan tampilkan ke tabel
    function loadCards() {
        $.ajax({
            url: `${apiBaseUrl}/list/card`,
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                let html = '';
                if (res.status && res.data.length > 0) {
                    $.each(res.data, function (index, card) {
                        const statusText = card.disable ? 'Aktif' : 'Tidak aktif';
                        const statusClass = card.disable ? 'badge bg-secondary' : 'badge bg-danger';

                        html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${card.uid}</td>
                            <td>${card.name}</td>
                            <td>${card.email}</td>
                            <td>${new Date(card.created_at).toLocaleString()}</td>
                            <td>
                                <span class="${statusClass}">${statusText}</span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning me-1 btn-edit"
        data-uid="${card.uid}"
        data-name="${card.name}"
        data-email="${card.email}"
        data-disable="${card.disable ? 1 : 0}">
<i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-danger btn-delete" data-uid="${card.uid}"><i class="fas fa-trash-alt"></i></button>
                            </td>
                        </tr>
                    `;
                    });
                } else {
                    html = `<tr><td colspan="5">Tidak ada data kartu.</td></tr>`;
                }
                $('#cardTableBody').html(html);
            },
            error: function (xhr, status, error) {
                console.error('Gagal fetch data:', error);
                $('#cardTableBody').html('<tr><td colspan="5">Gagal mengambil data!</td></tr>');
            }
        });
    }

    // Kirim data ke API
    $('#addCardForm').on('submit', function (e) {
        e.preventDefault();

        const uid = $('#uid').val().trim();
        const email = $('#email').val().trim();
        const name = $('#name').val().trim();
        const errorContainer = $('#addErrorMsg');

        // Bersihkan pesan error
        errorContainer.text('');

        // Validasi manual (optional tapi bagus)
        if (uid === '' || email === '' || name ==='') {
            errorContainer.text('Semua field harus diisi.');
            return;
        }

        $.ajax({
            url: `${apiBaseUrl}/add/card`,
            method: 'POST',
            dataType: 'json',
            data: {
                uid: uid,
                email: email,
                name:name
            },
            success: function (res) {
                if (res.success) {
                    $('#addCardForm')[0].reset();
                    $('#addModal').modal('hide');
                    loadCards();
                } else {
                    errorContainer.text(res.message || 'Gagal menambahkan kartu.');
                }
            },
            error: function (xhr) {
                let msg = 'Terjadi kesalahan saat menambahkan data.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                errorContainer.text(msg);
                console.error(xhr.responseText);
            }
        });
    });

    let selectedUid = null;

    // Tombol hapus diklik → tampilkan modal
    $(document).on('click', '.btn-delete', function () {
        selectedUid = $(this).data('uid');
        $('#deleteUid').val(selectedUid);
        $('#deleteModal').modal('show');
    });

    // Tombol konfirmasi hapus diklik
    $('#confirmDeleteBtn').on('click', function () {
        const uidToDelete = $('#deleteUid').val();

        $.ajax({
            url: `${apiBaseUrl}/delete/card`,
            method: 'POST', // atau DELETE sesuai setup backend kamu
            data: { uid: uidToDelete },
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    $('#deleteModal').modal('hide');
                    loadCards(); // refresh table
                } else {
                    alert(res.message || 'Gagal menghapus data.');
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Terjadi kesalahan saat menghapus data.');
            }
        });
    });
    let selectedEditUid = null;


    $(document).on('click', '.btn-edit', function () {
  const uid = $(this).data('uid');
  const email = $(this).data('email');
  const name = $(this).data('name');
  const disable = Number($(this).data('disable')) === 1;

  $('#editUid').val(uid);
  $('#editNewUid').val(uid);
  $('#editName').val(name);
  $('#editEmail').val(email);
  $('#editStatusCheckbox').prop('checked', disable);

  $('#editModal').modal('show');
});


$('#editCardForm').on('submit', function (e) {
    e.preventDefault();

    const uid = $('#editUid').val();
    const newUid = $('#editNewUid').val();
    const name = $('#editName').val();
    const email = $('#editEmail').val();
    const disable = $('#editStatusCheckbox').is(':checked') ? 1 : 0; // ✅ kirim 1/0


    $.ajax({
        url: `${apiBaseUrl}/edit/card`,
        method: 'POST',
        data: {
            uid: uid,
            new_uid: newUid,
            name: name,
            email: email,
            disable: disable,
            _token: '{{ csrf_token() }}'
        },
        success: function (res) {
            if (res.success) {
                alert(res.message || 'Berhasil disimpan!');
                $('#editModal').modal('hide');
                loadCards();
            } else {
                alert(res.message || 'Gagal menyimpan perubahan');
            }
        },
        error: function (xhr) {
            let msg = 'Terjadi kesalahan saat menyimpan data.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            alert(msg);
            console.error(xhr.responseText);
        }
    });
});

    // Load data saat halaman siap
    $(document).ready(function () {
        loadCards();
    });
</script>