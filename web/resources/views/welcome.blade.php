<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>{{ config('app.name', 'StarBox') }}</title>

  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
    crossorigin="anonymous"
  >
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #f8fbff, #eef2ff);
    }
    .hero-area {
      position: relative;
      overflow: hidden;
      background: linear-gradient(135deg, rgba(13, 110, 253, 0.12), rgba(111, 66, 193, 0.15));
      border: 1px solid rgba(13, 110, 253, 0.15);
      border-radius: 1.75rem;
      padding: 3rem;
      box-shadow: 0 20px 60px rgba(13, 110, 253, 0.2);
    }
    .hero-area::before,
    .hero-area::after {
      content: '';
      position: absolute;
      width: 320px;
      height: 320px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(255, 255, 255, 0.65), transparent 70%);
      z-index: 0;
    }
    .hero-area::before {
      top: -120px;
      right: -60px;
    }
    .hero-area::after {
      bottom: -150px;
      left: -80px;
    }
    .hero-highlight {
      display: inline-flex;
      align-items: center;
      gap: 0.95rem;
      padding: 0.55rem 1.2rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.95);
      color: #0d6efd;
      font-weight: 600;
      box-shadow: 0 14px 35px rgba(13, 110, 253, 0.18);
    }
    .logo-badge {
      width: 54px;
      height: 54px;
      border-radius: 16px;
      background: linear-gradient(135deg, rgba(13, 110, 253, 0.15), rgba(111, 66, 193, 0.2));
      display: grid;
      place-items: center;
      overflow: hidden;
      border: 1px solid rgba(13, 110, 253, 0.2);
    }
    .logo-badge__img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .logo-badge__fallback {
      font-size: 1.1rem;
      font-weight: 700;
      color: #0d1d4a;
      letter-spacing: 0.08em;
    }
    .hero-highlight__text {
      display: flex;
      flex-direction: column;
      gap: 0.1rem;
    }
    .hero-highlight__label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.12em;
      color: #6c757d;
    }
    .hero-highlight__name {
      font-size: 1.05rem;
      color: #0d6efd;
      font-weight: 700;
      letter-spacing: 0.02em;
    }
    .btn-glow {
      box-shadow: 0 20px 40px rgba(13, 110, 253, 0.35);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .btn-glow:hover {
      transform: translateY(-2px) scale(1.01);
      box-shadow: 0 25px 50px rgba(13, 110, 253, 0.4);
    }
    html {
      scroll-behavior: smooth;
    }
    #download-aplikasi {
      scroll-margin-top: 1.5rem;
    }
    .top-download-cta {
      background: linear-gradient(135deg, #0d6efd, #6f42c1);
      border-radius: 1.25rem;
      box-shadow: 0 16px 40px rgba(13, 110, 253, 0.28);
    }
    .top-download-cta .btn {
      min-width: min(100%, 320px);
    }
    .hero-illustration {
      position: relative;
      min-height: 360px;
      z-index: 1;
    }
    .blurred-circle {
      position: absolute;
      width: 160px;
      height: 160px;
      background: rgba(255, 255, 255, 0.55);
      filter: blur(8px);
      border-radius: 50%;
      z-index: 0;
    }
    .blurred-circle.circle-one {
      top: 10%;
      right: 0;
    }
    .blurred-circle.circle-two {
      bottom: 10%;
      left: 10%;
    }
    .floating-card {
      position: relative;
      border-radius: 1.5rem;
      background: #fff;
      padding: 1.75rem;
    }
    .stat-pill {
      position: absolute;
      display: inline-flex;
      flex-direction: column;
      gap: 0.2rem;
      padding: 1rem 1.4rem;
      border-radius: 1.25rem;
      background: linear-gradient(180deg, #fff, #f8fbff);
      border: 1px solid rgba(13, 110, 253, 0.2);
      box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
      text-align: left;
      z-index: 2;
      min-width: 190px;
    }
    .stat-pill::after {
      content: '';
      position: absolute;
      inset: 6px;
      border-radius: inherit;
      border: 1px solid rgba(13, 110, 253, 0.08);
      pointer-events: none;
    }
    .community-stats { border-radius: 1.5rem; }
    .community-stat {
      height: 100%;
      background: linear-gradient(135deg, rgba(13, 110, 253, 0.08), rgba(111, 66, 193, 0.1));
      border: 1px solid rgba(13, 110, 253, 0.15);
      border-radius: 1rem;
      padding: 1.1rem 0.75rem;
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
    }
    .community-stat__value { font-size: 1.75rem; font-weight: 800; color: #0d6efd; line-height: 1.1; }
    .community-stat__label { font-size: 0.85rem; color: #6c757d; }
    .community-live-dot {
      display: inline-block;
      width: 0.6rem;
      height: 0.6rem;
      margin-right: 0.4rem;
      vertical-align: middle;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6);
      animation: community-pulse 1.8s infinite;
    }
    @keyframes community-pulse {
      0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6); }
      70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
      100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
    @media (prefers-reduced-motion: reduce) { .community-live-dot { animation: none; } }
    .community-map {
      height: 420px;
      border-radius: 1rem;
      overflow: hidden;
      border: 1px solid rgba(13, 110, 253, 0.15);
      z-index: 0;
    }
    @media (max-width: 576px) { .community-map { height: 320px; } }
    .stat-pill--primary {
      top: -25px;
      left: -70px;
      border-left: 5px solid #0d6efd;
    }
    .stat-pill--secondary {
      bottom: -25px;
      right: -70px;
      border-left: 5px solid #0dcaf0;
    }
    .release-card {
      border-radius: 1.5rem;
      border: 1px solid rgba(13, 110, 253, 0.12) !important;
      box-shadow: 0 20px 40px rgba(15, 23, 42, 0.08);
    }
    .package-card {
      border-radius: 1.25rem;
      border: 1px solid rgba(226, 232, 240, 0.8);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .package-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12);
    }
    .community-card {
      background: linear-gradient(135deg, #f5f8ff, #eef4ff);
      border-radius: 1.75rem;
      border: 1px solid rgba(13, 110, 253, 0.1);
      box-shadow: 0 25px 50px rgba(15, 23, 42, 0.08);
      padding: 3rem 2.5rem;
    }
    .contact-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 1.75rem;
      padding: 2rem;
      border: 1px solid rgba(148, 163, 184, 0.15);
      box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
      backdrop-filter: blur(6px);
    }
    .contact-card__subtitle {
      color: #6c757d;
      font-size: 0.9rem;
      margin-bottom: 1.5rem;
    }
    .contact-chip-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 1.25rem;
      align-items: stretch;
    }
    .contact-chip {
      display: flex;
      align-items: flex-start;
      gap: 1rem;
      padding: 1.1rem 1.3rem;
      border-radius: 1.25rem;
      background: #fff;
      text-decoration: none;
      color: inherit;
      border: 1px solid rgba(226, 232, 240, 0.9);
      box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      min-height: 120px;
    }
    .contact-chip:hover {
      transform: translateY(-3px);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.14);
    }
    .contact-chip__icon {
      width: 48px;
      height: 48px;
      border-radius: 1rem;
      background: linear-gradient(135deg, rgba(13, 110, 253, 0.18), rgba(13, 110, 253, 0.08));
      display: grid;
      place-items: center;
      color: #0d6efd;
      flex-shrink: 0;
    }
    .contact-chip__body {
      display: flex;
      flex-direction: column;
      gap: 0.15rem;
      width: 100%;
    }
    .contact-chip__label {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #94a3b8;
    }
    .contact-chip__value {
      font-weight: 600;
      color: #0f172a;
      font-size: 0.95rem;
      word-break: break-word;
      overflow-wrap: anywhere;
    }
    .site-footer {
      background: #fff;
      border-top: 1px solid rgba(15, 23, 42, 0.08);
    }
    .site-footer__content {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem 1.5rem;
      justify-content: center;
      align-items: center;
      font-size: 0.9rem;
      color: #64748b;
    }
    .site-footer__content a {
      color: #0d6efd;
      text-decoration: none;
      font-weight: 600;
    }
    .service-carousel {
      border: 1px solid rgba(13, 110, 253, 0.12);
      border-radius: 1.25rem;
      background: rgba(13, 110, 253, 0.04);
      padding: 2rem 1.25rem;
      position: relative;
    }
    .service-chip {
      display: inline-flex;
      align-items: center;
      gap: 0.65rem;
      padding: 0.45rem 0.95rem;
      border-radius: 999px;
      border: 1px solid rgba(13, 110, 253, 0.15);
      background: rgba(255, 255, 255, 0.9);
      color: inherit;
      text-decoration: none;
      box-shadow: 0 8px 20px rgba(13, 110, 253, 0.08);
      transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
    }
    .service-chip:hover {
      transform: translateY(-6px) scale(1.03);
      border-color: rgba(13, 110, 253, 0.4);
      box-shadow: 0 12px 30px rgba(13, 110, 253, 0.18);
    }
    .service-chip-row {
      display: flex;
      flex-wrap: wrap;
      gap: 0.85rem;
      justify-content: center;
    }
    .service-chip__icon {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: rgba(13, 110, 253, 0.1);
      display: grid;
      place-items: center;
      overflow: hidden;
    }
    .service-chip__icon img {
      width: 24px;
      height: 24px;
      object-fit: contain;
      transition: transform 0.3s ease;
    }
    .service-chip:hover .service-chip__icon img {
      transform: scale(1.1) rotate(-4deg);
    }
    .service-chip__label {
      font-weight: 600;
      font-size: 0.95rem;
      white-space: nowrap;
    }
    @media (max-width: 576px) {
      .service-chip__label {
        font-size: 0.85rem;
      }
    }
    @media (max-width: 992px) {
      .hero-area {
        padding: 2rem;
      }
      .stat-pill {
        position: static;
        margin-top: 1rem;
      }
      .hero-illustration {
        min-height: auto;
      }
    }
  </style>
