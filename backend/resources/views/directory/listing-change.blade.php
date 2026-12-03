@extends('directory.layout')
@section('title', 'Suggest listing changes')
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
<div class="wrap block">
    <a href="{{ route('directory.dashboard') }}">Back to my account</a>
    <h1>Suggest listing changes</h1>
    <p>{{ $school->name }}</p>
    <p>Changes and images appear on the public listing after platform review.</p>
    @if($latest)
        <p>Last submission: {{ ucfirst($latest->status) }}{{ $latest->review_note ? ' · '.$latest->review_note : '' }}</p>
    @endif
    @if($errors->any())
        <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if($latest?->status === 'pending')
        <p>Your listing changes are awaiting review.</p>
    @else
        <form class="panel block" method="post" enctype="multipart/form-data">
            @csrf
            <p>Leave fields blank where you have no changes to suggest.</p>
            <p><label>School overview <textarea name="description" maxlength="8000" rows="5">{{ old('description') }}</textarea></label></p>
            <p><label>Website <input type="url" name="website_url" value="{{ old('website_url') }}"></label></p>
            <fieldset>
                <legend>Fees in PKR</legend>
                <label>Education level <select name="fee_level"><option value="">All levels</option>
                    @foreach($levels as $id => $name)<option value="{{ $id }}" @selected(old('fee_level') == $id)>{{ $name }}</option>@endforeach
                </select></label>
                @foreach(['monthly_fee' => 'Monthly fee', 'admission_fee' => 'Admission fee', 'annual_charges' => 'Annual charges'] as $field => $label)
                    <label>{{ $label }} <input type="number" min="0" max="99999999.99" step="0.01" name="{{ $field }}" value="{{ old($field) }}"></label>
                @endforeach
            </fieldset>
            @foreach(['levels' => $levels, 'facilities' => $facilities] as $field => $options)
                <p><label>{{ $field === 'levels' ? 'Add education levels' : 'Add facilities' }}
                    <select name="{{ $field }}[]" multiple size="5">
                        @foreach($options as $id => $name)
                            <option value="{{ $id }}" @selected(in_array($id, (array) old($field, [])))>{{ $name }}</option>
                        @endforeach
                    </select>
                </label></p>
            @endforeach
            <p><label>Replacement logo <input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label></p>
            <p><label>Campus photos <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label></p>
            <p>JPG, PNG or WebP. Up to five photos, 5 MB per image.</p>
            <button class="button teal" type="submit">Submit for review</button>
        </form>
    @endif
</div>
@endsection
