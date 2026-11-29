@php
    $initials = collect(preg_split('/\s+/', trim($branch->name)))->take(3)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $home = $page->slug === 'home';
    $admissions = $navigation->firstWhere('slug', 'admissions');
    $photos = $photos ?? collect();
    $hero = $photos->first();
    $mediaUrl = fn ($photo) => (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '')
        . route('directory.media', [$branch->slug, $photo->id], absolute: false);
    $sections = $sections ?? collect();
    $contact = $sections->get('contact');
    $homepage = json_decode($site->homepage_sections ?? 'null', true);
    $stats = collect(is_array($homepage['statistics'] ?? null) ? $homepage['statistics'] : [])
        ->filter(fn ($stat) => is_string($stat['value'] ?? null) && is_string($stat['label'] ?? null)
            && trim($stat['value']) !== '' && trim($stat['label']) !== '')
        ->take(4);
    $sectionOrder = ['about', 'academics', 'admissions', 'facilities', 'gallery', 'contact'];
@endphp
<a class="ifs-skip" href="#school-content">Skip to content</a>
<header class="ifs-header">
    <div class="wrap masthead">
        <a class="ifs-brand" href="{{ $pageUrl() }}">
            <span class="ifs-monogram" aria-hidden="true">{{ $initials }}</span>
            <span>{{ $branch->name }}</span>
        </a>
        @if($navigation->isNotEmpty())
            <nav aria-label="School pages">
                @foreach($navigation as $item)
                    <a href="{{ $home && $sections->has($item->slug) ? '#'.$item->slug : $pageUrl($item->slug) }}" @if($item->slug === $page->slug) aria-current="page" @endif>{{ $item->title }}</a>
                @endforeach
            </nav>
        @endif
        @if($admissions)
            <a class="ifs-button ifs-header-action" href="{{ $home && $sections->has('admissions') ? '#admissions' : $pageUrl('admissions') }}">Apply now</a>
        @endif
    </div>
</header>
<main id="school-content" class="ifs-main">
    @if($home)
        <section class="ifs-hero">
            <div class="wrap ifs-hero-grid">
                <div>
                    <p class="ifs-kicker">{{ $branch->name }}</p>
                    <h1>{{ $branch->name }}</h1>
                    <div class="ifs-actions">
                        @if($admissions)<a class="ifs-button" href="{{ $pageUrl($admissions->slug) }}">Apply now <span aria-hidden="true">↗</span></a>@endif
                        @if($contact)<a class="ifs-secondary" href="#contact">Contact us</a>@endif
                    </div>
                </div>
                @if($hero)
                    <figure class="ifs-hero-photo">
                        <img src="{{ $mediaUrl($hero) }}" alt="{{ $hero->alt_text ?: $hero->caption ?: 'School campus' }}" fetchpriority="high">
                    </figure>
                @elseif(app()->environment('local') && is_file(public_path('school-themes/ifs-classroom.webp')))
                    <figure class="ifs-hero-photo">
                        <img src="{{ asset('school-themes/ifs-classroom.webp') }}" alt="Illustrative classroom scene" fetchpriority="high">
                        <figcaption>Illustrative preview image</figcaption>
                    </figure>
                @else
                    <div class="ifs-hero-mark" aria-hidden="true"><span>{{ $initials }}</span></div>
                @endif
            </div>
        </section>
        @if($stats->isNotEmpty())
            <dl class="wrap ifs-stats" aria-label="School statistics">
                @foreach($stats as $stat)
                    <div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>
                @endforeach
            </dl>
        @endif
        @if($document ?? $blocks)
            <article class="wrap ifs-copy">
                @include('school-pages.content')
            </article>
        @endif
        @foreach($sectionOrder as $slug)
            @continue(! $sections->has($slug))
            @php
                $section = $sections->get($slug);
                $content = json_decode($section->content ?? 'null', true);
                $sectionBlocks = $content['blocks'] ?? $content ?? [];
            @endphp
            <section id="{{ $slug }}" class="ifs-section">
                <div class="wrap ifs-section-grid">
                    <div>
                        <h2>{{ $section->title }}</h2>
                        <a href="{{ $pageUrl($slug) }}">View {{ strtolower($section->title) }} <span aria-hidden="true">↗</span></a>
                    </div>
                    <div class="ifs-section-content">
                        @include('school-pages.content', ['document' => $content['document'] ?? null, 'blocks' => is_array($sectionBlocks) ? $sectionBlocks : []])
                    </div>
                </div>
            </section>
        @endforeach
        @if($photos->count() > 1)
            <section class="wrap ifs-gallery">
                <h2>Campus life</h2>
                <div class="ifs-gallery-grid">
                    @foreach($photos->slice(1) as $photo)
                        <figure>
                            <img src="{{ $mediaUrl($photo) }}" alt="{{ $photo->alt_text ?: $photo->caption ?: 'School campus' }}" loading="lazy">
                            @if($photo->caption)<figcaption>{{ $photo->caption }}</figcaption>@endif
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
        @if($admissions && ! $sections->has('admissions'))
            <section class="wrap ifs-admissions">
                <h2>Planning your next school year?</h2>
                <a class="ifs-button" href="{{ $pageUrl($admissions->slug) }}">View admissions information <span aria-hidden="true">↗</span></a>
            </section>
        @endif
    @else
        <div class="ifs-inner">
            <div class="wrap">
                <a href="{{ $pageUrl() }}">Home</a>
                <h1>{{ $page->title }}</h1>
            </div>
        </div>
        <article class="wrap ifs-copy">
            @include('school-pages.content')
        </article>
    @endif
</main>
<footer class="ifs-footer">
    <div class="wrap">
        <a href="{{ $pageUrl() }}">{{ $branch->name }}</a>
        @if($site->footer_text)<p>{{ $site->footer_text }}</p>@endif
    </div>
</footer>
