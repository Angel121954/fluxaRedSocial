<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
    <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
    @endauth
    <meta name="description" content="@yield('meta_description', 'Fluxa - Plataforma para desarrolladores que quieren compartir su progreso, aprender juntos y crecer como comunidad.')">
    <meta name="keywords" content="Fluxa, desarrollo, programación, comunidad, proyectos, open source">

    <!-- Open Graph / Facebook -->
    <meta property="og:title" content="@yield('og_title', View::yieldContent('title', 'Fluxa'))">
    <meta property="og:description" content="@yield('og_description', 'Plataforma para desarrolladores que quieren compartir su progreso, aprender juntos y crecer como comunidad.')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('og_url', request()->url())">
    <meta property="og:image" content="@yield('og_image', asset('img/favicon.png'))">
    <meta property="og:image:width" content="@yield('og_image_width', '1536')">
    <meta property="og:image:height" content="@yield('og_image_height', '1024')">
    <meta property="og:site_name" content="Fluxa">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', View::yieldContent('title', 'Fluxa'))">
    <meta name="twitter:description" content="@yield('og_description', 'Plataforma para desarrolladores que quieren compartir su progreso, aprender juntos y crecer como comunidad.')">
    <meta name="twitter:image" content="@yield('og_image', asset('img/favicon.png'))">

    @hasSection('canonical')
    <link rel="canonical" href="@yield('canonical')">
    @endif

    <title>@yield('title', 'Fluxa')</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#12b3b6">
    <link rel="apple-touch-icon" href="{{ asset('img/favicons/favicon-180.png') }}">
    <script>
        /* Tema: se aplica antes de pintar para evitar flash (FOUC).
           Persistido en localStorage; sin preferencia guardada, fondo blanco por defecto.
           Las páginas que definen la sección 'force-light' (auth) siempre en claro. */
        (function () {
            @hasSection('force-light')
            document.documentElement.classList.remove('dark');
            @else
            var theme = localStorage.getItem('fluxa-theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
            @endif
        })();
    </script>
    @vite(['resources/css/variables.css', 'resources/css/app.css', 'resources/css/shared/bottom-nav.css', 'resources/css/shared/guest-banner.css', 'resources/css/shared/toast.css', 'resources/css/shared/mentions.css', 'resources/css/profile/shared.css', 'resources/js/app.js'])
    @auth
    @vite('resources/js/shared/index.js')
    @endauth
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/devicons/devicon@latest/devicon.min.css">
    @stack('styles')
    @vite('resources/css/shared/modal-sheet.css')
    @stack('meta')
</head>

<body class="font-sans antialiased" data-user-id="{{ auth()->id() }}"
    @if(request()->routeIs('feed*', 'explore*', 'profile.*'))
    data-bottom-nav-hide
    @endif
    @if(request()->routeIs('messages*'))
    data-no-bottom-padding
    @endif
    @section('body-attributes')@show>
    <a class="skip-link" href="#main-content">Saltar al contenido</a>
    @yield('content')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <x-toast />

    @auth
    @if(! request()->routeIs('onboarding.*') && ! request()->routeIs('admin.*'))
    <x-bottom-nav
        :unread-notifications="$unreadNotifications ?? 0"
        :unread-messages="$unreadMessages ?? 0" />
    @endif
    @endauth

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Cargar lista de notificaciones
            if (typeof initNotificationsList === 'function') {
                initNotificationsList();
            }

            // Inicializar realtime
            var userId = document.body.dataset.userId;
            if (userId && typeof initNotificationsRealtime === 'function') {
                initNotificationsRealtime(userId);
            }
        });
    </script>

    @stack('scripts')
</body>

</html>