</head>

<body class="bg-light text-dark">
  @php
    $companyName = get_setting('company_name', 'StarBox');
    $slogan = get_setting('slogan', 'Satu aplikasi untuk mengelola, memantau, dan mengotomasi semua device Anda.');
    $supportEmail = get_setting('support_email', 'support@example.com');
    $supportPhone = get_setting('support_phone', '');
    $supportWhatsapp = get_setting('support_whatsapp', '');
    $primaryWhatsapp = $supportWhatsapp ?: $supportPhone;
    $supportFacebook = get_setting('support_facebook', '');
    $addressCompany = get_setting('address_company', '');
    $companyLogoPath = get_setting('logo', null);
    $companyLogoUrl = null;
    if ($companyLogoPath) {
      $trimmedLogo = ltrim($companyLogoPath, '/');
      if (\Illuminate\Support\Str::startsWith($trimmedLogo, ['http://', 'https://', '//', 'data:'])) {
        $companyLogoUrl = $companyLogoPath;
      } elseif (\Illuminate\Support\Str::startsWith($trimmedLogo, 'storage/')) {
        $companyLogoUrl = asset($trimmedLogo);
      } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($trimmedLogo)) {
        $companyLogoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($trimmedLogo);
      } elseif (file_exists(public_path($trimmedLogo))) {
        $companyLogoUrl = asset($trimmedLogo);
      }
    }
   
  @endphp
  <div class="container py-5">

    <section class="top-download-cta text-center text-white p-4 mb-4" aria-label="Download StarBox">
      <p class="fw-semibold mb-2">Full Unlimited · Tanpa biaya bulanan · Tanpa iklan</p>
      @if ($release)
        <a href="#download-aplikasi" class="btn btn-light btn-lg px-5 fw-bold text-primary btn-glow">
          <span aria-hidden="true">↓</span> Download StarBox Gratis
        </a>
      @else
        <a href="{{ route('releases.archive') }}" class="btn btn-light btn-lg px-5 fw-bold text-primary btn-glow">
          Lihat Download
        </a>
      @endif
      <p class="small mb-0 mt-2 opacity-75">Gratis tanpa daftar atau login. Pilih versi macOS, Linux, atau Windows.</p>
    </section>

    @include('partials.free-access-announcement')

    <!-- HERO SECTION -->
    <section class="hero-area mb-5">
      <div class="row align-items-center gy-4">
        <div class="col-lg-6">
          <div class="hero-highlight mb-4">
            <div class="logo-badge">
              @if ($companyLogoUrl)
                <img src="{{ $companyLogoUrl }}" alt="{{ $companyName }} Logo" class="logo-badge__img">
              @else
                <span class="logo-badge__fallback">SB</span>
              @endif
            </div>
            <div class="hero-highlight__text">
              <!-- <span class="hero-highlight__label">Platform Otomasi</span> -->
              <span class="hero-highlight__name">{{ $companyName }}</span>
            </div>
          </div>
          <h1 class="display-5 fw-bold mb-3">{!! nl2br(e($slogan)) !!}</h1>
          <p class="h5 fw-bold text-primary mb-3">Full Unlimited. Tanpa biaya bulanan. Tanpa iklan.</p>
          <p class="text-muted mb-4">
            StarBox adalah pusat kendali emulator multi-platform — Android, iOS, dan layanan desktop —
            yang membantu Anda mengelola WhatsApp, Shopee, Telegram, dan automation tools lainnya
            dalam satu dashboard. Fokus pada produktivitas, biar StarBox yang mengurus sisanya.
          </p>
          <div class="d-flex flex-wrap gap-3 align-items-center">
            <span class="fw-semibold text-success">Gratis · Tanpa daftar · Tanpa login</span>
            <!-- <div class="d-flex flex-column text-muted small">
              <span class="fw-semibold text-dark">99.9% Uptime</span>
              <span>Dukungan 24/7 & Auto Monitoring</span>
            </div> -->
          </div>
        </div>
        <div class="col-lg-6">
          <div class="hero-illustration text-center text-lg-end">
            <span class="blurred-circle circle-one"></span>
            <span class="blurred-circle circle-two"></span>
            <div class="card border-0 shadow-lg floating-card">
              <div class="card-body">
                <h2 class="h5 fw-semibold mb-3 text-primary">Kenapa memilih StarBox?</h2>
                <ul class="list-unstyled text-muted mb-0">
                 <li class="mb-2">✅ <strong>Pantau semua device secara real-time</strong> langsung dari dashboard</li>
        <li class="mb-2">✅ <strong>Multi-device & multi-user</strong> — kelola banyak akun dalam satu layar</li>
        <li class="mb-2">✅ <strong>AutoRun per device</strong> — sistem berjalan otomatis tanpa perlu login ulang</li>
        <!-- <li class="mb-2">✅ <strong>Dukungan emulator Android & iOS</strong> untuk fleksibilitas tinggi</li> -->
        <li class="mb-2">✅ <strong>Aman dari banned</strong> karena beroperasi seperti aktivitas manusia asli</li>
        <li class="mb-2">✅ <strong>Tampilan modern dan ringan</strong> — desain elegan, performa tetap cepat</li>
        <li class="mb-2">✅ <strong>Kontrol penuh</strong> terhadap proses pengiriman, status, dan aktivitas device</li>
        <li class="mb-2">✅ <strong>Log aktivitas otomatis</strong> — semua aksi tercatat rapi untuk evaluasi</li>
        <li class="mb-2">✅ <strong>Mode hemat sumber daya</strong> agar tetap stabil meskipun banyak device aktif</li>
        <li class="mb-2">✅ <strong>Remote Web Emulator</strong> — akses dan kontrol emulator dari PC lain via browser</li>
        <li class="mb-2">✅ <strong>Remox SSH/Telnet</strong> — kelola perangkat jarak jauh lewat terminal dari mana saja</li>
        <li class="mb-2">✅ <strong>Screenshot & Recording</strong> — tangkap layar atau rekam aktivitas device langsung dari aplikasi</li>
        <li class="mb-2">✅ <strong>Resource Monitoring</strong> — pantau CPU, RAM, dan performa PC tanpa buka Task Manager</li>
        <li class="mb-2">🚀 <strong>Cocok untuk bisnis digital, ISP, tim marketing, dan automation enthusiast</strong></li>
                </ul>
              </div>
            </div>
            @if (($communityStats['totals']['installations'] ?? 0) > 0)
              <a href="#komunitas-starbox" class="stat-pill stat-pill--primary text-decoration-none">
                <span class="fw-bold h5 mb-0">{{ number_format($communityStats['totals']['installations'], 0, ',', '.') }} Instalasi</span>
                <small class="text-muted">{{ number_format($communityStats['totals']['active_30d'] ?? 0, 0, ',', '.') }} aktif 30 hari terakhir</small>
              </a>
            @endif
            <!-- <div class="stat-pill stat-pill--secondary">
              <span class="fw-bold h5 mb-0">15+ Integrasi</span>
              <small class="text-muted">API & Automation</small>
            </div> -->
          </div>
        </div>
      </div>
    </section>

    <!-- RELEASE INFO -->
    @if ($release)
      <section id="download-aplikasi" class="release-card card border-0 shadow-sm mb-5" aria-labelledby="download-title" tabindex="-1">
        <div class="card-body">
          <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3">
            <div>
              <p class="text-uppercase text-primary fw-semibold small mb-1">Pilih download sesuai perangkat</p>
              <h2 id="download-title" class="h4 mb-0">Download StarBox versi {{ $release->version }} <span class="badge bg-secondary">{{ $release->channel }}</span></h2>
            </div>
            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 mt-3 mt-md-0">
              <div class="text-muted small">Dirilis {{ $release->created_at?->diffForHumans() }}</div>
              <a href="{{ route('releases.archive') }}" class="btn btn-link text-decoration-none px-0">Lihat versi lama →</a>
            </div>
          </div>

          <div class="row g-3">
            @foreach ($downloads as $download)
              @if ($download['url'])
                <div class="col-md-4 col-sm-6">
                  <a href="{{ $download['url'] }}" class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2">
                    <span class="fs-4">{{ $download['icon'] }}</span>
                    <span>{{ $download['label'] }}</span>
                  </a>
                </div>
              @endif
            @endforeach
          </div>

          <div class="mt-4 d-flex flex-column gap-3">
            <div class="alert alert-warning small mb-0">
              <p class="fw-semibold mb-2">🍎 Pengguna macOS — Jika aplikasi tidak bisa dibuka setelah di-copy ke Applications:</p>
              <p class="mb-1">Buka <strong>Terminal</strong> lalu jalankan perintah berikut:</p>
