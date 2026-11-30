@php
    $showBrandPanel = $ifsHomepage || $efaHomepage || $mehriaHomepage;
    $visible = collect(\App\Services\SchoolHomepage::SECTIONS)->diff(array_filter((array) ($homepage['hidden_sections'] ?? []), 'is_string'));
    $visiblePages = $visible->map(fn ($slug) => $sections->get($slug))->filter()->keyBy('slug');
    $hasPrograms = $mehriaHomepage && $programPages->isNotEmpty();
    $sectionLabel = fn ($slug) => $visiblePages->get($slug)?->title ?? ($slug === 'academics' && $hasPrograms ? 'Programs' : ucfirst($slug));

    $photoById = $photos->keyBy('id');
    $findPhoto = fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id)) ? $photoById->get($id) : null;
    $explicitPhotos = \App\Services\SchoolHomepage::enabled($homepage);
    $hero = $explicitPhotos ? $findPhoto($homepage['hero_image_id'] ?? null) : $photos->first();
    $about = $explicitPhotos ? $findPhoto($homepage['about_image_id'] ?? null) : $photos->get(1);
    $gallery = collect((array) ($homepage['gallery_image_ids'] ?? []))->map($findPhoto)->filter()->unique('id');
    if (! $explicitPhotos) {
        $gallery = $photos->slice($visiblePages->has('about') ? 2 : 1);
    }
    $collage = collect([$hero])->filter();
    if ($mehriaHomepage && ! $explicitPhotos) {
        $collage = $photos->take(3);
    }
    $copy = fn ($key) => is_string($homepage[$key] ?? null) ? trim($homepage[$key]) : '';
    $aboutHeading = $copy('about_heading');
    $aboutIntro = $copy('about_intro');
    $values = array_filter(['Our Vision' => $copy('vision'), 'Our Mission' => $copy('mission')], fn ($text) => $text !== '');
    $hasAbout = $aboutHeading !== '' || $aboutIntro !== '' || $values !== [];
    $showSectionLink = fn ($slug) => $visiblePages->has($slug)
        || ($slug === 'gallery' && $gallery->isNotEmpty())
        || ($slug === 'about' && $hasAbout)
        || ($slug === 'academics' && $hasPrograms);
    $photoUrl = fn ($photo) => (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '')
        . route('directory.media', [$branch->slug, $photo->id], absolute: false);
    $stats = collect((array) ($homepage['statistics'] ?? []))
        ->filter(fn ($stat) => is_string($stat['label'] ?? null) && is_string($stat['value'] ?? null))->take(4);
    $headline = $homepage['hero_headline'] ?? null;
    $headline = is_string($headline) && trim($headline) !== ''
        ? $headline
        : (strcasecmp($page->title, 'Home') === 0 ? $branch->name : $page->title);
    $initials = collect(preg_split('/\s+/', trim($branch->name)))->take(3)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<a class="school-home-skip" href="#main-content">Skip to content</a>
<header>
    <div class="wrap masthead">
        <a class="brand" href="{{ $pageUrl() }}">
            @if($showBrandPanel)<span class="school-home-badge" aria-hidden="true">{{ $initials }}</span>@endif
            {{ $branch->name }}
        </a>
        <nav aria-label="Homepage sections" @class(['mehria-desktop-nav' => $mehriaHomepage])>
            <a href="#home" aria-current="page">Home</a>
            @foreach($visible as $slug)
                @if($showSectionLink($slug))
                    <a href="#{{ $slug }}">{{ $sectionLabel($slug) }}</a>
                @endif
            @endforeach
        </nav>
        @if($mehriaHomepage)
            <div class="mehria-header-actions">
                <button type="button" id="theme-toggle" aria-label="Toggle dark mode">
                    <span class="dark:hidden" aria-hidden="true">☾</span><span class="hidden dark:inline" aria-hidden="true">☀</span>
                </button>
                <button type="button" id="mobile-menu-btn" aria-label="Toggle navigation" aria-expanded="false" aria-controls="mobile-menu">
                    <span id="hamburger-open" aria-hidden="true">☰</span><span id="hamburger-close" class="hidden" aria-hidden="true">×</span>
                </button>
                @if($visiblePages->has('admissions'))
                    <a class="school-home-action mehria-desktop-nav" href="#admissions">Enroll Now →</a>
                @endif
            </div>
        @elseif($showBrandPanel && $visiblePages->has('admissions'))
            <a class="school-home-action" href="#admissions">Apply Now</a>
        @endif
    </div>
    @if($mehriaHomepage)
        <nav id="mobile-menu" class="hidden wrap" aria-label="Mobile homepage sections">
            <a class="mobile-link" href="#home">Home</a>
            @foreach($visible as $slug)
                @if($showSectionLink($slug))
                    <a class="mobile-link" href="#{{ $slug }}">{{ $sectionLabel($slug) }}</a>
                @endif
            @endforeach
        </nav>
    @endif
