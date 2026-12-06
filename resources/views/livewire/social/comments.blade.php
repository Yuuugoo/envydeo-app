<div>
    <button type="button" wire:click="toggle" class="flex items-center gap-1.5 py-1 text-xs font-semibold text-gray-400 transition hover:text-white" aria-expanded="{{ $open ? 'true' : 'false' }}">
        <x-icon name="chat" class="size-4" />
        @if ($count)
            {{ $count }} {{ \Illuminate\Support\Str::plural('comment', $count) }}{{ $open ? '' : ' · view' }}
        @else
            {{ $canPost ? 'Comment' : 'No comments yet' }}
        @endif
    </button>

    @if ($open)
        @if ($comments->isNotEmpty())
            <ul class="mt-2 max-h-72 space-y-2.5 overflow-y-auto overscroll-contain pr-1">
                @foreach ($comments as $comment)
                    <li class="group flex gap-2.5" wire:key="comment-{{ $comment->id }}">
                        <a href="{{ $comment->user->profileUrl() }}" class="shrink-0"><x-avatar :user="$comment->user" size="xs" /></a>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm leading-snug text-gray-200">
                                <a href="{{ $comment->user->profileUrl() }}" class="font-bold text-white hover:text-brand-300">{{ $comment->user->name }}</a>
                                <span class="break-words">{{ $comment->body }}</span>
                            </p>
                            <p class="mt-0.5 flex items-center gap-3 text-[11px] text-gray-500">
                                <span>{{ $comment->created_at->diffForHumans(short: true) }}</span>
                                @if ($comment->user_id === auth()->id() || $isPostOwner)
                                    <button type="button" wire:click="delete({{ $comment->id }})" wire:confirm="Delete this comment?" class="font-semibold hover:text-red-300">Delete</button>
                                @endif
                                @if (auth()->check() && $comment->user_id !== auth()->id())
                                    <button type="button" @click="$dispatch('open-report', { type: 'comment', id: {{ $comment->id }} })" class="font-semibold hover:text-white">Report</button>
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canPost)
            <form wire:submit="post" class="mt-2.5 flex items-center gap-2">
                <input type="text" wire:model="body" maxlength="{{ \App\Models\Comment::MAX_LENGTH }}" placeholder="Add a comment…" aria-label="Add a comment" enterkeyhint="send"
                       class="min-w-0 flex-1 rounded-full bg-ink-800 px-4 py-2 text-sm text-white ring-1 ring-white/10 placeholder:text-gray-500 focus:outline-none focus:ring-2 focus:ring-brand-500">
                <button type="submit" class="rounded-full bg-brand-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-500" wire:loading.attr="disabled" wire:target="post">Post</button>
            </form>
            <x-input-error :messages="$errors->get('body')" class="mt-1" />
        @elseif (!auth()->check())
            <p class="mt-2 text-xs text-gray-500"><a href="{{ route('login') }}" class="font-semibold text-gray-300 hover:text-white">Sign in</a> to comment.</p>
        @endif
    @endif
</div>
