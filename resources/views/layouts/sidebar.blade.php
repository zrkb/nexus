<!-- NAVIGATION
================================================== -->

{{-- Wrapper lets the theme's ":has(.navbar-vertical.fixed-start) ~ .main-content" offset the content --}}
<div>
<nav class="navbar {{ config('nexus.sidebar_color_scheme') }} navbar-vertical fixed-start navbar-expand-md navbar-light" id="sidebar">
    <div class="container-fluid">

      <!-- Toggler -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarCollapse" aria-controls="sidebarCollapse" aria-expanded="false" aria-label="Toggle navigation">
        <i class='bx bx-menu'></i>
      </button>

      <!-- Brand -->
      <a class="navbar-brand my-3 text-start" href="{{ route('app') }}">
        <h3 class="text-inherit m-0">
            <i class='bx bxs-cube-alt text-primary'></i>
            {{ config('app.name') }}
        </h3>
      </a>

      <!-- User (xs) -->
      <div class="navbar-user d-md-none">
        @include('nexus::layouts/menu')
      </div>

      <!-- Collapse -->
      <div class="collapse navbar-collapse mt-3 pt-3" id="sidebarCollapse">

        @include('nexus::sidebar/general')

        <!-- Push content down -->
        <div class="mt-auto"></div>

        <!-- Bottom Content -->

      </div>
      <!-- / .navbar-collapse -->
    </div>
  </nav>
</div>