<pre class="bg-light rounded p-2 mb-0"><code>cd /Applications

# Resign aplikasi
codesign --deep --force --sign - StarBox.app

# Hapus extended attributes
xattr -cr StarBox.app</code></pre>
            </div>

            <div class="alert alert-info small mb-0">
              <p class="fw-semibold mb-2">🐧 Pengguna Linux — Cara install AppImage:</p>
              <p class="mb-1">Buka <strong>Terminal</strong> di folder hasil download, lalu jalankan:</p>
<pre class="bg-light rounded p-2 mb-2"><code>chmod +x StarBox*.AppImage
./StarBox*.AppImage</code></pre>
              <p class="mb-0">Jika muncul error terkait FUSE, install dulu paketnya:</p>
<pre class="bg-light rounded p-2 mb-0"><code># Ubuntu/Debian
sudo apt install libfuse2

# Fedora
sudo dnf install fuse-libs</code></pre>
            </div>

            <div class="alert alert-secondary small mb-0">
              <p class="fw-semibold mb-2">🪟 Pengguna Windows — Cara install:</p>
              <ol class="mb-0 ps-3">
                <li>Jalankan file installer <code>.exe</code> yang sudah didownload.</li>
                <li>Jika muncul peringatan <strong>"Windows protected your PC"</strong> (SmartScreen), klik <strong>More info</strong> lalu <strong>Run anyway</strong>.</li>
                <li>Ikuti langkah instalasi hingga selesai, lalu buka StarBox dari Start Menu.</li>
              </ol>
            </div>
          </div>

          @if ($release->changelog)
            <div class="mt-4">
              <p class="text-uppercase text-muted small mb-1">Catatan perubahan</p>
              <div class="bg-light rounded p-3">
                @include('partials.release-changelog', ['release' => $release])
              </div>
            </div>
          @endif

          @if (!empty($release->metadata))
            <div class="mt-4">
              <p class="text-uppercase text-muted small mb-1">Informasi tambahan</p>
              <ul class="list-group list-group-flush">
                @foreach ($release->metadata as $key => $value)
                  <li class="list-group-item d-flex justify-content-between align-items-start">
                    <span class="fw-semibold">{{ \Illuminate\Support\Str::headline($key) }}</span>
                    <span class="text-muted small text-end">
                      @if (is_array($value))
                        {{ collect($value)->map(function ($innerValue, $innerKey) {
                            return is_array($innerValue)
                                ? $innerKey.': '.json_encode($innerValue)
                                : $innerKey.': '.$innerValue;
                        })->join(', ') }}
                      @else
                        {{ $value }}
                      @endif
                    </span>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif
        </div>
      </section>
    @endif

    <!-- KOMUNITAS: statistik & peta sebaran (App\Support\CommunityStats) -->
    @php
      $communityTotals = $communityStats['totals'] ?? [];
      $communityClusters = $communityStats['clusters'] ?? [];
      $formatCount = fn ($value) => number_format((int) $value, 0, ',', '.');
    @endphp
    @if (($communityTotals['installations'] ?? 0) > 0)
      <section id="komunitas-starbox" class="community-stats card border-0 shadow-sm mb-5" aria-labelledby="community-stats-title">
        <div class="card-body p-4 p-lg-5">
          <div class="text-center mb-4">
            <span class="badge rounded-pill text-bg-primary mb-2">Komunitas StarBox</span>
            <h2 id="community-stats-title" class="h3 fw-bold mb-2">Dipakai di berbagai kota, terus bertambah setiap hari</h2>
            <p class="text-muted mb-0">Pelaku bisnis online, ISP, dan tim marketing mengelola akun mereka dengan StarBox. Saatnya Anda bergabung.</p>
          </div>

          <div class="row g-3 mb-4 text-center">
            <div class="col-6 col-lg">
              <div class="community-stat">
                <span class="community-stat__value">{{ $formatCount($communityTotals['installations']) }}</span>
                <span class="community-stat__label">Total instalasi</span>
              </div>
            </div>
            @if (($communityTotals['active_30d'] ?? 0) > 0)
              <div class="col-6 col-lg">
                <div class="community-stat">
                  <span class="community-stat__value">{{ $formatCount($communityTotals['active_30d']) }}</span>
                  <span class="community-stat__label">Aktif 30 hari terakhir</span>
                </div>
              </div>
            @endif
            @if (($communityTotals['online_24h'] ?? 0) > 0)
              <div class="col-6 col-lg">
                <div class="community-stat">
                  <span class="community-stat__value"><span class="community-live-dot" aria-hidden="true"></span>{{ $formatCount($communityTotals['online_24h']) }}</span>
                  <span class="community-stat__label">Online 24 jam terakhir</span>
                </div>
              </div>
            @endif
            @if (($communityTotals['managed_devices'] ?? 0) > 0)
              <div class="col-6 col-lg">
                <div class="community-stat">
                  <span class="community-stat__value">{{ $formatCount($communityTotals['managed_devices']) }}</span>
                  <span class="community-stat__label">Akun &amp; device dikelola</span>
                </div>
              </div>
            @endif
            @if (($communityTotals['regions'] ?? 0) > 0)
              <div class="col-6 col-lg">
                <div class="community-stat">
                  <span class="community-stat__value">{{ $formatCount($communityTotals['regions']) }}</span>
                  <span class="community-stat__label">Titik wilayah di peta</span>
                </div>
              </div>
            @endif
          </div>

          @if (! empty($communityClusters))
            <div id="communityMap" class="community-map mb-2" role="img" aria-label="Peta sebaran pengguna StarBox"></div>
            <p class="text-muted small text-center mb-4">
              Lokasi hanya dari pengguna yang mengizinkan dan dibulatkan ±{{ $communityStats['grid_km'] ?? 28 }} km;
              tidak ada alamat atau identitas yang ditampilkan.
            </p>
          @endif

          <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="{{ $release ? '#download-aplikasi' : route('releases.archive') }}" class="btn btn-primary btn-lg">Download StarBox Gratis</a>
            <a href="#gabung-komunitas" class="btn btn-outline-primary btn-lg">Gabung Komunitas</a>
          </div>
        </div>
      </section>
    @endif

    @php
      $hasServices = isset($serviceSlides) && $serviceSlides->isNotEmpty();
      $defaultServiceIcon = asset('images/starbox.png');
    @endphp

    @if ($hasServices)
      <section class="mb-5">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h2 class="h5 fw-semibold mb-0">Dukungan Layanan</h2>
       
        </div>
        <div class="service-carousel">
          <div
            id="serviceCarousel"
            class="carousel slide"
            data-bs-ride="carousel"
            data-bs-interval="3000"
            data-bs-touch="true"
            data-bs-wrap="true"
          >
            <div class="carousel-inner">
              @foreach ($serviceSlides as $index => $slide)
                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                  <div class="service-chip-row">
                    @foreach ($slide['top'] as $service)
                      @php
                        $isLocalLink = ! empty($service['is_local']);
                        $href = $isLocalLink ? url($service['url']) : ($service['url'] ?: '#');
                        $target = $isLocalLink ? '_self' : '_blank';
                        $iconPath = $service['icon_url'] ?? $defaultServiceIcon;
                      @endphp
                      <a
                        href="{{ $href }}"
                        class="service-chip"
                        target="{{ $target }}"
                        rel="noopener noreferrer"
                        title="{{ $service['name'] }}"
                      >
                        <span class="service-chip__icon">
                          <img
                            src="{{ $iconPath }}"
                            alt="{{ $service['name'] }}"
                            onerror="this.onerror=null;this.src='{{ $defaultServiceIcon }}';"
                          >
                        </span>
                        <span class="service-chip__label">{{ $service['name'] }}</span>
                      </a>
                    @endforeach
                  </div>
                  @if (($slide['bottom'] ?? collect())->isNotEmpty())
                    <div class="service-chip-row mt-3">
                      @foreach ($slide['bottom'] as $service)
                        @php
                          $isLocalLink = ! empty($service['is_local']);
                          $href = $isLocalLink ? url($service['url']) : ($service['url'] ?: '#');
                          $target = $isLocalLink ? '_self' : '_blank';
                          $iconPath = $service['icon_url'] ?? $defaultServiceIcon;
                        @endphp
                        <a
                          href="{{ $href }}"
                          class="service-chip"
                          target="{{ $target }}"
                          rel="noopener noreferrer"
                          title="{{ $service['name'] }}"
                        >
                          <span class="service-chip__icon">
                            <img
                              src="{{ $iconPath }}"
                              alt="{{ $service['name'] }}"
                              onerror="this.onerror=null;this.src='{{ $defaultServiceIcon }}';"
                            >
                          </span>
                          <span class="service-chip__label">{{ $service['name'] }}</span>
                        </a>
                      @endforeach
                    </div>
                  @endif
                </div>
              @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#serviceCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#serviceCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Next</span>
            </button>
            <div class="carousel-indicators position-static mt-3">
              @foreach ($serviceSlides as $index => $slide)
                <button
                  type="button"
                  data-bs-target="#serviceCarousel"
                  data-bs-slide-to="{{ $index }}"
                  class="{{ $index === 0 ? 'active' : '' }}"
                  aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                  aria-label="Slide {{ $index + 1 }}"
                ></button>
              @endforeach
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- COMMUNITY -->
    <section id="gabung-komunitas" class="community-card text-center py-5">
      <h2 class="h4 fw-semibold mb-3">Bergabung dengan Komunitas Pengguna StarBox</h2>
      <p class="text-muted mb-4">
        Nikmati kontrol penuh atas device dan emulator Anda.  
        Kelola WhatsApp, Shopee, Telegram, dan sistem otomatis lainnya langsung dari satu dashboard.
      </p>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        @if ($release)
          <a href="#download-aplikasi" class="btn btn-primary btn-lg">Download StarBox Gratis</a>
        @else
          <a href="{{ route('releases.archive') }}" class="btn btn-primary btn-lg">Lihat Download</a>
        @endif
      </div>
      <div class="mt-4 pt-4 border-top">
        <p class="text-muted small mb-3">Akun bersifat opsional untuk pengguna yang ingin mengakses dashboard.</p>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
          <a href="{{ route('register') }}" class="btn btn-outline-primary">Daftar</a>
          <a href="{{ route('login') }}" class="btn btn-outline-secondary">Login</a>
        </div>
      </div>
      <div class="contact-card mt-5 mx-auto" style="max-width: 780px;">
        <p class="contact-card__subtitle text-center mb-4">
          Hubungi kami melalui kanal favorit Anda. Tim support siap membantu 24/7.
        </p>
        <div class="contact-chip-grid">
          @if ($supportEmail)
            <a href="mailto:{{ $supportEmail }}" class="contact-chip">
              <span class="contact-chip__icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                  <polyline points="3 7 12 13 21 7"></polyline>
                </svg>
              </span>
              <div class="contact-chip__body">
                <span class="contact-chip__label">Email</span>
                <span class="contact-chip__value">{{ $supportEmail }}</span>
              </div>
            </a>
          @endif

          @if ($primaryWhatsapp)
            @php
              $whatsappNumber = preg_replace('/\D/', '', $primaryWhatsapp);
              $whatsappLink = $whatsappNumber ? 'https://wa.me/'.$whatsappNumber : null;
            @endphp
            @if ($whatsappLink)
              <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="contact-chip">
            @else
              <div class="contact-chip">
            @endif
                <span class="contact-chip__icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 20l1.1-3.2a8 8 0 1 1 3 2L5 20z"></path>
                    <path d="M10 9c0.5 1.8 2 3.3 3.8 3.8l1.1-1.1a1 1 0 0 1 1.1-0.24l2 0.7"></path>
                  </svg>
                </span>
                <div class="contact-chip__body">
                  <span class="contact-chip__label">WhatsApp</span>
                  <span class="contact-chip__value">{{ $primaryWhatsapp }}</span>
                </div>
            @if ($whatsappLink)
              </a>
            @else
              </div>
            @endif
          @endif

          @if ($supportFacebook)
            @php
              $facebookUrl = \Illuminate\Support\Str::startsWith($supportFacebook, ['http://', 'https://'])
                  ? $supportFacebook
                  : 'https://facebook.com/'.ltrim($supportFacebook, '/');
            @endphp
            <a href="{{ $facebookUrl }}" target="_blank" rel="noopener" class="contact-chip">
              <span class="contact-chip__icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M15 3h4V0h-4c-3.3 0-6 2.7-6 6v3H6v4h3v11h4V13h3.2l0.8-4H13V6c0-1.1 0.9-2 2-2z"></path>
                </svg>
              </span>
              <div class="contact-chip__body">
                <span class="contact-chip__label">Facebook</span>
                <span class="contact-chip__value">{{ $supportFacebook }}</span>
              </div>
            </a>
          @endif

          <a href="https://t.me/starboxemulator" target="_blank" rel="noopener" class="contact-chip">
            <span class="contact-chip__icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0h-.056zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.479.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
              </svg>
            </span>
            <div class="contact-chip__body">
              <span class="contact-chip__label">Telegram</span>
              <span class="contact-chip__value">@starboxemulator</span>
              <span class="text-muted small">Gabung untuk masukan & info perkembangan</span>
            </div>
          </a>

          @if ($addressCompany)
            <div class="contact-chip">
              <span class="contact-chip__icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                  <path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"></path>
                  <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
              </span>
              <div class="contact-chip__body">
                <span class="contact-chip__label">Alamat</span>
                <span class="contact-chip__value">{{ $addressCompany }}</span>
              </div>
            </div>
          @endif
        </div>
      </div>
    </section>
  </div>

  <footer class="site-footer mt-4">
    <div class="container py-4">
      <div class="site-footer__content">
        <span>© {{ now()->year }} {{ $companyName }}. Hak cipta dilindungi.</span>
        <span>Powered by <a href="https://1112-project.com" target="_blank" rel="noopener">1112 Project</a></span>
      </div>
    </div>
  </footer>

  @if (! empty($communityClusters))
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
      (function () {
        const el = document.getElementById('communityMap');
        if (!el || typeof L === 'undefined') return;
        const clusters = @json($communityClusters);
        const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 10,
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        const maxCount = Math.max(...clusters.map((c) => c.count), 1);
        const bounds = [];
        clusters.forEach((c) => {
          const radius = 6 + 18 * Math.sqrt(c.count / maxCount);
          L.circleMarker([c.lat, c.lng], {
            radius,
            color: c.online > 0 ? '#16a34a' : '#0d6efd',
            fillColor: c.online > 0 ? '#22c55e' : '#3b82f6',
            fillOpacity: 0.55,
            weight: 1.5,
          })
            .bindPopup(`<strong>${c.count} pengguna StarBox</strong><br>${c.online} online 24 jam terakhir`)
            .addTo(map);
          bounds.push([c.lat, c.lng]);
        });
        if (bounds.length === 1) map.setView(bounds[0], 8);
        else map.fitBounds(bounds, { padding: [30, 30], maxZoom: 8 });
      })();
    </script>
  @endif

  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"
  ></script>
</body>
</html>
