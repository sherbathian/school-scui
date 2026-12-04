<article class="listing{{ ($featuredCard ?? false) ? ' featured-listing' : '' }}">
    @include('directory.listing-logo', ['class' => 'initial', 'size' => 48, 'loading' => 'lazy', 'initialName' => $listing->short_name ?: $listing->name])
    <div class="listing-details">
        <span class="tag verified">✓ Verified</span>
        <h3><a href="{{ route('directory.profile', $listing->slug) }}">{{ $listing->name }}</a></h3>
        @if($listing->area_name || $listing->city_name)
            <p>{{ implode(' · ', array_filter([$listing->area_name, $listing->city_name])) }}</p>
        @endif
        @if($listing->tagline)<p>{{ $listing->tagline }}</p>@endif
    </div>
    @if($featuredCard ?? false)
        <div class="featured-facts">
            @if($listing->curriculum || $listing->education_level)
                <dl>
                    @if($listing->curriculum)<div><dt>Curriculum</dt><dd>{{ $listing->curriculum }}</dd></div>@endif
                    @if($listing->education_level)<div><dt>Education level</dt><dd>{{ $listing->education_level }}</dd></div>@endif
                </dl>
            @endif
            <p class="featured-fee"><span>Monthly fee</span>
                <strong>{{ $listing->monthly_fee !== null ? $listing->fee_currency.' '.number_format($listing->monthly_fee, 2) : 'On enquiry' }}</strong>
            </p>
            @if($campusFacilities->isNotEmpty())
                <ul aria-label="Facilities">@foreach($campusFacilities->take(3) as $facility)<li>{{ $facility->name }}</li>@endforeach</ul>
            @endif
        </div>
    @endif
    <div class="listing-actions">
        @foreach(['saved' => 'Save', 'compare' => 'Compare'] as $key => $label)
            @php($selected = in_array($listing->slug, $key === 'saved' ? ($savedSlugs ?? []) : session('directory.compare', []), true))
            <form method="post" action="{{ route('directory.toggle', [$key, $listing->slug]) }}">
                @csrf <button class="button outline small" aria-pressed="{{ $selected ? 'true' : 'false' }}" aria-label="{{ $label }} {{ $listing->name }}">{{ $selected ? ($key === 'saved' ? 'Saved' : 'Selected') : $label }}</button>
            </form>
        @endforeach
        <a class="button small" href="{{ route('directory.profile', $listing->slug) }}">View profile <span aria-hidden="true">↗</span></a>
    </div>
</article>
