@extends('layouts.main')

@section('title', 'Movie recommendations from friends')

@php
    $feedA = $deck[0] ?? null;
    $feedB = $deck[1] ?? null;
    $overlapA = $deck[2] ?? $feedA;
    $overlapB = $deck[3] ?? $feedB;
@endphp

@section('content')

{{-- ===================================================================== HERO: people + a sample feed --}}
<section class="relative isolate overflow-hidden">
    <div aria-hidden="true" class="absolute -left-40 -top-40 -z-10 size-[36rem] rounded-full bg-brand-600/20 blur-3xl"></div>
    <div aria-hidden="true" class="absolute -right-32 top-24 -z-10 size-[30rem] rounded-full bg-sky-600/10 blur-3xl"></div>

    <div class="shell page-top grid items-center gap-12 pb-14 lg:pb-24 xl:grid-cols-[minmax(0,1fr)_26rem] xl:gap-16">
        <div class="max-w-2xl">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs font-bold uppercase tracking-[0.16em] text-brand-200 ring-1 ring-white/10">
                <x-icon name="users" class="size-4" /> Social recommendations
            </p>
            <h1 class="mt-5 text-balance text-[2rem] font-black leading-[1.02] tracking-tight text-white sm:text-5xl md:text-6xl 2xl:text-7xl">
                What your friends loved.<br>
                <span class="bg-gradient-to-r from-brand-300 via-emerald-200 to-sky-300 bg-clip-text text-transparent">What to watch next.</span>
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-gray-300">
                Follow friends, see their verdicts, and keep your own watchlist. When you can’t agree, everyone swipes until you match.
            </p>

            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn-brand !px-6 !py-3 text-base">
                    <x-icon name="user" class="size-5" /> Create your profile
                </a>
                <a href="{{ route('movie.list') }}" class="btn-glass !px-6 !py-3 text-base">
                    <x-icon name="film" class="size-5" /> Browse movies
                </a>
            </div>
            <p class="mt-3 text-sm text-gray-500">Free to join · Follow friends · One-tap verdicts</p>
        </div>

        {{-- Sample feed --}}
        <div class="relative mx-auto w-full max-w-md xl:max-w-none">
            <div class="rounded-3xl bg-ink-900/80 p-4 shadow-2xl shadow-black/40 ring-1 ring-white/10 backdrop-blur sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-gray-400">Your feed</p>
                    <span class="rounded-full bg-white/5 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gray-500 ring-1 ring-white/10">Example</span>
                </div>

                {{-- Example post: a verdict --}}
                <article class="mt-4 rounded-2xl bg-ink-850/80 p-3 ring-1 ring-white/5">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-tr from-rose-400 to-amber-300 text-[11px] font-black text-ink-950">MA</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-white">Maya <span class="font-medium text-gray-500">@maya</span></p>
                            <p class="text-[11px] text-gray-500">2h · watched a movie</p>
                        </div>
                        <x-verdict value="loved" />
                    </div>
                    <p class="mt-2.5 text-sm leading-snug text-gray-300">“Better than the trailer. Adding it to the rewatch list.”</p>
                    @if ($feedA)
                        <div class="mt-3 flex items-center gap-3 rounded-xl bg-ink-900/80 p-2 ring-1 ring-white/5">
                            <img src="https://image.tmdb.org/t/p/w185{{ $feedA['poster_path'] }}" alt="" class="aspect-[2/3] w-10 shrink-0 rounded-md object-cover">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-white">{{ $feedA['title'] }}</p>
                                <p class="text-[11px] text-gray-500">{{ $feedA['year'] }} · ❤ 3 friends loved this</p>
                            </div>
                            <x-icon name="heart-solid" class="ml-auto size-4 shrink-0 text-brand-400" />
                        </div>
                    @endif
                    <p class="mt-2.5 flex items-center gap-3 text-[11px] font-semibold text-gray-500"><span>🤝 2 same</span><span>💬 1</span></p>
                </article>

                {{-- Example post: a Tonight check-in --}}
                <article class="mt-3 rounded-2xl bg-ink-850/80 p-3 ring-1 ring-white/5">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-tr from-sky-400 to-brand-300 text-[11px] font-black text-ink-950">BC</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-white">Ben <span class="font-medium text-gray-500">@ben</span></p>
                            <p class="text-[11px] text-gray-500">4h · watching tonight</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-brand-500/15 px-2 py-0.5 text-[10px] font-bold text-brand-200 ring-1 ring-brand-400/25">Tonight</span>
                    </div>
                    <p class="mt-2.5 text-sm leading-snug text-gray-300">“Snacks, blankets, this. Who’s in?”</p>
                    @if ($feedB)
                        <div class="mt-3 flex items-center gap-3 rounded-xl bg-ink-900/80 p-2 ring-1 ring-white/5">
                            <img src="https://image.tmdb.org/t/p/w185{{ $feedB['poster_path'] }}" alt="" class="aspect-[2/3] w-10 shrink-0 rounded-md object-cover">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-white">{{ $feedB['title'] }}</p>
                                <p class="text-[11px] text-gray-500">{{ $feedB['year'] }} · friends only</p>
                            </div>
                            <span class="ml-auto shrink-0 rounded-full bg-white/5 px-2 py-1 text-[11px] font-semibold text-gray-300 ring-1 ring-white/10">🙋 3 in</span>
                        </div>
                    @endif
                </article>

                <p class="mt-3 text-center text-[11px] leading-relaxed text-gray-500">Sample feed. Yours is built from the people you follow.</p>
            </div>
        </div>
    </div>
