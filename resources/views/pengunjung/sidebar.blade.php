<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>@yield('title') - SIKULAP</title>

  <!-- General CSS Files -->
  <link rel="stylesheet" href="{{ asset('assets/modules/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/fontawesome/css/all.min.css') }}">

  <!-- Template CSS -->
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
  @stack('styles')
</head>

<body>
  <div id="app">
    <div class="main-wrapper main-wrapper-1">
      <div class="navbar-bg"></div>
      <nav class="navbar navbar-expand-lg main-navbar">
        <form class="form-inline mr-auto">
          <ul class="navbar-nav mr-3">
            <li><a href="#" data-toggle="sidebar" class="nav-link nav-link-lg"><i class="fas fa-bars"></i></a></li>
          </ul>
        </form>
        <ul class="navbar-nav navbar-right">
          <li class="dropdown">
            <a href="#" data-toggle="dropdown" class="nav-link dropdown-toggle nav-link-lg nav-link-user">
              <img alt="image" src="{{ asset('assets/img/avatar/avatar-1.png') }}" class="rounded-circle mr-1">
              <div class="d-sm-none d-lg-inline-block">Hi, {{ auth()->user()->name }}</div>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
              <div class="dropdown-title">Pengunjung</div>
              <a href="{{ route('pengunjung.profil') }}" class="dropdown-item has-icon">
                <i class="far fa-user"></i> Profil Saya
              </a>
              <div class="dropdown-divider"></div>
              <a href="#" class="dropdown-item has-icon text-danger"
                 onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fas fa-sign-out-alt"></i> Logout
              </a>
              <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
              </form>
            </div>
          </li>
        </ul>
      </nav>

      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
          <div class="sidebar-brand">
            <a href="{{ route('pengunjung.dashboard') }}">SIKULAP</a>
          </div>
          <div class="sidebar-brand sidebar-brand-sm">
            <a href="{{ route('pengunjung.dashboard') }}">SK</a>
          </div>
          <ul class="sidebar-menu">
            <li class="menu-header">Dashboard</li>
            <li class="{{ request()->routeIs('pengunjung.dashboard') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('pengunjung.dashboard') }}">
                <i class="fas fa-fire"></i> <span>Dashboard</span>
              </a>
            </li>

            <li class="menu-header">Kunjungan</li>
            <li class="{{ request()->routeIs('pengunjung.kunjungan.create') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('pengunjung.kunjungan.create') }}">
                <i class="fas fa-calendar-plus"></i> <span>Buat Kunjungan</span>
              </a>
            </li>
            <li class="{{ request()->routeIs('pengunjung.kunjungan.index', 'pengunjung.kunjungan.show') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('pengunjung.kunjungan.index') }}">
                <i class="fas fa-list"></i> <span>Riwayat Kunjungan</span>
              </a>
            </li>

            <li class="menu-header">Akun</li>
            <li class="{{ request()->routeIs('pengunjung.profil*') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('pengunjung.profil') }}">
                <i class="fas fa-user"></i> <span>Profil Saya</span>
              </a>
            </li>
          </ul>
        </aside>
      </div>

      <!-- Main Content -->
      <div class="main-content">
        <section class="section">
          @if(session('success'))
            <div class="alert alert-success alert-dismissible show fade"><div class="alert-body">
              <button class="close" data-dismiss="alert"><span>&times;</span></button>{{ session('success') }}
            </div></div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger alert-dismissible show fade"><div class="alert-body">
              <button class="close" data-dismiss="alert"><span>&times;</span></button>{{ session('error') }}
            </div></div>
          @endif

          @yield('content')
        </section>
      </div>

      <footer class="main-footer">
        <div class="footer-left">
          Copyright &copy; {{ date('Y') }} <div class="bullet"></div> Heartware Digital
        </div>
        <div class="footer-right"></div>
      </footer>
    </div>
  </div>

  <!-- General JS Scripts -->
  <script src="{{ asset('assets/modules/jquery.min.js') }}"></script>
  <script src="{{ asset('assets/modules/popper.js') }}"></script>
  <script src="{{ asset('assets/modules/tooltip.js') }}"></script>
  <script src="{{ asset('assets/modules/bootstrap/js/bootstrap.min.js') }}"></script>
  <script src="{{ asset('assets/modules/nicescroll/jquery.nicescroll.min.js') }}"></script>
  <script src="{{ asset('assets/modules/moment.min.js') }}"></script>
  <script src="{{ asset('assets/js/stisla.js') }}"></script>

  <!-- Template JS File -->
  <script src="{{ asset('assets/js/scripts.js') }}"></script>
  <script src="{{ asset('assets/js/custom.js') }}"></script>

  @stack('scripts')
</body>
</html>