@php
    $metaTitle = $meta['title'] ?? ($fallbackTitle ?? 'Employee Profile — Waldo Kamkaj');
    $metaDescription = $meta['description'] ?? 'Employee Profile — Waldo Kamkaj';
    $metaImage = $meta['image'] ?? asset('pwa-icons/icon-512x512.png');
    $metaImageAlt = $meta['imageAlt'] ?? 'Waldo Kamkaj';
    $metaUrl = $meta['url'] ?? url()->current();
@endphp
<title>{{ $metaTitle }}</title>
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="description" content="{{ $metaDescription }}">
<meta property="og:type" content="profile">
<meta property="og:site_name" content="Waldo Kamkaj">
<meta property="og:url" content="{{ $metaUrl }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $metaImage }}">
@if (str_starts_with($metaImage, 'https://'))
    <meta property="og:image:secure_url" content="{{ $metaImage }}">
@endif
<meta property="og:image:type" content="image/png">
<meta property="og:image:alt" content="{{ $metaImageAlt }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
