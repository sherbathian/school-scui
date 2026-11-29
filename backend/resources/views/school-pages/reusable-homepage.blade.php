@php
    $visible = collect(\App\Services\SchoolHomepage::SECTIONS)->diff(array_filter((array) ($homepage['hidden_sections'] ?? []), 'is_string'));
    $visiblePages = $visible->map(fn ($slug) => $sections->get($slug))->filter()->keyBy('slug');
    $photoById = $photos->keyBy('id');
    $findPhoto = fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id)) ? $photoById->get($id) : null;
    $hero = $findPhoto($homepage['hero_image_id'] ?? null);
    $about = $findPhoto($homepage['about_image_id'] ?? null);
    $gallery = collect((array) ($homepage['gallery_image_ids'] ?? []))->map($findPhoto)->filter()->unique('id');
    $photoUrl = fn ($photo) => (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '')
        . route('directory.media', [$branch->slug, $photo->id], absolute: false);
    $stats = collect((array) ($homepage['statistics'] ?? []))
        ->filter(fn ($stat) => is_string($stat['label'] ?? null) && is_string($stat['value'] ?? null))->take(4);
    $headline = $homepage['hero_headline'] ?? null;
@endphp
<a class="school-home-skip" href="#main-content">Skip to content</a>
<header>
    <div class="wrap masthead">
        <a class="brand" href="{{ $pageUrl() }}">{{ $branch->name }}</a>
        <nav aria-label="Homepage sections">
            @foreach($visible as $slug)
                @if($visiblePages->has($slug) || ($slug === 'gallery' && $gallery->isNotEmpty()))
                    <a href="#{{ $slug }}">{{ $visiblePages->get($slug)?->title ?? 'Gallery' }}</a>
                @endif
            @endforeach
        </nav>
    </div>
</header>
<main id="main-content" class="school-home">
    <section class="school-home-hero">
        <div @class(['wrap', 'school-home-grid' => $hero])>
            <div>
                <h1>{{ is_string($headline) && trim($headline) !== '' ? $headline : $branch->name }}</h1>
                @include('school-pages.content')
                @if($visiblePages->has('admissions'))
                    <a class="school-home-action" href="#admissions">Admissions</a>
                @endif
                @if($visiblePages->has('contact'))
                    <a class="school-home-action school-home-contact" href="#contact">Contact</a>
                @endif
            </div>
            @if($hero)
                <img src="{{ $photoUrl($hero) }}" alt="{{ $hero->alt_text ?? '' }}" fetchpriority="high">
            @endif
        </div>
    </section>
    @if($stats->isNotEmpty())
        <dl class="wrap school-home-stats" aria-label="School statistics">
            @foreach($stats as $stat)
                <div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>
            @endforeach
        </dl>
    @endif
    @foreach($visible as $slug)
        @php
            $section = $visiblePages->get($slug);
            $hasGallery = $slug === 'gallery' && $gallery->isNotEmpty();
            $sectionContent = json_decode($section?->content ?? 'null', true);
            $sectionBlocks = $sectionContent['blocks'] ?? $sectionContent ?? [];
        @endphp
        @continue(! $section && ! $hasGallery)
        <section id="{{ $slug }}" class="school-home-section">
            <div class="wrap">
                <h2>{{ $section?->title ?? 'Gallery' }}</h2>
                @if($slug === 'about' && $about)
                    <img class="school-home-about" src="{{ $photoUrl($about) }}" alt="{{ $about->alt_text ?? '' }}" loading="lazy">
                @endif
                @include('school-pages.content', ['document' => $sectionContent['document'] ?? null, 'blocks' => is_array($sectionBlocks) ? $sectionBlocks : []])
                @if($hasGallery)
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
