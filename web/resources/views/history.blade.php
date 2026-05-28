@extends('layouts.dashboard')

@section('page-kicker', 'Docksy Timeline')
@section('page-title', 'Conversation History')

@section('dashboard-content')
<div class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-6 md:px-8" x-data="historyApp()" x-init="init()">
    <section class="panel rounded-[32px] p-6 md:p-8">
        <div class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr] lg:items-end">
            <div>
                <p class="kicker">Docksy Timeline</p>
                <h2 class="mt-4 font-display text-3xl font-bold text-white md:text-4xl">Resume earlier research threads without losing context.</h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">
                    Reopen past conversations, review the latest prompts, and keep ongoing analysis moving forward from where you left it.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Threads</p>
                    <p class="mt-2 text-2xl font-bold text-white" x-text="conversations.length"></p>
                    <p class="text-xs text-slate-400">saved conversations</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Mode</p>
                    <p class="mt-2 text-sm font-semibold text-white">Continuous research</p>
                    <p class="text-xs text-slate-400">pick up where you stopped</p>
                </div>
            </div>
        </div>
    </section>

    <template x-if="loading">
        <div class="panel-soft rounded-[28px] px-6 py-16 text-center">
            <div class="inline-flex items-center gap-3 text-slate-400">
                <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                </svg>
                <span class="text-sm">Loading your Docksy timeline...</span>
            </div>
        </div>
    </template>

    <template x-if="!loading && conversations.length === 0">
        <div class="panel-soft rounded-[30px] px-6 py-18 text-center">
            <div class="mx-auto flex max-w-md flex-col items-center">
                <div class="inline-flex h-16 w-16 items-center justify-center rounded-[24px] bg-white/5 text-slate-200">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8 10h8M8 14h5m-8 5 2.4-3H19a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5A2 2 0 0 0 3 7v8a2 2 0 0 0 2 2Z" />
                    </svg>
                </div>
                <h3 class="mt-6 font-display text-2xl font-bold text-white">No conversations yet</h3>
                <p class="mt-3 text-sm leading-6 text-slate-400">Start a new Docksy chat and your thread history will appear here automatically.</p>
                <a href="{{ url('/chat') }}" class="dock-button mt-6 px-5 py-3 text-sm">Start New Chat</a>
            </div>
        </div>
    </template>

    <template x-if="!loading && conversations.length > 0">
        <div class="space-y-4">
            <template x-for="conv in conversations" :key="conv.id">
                <article class="panel-soft rounded-[28px] p-5 transition hover:-translate-y-1 hover:border-brand-400/20">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <a :href="'/chat?id=' + conv.id" class="flex min-w-0 flex-1 items-start gap-4">
                            <div class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-400/10 text-brand-300">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m-8 5 2.4-3H19a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5A2 2 0 0 0 3 7v8a2 2 0 0 0 2 2Z" />
                                </svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-lg font-semibold text-white" x-text="conv.title"></h3>
                                    <span class="dock-chip px-3 py-1 text-[11px]" x-text="formatDate(conv.updated_at)"></span>
                                </div>
                                <p class="mt-3 text-sm leading-6 text-slate-400" x-text="conversationPreview(conv)"></p>
                            </div>
                        </a>

                        <div class="flex shrink-0 items-center gap-2">
                            <a :href="'/chat?id=' + conv.id" class="dock-button-secondary px-4 py-2.5 text-sm font-semibold">Open Thread</a>
                            <button @click.prevent="deleteConv(conv.id)" class="rounded-full border border-red-400/18 bg-red-500/10 px-4 py-2.5 text-sm font-semibold text-red-300 transition hover:bg-red-500/15">Delete</button>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </template>
</div>

@push('scripts')
<script>
    function historyApp() {
        return {
            conversations: [],
            loading: true,

            async init() {
                await this.fetchHistory();
            },

            async fetchHistory() {
                this.loading = true;
                try {
                    const res = await fetch('/api/conversations?per_page=100', {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                        }
                    });
                    const data = await res.json();
                    this.conversations = data.data || [];
                } catch (error) {
                    console.error('Failed to load history', error);
                } finally {
                    this.loading = false;
                }
            },

            async deleteConv(id) {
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
                } catch (error) {
                    console.error('Failed to delete conversation', error);
                }
            },

            conversationPreview(conv) {
                const preview = conv.latest_message?.content || 'Open this thread to continue the conversation.';
                return preview.length > 160 ? preview.slice(0, 160) + '...' : preview;
            },

            formatDate(dateStr) {
                if (!dateStr) return 'Unknown time';

                const date = new Date(dateStr);
                const now = new Date();
                const diff = now - date;
                const minutes = Math.floor(diff / 60000);
                const hours = Math.floor(diff / 3600000);
                const days = Math.floor(diff / 86400000);

                if (minutes < 1) return 'Just now';
                if (minutes < 60) return `${minutes} min ago`;
                if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
                if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`;

                return date.toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                });
            }
        };
    }
</script>
@endpush
@endsection
