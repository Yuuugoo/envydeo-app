@php
    $groupSizes = $groups->map(fn ($g) => $g['checkIns']->count())->values();
    $viewerHasLive = $groups->contains(fn ($g) => $g['user']->is($viewer));
    $firstName = \Illuminate\Support\Str::before($viewer->name, ' ');
@endphp

<div x-data="{
        group: @js($openGroup),
        index: @js($openIndex),
        sizes: @js($groupSizes),
        open(g) { this.group = g; this.index = 0; },
        close() { this.group = null; },
        next() {
            if (this.index < this.sizes[this.group] - 1) { this.index++; return; }
            if (this.group < this.sizes.length - 1) { this.group++; this.index = 0; return; }
            this.close();
        },
        prev() {
            if (this.index > 0) { this.index--; return; }
            if (this.group > 0) { this.group--; this.index = this.sizes[this.group] - 1; }
        }
     }"
     @keydown.escape.window="close()"
     @keydown.arrow-right.window="group !== null && next()"
     @keydown.arrow-left.window="group !== null && prev()">

    {{-- ============================================================ POST BAR (opens the check-in sheet) --}}
    <div class="flex items-center gap-3 rounded-3xl bg-ink-900/70 p-3 ring-1 ring-white/5 sm:p-4">
        <a href="{{ $viewer->profileUrl() }}" class="shrink-0"><x-avatar :user="$viewer" size="md" /></a>
        <button type="button" @click="$dispatch('open-check-in')"
                class="min-w-0 flex-1 truncate rounded-full bg-ink-800 px-4 py-3 text-left text-sm text-gray-400 ring-1 ring-white/10 transition hover:bg-ink-700 hover:text-gray-200">
            What are you watching tonight, {{ $firstName }}?
        </button>
        <button type="button" @click="$dispatch('open-check-in')" class="grid size-11 shrink-0 place-items-center rounded-full bg-brand-600 text-white transition hover:bg-brand-500" aria-label="Check in with a photo">
            <x-icon name="photo" class="size-5" />
        </button>
    </div>

    <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-10">
            {{-- ============================================================ TONIGHT (stories) --}}
            <section aria-labelledby="tonight-heading">
                <h2 id="tonight-heading" class="section-title">Watching tonight</h2>
                <ul class="no-scrollbar -mx-4 mt-4 flex gap-4 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0">
                    @unless ($viewerHasLive)
                        <li class="w-[4.5rem] shrink-0 text-center">
                            <button type="button" @click="$dispatch('open-check-in')" class="group block w-full">
                                <span class="relative mx-auto grid size-16 place-items-center rounded-full border-2 border-dashed border-white/25 bg-white/[0.03] text-brand-300 transition group-hover:border-brand-400">
                                    <x-icon name="photo" class="size-6" />
                                    <span class="absolute -bottom-0.5 -right-0.5 grid size-6 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white ring-2 ring-ink-950">+</span>
                                </span>
                                <span class="mt-1.5 block truncate text-xs font-semibold text-gray-300">You</span>
                            </button>
                        </li>
                    @endunless
                    @foreach ($groups as $g => $group)
                        <li class="w-[4.5rem] shrink-0 text-center" wire:key="tonight-{{ $group['user']->id }}">
                            <button type="button" @click="open({{ $g }})" class="group block w-full" aria-label="Open {{ $group['user']->name }}’s check-ins">
                                <span class="mx-auto block rounded-full bg-gradient-to-tr from-brand-400 via-emerald-300 to-sky-400 p-[3px] transition group-hover:scale-105">
                                    <span class="block rounded-full bg-ink-950 p-[2px]"><x-avatar :user="$group['user']" size="lg" class="!size-[3.4rem]" /></span>
                                </span>
                                <span class="mt-1.5 block truncate text-xs font-semibold text-gray-200">{{ $group['user']->is($viewer) ? 'You' : $group['user']->name }}</span>
                                <span class="block truncate text-[10px] text-gray-500">{{ $group['checkIns']->last()->movie['title'] ?? '' }}</span>
                            </button>
                        </li>
                    @endforeach
                    @if ($groups->isEmpty() || ($groups->count() === 1 && $viewerHasLive))
                        <li class="flex min-w-[14rem] items-center text-sm text-gray-500">
                            {{ $friendCount ? 'No friends have checked in yet tonight.' : 'Follow friends (and get followed back) to see what they’re watching.' }}
                        </li>
                    @endif
                </ul>
            </section>

            {{-- ============================================================ YOUR ROOMS --}}
            @if ($rooms->isNotEmpty() || $parties->isNotEmpty())
                <section aria-labelledby="rooms-heading">
                    <h2 id="rooms-heading" class="section-title">Your rooms</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($parties as $party)
                            <li wire:key="party-{{ $party->id }}">
                                <a href="{{ route('watch-along.show', $party->code) }}" class="flex items-center justify-between gap-3 rounded-2xl bg-gradient-to-br from-sky-700/25 to-ink-900 p-4 ring-1 ring-sky-400/20 transition hover:ring-sky-300/50">
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-1.5 text-sm font-bold text-white"><x-icon name="play-solid" class="size-4 shrink-0" /> <span class="truncate">{{ $party->title() }}</span></span>
                                        <span class="block text-xs text-gray-400">{{ ['lobby' => 'Watch Along · getting ready', 'playing' => 'Watch Along · live now', 'paused' => 'Watch Along · paused'][$party->status] ?? 'Watch Along' }} · {{ $party->members_count }} {{ \Illuminate\Support\Str::plural('person', $party->members_count) }}</span>
                                    </span>
                                    <span class="rounded-lg bg-white/5 px-2 py-1 font-mono text-xs font-bold tracking-widest text-gray-300">{{ $party->code }}</span>
                                </a>
                            </li>
                        @endforeach
                        @foreach ($rooms as $room)
                            <li wire:key="room-{{ $room->id }}">
                                <a href="{{ route('movie-night.show', $room->code) }}" class="flex items-center justify-between gap-3 rounded-2xl bg-ink-900/70 p-4 ring-1 ring-white/5 transition hover:ring-brand-400/40">
                                    <span>
                                        <span class="block text-sm font-bold text-white">{{ $room->theme()['name'] ?? ($room->source === 'watchlist' ? 'Watchlist Showdown' : 'Movie Night') }}</span>
                                        <span class="block text-xs text-gray-400">{{ ['lobby' => 'Waiting in the lobby', 'voting' => 'Swiping now'][$room->status] ?? $room->status }} · {{ $room->participants_count }} {{ \Illuminate\Support\Str::plural('person', $room->participants_count) }}</span>
                                    </span>
                                    <span class="rounded-lg bg-white/5 px-2 py-1 font-mono text-xs font-bold tracking-widest text-gray-300">{{ $room->code }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- ============================================================ FRIENDS FEED --}}
            <section class="max-w-2xl" aria-labelledby="feed-heading">
                <h2 id="feed-heading" class="section-title">What friends are up to</h2>
                <div class="mt-5 space-y-4">
                    @forelse ($activities as $activity)
                        @include('livewire.social.partials.activity', ['activity' => $activity])
                    @empty
                        <x-empty-state icon="users" title="Your feed is quiet"
                                       message="Follow friends to see what they watch, match on and think of it. Try searching for people you know.">
                            <a href="{{ route('people') }}" class="btn-brand">Find people</a>
                        </x-empty-state>
                    @endforelse
                </div>
                @if ($hasMore)
                    <div class="mt-6 text-center">
                        <button type="button" wire:click="loadMore" class="btn-glass" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="loadMore">Load more</span>
                            <span wire:loading wire:target="loadMore" class="loading loading-spinner loading-sm"></span>
                        </button>
                    </div>
                @endif
            </section>
        </div>

        {{-- ============================================================ SIDEBAR --}}
        <aside class="space-y-6">
            {{-- Desktop only: phones already have the Profile tab --}}
            <div class="hidden rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5 lg:block">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$viewer" size="md" />
                    <div class="min-w-0">
                        <a href="{{ $viewer->profileUrl() }}" class="block truncate font-bold text-white hover:text-brand-300">{{ $viewer->name }}</a>
                        <p class="truncate text-xs text-gray-400">{{ '@' . $viewer->username }}</p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a href="{{ $viewer->profileUrl() }}" class="btn-glass !px-3 !py-2 text-sm">My profile</a>
                    <a href="{{ route('people') }}" class="btn-glass !px-3 !py-2 text-sm">Find people</a>
                </div>
            </div>

            {{-- You both want to watch: sidebar on desktop, below the feed on phones --}}
            <section class="rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5" aria-labelledby="overlap-heading">
                <h2 id="overlap-heading" class="text-sm font-bold text-white">You both want to watch</h2>
                @error('night') <p class="mt-2 text-xs text-red-300">{{ $message }}</p> @enderror
                @if ($overlaps->isNotEmpty())
                    <ul class="mt-4 space-y-4">
                        @foreach ($overlaps as $o)
                            @php
                                $m = $o['movie'];
                                $isTv = $o['type'] === 'tv';
                                $href = route($isTv ? 'show.show' : 'movie.show', $m['id']);
                                $name = $m['title'] ?? $m['name'] ?? '';
                            @endphp
                            <li class="flex gap-3" wire:key="ov-{{ $o['type'] }}-{{ $m['id'] }}">
                                <a href="{{ $href }}" class="shrink-0">
                                    <img src="https://image.tmdb.org/t/p/w154{{ $m['poster_path'] ?? '' }}" alt="{{ $name }}" class="w-14 rounded-lg ring-1 ring-white/10">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ $href }}" class="line-clamp-2 text-sm font-bold leading-tight text-white hover:text-brand-300">{{ $name }}</a>
                                    <div class="mt-1 flex items-center gap-1.5">
                                        <div class="flex -space-x-1.5">
                                            @foreach ($o['people']->take(3) as $p) <x-avatar :user="$p" size="xs" class="!size-5 !text-[8px] ring-2 ring-ink-900" /> @endforeach
                                        </div>
                                        <p class="truncate text-[11px] text-gray-400">& {{ $o['people']->take(2)->pluck('name')->map(fn ($n) => explode(' ', $n)[0])->implode(', ') }}{{ $o['people']->count() > 2 ? ' +' . ($o['people']->count() - 2) : '' }}</p>
                                    </div>
                                    @if ($isTv)
                                        <a href="{{ $href }}#where-to-watch" class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-brand-300 hover:text-brand-200"><x-icon name="tv" class="size-3.5" /> Where to watch</a>
                                    @else
                                        <button type="button" wire:click="startNight({{ $m['id'] }})" wire:loading.attr="disabled" class="mt-2 rounded-full bg-brand-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-brand-500">
                                            <span wire:loading.remove wire:target="startNight({{ $m['id'] }})" class="inline-flex items-center gap-1"><x-icon name="film-strip" class="size-3.5" /> Movie night</span>
                                            <span wire:loading wire:target="startNight({{ $m['id'] }})" class="loading loading-spinner loading-xs"></span>
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 text-xs leading-relaxed text-gray-400">
                        When someone you follow saves something that’s also on <a href="{{ route('watchlist.index') }}" class="font-semibold text-white hover:text-brand-300">your watchlist</a>, it shows up here, with one tap to start a movie night together.
                    </p>
                @endif
            </section>

            @if ($suggestions->isNotEmpty())
                <div class="rounded-3xl bg-ink-900/70 p-5 ring-1 ring-white/5">
                    <h2 class="text-sm font-bold text-white">People to follow</h2>
                    <ul class="mt-4 space-y-3">
                        @foreach ($suggestions as $person)
                            <li class="flex items-center gap-3" wire:key="suggest-{{ $person->id }}">
                                <a href="{{ $person->profileUrl() }}"><x-avatar :user="$person" size="sm" /></a>
                                <a href="{{ $person->profileUrl() }}" class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-white">{{ $person->name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $person->mutuals ? $person->mutuals . ' mutual ' . \Illuminate\Support\Str::plural('friend', $person->mutuals) : '@' . $person->username }}</p>
                                </a>
                                <livewire:social.follow-button :user="$person" compact :menu="false" :key="'sf-' . $person->id" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>

    {{-- ============================================================ TONIGHT VIEWER (stories)
         Plain fixed overlay (not x-teleport) so the nested Livewire cards stay wired up. --}}
    <div x-show="group !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[96] bg-black" role="dialog" aria-modal="true" aria-label="Tonight">
        <div class="mx-auto flex h-full max-w-md flex-col pt-[env(safe-area-inset-top)]">
            @foreach ($groups as $g => $group)
                @foreach ($group['checkIns'] as $i => $checkIn)
                    <div x-show="group === {{ $g }} && index === {{ $i }}" class="flex min-h-0 flex-1 flex-col">
                        {{-- progress bars + close (inside the story column, clear of the app nav) --}}
                        <div class="flex items-center gap-3 px-3 pt-3">
                            <div class="flex flex-1 gap-1">
                                @foreach ($group['checkIns'] as $j => $_)
                                    <span class="h-0.5 flex-1 rounded-full {{ $j <= $i ? 'bg-white' : 'bg-white/30' }}"></span>
                                @endforeach
                            </div>
                            <button type="button" @click="close()" class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 text-white backdrop-blur transition hover:bg-white/20" aria-label="Close">
                                <x-icon name="x" class="size-5" />
                            </button>
                        </div>
                        <div class="relative flex min-h-0 flex-1 flex-col pt-2">
                            <livewire:social.check-in-card :check-in-id="$checkIn->id" variant="story" :key="'story-' . $checkIn->id" />
                            {{-- tap zones --}}
                            <button type="button" @click="prev()" class="absolute bottom-40 left-0 top-16 w-1/4" aria-label="Previous"></button>
                            <button type="button" @click="next()" class="absolute bottom-40 right-0 top-16 w-1/4" aria-label="Next"></button>
                        </div>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</div>
