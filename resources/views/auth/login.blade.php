<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#123f35">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <title>Masuk · Titipin</title>
</head>
<body class="login-page">
    <div class="login-visual">
        <a class="brand brand-light" href="#"><img src="{{ asset('images/titipin-mark.svg') }}" alt="" width="46" height="46"><span class="brand-copy"><strong>titipin</strong><small>CONSIGNMENT OS</small></span></a>
        <div class="login-art">
            <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
            <div class="art-card art-card-main"><span class="art-label">TOTAL PENJUALAN</span><b>Rp 24.850.000</b><div class="art-chart"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><small>↗ 18,4% <span>dibanding bulan lalu</span></small></div>
            <div class="art-float float-left"><span class="float-icon">✓</span><span><b>Stok terkendali</b><small>Semua lokasi terpantau</small></span></div>
            <div class="art-float float-right"><span class="float-icon violet">↗</span><span><b>Settlement selesai</b><small>8 supplier dibayar</small></span></div>
            <div class="art-plant">✳</div>
        </div>
        <div class="login-tagline"><h1>Semua titipan,<br>terkelola dengan baik.</h1><p>Operasional konsinyasi yang lebih rapi, transparan, dan bisa diandalkan.</p><div class="login-dots"><i></i><i></i><i></i></div></div>
        <div class="login-foot">© {{ now()->year }} Titipin. Dibuat untuk bisnis yang terus tumbuh.</div>
    </div>
    <main class="login-panel">
        <div class="login-form-wrap">
            <div class="mobile-brand"><img src="{{ asset('images/titipin-mark.svg') }}" alt="" width="42" height="42"><b>titipin</b></div>
            <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
            <h2>Masuk ke akunmu</h2><p class="login-subtitle">Masukkan detail akun untuk melanjutkan.</p>
            @if($errors->any())<div class="alert alert-error"><span>!</span>{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.store') }}" class="stack-form">
                @csrf
                <label for="email">Email</label><div class="input-icon"><span>✉</span><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus autocomplete="username"></div>
                <label for="password">Kata sandi</label><div class="input-icon"><span>⌑</span><input id="password" name="password" type="password" placeholder="Masukkan kata sandi" required autocomplete="current-password"><button type="button" class="password-toggle" data-toggle-password>◉</button></div>
                <div class="form-between"><label class="check-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label><a href="mailto:admin@titipin.local?subject=Reset%20kata%20sandi">Lupa kata sandi?</a></div>
                <button class="button button-primary button-wide" type="submit">Masuk ke dashboard <span>→</span></button>
            </form>
            <p class="login-note"><span>♧</span> Akses terlindungi dengan enkripsi dan kontrol keamanan.</p>
            <div class="login-footer">Belum punya akses? <a href="mailto:admin@titipin.local">Hubungi administrator</a></div>
        </div>
    </main>
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
