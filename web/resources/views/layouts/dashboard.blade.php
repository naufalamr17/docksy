@extends('layouts.app')

@section('content')
<div class="flex h-screen overflow-hidden" x-data="dashboardApp()" x-init="init()">

    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        x-transition.opacity
        class="fixed inset-0 z-30 bg-slate-950/55 backdrop-blur-sm lg:hidden"
        style="display: none;"
    ></div>

    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-40 flex h-full w-[320px] max-w-[88vw] flex-col border-r border-white/10 bg-ink/90 px-4 py-4 shadow-2xl backdrop-blur-2xl transition-transform duration-300 lg:relative lg:w-[340px] lg:translate-x-0"
    >
        <div class="panel rounded-[28px] p-5">
            <div class="flex items-start justify-between gap-3">
                <a href="{{ url('/chat') }}" class="flex items-center gap-3">
                    <span class="brand-mark">
                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                        </svg>
                    </span>
                    <div>
                        <p class="font-display text-lg font-bold text-white">{{ config('app.name', 'Docksy') }}</p>
                        <p class="text-xs text-slate-400">Document intelligence workspace</p>
                    </div>
                </a>

                <button @click="sidebarOpen = false" class="rounded-full p-2 text-slate-400 transition hover:bg-white/5 hover:text-white lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <p class="kicker">Docksy Control</p>
                    <h2 class="mt-3 font-display text-2xl font-bold text-white">Chat, retrieve, and manage every file from one dock.</h2>
                    <p class="mt-3 text-sm leading-6 text-slate-400">
                        Grounded answers, upload workflows, and searchable history built for internal knowledge teams.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="metric-card p-3">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Recent</p>
                        <p class="mt-2 text-2xl font-bold text-white" x-text="conversations.length"></p>
                        <p class="text-xs text-slate-400">threads synced</p>
                    </div>
                    <div class="metric-card p-3">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Status</p>
                        <p class="mt-2 text-sm font-semibold text-brand-300">AI ready</p>
                        <p class="text-xs text-slate-400">semantic search online</p>
                    </div>
                </div>

                <a href="{{ url('/chat') }}" class="dock-button flex items-center justify-center gap-2 px-4 py-3 text-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Start Fresh Chat
                </a>
            </div>
        </div>

        <nav class="mt-4 space-y-2">
            <a href="{{ url('/chat') }}" class="nav-link {{ request()->is('chat*') ? 'active' : '' }}">
                <span class="nav-link-icon">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m-8 5 2.4-3H19a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5A2 2 0 0 0 3 7v8a2 2 0 0 0 2 2Z" />
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-semibold">Copilot Chat</p>
                    <p class="text-xs text-slate-500">Ask across your knowledge base</p>
                </div>
            </a>

            <a href="{{ url('/documents') }}" class="nav-link {{ request()->is('documents*') ? 'active' : '' }}">
                <span class="nav-link-icon">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m-7 5h8a2 2 0 0 0 2-2V8.414a2 2 0 0 0-.586-1.414l-3.414-3.414A2 2 0 0 0 12.586 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z" />
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-semibold">Document Hub</p>
                    <p class="text-xs text-slate-500">Upload and track source files</p>
                </div>
            </a>

            <a href="{{ url('/history') }}" class="nav-link {{ request()->is('history*') ? 'active' : '' }}">
                <span class="nav-link-icon">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v5l3 3m6-4a9 9 0 1 1-3.2-6.9M21 3v6h-6" />
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-semibold">Conversation History</p>
                    <p class="text-xs text-slate-500">Resume past threads quickly</p>
                </div>
            </a>
        </nav>

        <div class="mt-4 flex-1 overflow-hidden">
            <div class="panel-soft flex h-full flex-col rounded-[28px] p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Recent Threads</p>
                        <p class="mt-1 text-sm text-slate-400">Jump back into active conversations.</p>
                    </div>
                    <span class="dock-chip px-3 py-1 text-[11px]" x-text="loadingConversations ? 'Syncing' : conversations.length + ' items'"></span>
                </div>

                <div class="mt-4 flex-1 space-y-2 overflow-y-auto pr-1">
                    <template x-for="conv in conversations" :key="conv.id">
                        <a
                            :href="'/chat?id=' + conv.id"
                            :class="String(currentConvId) === String(conv.id) ? 'border-brand-400/25 bg-brand-400/10 text-white' : 'border-white/5 bg-white/[0.03] text-slate-300 hover:border-white/10 hover:bg-white/[0.05]'"
                            class="group relative block rounded-2xl border px-4 py-3 transition"
                        >
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-white/5 text-slate-300">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m-8 5 2.4-3H19a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5A2 2 0 0 0 3 7v8a2 2 0 0 0 2 2Z" />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold" x-text="conv.title"></p>
                                    <p class="mt-1 truncate text-xs text-slate-500" x-text="conv.latest_message?.content || 'No preview yet'"></p>
                                </div>
                            </div>

                            <button @click.prevent="deleteConversation(conv.id)" class="absolute right-3 top-3 rounded-full p-2 text-slate-500 opacity-0 transition group-hover:opacity-100 hover:bg-white/10 hover:text-red-400">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </a>
                    </template>

                    <template x-if="conversations.length === 0 && !loadingConversations">
                        <div class="flex h-full min-h-[220px] items-center justify-center rounded-3xl border border-dashed border-white/10 bg-white/[0.02] px-6 text-center">
                            <div>
                                <p class="text-sm font-semibold text-white">No threads yet</p>
                                <p class="mt-2 text-sm text-slate-400">Start your first Docksy conversation and it will appear here.</p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="mt-4 panel-soft rounded-[24px] p-3">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-400 to-accent-400 text-sm font-bold text-white">
                    {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->name ?? 'User' }}</p>
                    <p class="truncate text-xs text-slate-400">{{ Auth::user()->email ?? 'Workspace member' }}</p>
                </div>
                <button onclick="document.getElementById('logout-form').submit()" class="dock-button-secondary inline-flex h-10 w-10 items-center justify-center">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0-4-4m4 4H9m4 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1" />
                    </svg>
                </button>
            </div>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
        </div>
    </aside>

    <div class="relative flex min-w-0 flex-1 flex-col overflow-hidden">
        <header class="sticky top-0 z-20 border-b border-white/10 bg-slate-950/35 px-4 py-4 backdrop-blur-xl lg:px-8">
            <div class="flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <button @click="sidebarOpen = true" class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.03] text-slate-300 transition hover:bg-white/[0.06] hover:text-white lg:hidden">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <p class="kicker">@yield('page-kicker', 'Docksy Workspace')</p>
                        <h1 class="truncate font-display text-xl font-bold text-white sm:text-2xl">@yield('page-title', 'Chat')</h1>
                    </div>
                </div>

                <div class="hidden items-center gap-2 md:flex">
                    <span class="dock-chip px-3 py-2 text-xs">
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                        Workspace online
                    </span>
                    <a href="{{ url('/documents') }}" class="dock-button-secondary px-4 py-2 text-sm font-semibold">Manage Files</a>
                </div>
            </div>
        </header>

        <main class="@yield('dashboard-main-class', 'flex-1 overflow-y-auto')">
            @yield('dashboard-content')
        </main>
    </div>
</div>

@push('scripts')
<script>
    function dashboardApp() {
        return {
            sidebarOpen: false,
            conversations: [],
            loadingConversations: true,
            currentConvId: new URLSearchParams(window.location.search).get('id') || null,
            pageTitle: @json(trim($__env->yieldContent('page-title', 'Chat'))),

            async init() {
                await this.fetchConversations();
            },

            async fetchConversations() {
                this.loadingConversations = true;
                try {
                    const res = await fetch('/api/conversations', {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                        }
                    });
                    const data = await res.json();
                    this.conversations = data.data || [];
                } catch (error) {
                    console.error('Failed to load conversations', error);
                } finally {
                    this.loadingConversations = false;
                }
            },

            async deleteConversation(id) {
                if (!confirm('Delete this conversation?')) return;

                try {
                    await fetch(`/api/conversations/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                        }
                    });

                    this.conversations = this.conversations.filter(conv => String(conv.id) !== String(id));

                    if (String(this.currentConvId) === String(id)) {
                        window.location.href = '/chat';
                    }
                } catch (error) {
                    console.error('Failed to delete conversation', error);
                }
            }
        };
    }
</script>
@endpush
@endsection