</header>
<main id="main-content" class="school-home">
    <section id="home" @class(['school-home-hero', 'islamic-pattern' => $ifsHomepage])>
        <div @class(['wrap', 'school-home-grid' => $hero || $showBrandPanel])>
            <div>
                @if($showBrandPanel && $headline !== $branch->name)
                    <p class="school-home-kicker">{{ $branch->name }}</p>
                @endif
                <h1 @class(['mehria-headline-accent' => $mehriaHomepage])>{{ $headline }}</h1>
                <div class="school-home-intro">@include('school-pages.content')</div>
                @if($visiblePages->has('admissions'))
                    <a class="school-home-action" href="#admissions">{{ $mehriaHomepage ? 'Enroll Now' : 'Apply Now' }}</a>
                @endif
                @if($visiblePages->has('contact'))
                    <a class="school-home-action school-home-contact" href="#contact">{{ $mehriaHomepage ? 'Visit Our Campus' : 'Contact' }}</a>
                @endif
            </div>
            @if($mehriaHomepage && $collage->isNotEmpty())
                <div class="school-home-collage" data-photo-count="{{ $collage->count() }}">
                    @foreach($collage as $photo)
                        <img src="{{ $photoUrl($photo) }}" alt="{{ $photo->alt_text ?? '' }}"
                            @if($loop->first) fetchpriority="high" @endif>
                    @endforeach
                </div>
            @elseif($mehriaHomepage)
                <div class="mehria-hero-panel">
                    <div class="mehria-photo-placeholder"><strong>{{ $branch->name }}</strong></div>
                    <div class="mehria-photo-placeholder" aria-hidden="true"></div>
                    <div class="mehria-photo-placeholder" aria-hidden="true"></div>
                </div>
            @elseif($hero)
                <img class="school-home-hero-media" src="{{ $photoUrl($hero) }}" alt="{{ $hero->alt_text ?? '' }}" fetchpriority="high">
            @elseif($showBrandPanel)
                <div class="school-home-hero-media school-home-placeholder" aria-hidden="true">{{ $initials }}</div>
            @endif
        </div>
    </section>
    @if($stats->isNotEmpty())
        <section class="school-home-highlights">
        <dl class="wrap school-home-stats" aria-label="School statistics">
            @foreach($stats as $stat)
                <div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>
            @endforeach
        </dl>
        </section>
    @endif
    @foreach($visible as $slug)
        @php
            $section = $visiblePages->get($slug);
            $isAbout = $slug === 'about';
            $hasGallery = $slug === 'gallery' && $gallery->isNotEmpty();
            $sectionContent = json_decode($section?->content ?? 'null', true);
            $sectionBlocks = $sectionContent['blocks'] ?? $sectionContent ?? [];
        @endphp
        @continue(! $showSectionLink($slug))
        <section id="{{ $slug }}" class="school-home-section">
            <div class="wrap">
                <h2>{{ $isAbout && $aboutHeading !== '' ? $aboutHeading : $sectionLabel($slug) }}</h2>
                @if($slug === 'about' && $about)
                    <img class="school-home-about" src="{{ $photoUrl($about) }}" alt="{{ $about->alt_text ?? '' }}" loading="lazy">
                @endif
                @if($isAbout && $aboutIntro !== '')
                    <p class="school-home-about-intro">{{ $aboutIntro }}</p>
                @else
                    @include('school-pages.content', ['document' => $sectionContent['document'] ?? null, 'blocks' => is_array($sectionBlocks) ? $sectionBlocks : []])
                @endif
                @if($isAbout && $values !== [])
                    <div class="school-home-values">
                        @foreach($values as $label => $text)
                            <article><h3>{{ $label }}</h3><p>{{ $text }}</p></article>
                        @endforeach
                    </div>
                @endif
                @if($slug === 'academics' && $hasPrograms)
                    @include('school-pages.mehria-program-tabs')
                @endif
                @if($section)
                    <p><a href="{{ $pageUrl($slug) }}">View {{ $section->title }}</a></p>
                @endif
                @if($hasGallery && $mehriaHomepage)
                    @include('school-pages.mehria-gallery')
                @elseif($hasGallery)
                    <div class="school-home-gallery">
                        @foreach($gallery as $photo)
                            <figure>
                                <a href="{{ $photoUrl($photo) }}"><img src="{{ $photoUrl($photo) }}" alt="{{ $photo->alt_text ?: 'View school photo' }}" loading="lazy"></a>
                                @if($photo->caption)<figcaption>{{ $photo->caption }}</figcaption>@endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endforeach
</main>
<footer class="school-home-footer">
    <div class="wrap">{{ $site->footer_text ?: $branch->name }}</div>
</footer>
