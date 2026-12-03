<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ filemtime(public_path('favicon.ico')) }}">
    <title>@yield('title', 'Find schools, colleges and universities') · TaleemFinder</title>
    <meta name="description" content="@yield('description', 'Find and compare verified educational institutions in Islamabad and Rawalpindi.')">
    @yield('robots')
    <link rel="stylesheet" href="{{ asset('taleemfinder.css') }}?v={{ filemtime(public_path('taleemfinder.css')) }}">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
@yield('utility')
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="{{ route('directory.home') }}">
            <span class="brand-mark">@include('directory.icon', ['icon' => 'cap'])</span>
            <span>Taleem<b>Finder</b><small>taleemfinder.pk</small></span>
        </a>
        <button type="button" class="header-menu-toggle" aria-expanded="false" aria-controls="directory-menu" hidden>
            <span class="header-menu-icon" aria-hidden="true"></span> Menu
        </button>
        <div class="header-menu" id="directory-menu">
            <nav aria-label="Main navigation">
                <details class="public-nav-menu" name="directory-navigation"><summary>Find Schools</summary><div>
                    <a href="{{ route('directory.category', 'schools') }}">All schools</a>
                    <a href="{{ route('directory.category', ['schools', 'islamabad']) }}">Schools in Islamabad</a>
                    <a href="{{ route('directory.category', ['schools', 'rawalpindi']) }}">Schools in Rawalpindi</a>
                </div></details>
                <details class="public-nav-menu" name="directory-navigation"><summary>Higher Ed &amp; Skills</summary><div>
                    @foreach (array_slice(\App\Http\Controllers\PublicDirectoryController::TYPES, 1, null, true) as $path => [, $label])
                        <a href="{{ route('directory.category', $path) }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('directory.resources', 'courses') }}">Courses</a>
                </div></details>
                <a class="header-admissions" href="{{ route('directory.resources', 'admissions') }}">Admissions</a>
                <details class="public-nav-menu" name="directory-navigation"><summary>Community</summary><div>
                    @foreach (array_diff_key(\App\Http\Controllers\PublicResourcesController::PAGES, array_flip(['courses', 'admissions'])) as $key => [$label])
                        <a href="{{ route('directory.resources', $key) }}">{{ $label }}</a>
                    @endforeach
                </div></details>
            </nav>
            <div class="header-actions">
                <a class="header-compare" href="{{ route('directory.collection', 'compare') }}">@include('directory.icon', ['icon' => 'compare']) Compare <span>{{ count(session('directory.compare', [])) }}</span></a>
                <a class="header-saved" aria-label="Saved listings" title="Saved listings" href="{{ route('directory.collection', 'saved') }}">@include('directory.icon', ['icon' => 'bookmark'])</a>
                <a class="button header-add" href="{{ route('directory.for-schools') }}">@include('directory.icon', ['icon' => 'plus']) Add Your School</a>
                @auth
                    <a class="button header-account" href="{{ route('directory.dashboard') }}">My account</a>
                @else
                    <a href="{{ route('directory.sign-in') }}">Sign In</a>
                    <a class="button header-account" href="{{ route('directory.sign-up') }}">Sign Up</a>
                @endauth
            </div>
        </div>
    </div>
</header>
<script>
    const directoryMenu = document.getElementById('directory-menu');
    const directoryMenuToggle = document.querySelector('.header-menu-toggle');
    const dropdowns = directoryMenu.querySelectorAll('.public-nav-menu');
    const desktopHover = window.matchMedia('(min-width: 641px) and (any-hover: hover)');

    dropdowns.forEach(dropdown => {
        dropdown.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse' && desktopHover.matches) {
                dropdown.open = true;
            }
        });
        dropdown.addEventListener('pointerleave', event => {
            if (event.pointerType === 'mouse' && desktopHover.matches
                && !dropdown.querySelector('a:focus-visible')) {
                dropdown.open = false;
            }
        });
        dropdown.addEventListener('focusout', event => {
            if (!dropdown.contains(event.relatedTarget) && !dropdown.matches(':hover')) {
                dropdown.open = false;
            }
        });
    });

    document.addEventListener('click', event => {
        dropdowns.forEach(dropdown => {
            if (!dropdown.contains(event.target)) {
                dropdown.open = false;
            }
        });
    });

    directoryMenuToggle.hidden = false;
    directoryMenuToggle.addEventListener('click', () => {
        const wasOpen = directoryMenuToggle.getAttribute('aria-expanded') === 'true';
        directoryMenuToggle.setAttribute('aria-expanded', String(!wasOpen));
    });
    directoryMenu.addEventListener('keydown', event => {
        if (event.key !== 'Escape') {
            return;
        }

        const dropdown = directoryMenu.querySelector('.public-nav-menu[open]');
        if (dropdown) {
            dropdown.open = false;
            if (dropdown.contains(event.target)) {
                dropdown.querySelector('summary').focus();
            }
            return;
        }

        if (directoryMenuToggle.getAttribute('aria-expanded') === 'true'
            && directoryMenuToggle.getClientRects().length) {
            directoryMenuToggle.setAttribute('aria-expanded', 'false');
            directoryMenuToggle.focus();
        }
    });
</script>
<main id="content">
    @if(session('directory_message'))
        <p class="wrap notice" role="status">{{ session('directory_message') }}</p>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div><a class="brand" href="{{ route('directory.home') }}"><span class="brand-mark" aria-hidden="true">TF</span><span>Taleem<b>Finder</b></span></a>
            <p>Discover and compare education options across Islamabad and Rawalpindi.</p></div>
        <div><h2>Directories</h2>@foreach (\App\Http\Controllers\PublicDirectoryController::TYPES as $path => [, $label])
            <a href="{{ route('directory.category', $path) }}">{{ $label }}</a>@endforeach</div>
        <div><h2>Resources</h2>
            @foreach(\App\Http\Controllers\PublicResourcesController::PAGES as $key => [$label])
                <a href="{{ route('directory.resources', $key) }}">{{ $label }}</a>
            @endforeach<a href="{{ route('directory.collection', 'compare') }}">Compare institutions</a><a href="{{ route('directory.collection', 'saved') }}">Saved listings</a></div>
        <div><h2>TaleemFinder</h2><a href="{{ route('directory.about') }}">About us</a><a href="{{ route('directory.contact') }}">Contact support</a><a href="{{ route(auth()->check() ? 'institute.new' : 'institute.register') }}">Institute registration</a>
            <a href="{{ route('directory.for-schools') }}">For schools</a>
            @foreach(['community-privacy' => 'Community privacy', 'terms-of-use' => 'Terms of use', 'copyright-takedown' => 'Copyright and takedown'] as $topic => $label)
                <a href="{{ route('directory.policy', $topic) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="wrap footer-bottom">© {{ now()->year }} TaleemFinder</div>
</footer>
</body>
</html>
