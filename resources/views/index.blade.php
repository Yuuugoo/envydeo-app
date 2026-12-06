@extends('layouts.main')

@section('title', 'Movie Recommendations From Friends')

@php
    $feedA = $deck[0] ?? null;
    $feedB = $deck[1] ?? null;
    $overlapA = $deck[2] ?? $feedA;
    $overlapB = $deck[3] ?? $feedB;
    $wall = array_slice($deck, 0, 12);
    $people = ['MA' => 'from-rose-400 to-amber-300', 'BC' => 'from-sky-400 to-brand-300', 'KL' => 'from-fuchsia-400 to-sky-300'];
@endphp

@section('content')

{{-- ===================================================================== HERO --}}
<section class="relative isolate overflow-hidden">
    {{-- Faded wall of this week's trending posters --}}
    @if (count($wall) >= 6)
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-20 overflow-hidden">
            <div class="absolute -right-24 -top-24 grid w-[72rem] max-w-none rotate-[-8deg] grid-cols-6 gap-3 opacity-[0.18] sm:-right-10"
                 style="-webkit-mask-image: linear-gradient(to left, #000 30%, transparent 85%); mask-image: linear-gradient(to left, #000 30%, transparent 85%);">
                @foreach ([...$wall, ...$wall] as $i => $poster)
                    <img src="https://image.tmdb.org/t/p/w185{{ $poster['poster_path'] }}" alt="" loading="{{ $i < 6 ? 'eager' : 'lazy' }}"
                         class="aspect-[2/3] w-full rounded-xl object-cover {{ $i % 2 ? 'translate-y-8' : '' }}">
                @endforeach
            </div>
        </div>
    @endif
    <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-b from-ink-950/30 via-ink-950/70 to-ink-950"></div>
    <div aria-hidden="true" class="absolute -left-40 -top-40 -z-10 size-[36rem] rounded-full bg-brand-600/20 blur-3xl"></div>

    <div class="shell page-top grid items-center gap-12 pb-16 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-16 lg:pb-24 xl:grid-cols-[minmax(0,1fr)_26rem]">
        <div class="max-w-2xl">
            <h1 class="text-balance text-[2.25rem] font-black leading-[1.02] tracking-tight text-white sm:text-5xl md:text-6xl 2xl:text-7xl">
                What your friends loved.<br>
                <span class="bg-gradient-to-r from-brand-300 via-emerald-200 to-sky-300 bg-clip-text text-transparent">What to watch next.</span>
            </h1>
            <p class="mt-5 max-w-lg text-lg leading-relaxed text-gray-300">
                Follow your friends, see their verdicts, and stop scrolling for something to watch.
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="btn-brand !px-7 !py-3.5 text-base">Create your profile</a>
                <a href="{{ route('movie.list') }}" class="btn-glass !px-7 !py-3.5 text-base">Browse movies</a>
            </div>

            <div class="mt-8 flex items-center gap-3 text-sm text-gray-400">
                <div aria-hidden="true" class="flex -space-x-2">
                    @foreach ($people as $initials => $ring)
                        <span class="grid size-8 place-items-center rounded-full bg-gradient-to-tr {{ $ring }} text-[10px] font-black text-ink-950 ring-2 ring-ink-950">{{ $initials }}</span>
                    @endforeach
                </div>
                Free to join. Bring your movie friends.
            </div>
        </div>

        {{-- Sample feed (fictional people, real trending posters; always labelled) --}}
        <div class="relative mx-auto w-full max-w-sm lg:max-w-none">
            <div class="relative rounded-[1.75rem] bg-ink-900/85 p-4 shadow-2xl shadow-black/50 ring-1 ring-white/10 backdrop-blur-xl">
                <div class="flex items-center justify-between gap-3 px-1">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-gray-400">Your feed</p>
                    <span class="rounded-full bg-white/5 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gray-500 ring-1 ring-white/10">Example</span>
                </div>

                {{-- Example post: a verdict --}}
                <article class="mt-3 rounded-2xl bg-ink-850/80 p-3 ring-1 ring-white/5">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-tr from-rose-400 to-amber-300 text-[11px] font-black text-ink-950">MA</span>
                        <p class="min-w-0 flex-1 truncate text-sm font-bold text-white">Maya <span class="font-medium text-gray-500">· 2h</span></p>
                        <x-verdict value="loved" />
                    </div>
                    @if ($feedA)
                        <div class="mt-3 flex gap-3">
                            <img src="https://image.tmdb.org/t/p/w185{{ $feedA['poster_path'] }}" alt="" class="aspect-[2/3] w-14 shrink-0 rounded-lg object-cover ring-1 ring-white/10">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-white">{{ $feedA['title'] }}</p>
                                <p class="mt-1 text-sm leading-snug text-gray-300">“Better than the trailer. Rewatching it this weekend.”</p>
                            </div>
                        </div>
                    @endif
                    <p class="mt-3 flex items-center gap-3 text-[11px] font-semibold text-gray-400">
                        <span class="inline-flex items-center gap-1"><x-emoji name="handshake" class="size-4" /> 2 same</span>
                        <span class="inline-flex items-center gap-1"><x-icon name="chat" class="size-3.5" /> 1</span>
                    </p>
                </article>

                {{-- Example post: a Tonight check-in --}}
                <article class="mt-3 rounded-2xl bg-ink-850/80 p-3 ring-1 ring-white/5">
                    <div class="flex items-center gap-2.5">
                        <span class="rounded-full bg-gradient-to-tr from-sky-400 to-brand-300 p-[2px]"><span class="grid size-8 place-items-center rounded-full bg-ink-850 text-[10px] font-black text-white">BC</span></span>
                        <p class="min-w-0 flex-1 truncate text-sm font-bold text-white">Ben <span class="font-medium text-gray-500">· watching tonight</span></p>
                    </div>
                    @if ($feedB)
                        <div class="mt-3 flex items-center gap-3">
                            <img src="https://image.tmdb.org/t/p/w185{{ $feedB['poster_path'] }}" alt="" class="aspect-[2/3] w-10 shrink-0 rounded-md object-cover ring-1 ring-white/10">
                            <p class="min-w-0 flex-1 truncate text-sm font-semibold text-gray-200">{{ $feedB['title'] }}</p>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white/5 px-2 py-1 text-[11px] font-semibold text-gray-300 ring-1 ring-white/10"><x-emoji name="raised-hand" class="size-4" /> 3 in</span>
                        </div>
                    @endif
                </article>

                <p class="mt-3 text-center text-[11px] text-gray-500">Sample feed. Yours is built from the people you follow.</p>
            </div>

            {{-- Floating reactions --}}
            <div aria-hidden="true" class="absolute -left-4 top-24 hidden rotate-[-10deg] rounded-2xl bg-ink-900/90 p-2 shadow-xl shadow-black/40 ring-1 ring-white/10 sm:block">
                <x-emoji name="popcorn" class="size-8" />
            </div>
            <div aria-hidden="true" class="absolute -right-4 -top-5 hidden rotate-[8deg] rounded-2xl bg-ink-900/90 p-2 shadow-xl shadow-black/40 ring-1 ring-white/10 sm:block">
                <x-emoji name="heart-eyes" class="size-8" />
            </div>
        </div>
    </div>
</section>

{{-- ===================================================================== WHAT YOU GET (one trio, few words) --}}
<section class="shell mt-8 md:mt-12" aria-labelledby="social-heading">
    <h2 id="social-heading" class="text-balance text-3xl font-extrabold tracking-tight text-white md:text-4xl">Made for the group chat</h2>

    <div class="mt-8 grid gap-4 md:grid-cols-3">
        <article class="rounded-3xl bg-ink-900/70 p-6 ring-1 ring-white/5">
            <div aria-hidden="true" class="flex h-16 items-center gap-2">
                @foreach (['loved', 'good', 'meh', 'skip'] as $v)
                    <span class="grid size-12 place-items-center rounded-2xl bg-white/[0.04] ring-1 ring-white/10"><x-emoji :name="\App\Models\DiaryEntry::VERDICTS[$v][0]" class="size-7" /></span>
                @endforeach
            </div>
            <h3 class="mt-5 text-lg font-bold text-white">Verdicts, not essays</h3>
            <p class="mt-1 text-sm text-gray-400">One tap to say how it was.</p>
        </article>

        <article class="rounded-3xl bg-ink-900/70 p-6 ring-1 ring-white/5">
            <div aria-hidden="true" class="flex h-16 items-center gap-2.5">
                @foreach ($people as $initials => $ring)
                    <span class="rounded-full bg-gradient-to-tr {{ $ring }} p-[3px]"><span class="grid size-11 place-items-center rounded-full bg-ink-800 text-xs font-bold text-white ring-2 ring-ink-950">{{ $initials }}</span></span>
                @endforeach
            </div>
            <h3 class="mt-5 text-lg font-bold text-white">Tonight</h3>
            <p class="mt-1 text-sm text-gray-400">Share what you’re watching. Gone in 24 hours.</p>
        </article>

        <article class="rounded-3xl bg-gradient-to-br from-brand-600/15 via-ink-900 to-ink-900 p-6 ring-1 ring-brand-400/15">
            <div aria-hidden="true" class="flex h-16 items-center">
                @if ($overlapA && $overlapB)
                    <div class="flex -space-x-3">
                        <img src="https://image.tmdb.org/t/p/w185{{ $overlapA['poster_path'] }}" alt="" loading="lazy" class="-rotate-6 aspect-[2/3] w-11 rounded-lg object-cover ring-2 ring-ink-900">
                        <img src="https://image.tmdb.org/t/p/w185{{ $overlapB['poster_path'] }}" alt="" loading="lazy" class="rotate-6 aspect-[2/3] w-11 rounded-lg object-cover ring-2 ring-ink-900">
                    </div>
                @endif
                <x-emoji name="handshake" class="ml-4 size-9" />
            </div>
            <h3 class="mt-5 text-lg font-bold text-white">You both want to watch</h3>
            <p class="mt-1 text-sm text-gray-400">See where your watchlists overlap.</p>
        </article>
    </div>
</section>

{{-- ===================================================================== BROWSE --}}
<section class="shell mt-16 md:mt-24">
    <x-poster-row title="Popular this week" url="/api/movies/popular" :genres="$genres" :href="route('movie.list')" />
</section>

{{-- ===================================================================== WATCHING TOGETHER (secondary) --}}
<section class="shell mt-16 md:mt-24" aria-labelledby="together-heading">
    <h2 id="together-heading" class="sr-only">Watching together</h2>
    <div class="grid overflow-hidden rounded-3xl bg-ink-900/70 ring-1 ring-white/5 md:grid-cols-2">
        <a href="{{ route('movie-night.index') }}" class="group flex items-center gap-4 p-6 transition hover:bg-white/[0.03] sm:p-7">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-brand-600/15 ring-1 ring-brand-400/20"><x-emoji name="popcorn" class="size-8" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-lg font-extrabold text-white">Can’t agree? Movie Night.</span>
                <span class="block text-sm text-gray-400">Everyone swipes. The first movie you all like wins.</span>
            </span>
            <x-icon name="arrow-right" class="size-5 shrink-0 text-gray-500 transition group-hover:translate-x-0.5 group-hover:text-white" />
        </a>
        <a href="{{ route('movie.list') }}" class="group flex items-center gap-4 border-t border-white/5 p-6 transition hover:bg-white/[0.03] sm:p-7 md:border-l md:border-t-0">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-sky-600/15 ring-1 ring-sky-400/20"><x-emoji name="clapper" class="size-8" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-lg font-extrabold text-white">Far apart? Watch Along.</span>
                <span class="block text-sm text-gray-400">Press play together, each on your own app.</span>
            </span>
            <x-icon name="arrow-right" class="size-5 shrink-0 text-gray-500 transition group-hover:translate-x-0.5 group-hover:text-white" />
        </a>
    </div>
</section>

{{-- ===================================================================== FINAL CTA --}}
<section class="shell mt-16 md:mt-24">
    <div class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-700/50 via-ink-900 to-fuchsia-900/30 px-6 py-12 text-center ring-1 ring-white/10 sm:px-12 sm:py-16">
        <div aria-hidden="true" class="absolute -right-16 -top-16 -z-10 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
        <h2 class="text-balance text-3xl font-black tracking-tight text-white md:text-5xl">Your next favorite is on a friend’s list.</h2>
        <a href="{{ route('register') }}" class="btn-brand mt-8 !px-7 !py-3.5 text-base">Create your profile</a>
    </div>
</section>
@endsection
