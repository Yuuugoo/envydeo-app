{{-- Inline symbols for Alpine/JS rendering: Heroicons as <svg><use href="#i-name"></use></svg>,
     colour emoji (App\Support\Emoji) as <svg><use href="#e-name"></use></svg>. --}}
<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" class="absolute size-0 overflow-hidden" aria-hidden="true">
    @foreach (\App\Support\Icons::PATHS as $name => $paths)
        @php $solid = \App\Support\Icons::isSolid($name); @endphp
        <symbol id="i-{{ $name }}" viewBox="0 0 24 24" @if ($solid) fill="currentColor" @else fill="none" stroke="currentColor" stroke-width="1.75" @endif>
            @foreach ($paths as $d)
                <path @if ($solid) fill-rule="evenodd" clip-rule="evenodd" @else stroke-linecap="round" stroke-linejoin="round" @endif d="{{ $d }}" />
            @endforeach
        </symbol>
    @endforeach
    @foreach (\App\Support\Emoji::BODIES as $name => $body)
        <symbol id="e-{{ $name }}" viewBox="{{ \App\Support\Emoji::VIEWBOX }}">{!! $body !!}</symbol>
    @endforeach
</svg>
