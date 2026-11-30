<div id="branch-photo-gallery" class="school-home-gallery mt-6">
    @foreach($gallery as $photo)
        <figure>
            <a href="{{ $photoUrl($photo) }}" data-caption="{{ $photo->caption }}"
                aria-label="{{ $photo->alt_text ?: ($photo->caption ?: 'View school photo '.$loop->iteration) }}">
                <img src="{{ $photoUrl($photo) }}" alt="{{ $photo->alt_text ?? '' }}" loading="lazy">
            </a>
            @if($photo->caption)<figcaption>{{ $photo->caption }}</figcaption>@endif
        </figure>
    @endforeach
</div>

<dialog id="branch-gallery-dialog" aria-label="School photo viewer"
    style="margin:auto; max-width:min(52rem, calc(100% - 2rem)); border-radius:1rem; padding:1rem; background:#0f172a; color:white;">
    <form method="dialog" class="flex flex-wrap items-center justify-end gap-3">
        @if($gallery->count() > 1)
            <button type="button" class="p-2" data-gallery-step="-1">Previous</button>
            <button type="button" class="p-2" data-gallery-step="1">Next</button>
        @endif
        <button type="submit" class="p-2" autofocus>Close</button>
    </form>
    <figure>
        <img alt="" style="max-height:70vh; aspect-ratio:auto; object-fit:contain">
        <figcaption class="pt-2" aria-live="polite"></figcaption>
    </figure>
</dialog>
