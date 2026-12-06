{{-- One TMDB review. $showTitle adds the movie/show header (Latest tab). --}}
<article class="flex flex-col rounded-2xl bg-ink-900/70 p-4 ring-1 ring-white/5" x-data="{ more: false }">
    @if ($showTitle)
        <div class="mb-3 flex gap-3">
            <a href="{{ $item['url'] }}" class="shrink-0">
                <img src="https://image.tmdb.org/t/p/w92{{ $item['poster_path'] }}" alt="{{ $item['title'] }}" loading="lazy" class="w-11 rounded-lg ring-1 ring-white/10">
            </a>
            <div class="min-w-0">
                <a href="{{ $item['url'] }}" class="font-bold leading-tight text-white hover:text-brand-300">{{ $item['title'] }}</a>
                <span class="text-xs text-gray-500">{{ $item['year'] }} · {{ $item['type'] === 'tv' ? 'TV' : 'Movie' }}</span>
                @include('reviews.partials.scores', ['item' => $item])
            </div>
        </div>
    @endif

    <div class="flex items-center justify-between gap-3 text-sm">
        <span class="min-w-0 truncate font-semibold text-gray-200">{{ $review['author'] }}</span>
        <span class="flex shrink-0 items-center gap-2 text-xs text-gray-500">
            @if ($review['rating'])
                <span class="inline-flex items-center gap-1 font-bold text-amber-300"><x-icon name="star-solid" class="size-3.5" /> {{ rtrim(rtrim(number_format($review['rating'], 1), '0'), '.') }}/10</span>
            @endif
            @if ($review['date']) <span>{{ $review['date']->diffForHumans() }}</span> @endif
        </span>
    </div>
    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-300" :class="!more && 'line-clamp-5'">{{ $review['content'] }}</p>
    <div class="mt-2 flex items-center gap-4 text-xs">
        @if (mb_strlen($review['content']) > 320)
            <button type="button" @click="more = !more" class="font-semibold text-brand-300" x-text="more ? 'Show less' : 'Read more'"></button>
        @endif
        @if ($review['url'])
            <a href="{{ $review['url'] }}" target="_blank" rel="noopener" class="ml-auto inline-flex items-center gap-1 font-semibold text-gray-500 hover:text-white">TMDB <x-icon name="arrow-up-right" class="size-3.5" /></a>
        @endif
    </div>
</article>
