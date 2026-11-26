{{--
    Genre chips for the Movies / TV Shows lists. Scrolls sideways on phones.
    <x-genre-filter :genres="$genres" :active="$genre" route="movie.list" all-label="In theaters" />
--}}
@props(['genres', 'active' => null, 'route', 'allLabel' => 'All'])

@php
    $chip = 'shrink-0 rounded-full px-4 py-2 text-sm font-semibold ring-1 transition';
    $on = $chip . ' bg-brand-600 text-white ring-brand-400 shadow-lg shadow-brand-900/40';
    $off = $chip . ' bg-white/5 text-gray-300 ring-white/10 hover:bg-white/10 hover:text-white';
@endphp

<nav aria-label="Filter by genre" {{ $attributes->merge(['class' => 'no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:flex-wrap lg:px-0']) }}>
    <a href="{{ route($route) }}" class="{{ $active ? $off : $on }}" @if (!$active) aria-current="page" @endif>{{ $allLabel }}</a>
    @foreach ($genres as $id => $name)
        <a href="{{ route($route, ['genre' => $id]) }}" class="{{ (int) $active === (int) $id ? $on : $off }}" @if ((int) $active === (int) $id) aria-current="page" @endif>{{ $name }}</a>
    @endforeach
</nav>
