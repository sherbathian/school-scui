<div class="mt-6">
    <div class="flex flex-wrap gap-3" role="tablist" aria-label="Academic programs">
        @foreach($programPages as $program)
            <button type="button" role="tab" id="tab-{{ $program->slug }}" aria-controls="panel-{{ $program->slug }}"
                aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                data-program="{{ $program->slug }}"
                @class(['program-tab rounded-2xl px-6 py-3 font-bold transition-colors',
                    'bg-royal-600 text-white shadow-lg shadow-royal-600/25' => $loop->first,
                    'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-royal-100 dark:border-slate-700' => ! $loop->first])>
                {{ $program->title }}
            </button>
        @endforeach
    </div>
    @foreach($programPages as $program)
        @php
            $programContent = json_decode($program->content ?? 'null', true);
            $programBlocks = $programContent['blocks'] ?? $programContent ?? [];
        @endphp
        <article role="tabpanel" id="panel-{{ $program->slug }}" aria-labelledby="tab-{{ $program->slug }}" tabindex="0"
            @class(['program-panel mt-5 gap-3 rounded-3xl border border-royal-100 bg-white p-6 dark:border-slate-700 dark:bg-slate-800',
                'grid' => $loop->first, 'hidden' => ! $loop->first])>
            <h3 class="font-display text-xl font-bold">{{ $program->title }}</h3>
            @include('school-pages.content', [
                'document' => $programContent['document'] ?? null,
                'blocks' => is_array($programBlocks) ? $programBlocks : [],
            ])
            <a href="{{ $pageUrl($program->slug) }}">View {{ $program->title }}</a>
        </article>
    @endforeach
</div>
