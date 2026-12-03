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
    </div>
    <section class="panel account-listings" aria-labelledby="account-listings-title">
        <div class="account-listings-heading">
            <h2 id="account-listings-title">My listings</h2>
            <a class="button teal" href="{{ route('institute.new') }}">Add an institution</a>
        </div>
        @if($listings->isNotEmpty())
            <ul>
                @foreach($listings as $listing)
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
