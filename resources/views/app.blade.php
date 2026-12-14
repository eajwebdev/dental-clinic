<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ $seo['title'] ?? 'Alipan Dental Clinic' }}</title>
        @isset($seo)
            <meta name="description" content="{{ $seo['description'] }}">
            <link rel="canonical" href="{{ route('home') }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="Alipan Dental Clinic">
            <meta property="og:title" content="{{ $seo['title'] }}">
            <meta property="og:description" content="{{ $seo['description'] }}">
            <meta property="og:url" content="{{ route('home') }}">
            <meta property="og:image" content="{{ asset('images/brand/og-image.png') }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="Alipan Dental Clinic. Book your appointment online. 0955 664 7968">
            <meta name="twitter:card" content="summary_large_image">
            <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @else
            <meta name="robots" content="noindex">
        @endisset
        @isset($private)
            <meta name="referrer" content="no-referrer">
        @endisset

        <link rel="icon" href="/images/brand/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/brand/favicon-16x16.png">
        <link rel="apple-touch-icon" href="/images/brand/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#4F6348">

        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource/cormorant-garamond/files/cormorant-garamond-latin-600-normal.woff2') }}">
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