</section>

{{-- ===================================================================== HOW IT WORKS --}}
<section class="shell mt-16 md:mt-24" aria-labelledby="how-heading">
    <h2 id="how-heading" class="text-3xl font-extrabold tracking-tight text-white md:text-4xl">How it works</h2>
    <ol class="mt-8 grid gap-4 md:grid-cols-3">
        @foreach ([
            ['1', 'Follow your people', 'Find friends and see what they’re watching, loving and saving.', 'users'],
            ['2', 'Log a verdict', 'Loved, good, meh or skip. One tap, plus a take if you have one.', 'heart-solid'],
            ['3', 'Find your next watch', 'Your feed points you to the good stuff, or let Movie Night decide for the group.', 'sparkles'],
        ] as [$n, $title, $text, $icon])
            <li class="relative overflow-hidden rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5">
                <span aria-hidden="true" class="absolute -right-2 -top-6 text-[7rem] font-black leading-none text-white/[0.04]">{{ $n }}</span>
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-brand-600/15 text-brand-300 ring-1 ring-brand-400/20"><x-icon :name="$icon" class="size-5" /></span>
                    <h3 class="text-base font-bold text-white">{{ $title }}</h3>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-gray-400">{{ $text }}</p>
            </li>
        @endforeach
    </ol>
</section>

{{-- ===================================================================== SOCIAL FEATURES --}}
<section class="shell mt-16 md:mt-24" aria-labelledby="social-heading">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="social-heading" class="text-3xl font-extrabold tracking-tight text-white md:text-4xl">Made for the group chat</h2>
            <p class="mt-2 text-gray-400">The social bits that make picking easier.</p>
        </div>
        <a href="{{ route('register') }}" class="text-sm font-semibold text-brand-300 hover:text-brand-200">Create your profile →</a>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {{-- Verdicts --}}
        <article class="flex flex-col rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5">
            <div aria-hidden="true" class="flex min-h-20 flex-wrap items-center gap-2">
                <x-verdict value="loved" /> <x-verdict value="good" /> <x-verdict value="meh" /> <x-verdict value="skip" />
            </div>
            <h3 class="mt-4 text-lg font-bold text-white">Verdicts, not essays</h3>
            <p class="mt-1 text-sm leading-relaxed text-gray-400">One tap to say how it was. Your friends’ takes show up on every title.</p>
        </article>

        {{-- Tonight --}}
        <article class="flex flex-col rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5">
            <div aria-hidden="true" class="flex min-h-20 items-center gap-3">
                @foreach (['MA' => 'from-rose-400 to-amber-300', 'BC' => 'from-sky-400 to-brand-300', 'KL' => 'from-fuchsia-400 to-sky-300'] as $initials => $ring)
                    <span class="rounded-full bg-gradient-to-tr {{ $ring }} p-[3px]"><span class="grid size-10 place-items-center rounded-full bg-ink-800 text-[11px] font-bold text-white ring-2 ring-ink-950">{{ $initials }}</span></span>
                @endforeach
                <span class="grid size-10 place-items-center rounded-full border-2 border-dashed border-white/20 text-brand-300">+</span>
            </div>
            <h3 class="mt-4 text-lg font-bold text-white">Tonight</h3>
            <p class="mt-1 text-sm leading-relaxed text-gray-400">Post what you’re watching. Friends only, gone in 24 hours.</p>
        </article>

        {{-- Watchlist overlap --}}
        <article class="flex flex-col rounded-3xl bg-gradient-to-br from-brand-600/15 via-ink-900 to-ink-900 p-5 ring-1 ring-brand-400/15 sm:col-span-2 lg:col-span-1">
            <div aria-hidden="true" class="flex min-h-20 items-center gap-3">
                @if ($overlapA && $overlapB)
                    <div class="flex -space-x-3">
                        <img src="https://image.tmdb.org/t/p/w185{{ $overlapA['poster_path'] }}" alt="" class="-rotate-3 aspect-[2/3] w-14 rounded-lg object-cover ring-2 ring-ink-900">
                        <img src="https://image.tmdb.org/t/p/w185{{ $overlapB['poster_path'] }}" alt="" class="rotate-3 aspect-[2/3] w-14 rounded-lg object-cover ring-2 ring-ink-900">
                    </div>
                    <div class="flex -space-x-1.5">
                        @foreach (['MA' => 'from-rose-400 to-amber-300', 'BC' => 'from-sky-400 to-brand-300', 'KL' => 'from-fuchsia-400 to-sky-300'] as $initials => $ring)
                            <span class="grid size-7 place-items-center rounded-full bg-gradient-to-tr {{ $ring }} text-[9px] font-black text-ink-950 ring-2 ring-ink-900">{{ $initials }}</span>
                        @endforeach
                    </div>
                @else
                    <span class="grid size-14 place-items-center rounded-2xl bg-brand-600/15 text-brand-300 ring-1 ring-brand-400/20"><x-icon name="bookmark-solid" class="size-6" /></span>
                @endif
            </div>
            <h3 class="mt-4 text-lg font-bold text-white">You both want to watch</h3>
            <p class="mt-1 text-sm leading-relaxed text-gray-400">See where your watchlist overlaps with friends’, then start a night.</p>
        </article>
    </div>
