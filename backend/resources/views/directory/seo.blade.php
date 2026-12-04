@php
    $pageTitle = ($seoTitle ?? html_entity_decode($__env->yieldContent('title', 'Find schools, colleges and universities'), ENT_QUOTES | ENT_HTML5, 'UTF-8')).' · TaleemFinder';
    $pageDescription = $seoDescription ?? html_entity_decode($__env->yieldContent('description', 'Find and compare verified educational institutions in Islamabad and Rawalpindi.'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoRoute = request()->route();
    $parameters = $seoRoute->parameters();
    $page = filter_var(request()->query('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
    if ($page !== false && !array_intersect(array_keys(request()->query()), \App\Http\Controllers\PublicDirectoryController::SEARCH_PARAMETERS)) {
        $parameters['page'] = $page;
    }
    $canonical = $seoCanonical ?? \App\Http\Controllers\PublicDirectoryController::seoUrl($seoRoute->getName(), $parameters);
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<link rel="canonical" href="{{ $canonical }}">
@if($seoNoindex ?? false)
    <meta name="robots" content="noindex, follow">
@else
    @yield('robots')
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="TaleemFinder">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="en_PK">
<meta name="twitter:card" content="{{ ($seoLargeImage ?? false) ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">
@isset($seoImage)
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
@endisset
@foreach($seoSchema ?? [] as $schema)
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org'] + $schema, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endforeach
