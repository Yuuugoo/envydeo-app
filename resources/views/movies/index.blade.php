@extends('layouts.main')

@php $genreName = $genre ? $genres[$genre] : null; @endphp

@section('title', $genreName ? $genreName . ' movies' : 'Movies')

@section('content')
<div class="shell page-top">
    <header class="mb-6 md:mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-400">{{ $genreName ? 'Most popular' : 'Now playing' }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white md:text-5xl">{{ $genreName ? $genreName . ' movies' : 'Movies in theaters' }}</h1>
        <p class="mt-2 text-sm text-gray-400">{{ $genreName ? 'Popular right now' : 'Fresh releases, updated daily' }} · Page {{ $currentPage }} of {{ number_format($totalPages) }}</p>
    </header>

    <x-genre-filter :genres="$genres" :active="$genre" route="movie.list" all-label="In theaters" class="mb-8" />

    @if (count($nowPlayingMovies))
        <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6">
            @foreach ($nowPlayingMovies as $movie)
                <x-media-card :item="$movie" type="movie" :genres="$genres" />
            @endforeach
        </div>
    @else
        <x-empty-state icon="film" title="No movies right now" message="We couldn’t load this page. Please try again in a moment." />
    @endif

    <x-pagination :current="$currentPage" :total="$totalPages" route="movie.list" :params="array_filter(['genre' => $genre])" />
</div>
@endsection
