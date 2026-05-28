@extends('layouts.app')

@section('title', 'Docksy | Create Account')

@section('content')
<div class="flex min-h-screen items-center justify-center px-4 py-10 lg:px-8">
    <div class="grid w-full max-w-6xl gap-6 lg:grid-cols-[0.95fr_1.05fr]">
        <section class="panel rounded-[32px] p-8 lg:p-10">
            <div class="max-w-md">
                <p class="kicker">Create Workspace Access</p>
                <h1 class="mt-4 font-display text-4xl font-bold leading-tight text-white">
                    Set up your Docksy account and start turning files into answers.
                </h1>
                <p class="mt-5 text-base leading-7 text-slate-400">
                    Invite your team into a calmer document workflow with modern search, grounded chat, and a cleaner command center.
                </p>
            </div>

            <div class="mt-10 grid gap-4">
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">1. Upload</p>
                    <p class="mt-2 text-sm font-semibold text-white">Bring PDFs, docs, and spreadsheets into one shared workspace.</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">2. Index</p>
                    <p class="mt-2 text-sm font-semibold text-white">Docksy chunks, embeds, and prepares your knowledge in the background.</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">3. Ask</p>
                    <p class="mt-2 text-sm font-semibold text-white">Use chat, summaries, and comparisons without losing the source context.</p>
                </div>
            </div>
        </section>

        <section class="panel relative overflow-hidden rounded-[32px] p-8 lg:p-10">
            <div class="absolute -right-20 top-10 h-48 w-48 rounded-full bg-brand-400/15 blur-3xl"></div>
            <div class="absolute bottom-4 left-0 h-40 w-40 rounded-full bg-accent-400/15 blur-3xl"></div>

            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="brand-mark">
                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                        </svg>
                    </span>
                    <div>
                        <p class="font-display text-xl font-bold text-white">Docksy</p>
                        <p class="text-sm text-slate-400">Create your workspace identity</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mt-6 rounded-2xl border border-red-400/20 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Full Name</label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            class="dock-input px-4 py-3.5 text-sm"
                            placeholder="Your full name"
                        >
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            class="dock-input px-4 py-3.5 text-sm"
                            placeholder="name@company.com"
                        >
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Password</label>
                            <input
                                type="password"
                                name="password"
                                required
                                class="dock-input px-4 py-3.5 text-sm"
                                placeholder="Create a password"
                            >
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Confirm Password</label>
                            <input
                                type="password"
                                name="password_confirmation"
                                required
                                class="dock-input px-4 py-3.5 text-sm"
                                placeholder="Repeat your password"
                            >
                        </div>
                    </div>

                    <button type="submit" class="dock-button w-full px-5 py-3.5 text-sm">
                        Create Docksy Account
                    </button>
                </form>

                <div class="mt-8 rounded-[24px] border border-white/10 bg-white/[0.03] px-5 py-4 text-sm text-slate-400">
                    Already have an account?
                    <a href="{{ route('login') }}" class="ml-1 font-semibold text-brand-300 transition hover:text-brand-200">Sign in here</a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
