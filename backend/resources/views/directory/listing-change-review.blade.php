@extends('directory.layout')
@section('title', 'Listing change reviews')
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
<div class="wrap block">
    <a href="{{ request()->route()->getDomain() ? '/listings' : '/admin/listings' }}">Back to Directory Management</a>
    <h1>Listing change reviews</h1>
    @if($errors->any())
        <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @forelse($records as $record)
        <article class="panel block">
            <h2>{{ $record->name }}</h2>
            <p>Submitted {{ $record->created_at }}</p>
            <dl>
                @foreach(['description' => 'School overview', 'website_url' => 'Website', 'monthly_fee' => 'Monthly fee (PKR)', 'admission_fee' => 'Admission fee (PKR)', 'annual_charges' => 'Annual charges (PKR)'] as $key => $label)
                    @isset($record->changes[$key])
                        <dt>{{ $label }}</dt><dd>{{ $record->changes[$key] }}</dd>
                    @endisset
                @endforeach
                @if($record->changes['fee_level'] ?? null)
                    <dt>Fee level</dt><dd>{{ $levels[$record->changes['fee_level']] ?? 'Unavailable' }}</dd>
                @endif
                @foreach(['levels' => ['Education levels', $levels], 'facilities' => ['Facilities', $facilities]] as $key => [$label, $options])
                    @isset($record->changes[$key])
                        <dt>{{ $label }}</dt><dd>{{ $options->only($record->changes[$key])->implode(', ') }}</dd>
                    @endisset
                @endforeach
            </dl>
            @foreach($record->changes['images'] ?? [] as $index => $image)
                <a href="{{ route('listing-changes.image', [$record->id, $index]) }}" target="_blank" rel="noopener">
                    <img width="120" loading="lazy" src="{{ route('listing-changes.image', [$record->id, $index]) }}" alt="Proposed {{ $image['kind'] }}">
                </a>
            @endforeach
            <form method="post" action="{{ rtrim(request()->url(), '/').'/'.$record->id }}">
                @csrf
                <label>Review note (required when declining)<textarea name="review_note" maxlength="500" rows="2"></textarea></label>
                <button class="button teal" type="submit" name="decision" value="approved">Approve and publish</button>
                <button class="button outline" type="submit" name="decision" value="rejected">Decline</button>
            </form>
        </article>
    @empty
        <p>No listing changes awaiting review.</p>
    @endforelse
    {{ $records->links() }}
</div>
@endsection
