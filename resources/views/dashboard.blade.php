<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background-color: #F0F0F0FF;
        }

        .sidebar {
            min-height: 100vh;
            background: #1F2D3D;
            /* dark blue sidebar */
            color: #ffffff;
        }

        .sidebar .nav-link {
            color: #ffffff;
        }

        .sidebar .nav-link.active {
            background: #2C3E50;
            /* hover effect */
            color: #ffffff;
        }

        .bg-blue-dark {
            background-color: #22384F !important;
            /* navbar */
        }



        @media (max-width: 991.98px) {
            .sidebar {
                min-height: auto;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-blue-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/dashboard">
                <i class="fas fa-parking"></i> SmartParking RUTAN Klas 1 Cirebon
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
                    <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <span class="navbar-text text-white fw-semibold">
                            {{ Auth::user()->name ?? 'Guest' }} 
                            ({{ strtolower(Auth::user()->role ?? '') }})
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/logout">
                            <i class="fas fa-sign-out-alt"></i> Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block sidebar py-4">

                @php
                    $view = request()->query('view', 'home');
                @endphp
                <ul class="nav flex-column">
                    <li class="nav-item mb-2">
                        <a class="nav-link {{ $view === 'home' ? 'active' : '' }}" href="/">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link {{ $view === 'selot-parkir' ? 'active' : '' }}" href="/?view=selot-parkir">
                            <i class="fas fa-car"></i> Selot Parkir
                        </a>
                    </li>


                    <li class="nav-item mb-2">
                        <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                            href="#masterDataMenu" role="button"
                            aria-expanded="{{ in_array($view, ['kelola-parkir', 'kelola-kartu']) ? 'true' : 'false' }}"
                            aria-controls="masterDataMenu">
                            <span><i class="fas fa-folder"></i> Master Data</span>
                            <i class="fas fa-chevron-down small"></i>
                        </a>

                        <div class="collapse ps-3 {{ in_array($view, ['kelola-user', 'kelola-kartu']) ? 'show' : '' }}"
                            id="masterDataMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item mb-1">
                                    <a class="nav-link {{ $view === 'kelola-user' ? 'active' : '' }}"
                                        href="/?view=kelola-user">
                                        <i class="fas fa-user-group"></i> Kelola User
                                    </a>
                                </li>
                                <li class="nav-item mb-1">
                                    <a class="nav-link {{ $view === 'kelola-kartu' ? 'active' : '' }}"
                                        href="/?view=kelola-kartu">
                                        <i class="fas fa-id-card"></i> Kelola Kartu Card
                                    </a>
                                </li>
                            </ul>
                        </div>
                    
                    </li>
                    <li class="nav-item mb-2">
                        <a class="nav-link {{ $view === 'riwayat' ? 'active' : '' }}" href="/?view=riwayat">
                            <i class="fas fa-car"></i> Riwayat
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                @if ($view === 'selot-parkir')
                    @include('dashboard.parkir')
                @elseif ($view === 'riwayat')
                    @include('dashboard.riwayat')
                @elseif ($view === 'kelola-user')
                    @include('dashboard.kelolauser')
                @elseif ($view === 'kelola-kartu')
                    @include('dashboard.card')
                @else
                    @include('dashboard.home')
                @endif
            </main>
        </div>
    </div>
</body>

</html>