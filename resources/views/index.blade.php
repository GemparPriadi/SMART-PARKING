<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Web</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>

<body>
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="card shadow" style="width: 350px;">
            <div class="card-body">
                <h3 class="card-title text-center mb-4">Login</h3>
                <form id="loginForm">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
                <div id="loginMessage" class="mt-3 text-center"></div>

                <p>
                    Belum memilikiakun? <a href="/reg">Daftar</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        $(function () {
            $('#loginForm').on('submit', function (e) {
                e.preventDefault();
                var email = $('#email').val();
                var password = $('#password').val();

                $.ajax({
                    url: '{{ route("login") }}',
                    method: 'POST',
                    data: {
                        email: email,
                        password: password
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    xhrFields: {
                        withCredentials: true
                    },
                    success: function (response) {
                        console.log(response);
                        $('#loginMessage').html('<div class="alert alert-success">Login berhasil!</div>');

                        // Contoh redirect ke dashboard
                        setTimeout(function () {
                            window.location.href = "/";
                        }, 1000);
                    },
                    error: function (xhr, status, error) {
                        let errorMsg = "Terjadi kesalahan.";
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        $('#loginMessage').html('<div class="alert alert-danger">' + errorMsg + '</div>');
                    }
                });
            });
        });
    </script>
</body>

</html>