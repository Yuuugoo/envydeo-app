@extends('layouts.main')

@section('title', 'Home')

{{-- Signed-in Home: everything social on one page (see App\Livewire\Social\Feed). --}}
@section('content')
<div class="relative">
    <div aria-hidden="true" class="pointer-events-none absolute -left-40 -top-24 -z-10 size-[30rem] rounded-full bg-brand-600/15 blur-3xl"></div>
    <div class="shell page-top pb-8">
        @if (session('status'))
            <p class="mb-6 rounded-2xl bg-brand-600/15 px-4 py-3 text-sm text-brand-200 ring-1 ring-brand-500/30">{{ session('status') }}</p>
        @endif

        <livewire:social.feed />

    </div>
</div>
@endsection
