@extends('layouts.app')

@section('title', 'Docksy | Sign In')

@section('content')
<div class="flex min-h-screen items-center justify-center px-4 py-10 lg:px-8">
    <div class="grid w-full max-w-6xl gap-6 lg:grid-cols-[1.08fr_0.92fr]">
        <section class="panel relative overflow-hidden rounded-[32px] p-8 lg:p-10">
            <div class="absolute -right-16 top-10 h-44 w-44 rounded-full bg-brand-400/15 blur-3xl"></div>
            <div class="absolute bottom-6 left-10 h-32 w-32 rounded-full bg-accent-400/15 blur-3xl"></div>

            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="brand-mark">
                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                        </svg>
                    </span>
                    <div>
                        <p class="font-display text-xl font-bold text-white">Docksy</p>
                        <p class="text-sm text-slate-400">Your internal knowledge dock</p>
                    </div>
                </div>

                <div class="mt-10 max-w-2xl">
                    <p class="kicker">Workspace Intelligence</p>
                    <h1 class="mt-4 font-display text-4xl font-bold leading-tight text-white lg:text-5xl">
                        Search documents, compare sources, and
                        <span class="text-gradient">chat with context that stays grounded.</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-7 text-slate-400">
                        Docksy gives your team one modern workspace for uploads, semantic retrieval, and AI-assisted answers with clear document context.
                    </p>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-3">
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Semantic Search</p>
                        <p class="mt-2 text-sm font-semibold text-white">Fast retrieval across your private files.</p>
                    </div>
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Grounded Chat</p>
                        <p class="mt-2 text-sm font-semibold text-white">Answers anchored to document context.</p>
                    </div>
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Team Ready</p>
                        <p class="mt-2 text-sm font-semibold text-white">Uploads, history, and async processing in one flow.</p>
                    </div>
                </div>

                <div class="mt-10 panel-soft rounded-[28px] p-5">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-sm font-semibold text-white">Designed for high-signal work</p>
                            <p class="mt-2 text-sm leading-6 text-slate-400">
                                Move from raw files to reliable answers without jumping between disconnected tools.
                            </p>
                        </div>
                        <div class="grid gap-3">
                            <div class="dock-chip px-4 py-3 text-sm">Grounded responses with citations</div>
                            <div class="dock-chip px-4 py-3 text-sm">Docker-ready architecture</div>
                            <div class="dock-chip px-4 py-3 text-sm">Document ingestion and comparison</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel rounded-[32px] p-8 lg:p-10">
            <div class="max-w-md">
                <p class="kicker">Sign In</p>
                <h2 class="mt-4 font-display text-3xl font-bold text-white">Welcome back to Docksy</h2>
                <p class="mt-3 text-sm leading-6 text-slate-400">
                    Enter your workspace credentials to continue exploring your team's document graph.
                </p>
            </div>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-red-400/20 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        class="dock-input px-4 py-3.5 text-sm"
                        placeholder="name@company.com"
                    >
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                        class="dock-input px-4 py-3.5 text-sm"
                        placeholder="Enter your password"
                    >
                </div>

                <label class="flex items-center gap-3 text-sm text-slate-400">
                    <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-white/15 bg-slate-950/60 text-brand-400 focus:ring-brand-400/40">
                    Keep me signed in on this device
                </label>

                <button type="submit" class="dock-button w-full px-5 py-3.5 text-sm">
                    Sign In to Docksy
                </button>
            </form>

            <div class="mt-8 rounded-[24px] border border-white/10 bg-white/[0.03] px-5 py-4 text-sm text-slate-400">
                First time here?
                <a href="{{ route('register') }}" class="ml-1 font-semibold text-brand-300 transition hover:text-brand-200">Create your workspace account</a>
            </div>
        </section>
    </div>
</div>
@endsection
