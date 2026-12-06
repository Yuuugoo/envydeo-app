{{-- Heroicons (MIT). Usage: <x-icon name="search" class="size-5" /> - solid icons end in "-solid". --}}
@props(['name'])

@php
    $paths = \App\Support\Icons::paths($name);
    $solid = \App\Support\Icons::isSolid($name);
@endphp

<svg {{ $attributes->merge(['class' => 'size-5']) }} viewBox="0 0 24 24" aria-hidden="true"
    @if ($solid) fill="currentColor" @else fill="none" stroke="currentColor" stroke-width="1.75" @endif>
    @foreach ($paths as $d)
        <path @if ($solid) fill-rule="evenodd" clip-rule="evenodd" @else stroke-linecap="round" stroke-linejoin="round" @endif d="{{ $d }}" />
    @endforeach
</svg>