</section>

{{-- ===================================================================== BROWSE --}}
<section class="shell mt-16 md:mt-24">
    <x-poster-row title="Popular this week" url="/api/movies/popular" :genres="$genres" :href="route('movie.list')" />
    <p class="mt-6 text-sm text-gray-500">
        Looking for something specific?
        <a href="{{ route('movie.list') }}" class="font-semibold text-gray-300 hover:text-white">Movies</a> ·
        <a href="{{ route('show.list') }}" class="font-semibold text-gray-300 hover:text-white">TV shows</a> ·
        <a href="{{ route('search.results') }}" class="font-semibold text-gray-300 hover:text-white">Search</a>
    </p>
</section>

{{-- ===================================================================== WATCHING TOGETHER (secondary) --}}
<section class="shell mt-16 md:mt-24" aria-labelledby="together-heading">
    <h2 id="together-heading" class="text-3xl font-extrabold tracking-tight text-white md:text-4xl">Watching together?</h2>
    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <article class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700/35 via-ink-900 to-ink-900 p-6 ring-1 ring-brand-400/20 sm:p-7">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-black/20 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-brand-200 ring-1 ring-white/10">
                <x-icon name="sparkles" class="size-3.5" /> Movie Night
            </span>
            <h3 class="mt-4 text-2xl font-extrabold text-white">Can’t agree? Swipe it out.</h3>
            <p class="mt-2 max-w-md text-sm leading-relaxed text-gray-300">Everyone swipes the same deck on their own phone. The first movie you all like wins.</p>
            <a href="{{ route('movie-night.index') }}" class="btn-brand mt-5">Start a room</a>
        </article>

        <article class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-sky-700/25 via-ink-900 to-ink-900 p-6 ring-1 ring-sky-400/20 sm:p-7">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-black/20 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-white/10">
                <x-icon name="play-solid" class="size-3.5" /> Watch Along
            </span>
            <h3 class="mt-4 text-2xl font-extrabold text-white">Press play together.</h3>
            <p class="mt-2 max-w-md text-sm leading-relaxed text-gray-300">Open the movie on your own app. One shared clock, reactions pinned to the second.</p>
            <a href="{{ route('movie.list') }}" class="btn-glass mt-5">Pick a movie</a>
        </article>
    </div>
</section>

{{-- ===================================================================== FINAL CTA --}}
<section class="shell mt-16 md:mt-24">
    <div class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-700/50 via-ink-900 to-fuchsia-900/30 px-6 py-12 text-center ring-1 ring-white/10 sm:px-12">
        <div aria-hidden="true" class="absolute -right-16 -top-16 -z-10 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
        <h2 class="text-balance text-3xl font-black tracking-tight text-white md:text-5xl">Your next favorite is on a friend’s list.</h2>
        <p class="mx-auto mt-3 max-w-lg text-gray-300">Create your profile, follow a few people, and start logging what you watch.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            @guest
                <a href="{{ route('register') }}" class="btn-brand !px-6 !py-3 text-base"><x-icon name="user" class="size-5" /> Create your profile</a>
            @else
                <a href="{{ route('welcome') }}" class="btn-brand !px-6 !py-3 text-base"><x-icon name="user" class="size-5" /> Set up your profile</a>
            @endguest
            <a href="{{ route('movie.list') }}" class="btn-glass !px-6 !py-3 text-base">Browse movies</a>
        </div>
    </div>
</section>
@endsection
