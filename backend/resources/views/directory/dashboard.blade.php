@extends('directory.layout')
@section('title', 'My account')
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
<div class="wrap block account-dashboard">
    <header class="panel account-heading">
        <div>
            <h1>My account</h1>
            <p>{{ auth()->user()->name }}</p>
        </div>
        <form method="post" action="{{ route('institute.logout') }}">
            @csrf
            <button type="submit" class="button outline">Sign out</button>
        </form>
    </header>
    <div class="card-grid">
        <a class="panel home-resource-link" href="{{ route('directory.collection', 'saved') }}"><strong>Saved schools</strong><span>Revisit your shortlist.</span></a>
        <a class="panel home-resource-link" href="{{ route('directory.collection', 'compare') }}"><strong>Compare institutions</strong><span>Review your current comparison.</span></a>
        <a class="panel home-resource-link" href="{{ route('directory.resources', 'admissions') }}"><strong>Admissions</strong><span>Browse programmes accepting enquiries.</span></a>
        <a class="panel home-resource-link" href="{{ route('admin.guardian.results') }}"><strong>Results</strong><span>View released report cards for linked students.</span></a>
    </div>
    <section class="panel account-listings" aria-labelledby="account-listings-title">
        <div class="account-listings-heading">
            <h2 id="account-listings-title">My listings</h2>
            <a class="button teal" href="{{ route('institute.new') }}">Add an institution</a>
        </div>
        @if($listings->isNotEmpty() || $editableListings->isNotEmpty())
            <ul>
                @foreach($editableListings as $listing)
                    <li>
                        <div><strong>{{ $listing->name }}</strong>
                            @isset($changeStatuses[$listing->id])
                                <p>Changes: {{ $changeStatuses[$listing->id] === 'pending' ? 'Awaiting review' : ucfirst($changeStatuses[$listing->id]) }}</p>
                            @endisset
                        </div>
                        <a class="button outline" href="{{ route('institute.changes', $listing->slug) }}">Suggest listing changes</a>
                    </li>
                @endforeach
                @foreach($listings->whereNotIn('slug', $editableListings->pluck('slug')->all()) as $listing)
                    <li>
                        <strong>{{ $listing->name }}</strong>
                        <a class="button outline" href="{{ route('institute.claim', $listing->slug) }}"
                            aria-label="View claim for {{ $listing->name }}">View claim</a>
                    </li>
                @endforeach
            </ul>
        @else
            <p>You have no listing submissions or claims yet.</p>
        @endif
    </section>
</div>
@endsection
