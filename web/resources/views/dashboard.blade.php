@extends('layouts.dashboard')

@section('page-kicker', 'Docksy Overview')
@section('page-title', 'Workspace Dashboard')

@section('dashboard-content')
<div class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-8">
    <section class="panel rounded-[32px] p-6 md:p-8">
        <div class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr] lg:items-end">
            <div>
                <p class="kicker">Workspace Ready</p>
                <h2 class="mt-4 font-display text-3xl font-bold text-white md:text-4xl">
                    Welcome to <span class="text-gradient">Docksy</span>, your modern control center for grounded document intelligence.
                </h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">
                    Upload files, search semantically, revisit conversations, and work with answers that stay connected to their source material.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Chat</p>
                    <p class="mt-2 text-sm font-semibold text-white">Explore documents with a contextual AI copilot.</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Vault</p>
                    <p class="mt-2 text-sm font-semibold text-white">Manage uploads, statuses, and file lifecycle in one place.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        <a href="{{ url('/chat') }}" class="panel-soft rounded-[28px] p-6 transition hover:-translate-y-1 hover:border-brand-400/30">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-400/12 text-brand-300">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m-8 5 2.4-3H19a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5A2 2 0 0 0 3 7v8a2 2 0 0 0 2 2Z" />
                </svg>
            </div>
            <h3 class="mt-5 font-display text-2xl font-bold text-white">Open Copilot</h3>
            <p class="mt-3 text-sm leading-6 text-slate-400">Ask questions, compare insights, and work across your indexed knowledge in natural language.</p>
        </a>

        <a href="{{ url('/documents') }}" class="panel-soft rounded-[28px] p-6 transition hover:-translate-y-1 hover:border-brand-400/30">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-accent-400/12 text-accent-300">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m-7 5h8a2 2 0 0 0 2-2V8.414a2 2 0 0 0-.586-1.414l-3.414-3.414A2 2 0 0 0 12.586 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z" />
                </svg>
            </div>
            <h3 class="mt-5 font-display text-2xl font-bold text-white">Manage Documents</h3>
            <p class="mt-3 text-sm leading-6 text-slate-400">Upload new sources, monitor indexing states, and keep the workspace knowledge layer tidy.</p>
        </a>

        <a href="{{ url('/history') }}" class="panel-soft rounded-[28px] p-6 transition hover:-translate-y-1 hover:border-brand-400/30">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 text-slate-200">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v5l3 3m6-4a9 9 0 1 1-3.2-6.9M21 3v6h-6" />
                </svg>
            </div>
            <h3 class="mt-5 font-display text-2xl font-bold text-white">Review History</h3>
            <p class="mt-3 text-sm leading-6 text-slate-400">Resume threads, revisit prior answers, and continue longer research flows without losing context.</p>
        </a>
    </div>
</div>
@endsection
