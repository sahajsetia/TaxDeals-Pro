<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    />
</head>

<body class="public-ui public-shell min-h-screen text-black">
    @include('partials.navbar')
    <main class="public-main">
        {{ $slot }}
    </main>
    @include('partials.footer')
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="{{ asset('/js/homepage.js') }}"></script>
    @fluxScripts
</body>

</html>
