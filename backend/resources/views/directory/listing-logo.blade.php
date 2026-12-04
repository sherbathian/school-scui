@php
    $logo = $listing->logo_path;
    $logoUrl = is_string($logo) && preg_match('~\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(?:png|jpe?g|webp|gif|avif)\z~i', $logo)
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($logo)
        ? route('directory.logo', $listing->slug) : null;
@endphp
<span class="{{ $class }}">@if($logoUrl)<img src="{{ $logoUrl }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="{{ $loading }}">@else<span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($initialName, 0, 2)) }}</span>@endif</span>
