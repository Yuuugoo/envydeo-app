{{-- Full-colour emoji artwork (App\Support\Emoji, Fluent Emoji Flat, MIT) for reactions and verdicts.
     Usage: <x-emoji name="joy" class="size-5" />. Pass label="Funny" to expose it to screen readers. --}}
@props(['name', 'label' => null])

<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="{{ \App\Support\Emoji::VIEWBOX }}"
     @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    {!! \App\Support\Emoji::body($name) !!}
</svg>
