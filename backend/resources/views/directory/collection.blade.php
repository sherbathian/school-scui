@extends('directory.layout')
@php
    $title = $collection === 'compare' ? 'Compare institutions' : 'Saved listings';
@endphp
@section('title', $title)
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
@if($collection === 'compare')
    <section class="hero directory-hero"><div class="wrap">
        <h1>{{ $title }}</h1>
        <p class="intro">Compare fees, curriculum and facilities for up to three institutions.</p>
    </div></section>
    <section class="wrap block comparison-page">
        @if($listings->isEmpty())
            <div class="comparison-empty">
                @include('directory.icon', ['icon' => 'compare'])
                <h2>Start your comparison</h2>
                <p>Choose Compare on any directory listing to add it here.</p>
                <a class="button teal" href="{{ route('directory.index') }}">Browse the directory</a>
            </div>
        @else
            <div class="comparison-toolbar">
                <div>
                    <h2>Your shortlist</h2>
                    <p>{{ $listings->count() }} of 3 selected · Saved in this browser</p>
                </div>
                <div class="comparison-actions">
                    @if($listings->count() > 1)
                        <a class="button outline small" href="{{ route('directory.collection', $differencesOnly ? ['collection' => 'compare'] : ['collection' => 'compare', 'differences' => 1]) }}">
                            {{ $differencesOnly ? 'Show all details' : 'Show differences only' }}
                        </a>
                    @endif
                    @if($listings->count() < 3)
                        <a class="button teal small" href="{{ route('directory.index') }}">
                            @include('directory.icon', ['icon' => 'plus']) Add institution
                        </a>
                    @endif
                </div>
            </div>
            @if($listings->count() > 1)
                <p class="comparison-scroll-hint">Scroll sideways to see more of the comparison.</p>
            @endif
            <div class="table-scroll comparison-scroll" role="region" aria-label="Institution comparison" tabindex="0">
                <table class="compare comparison-table comparison-table--{{ $listings->count() }}">
                    <caption class="sr-only">Institution comparison{{ $differencesOnly ? ' · differences only' : '' }}</caption>
                    <thead><tr>
                        <th scope="col">Details</th>
                        @foreach($listings as $listing)
                            <th scope="col" class="comparison-institution">
                                @include('directory.listing-logo', ['class' => 'comparison-logo', 'initialName' => $listing->name, 'size' => 48, 'loading' => 'lazy'])
                                <a class="comparison-name" href="{{ route('directory.profile', $listing->slug) }}">{{ $listing->name }}</a>
                                <form method="post" action="{{ route('directory.toggle', [$collection, $listing->slug]) }}">
                                    @csrf
                                    <button class="button outline small" aria-label="Remove {{ $listing->name }} from comparison">Remove</button>
                                </form>
                            </th>
                        @endforeach
                    </tr></thead>
                    @foreach($comparison->first() as $group => $fields)
                        @php
                            $rows = collect($fields)->map(fn ($unused, $label) => $comparison->map(fn ($column) => $column[$group][$label]));
                            if ($differencesOnly) {
                                $rows = $rows->filter(fn ($values) => $values->contains(fn ($value) => $value !== $values->first()));
                            }
                        @endphp
                        @continue($rows->isEmpty())
                        <tbody>
                            <tr class="comparison-group"><th scope="rowgroup" colspan="{{ $listings->count() + 1 }}">{{ $group }}</th></tr>
                            @foreach($rows as $label => $values)
                                <tr>
                                    <th scope="row">{{ $label }}</th>
                                    @foreach($values as $value)
                                        <td>
                                            @if(is_array($value) && $value)
                                                <ul class="comparison-values">@foreach($value as $item)<li>{{ $item }}</li>@endforeach</ul>
                                            @elseif($value)
                                                {{ $value }}
                                            @else
                                                <span class="comparison-missing">{{ $group === 'Published fees' ? 'Not published' : 'Not provided' }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    @if($differencesOnly && $comparison->every(fn ($column) => $column === $comparison->first()))
                        <tbody><tr><td colspan="{{ $listings->count() + 1 }}">The selected listings have the same details in these comparison fields.</td></tr></tbody>
                    @endif
                </table>
            </div>
        @endif
    </section>
@else
    <section class="hero directory-hero"><div class="wrap"><h1>{{ $title }}</h1><p class="intro">Your shortlist in this browser.</p></div></section>
    <section class="wrap block">
        @if($listings->isEmpty())
            <p class="empty">Your shortlist is empty. <a href="{{ route('directory.index') }}">Browse the directory →</a></p>
        @else
            <div class="results">@foreach($listings as $listing) @include('directory.card') @endforeach</div>
        @endif
    </section>
@endif
@endsection
