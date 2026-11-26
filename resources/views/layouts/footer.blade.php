{{-- Phones: just the logo + copyright and the required TMDB / DB-IP credits. md+: full footer. --}}
<footer class="mt-16 border-t border-white/5 bg-ink-900/60">
    <div class="shell grid gap-10 py-8 md:grid-cols-[1.4fr_1fr_1fr] md:py-12">
        <div class="max-w-sm">
            <a href="{{ route('movie.index') }}" aria-label="Envydeo home" class="inline-block">
                <x-logo />
            </a>
            <p class="mt-4 hidden text-sm leading-relaxed text-gray-400 md:block">
                Pick tonight’s movie with friends, share what you’re watching, and keep track of what you all want to see.
            </p>
        </div>

        <nav aria-label="Browse" class="hidden md:block">
            <h2 class="text-xs font-bold uppercase tracking-[0.18em] text-gray-500">Browse</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a href="{{ route('movie.index') }}" class="text-gray-300 transition hover:text-brand-300">Home</a></li>
                <li><a href="{{ route('movie-night.index') }}" class="text-gray-300 transition hover:text-brand-300">Movie Night</a></li>
                <li><a href="{{ route('movie.list') }}" class="text-gray-300 transition hover:text-brand-300">Movies</a></li>
                <li><a href="{{ route('show.list') }}" class="text-gray-300 transition hover:text-brand-300">TV Shows</a></li>
                <li><a href="{{ route('reviews.index') }}" class="text-gray-300 transition hover:text-brand-300">Reviews</a></li>
            </ul>
        </nav>

        <nav aria-label="Account" class="hidden md:block">
            <h2 class="text-xs font-bold uppercase tracking-[0.18em] text-gray-500">Account</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @auth
                    <li><a href="{{ route('watchlist.index') }}" class="text-gray-300 transition hover:text-brand-300">Watchlist</a></li>
                    <li><a href="{{ route('profile.edit') }}" class="text-gray-300 transition hover:text-brand-300">Profile</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="text-gray-300 transition hover:text-brand-300">Sign in</a></li>
                    <li><a href="{{ route('register') }}" class="text-gray-300 transition hover:text-brand-300">Create account</a></li>
                @endauth
            </ul>
        </nav>
    </div>

    <div class="border-t border-white/5">
        <div class="shell flex flex-col gap-2 py-5 text-[11px] leading-relaxed text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:text-xs md:py-6">
            <p>&copy; {{ date('Y') }} Envydeo. All rights reserved.</p>
            <p>
                Movie &amp; TV data from
                <a href="https://www.themoviedb.org/" target="_blank" rel="noopener" class="font-semibold text-gray-400 hover:text-brand-300">TMDB</a>.
                This product uses the TMDB API but is not endorsed or certified by TMDB.
                <a href="https://db-ip.com" target="_blank" rel="noopener" class="hover:text-brand-300">IP Geolocation by DB-IP</a>.
            </p>
        </div>
    </div>
</footer>
