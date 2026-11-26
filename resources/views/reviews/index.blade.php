@extends('layouts.main')

@section('title', 'Reviews')

@php
    $tabClass = fn ($key) => '-mb-px border-b-2 px-4 py-3 text-sm font-semibold transition ' . ($tab === $key ? 'border-brand-400 text-white' : 'border-transparent text-gray-400 hover:text-white');
@endphp

@section('content')
<div class="shell page-top pb-8">
    <header class="max-w-3xl">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-400">What people are saying</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white md:text-5xl">Reviews</h1>
        <p class="mt-2 text-sm text-gray-400">
            Recent reviews from TMDB, with IMDb, Rotten Tomatoes and Metacritic scores side by side.
            Tap a source to read more reviews there.
        </p>
    </header>

    <nav class="mt-6 flex gap-1 border-b border-white/10" aria-label="Reviews">
        <a href="{{ route('reviews.index') }}" class="{{ $tabClass('latest') }}" @if ($tab === 'latest') aria-current="page" @endif>Latest</a>
        @auth
            <a href="{{ route('reviews.index', ['tab' => 'watched']) }}" class="{{ $tabClass('watched') }}" @if ($tab === 'watched') aria-current="page" @endif>What you watched</a>
        @else
            <a href="{{ route('login') }}" class="{{ $tabClass('watched') }}">What you watched</a>
        @endauth
    </nav>

    @if (!$scoresEnabled)
        <p class="mt-4 text-xs text-gray-500">IMDb / Rotten Tomatoes / Metacritic scores appear once an OMDb key is configured.</p>
    @endif

    {{-- ============================================================ LATEST: one stream --}}
    @if ($tab === 'latest')
        <div class="mt-8 grid gap-4 lg:grid-cols-2">
            @forelse ($stream as $review)
                @include('reviews.partials.review', ['review' => $review, 'item' => $review['item'], 'showTitle' => true])
            @empty
                <x-empty-state icon="film" title="No reviews right now" message="We couldn’t load reviews. Please try again in a moment." class="lg:col-span-2" />
            @endforelse
        </div>

    {{-- ============================================================ WATCHED: per title --}}
    @else
        <div class="mt-8 space-y-8">
            @forelse ($items as $item)
                <section class="rounded-3xl bg-ink-900/60 p-5 ring-1 ring-white/5 sm:p-6" aria-label="{{ $item['title'] }}">
                    <div class="flex gap-4">
                        <a href="{{ $item['url'] }}" class="shrink-0">
                            <img src="https://image.tmdb.org/t/p/w154{{ $item['poster_path'] }}" alt="{{ $item['title'] }}" loading="lazy" class="w-16 rounded-xl ring-1 ring-white/10 sm:w-20">
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="{{ $item['url'] }}" class="text-lg font-extrabold leading-tight text-white hover:text-brand-300">{{ $item['title'] }}</a>
                            <span class="text-sm text-gray-500">{{ $item['year'] }}</span>
                            @if ($item['entry'])
                                <p class="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-gray-400">
                                    You watched it {{ $item['entry']->watchedWhen() }}
                                    @if ($item['entry']->verdict) <x-verdict :value="$item['entry']->verdict" /> @endif
                                </p>
                            @endif
                            @include('reviews.partials.scores', ['item' => $item])
                        </div>
                    </div>

                    @if ($item['reviews'])
                        <div class="mt-5 grid gap-3 lg:grid-cols-2">
                            @foreach (array_slice($item['reviews'], 0, 2) as $review)
                                @include('reviews.partials.review', ['review' => $review, 'item' => $item, 'showTitle' => false])
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-gray-500">No TMDB reviews for this one yet. Try the links above.</p>
                    @endif
                </section>
            @empty
                <x-empty-state icon="film" title="Nothing watched yet" message="Tap “I watched this” on any movie or show, and its reviews will show up here.">
                    <a href="{{ route('movie.list') }}" class="btn-brand">Browse movies</a>
                </x-empty-state>
            @endforelse
        </div>
    @endif

    <p class="mt-10 text-xs text-gray-600">Reviews are written by TMDB users and shown via the TMDB API. Scores via OMDb. IMDb, Rotten Tomatoes and Letterboxd links open their sites.</p>
</div>
@endsection
