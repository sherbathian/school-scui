{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach(['directory.home', 'directory.index', 'directory.about', 'directory.contact', 'directory.for-schools'] as $page)
        <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl($page) }}</loc></url>
    @endforeach
    @foreach(['community-privacy', 'terms-of-use', 'copyright-takedown'] as $topic)
        <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl('directory.policy', [$topic]) }}</loc></url>
    @endforeach
    @foreach(array_keys(\App\Http\Controllers\PublicResourcesController::PAGES) as $resource)
        <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl('directory.resources', [$resource]) }}</loc></url>
    @endforeach
    @foreach($typePaths as $category)
        <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl('directory.category', [$category]) }}</loc></url>
    @endforeach
    @foreach([$cities, $areas] as $locations)
        @foreach($locations as $location)
            @isset($typePaths[$location->institute_type])
                <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl('directory.category', array_filter([$typePaths[$location->institute_type], $location->city, $location->area ?? null])) }}</loc></url>
            @endisset
        @endforeach
    @endforeach
    @foreach($listings as $listing)
        @php($modified = $listing->updated_at ?? $listing->published_at)
        <url><loc>{{ \App\Http\Controllers\PublicDirectoryController::seoUrl('directory.profile', [$listing->slug]) }}</loc>@if($modified)<lastmod>{{ \Illuminate\Support\Carbon::parse($modified)->toDateString() }}</lastmod>@endif</url>
    @endforeach
</urlset>
