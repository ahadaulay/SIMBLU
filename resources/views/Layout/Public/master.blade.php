<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SatuData') · SatuData</title>
    <link rel="shortcut icon" type="image/png" href="{{ asset('modernize/src/assets/images/logos/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('modernize/src/assets/css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
    <header class="bg-white border-bottom">
        <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <img
                    src="{{ asset('sneat/assets/img/favicon/logouin.png') }}"
                    width="34"
                    height="40"
                    class="object-fit-contain"
                    alt="Logo UIN Syahada Padangsidimpuan"
                >
                <div>
                    <div class="fw-bold text-dark lh-1">SatuData</div>
                    <small class="text-muted">UIN Syahada Padangsidimpuan</small>
                </div>
            </div>
            <span class="badge bg-light-primary text-primary">Tautan Berbagi Data</span>
        </div>
    </header>

    <main class="container py-4">
        @yield('content')
    </main>
</body>
</html>
