<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="fas fa-users me-2"></i>Kelola User</h3>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editUserForm">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_user_id">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Nama</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Password (biarkan kosong jika tidak diubah)</label>
                        <input type="password" class="form-control" name="password" id="edit_password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Form Tambah User --}}
<form id="registerForm">
    @csrf
    <div class="row">
        <div class="col-md-6">
            <label for="name" class="form-label">Nama</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
    </div>

    <br>
    <button type="submit" class="btn btn-primary w-100" id="btnSubmit">
        <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true" id="btnSpinner"></span>
        Tambah
    </button>
</form>

<div id="statusMessage" class="mt-3">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

{{-- Tabel Daftar User --}}
@if(isset($users) && $users->count() > 0)
<table class="table table-striped table-bordered mt-4">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Nama</th>
            <th>Email</th>
            <th>Role</th>
            <th>Waktu Daftar</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($users as $i => $user)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->role }}</td>
                <td>{{ $user->created_at->format('d-m-Y H:i') }}</td>
                <td>
                    <a href="#" class="btn btn-sm btn-warning edit-user" 
                       data-id="{{ $user->id }}" 
                       data-name="{{ $user->name }}" 
                       data-email="{{ $user->email }}">
                        Edit
                    </a>

                    <form action="{{ route('user.destroy', $user->id) }}" method="POST" style="display:inline;">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus user ini?')">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@else
<div class="alert alert-info mt-4">Tidak ada data user</div>
@endif

{{-- AJAX Script --}}
<script>
$(document).ready(function() {
    // Handle edit button click
    $('.edit-user').click(function(e) {
    e.preventDefault();
    const id = $(this).data('id');
    const name = $(this).data('name');
    const email = $(this).data('email');

    $('#edit_user_id').val(id);
    $('#edit_name').val(name);
    $('#edit_email').val(email);

    // TAMPILKAN MODAL
    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
});


    // Submit form tambah user
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();

        const $btn = $('#btnSubmit');
        const $spinner = $('#btnSpinner');

        $spinner.removeClass('d-none');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ route("user.store") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#statusMessage').html('<div class="alert alert-success">User berhasil ditambahkan!</div>');
                $('#registerForm')[0].reset();
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                let msg = 'Gagal menambahkan user.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $('#statusMessage').html('<div class="alert alert-danger">' + msg + '</div>');
            },
            complete: function() {
                $spinner.addClass('d-none');
                $btn.prop('disabled', false);
            }
        });
    });

    // Submit form edit user
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();

        const id = $('#edit_user_id').val();
        
        $.ajax({
            url: '/update/user/' + id,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#statusMessage').html('<div class="alert alert-success">User berhasil diperbarui!</div>');
                $('#editUserModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                let msg = 'Gagal memperbarui user.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $('#statusMessage').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });
});
</script>