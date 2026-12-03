@extends('directory.layout')
@section('title', 'Suggest listing changes')
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
<div class="wrap block listing-change">
    <header class="listing-change-header">
        <a href="{{ route('directory.dashboard') }}">← Back to my account</a>
        <h1>Suggest listing changes</h1>
        <p><strong>{{ $school->name }}</strong></p>
        <p>Changes and images appear on the public listing after platform review.</p>
    </header>

    @if($latest)
        <p class="notice" role="status">
            Last submission: {{ $latest->status === 'pending' ? 'Awaiting review' : ucfirst($latest->status) }}
            @if($latest->review_note) · {{ $latest->review_note }} @endif
        </p>
    @endif

    @if($errors->any())
        <ul class="notice" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif

    @if($latest?->status !== 'pending')
        <form class="listing-change-form" method="post" enctype="multipart/form-data">
            @csrf
            <p>Fill in the fields you want to change.</p>
            <section class="panel" aria-labelledby="listing-change-details">
                <h2 id="listing-change-details">School details</h2>
                <label class="listing-change-field">School overview
                    <textarea name="description" maxlength="8000" rows="5">{{ old('description') }}</textarea>
                </label>
                <label class="listing-change-field">Website
                    <input type="url" name="website_url" value="{{ old('website_url') }}" placeholder="https://">
                </label>
            </section>
            <section class="panel" aria-labelledby="listing-change-fees">
                <h2 id="listing-change-fees">Fees in PKR</h2>
                <div class="listing-change-grid">
                    @if($levels->isNotEmpty())
                        <label class="listing-change-field">Education level
                            <select name="fee_level">
                                <option value="">All levels</option>
                                @foreach($levels as $id => $name)
                                    <option value="{{ $id }}" @selected(old('fee_level') == $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    @foreach(['monthly_fee' => 'Monthly fee', 'admission_fee' => 'Admission fee', 'annual_charges' => 'Annual charges'] as $field => $label)
                        <label class="listing-change-field">{{ $label }}
                            <input type="number" min="0" max="99999999.99" step="0.01" name="{{ $field }}" value="{{ old($field) }}">
                        </label>
                    @endforeach
                </div>
            </section>
            <section class="panel" aria-labelledby="listing-change-offerings">
                <h2 id="listing-change-offerings">Education levels and facilities</h2>
                <div class="listing-change-grid">
                    @foreach(['levels' => ['Add education levels', 'education levels', $levels], 'facilities' => ['Add facilities', 'facilities', $facilities]] as $field => [$label, $catalogue, $options])
                        <fieldset>
                            <legend>{{ $label }}</legend>
                            @forelse($options as $id => $name)
                                <label class="listing-change-option">
                                    <input type="checkbox" name="{{ $field }}[]" value="{{ $id }}" @checked(in_array($id, (array) old($field, [])))>
                                    {{ $name }}
                                </label>
                            @empty
                                <p>No {{ $catalogue }} are configured in Directory Management yet.</p>
                            @endforelse
                        </fieldset>
                    @endforeach
                </div>
            </section>
            <section class="panel" aria-labelledby="listing-change-images">
                <h2 id="listing-change-images">Logo and photos</h2>
                <p id="listing-image-help">JPG, PNG or WebP. Up to five campus photos, 5 MB per image.</p>
                <div class="listing-change-grid">
                    <label class="listing-change-field">Replacement logo
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-describedby="listing-image-help">
                    </label>
                    <label class="listing-change-field">Campus photos
                        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="listing-image-help">
                    </label>
                </div>
            </section>
            <div class="listing-change-actions">
                <button class="button teal" type="submit">Submit for review</button>
                <a class="button outline" href="{{ route('directory.dashboard') }}">Cancel</a>
            </div>
        </form>
    @endif
</div>
@endsection
