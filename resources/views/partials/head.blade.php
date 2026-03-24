<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="google-site-verification" content="H5QbHBIRmeEKgqbGVspJZJej5vPu09zEZKhtypH5F6w" />
<meta name="keywords" content="US Tax Deals, tax accounting firm USA, CPA services online, bookkeeping services USA, IRS enrolled agent, expat tax filing, FBAR FATCA filing, ITIN processing, business tax filing, small business accounting, tax planning services, Indian tax filing USA, H1B tax filing, international tax services">
<meta property="og:title" content="{{ $title ?? 'UsTaxDeals' }}">
<meta property="og:description" content="{{ $description ?? '' }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/logo.svg') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title ?? 'US Tax Deals' }}">
<meta name="twitter:description" content="{{ $description ?? 'Professional tax, accounting & bookkeeping services for individuals, businesses, CPAs, and international clients.' }}">
<meta name="twitter:image" content="{{ asset('images/logo.svg') }}">
<meta name="twitter:site" content="@ustaxdeals">

<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
<link rel="canonical" href="{{ url()->current() }}">
<meta name="author" content="US Tax Deals">
@stack('head')

<title>{{ $title ?? config('app.name') }}</title>
@if (!empty($description))
    <meta name="description" content="{{ $description }}">
@endif

<!-- Favicon for most browsers -->
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<!-- SVG favicon for modern browsers -->
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

<!-- Apple Touch Icon (iPhone / iPad) -->
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" />
<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<link href="{{ asset('/css/homepage.css') }}" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])