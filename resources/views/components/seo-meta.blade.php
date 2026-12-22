@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'url' => null,
    'type' => 'website',
    'robots' => 'index, follow',
    'includeUrl' => true,
])

@php
    $defaultTitle = 'eRapat | Pemkab Sinjai';
    $finalTitle = $title ? $title : $defaultTitle;

    $defaultDescription = 'Manajemen Rapat Pemerintah Kabupaten Sinjai';
    $finalDescription = $description ? $description : $defaultDescription;

    $finalImage = $image ? $image : asset('img/meta.png');
    $finalUrl = $url ? $url : url()->current();
    $finalRobots = $robots ? $robots : 'index, follow';
@endphp

<!-- Primary Meta Tags -->
<title>{{ $finalTitle }}</title>
<meta name="description" content="{{ $finalDescription }}">
<meta name="robots" content="{{ $finalRobots }}">
<meta name="theme-color" content="#059669">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('img/logo.png') }}">
@if($includeUrl)
<link rel="canonical" href="{{ $finalUrl }}">
@endif

<!-- Open Graph / Facebook / WhatsApp -->
<meta property="og:type" content="{{ $type }}">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="eRapat Pemkab Sinjai">
@if($includeUrl)
<meta property="og:url" content="{{ $finalUrl }}">
@endif
<meta property="og:title" content="{{ $finalTitle }}">
<meta property="og:description" content="{{ $finalDescription }}">
<meta property="og:image" content="{{ $finalImage }}">
@if($finalImage === asset('img/meta.png'))
<meta property="og:image:width" content="1640">
<meta property="og:image:height" content="924">
@endif
<meta property="og:image:alt" content="{{ $finalTitle }}">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
@if($includeUrl)
<meta name="twitter:url" content="{{ $finalUrl }}">
@endif
<meta name="twitter:title" content="{{ $finalTitle }}">
<meta name="twitter:description" content="{{ $finalDescription }}">
<meta name="twitter:image" content="{{ $finalImage }}">
<meta name="twitter:image:alt" content="{{ $finalTitle }}">
