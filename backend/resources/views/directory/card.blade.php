@php
    $profileUrl = route('directory.profile', $listing->slug);
    $saved = in_array($listing->slug, $savedSlugs ?? [], true);
    $compared = in_array($listing->slug, session('directory.compare', []), true);
    $campusFacilities = $cardFacilities->get($listing->id, collect());
    $location = implode(' · ', array_filter([$listing->area_name, $listing->city_name]));
@endphp
<article class="listing institution-card">
    <div class="institution-card-head">
        <div class="institution-card-top">
            <span class="tag verified">✓ Verified</span>
            <form method="post" action="{{ route('directory.toggle', ['saved', $listing->slug]) }}">
                @csrf
                <button type="submit" class="button outline institution-save" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                    aria-label="Save {{ $listing->name }}" title="{{ $saved ? 'Remove from saved listings' : 'Save listing' }}">
                    @include('directory.icon', ['icon' => 'bookmark'])
                </button>
            </form>
        </div>
        <div class="institution-card-identity">
            @include('directory.listing-logo', ['class' => 'initial', 'size' => 48, 'loading' => 'lazy', 'initialName' => $listing->short_name ?: $listing->name])
            <div class="listing-details">
                <h3><a href="{{ $profileUrl }}">{{ $listing->name }}</a></h3>
                @if($location)<p class="institution-location">@include('directory.icon', ['icon' => 'pin']) {{ $location }}</p>@endif
                @if($listing->tagline)<p>{{ $listing->tagline }}</p>@endif
            </div>
        </div>
    </div>
    <div class="institution-card-facts">
        @if($listing->curriculum || $listing->education_level)
            <dl>
                @if($listing->curriculum)<div><dt>Curriculum</dt><dd>{{ $listing->curriculum }}</dd></div>@endif
                @if($listing->education_level)<div><dt>Education level</dt><dd>{{ $listing->education_level }}</dd></div>@endif
            </dl>
        @endif
        <p class="institution-fee">@include('directory.icon', ['icon' => 'fee']) <span>Monthly fee</span>
            <strong>{{ $listing->monthly_fee !== null ? $listing->fee_currency.' '.number_format($listing->monthly_fee, 2) : 'On enquiry' }}</strong>
        </p>
        @if($campusFacilities->isNotEmpty())
            <ul aria-label="Facilities">
                @foreach($campusFacilities->take(3) as $facility)<li>{{ $facility->name }}</li>@endforeach
                @if($campusFacilities->count() > 3)<li>+{{ $campusFacilities->count() - 3 }} more</li>@endif
            </ul>
        @endif
    </div>
    <div class="institution-card-actions">
        <a class="button" href="{{ $profileUrl }}">View profile</a>
        <form method="post" action="{{ route('directory.toggle', ['compare', $listing->slug]) }}">
            @csrf
            <button type="submit" class="button outline institution-compare" aria-pressed="{{ $compared ? 'true' : 'false' }}"
                aria-label="Compare {{ $listing->name }}">
                @include('directory.icon', ['icon' => $compared ? 'check' : 'compare'])
                {{ $compared ? 'Selected' : 'Compare' }}
            </button>
        </form>
    </div>
</article>
