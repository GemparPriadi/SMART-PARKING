<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Register Web</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>

<body>
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="card shadow" style="width: 350px;">
            <div class="card-body">
                <h3 class="card-title text-center mb-4">Register</h3>
                <form id="registerForm" method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="btnSubmit">
                        <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true"
                            id="btnSpinner"></span>
                        Register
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
            </div>
        </div>
    </div>
    <script>
        $(function () {
            $('#registerForm').on('submit', function (e) {
                e.preventDefault();

                // Ambil elemen tombol dan spinner
                const $btn = $('#btnSubmit');
                const $spinner = $('#btnSpinner');

                // Tampilkan loading & disable tombol
                $spinner.removeClass('d-none');
                $btn.prop('disabled', true);

                var name = $('#name').val();
                var email = $('#email').val();
                var password = $('#password').val();

                $.ajax({
                    url: '{{ route("register") }}',
                    method: 'POST',
                    data: {
                        name: name,
                        email: email,
                        password: password
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        $('#statusMessage').html('<div class="alert alert-success">Registration successful!</div>');
                        $('#registerForm')[0].reset();
                        window.location.href='/';
                    },
                    error: function (xhr) {
                        let msg = 'Registration failed!';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        $('#statusMessage').html('<div class="alert alert-danger">' + msg + '</div>');
                    },
                    complete: function () {
                        // Sembunyikan spinner & aktifkan kembali tombol
                        $spinner.addClass('d-none');
                        $btn.prop('disabled', false);
                    }
                });
            });
        })

    </script>
</body>

</html>