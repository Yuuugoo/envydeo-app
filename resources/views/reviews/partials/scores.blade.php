{{-- Score pills + "read more" links for one title on the Reviews page. --}}
<div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
    @if ($item['tmdb'])
        <span class="rounded-full bg-white/5 px-2.5 py-1 font-semibold text-gray-200 ring-1 ring-white/10">TMDB <strong class="text-white">{{ $item['tmdb'] }}</strong></span>
    @endif
    @if (!empty($item['scores']['imdb']))
        <span class="rounded-full bg-amber-400/10 px-2.5 py-1 font-semibold text-amber-200 ring-1 ring-amber-400/25">IMDb <strong class="text-white">{{ $item['scores']['imdb'] }}</strong></span>
    @endif
    @if (!empty($item['scores']['rotten_tomatoes']))
        <span class="rounded-full bg-red-500/10 px-2.5 py-1 font-semibold text-red-200 ring-1 ring-red-400/25">RT <strong class="text-white">{{ $item['scores']['rotten_tomatoes'] }}</strong></span>
    @endif
    @if (!empty($item['scores']['metacritic']))
        <span class="rounded-full bg-emerald-500/10 px-2.5 py-1 font-semibold text-emerald-200 ring-1 ring-emerald-400/25">Metacritic <strong class="text-white">{{ $item['scores']['metacritic'] }}</strong></span>
    @endif
    @foreach ($item['links'] as $label => $href)
        <a href="{{ $href }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full px-2 py-1 font-semibold text-brand-300 hover:text-brand-200">{{ $label }} <x-icon name="arrow-up-right" class="size-3.5" /></a>
    @endforeach
</div>
