@extends('layouts.dashboard')

@section('page-kicker', 'Docksy Copilot')
@section('page-title', 'Copilot Chat')
@section('dashboard-main-class', 'flex flex-1 min-h-0 overflow-hidden')

@section('dashboard-content')
<div class="flex h-full min-h-0 flex-1 flex-col overflow-hidden" x-data="chatApp()" x-init="init()">
    <div class="mx-auto flex h-full min-h-0 w-full max-w-7xl flex-1 flex-col px-4 py-6 md:px-8">
        <section class="panel-soft rounded-[32px] p-5 md:p-6">
            <div class="grid gap-5 lg:grid-cols-[1.1fr_0.9fr] lg:items-end">
                <div>
                    <p class="kicker">Docksy Copilot</p>
                    <h2 class="mt-4 font-display text-3xl font-bold text-white md:text-4xl">
                        Ask better questions across your documents and keep every answer grounded.
                    </h2>
                    <p class="mt-4 max-w-3xl text-sm leading-7 text-slate-400 md:text-base">
                        Use Docksy to explore uploaded files, compare sources, summarize long reports, and continue team research without losing document context.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Grounded</p>
                        <p class="mt-2 text-sm font-semibold text-white">Answers stay tied to retrieved context.</p>
                    </div>
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Streaming</p>
                        <p class="mt-2 text-sm font-semibold text-white">Watch insights arrive in real time.</p>
                    </div>
                    <div class="metric-card p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Searchable</p>
                        <p class="mt-2 text-sm font-semibold text-white">Jump across indexed docs without manual digging.</p>
                    </div>
                </div>
            </div>
        </section>

        <template x-if="!hasConversation && messages.length === 0">
            <div class="flex flex-1 items-center py-6">
                <div class="grid w-full gap-4 lg:grid-cols-[1.1fr_0.9fr]">
                    <section class="panel rounded-[32px] p-6 md:p-8">
                        <div class="flex items-center gap-4">
                            <span class="brand-mark h-14 w-14 rounded-[1.3rem]">
                                <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm text-slate-400">Ready when you are</p>
                                <h3 class="font-display text-2xl font-bold text-white md:text-3xl">Hello, {{ Auth::user()->name ?? 'there' }}</h3>
                            </div>
                        </div>

                        <p class="mt-6 max-w-2xl text-base leading-7 text-slate-400">
                            Start with a prompt below or type your own question to let Docksy retrieve the most relevant context from your workspace.
                        </p>

                        <div class="mt-8 grid gap-4 md:grid-cols-2">
                            <button @click="promptAndSend('Summarize the newest uploaded document and highlight the critical decisions.')" class="panel-soft rounded-[24px] p-5 text-left transition hover:-translate-y-1 hover:border-brand-400/30">
                                <p class="text-sm font-semibold text-white">Summarize the newest document</p>
                                <p class="mt-2 text-sm leading-6 text-slate-400">Get the main decisions, risks, and action items quickly.</p>
                            </button>

                            <button @click="promptAndSend('Compare the two most relevant documents for similarities, differences, and contradictions.')" class="panel-soft rounded-[24px] p-5 text-left transition hover:-translate-y-1 hover:border-brand-400/30">
                                <p class="text-sm font-semibold text-white">Compare related documents</p>
                                <p class="mt-2 text-sm leading-6 text-slate-400">Spot overlap, disagreements, and missing details between sources.</p>
                            </button>

                            <button @click="promptAndSend('List the documents available in this workspace and describe what each one is about.')" class="panel-soft rounded-[24px] p-5 text-left transition hover:-translate-y-1 hover:border-brand-400/30">
                                <p class="text-sm font-semibold text-white">Map the workspace</p>
                                <p class="mt-2 text-sm leading-6 text-slate-400">See which files are indexed and what topics they cover.</p>
                            </button>

                            <button @click="promptAndSend('Help me understand the main topic in plain language and cite the relevant pages.')" class="panel-soft rounded-[24px] p-5 text-left transition hover:-translate-y-1 hover:border-brand-400/30">
                                <p class="text-sm font-semibold text-white">Explain a topic clearly</p>
                                <p class="mt-2 text-sm leading-6 text-slate-400">Ask for a concise explanation backed by page-level evidence.</p>
                            </button>
                        </div>
                    </section>

                    <aside class="space-y-4">
                        <div class="panel-soft rounded-[28px] p-6">
                            <p class="text-sm font-semibold text-white">What Docksy does best</p>
                            <div class="mt-4 grid gap-3">
                                <div class="dock-chip px-4 py-3 text-sm">Grounded answers with retrieved context</div>
                                <div class="dock-chip px-4 py-3 text-sm">Fast summaries for long reports and files</div>
                                <div class="dock-chip px-4 py-3 text-sm">Comparison across multiple document sources</div>
                            </div>
                        </div>

                        <div class="panel-soft rounded-[28px] p-6">
                            <p class="text-sm font-semibold text-white">Prompt ideas</p>
                            <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-400">
                                <li>Ask for concise summaries before diving into details.</li>
                                <li>Request comparisons when you suspect documents disagree.</li>
                                <li>Ask for cited pages when you need to validate an answer quickly.</li>
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>
        </template>

        <template x-if="hasConversation || messages.length > 0">
            <div class="flex min-h-0 flex-1 overflow-hidden py-6">
                <div id="messages-container" class="h-full min-h-0 flex-1 overflow-y-auto pr-1">
                    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4">
                        <template x-for="(msg, index) in messages" :key="index">
                            <div class="flex" :class="msg.role === 'user' ? 'justify-end' : 'justify-start'">
                                <div class="flex max-w-[92%] gap-3 md:max-w-[78%]" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                                    <div class="mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl" :class="msg.role === 'user' ? 'bg-white/10 text-slate-200' : 'bg-gradient-to-br from-brand-400 to-accent-400 text-white shadow-glow'">
                                        <template x-if="msg.role === 'assistant'">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                                            </svg>
                                        </template>
                                        <template x-if="msg.role === 'user'">
                                            <span class="text-sm font-bold">{{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}</span>
                                        </template>
                                    </div>

                                    <div
                                        :class="msg.role === 'user'
                                            ? 'rounded-[24px] rounded-br-md bg-gradient-to-br from-brand-500/85 to-sky-500/75 px-5 py-4 text-white shadow-lg shadow-brand-500/10'
                                            : 'panel-soft rounded-[24px] rounded-tl-md px-5 py-4 text-slate-100'"
                                    >
                                        <div class="text-sm leading-7 md:text-[15px]" x-html="renderMessage(msg.content)"></div>

                                        <template x-if="msg.role === 'assistant' && msg.citations && msg.citations.length">
                                            <div class="mt-4 flex flex-wrap gap-2">
                                                <template x-for="citation in msg.citations.slice(0, 4)" :key="citation.document_id + '-' + citation.chunk_index">
                                                    <span class="dock-chip px-3 py-2 text-[11px]" x-text="formatCitation(citation)"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="isLoading">
                            <div class="flex justify-start">
                                <div class="flex max-w-[92%] gap-3 md:max-w-[78%]">
                                    <div class="mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-400 to-accent-400 text-white shadow-glow">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7M11 7H7a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4" />
                                        </svg>
                                    </div>
                                    <div class="panel-soft rounded-[24px] rounded-tl-md px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2.5 w-2.5 animate-bounce rounded-full bg-brand-300"></span>
                                            <span class="h-2.5 w-2.5 animate-bounce rounded-full bg-sky-300" style="animation-delay: 0.12s"></span>
                                            <span class="h-2.5 w-2.5 animate-bounce rounded-full bg-accent-300" style="animation-delay: 0.24s"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <div class="shrink-0 pb-2 pt-4">
            <div class="panel mx-auto w-full max-w-5xl rounded-[30px] p-2 md:p-3">
                <form @submit.prevent="sendMessage" class="flex flex-col gap-3">
                    <textarea
                        x-model="input"
                        @input="resizeInput()"
                        @keydown.enter.prevent="if (!$event.shiftKey && !isLoading && input.trim()) sendMessage()"
                        x-ref="chatInput"
                        class="dock-input min-h-[70px] resize-none border-transparent bg-transparent px-4 py-4 text-sm leading-7 !shadow-none focus:!border-transparent focus:!shadow-none md:text-[15px]"
                        placeholder="Ask Docksy about your documents, summaries, or comparisons..."
                        rows="1"
                        :disabled="isLoading"
                    ></textarea>

                    <div class="flex flex-col gap-3 px-1 pb-1 md:flex-row md:items-center md:justify-between">
                        <p class="text-xs leading-5 text-slate-500">
                            Docksy can still make mistakes. Verify sensitive decisions against the cited source material.
                        </p>

                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="input = ''; resizeInput()" class="dock-button-secondary px-4 py-2.5 text-sm font-semibold">
                                Clear
                            </button>
                            <button type="submit" class="dock-button inline-flex items-center gap-2 px-5 py-2.5 text-sm" :disabled="!input.trim() || isLoading">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                                </svg>
                                Send to Docksy
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function chatApp() {
        return {
            input: '',
            isLoading: false,
            messages: [],
            hasConversation: false,
            activeConversationId: null,

            async init() {
                const urlParams = new URLSearchParams(window.location.search);
                const convId = urlParams.get('id');

                if (convId) {
                    this.activeConversationId = convId;
                    this.hasConversation = true;
                    await this.loadConversation(convId);
                }

                this.$nextTick(() => this.resizeInput());
            },

            async loadConversation(id) {
                try {
                    const res = await fetch(`/api/conversations/${id}`, { headers: this.headers() });
                    const data = await res.json();
                    const conv = data.conversation;
                    this.messages = (conv.messages || []).map(message => ({
                        role: message.role,
                        content: message.content || '',
                        citations: message.citations || []
                    }));
                    this.scrollToBottom();
                } catch (error) {
                    console.error('Failed to load conversation', error);
                }
            },

            async promptAndSend(text) {
                this.input = text;
                this.resizeInput();
                await this.sendMessage();
            },

            async sendMessage() {
                if (!this.input.trim() || this.isLoading) return;

                const userText = this.input.trim();
                this.messages.push({ role: 'user', content: userText, citations: [] });
                this.hasConversation = true;
                this.input = '';
                this.isLoading = true;
                this.resizeInput();
                this.scrollToBottom();

                this.$nextTick(() => this.$refs.chatInput?.focus());

                try {
                    if (!this.activeConversationId) {
                        const createRes = await fetch('/api/conversations', {
                            method: 'POST',
                            headers: this.headers(),
                            body: JSON.stringify({ title: userText.substring(0, 60) })
                        });
                        const createData = await createRes.json();
                        this.activeConversationId = createData.conversation.id;
                        window.history.replaceState({}, '', `/chat?id=${this.activeConversationId}`);
                    }

                    const response = await fetch(`/api/conversations/${this.activeConversationId}/messages`, {
                        method: 'POST',
                        headers: this.headers(),
                        body: JSON.stringify({ content: userText })
                    });

                    if (!response.ok) {
                        throw new Error(`Request failed with status ${response.status}`);
                    }

                    if (!response.body) {
                        throw new Error('No response stream available');
                    }

                    const reader = response.body.getReader();
                    const decoder = new TextDecoder();
                    let assistantContent = '';

                    this.messages.push({ role: 'assistant', content: '', citations: [] });
                    const messageIndex = this.messages.length - 1;

                    while (true) {
                        const { done, value } = await reader.read();
                        if (done) break;

                        const chunkText = decoder.decode(value, { stream: true });
                        for (const line of chunkText.split('\n')) {
                            if (!line.startsWith('data: ')) continue;

                            try {
                                const payload = JSON.parse(line.substring(6));
                                const payloadText = payload.data ?? payload.text ?? '';

                                if (payload.type === 'citations') {
                                    this.messages[messageIndex].citations = payload.data || [];
                                } else if (payload.type === 'text') {
                                    assistantContent += payloadText;
                                    this.messages[messageIndex].content = assistantContent;
                                } else if (payload.type === 'error') {
                                    this.messages[messageIndex].content = payloadText || 'An error occurred while generating the response.';
                                }
                            } catch (error) {
                                console.error('Failed to parse stream payload', error);
                            }
                        }

                        this.scrollToBottom();
                    }

                    this.refreshSidebar();
                } catch (error) {
                    console.error('Chat error', error);
                    this.messages.push({
                        role: 'assistant',
                        content: 'Sorry, something went wrong while contacting Docksy. Please try again.',
                        citations: []
                    });
                } finally {
                    this.isLoading = false;
                    this.scrollToBottom();
                }
            },

            refreshSidebar() {
                const dashboardEl = document.querySelector('[x-data*="dashboardApp"]');
                if (dashboardEl?.__x?.$data?.fetchConversations) {
                    dashboardEl.__x.$data.fetchConversations();
                }
            },

            headers() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                };
            },

            resizeInput() {
                this.$nextTick(() => {
                    const input = this.$refs.chatInput;
                    if (!input) return;
                    input.style.height = 'auto';
                    input.style.height = Math.min(input.scrollHeight, 220) + 'px';
                });
            },

            scrollToBottom() {
                setTimeout(() => {
                    const container = document.getElementById('messages-container');
                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                }, 50);
            },

            escapeHtml(text) {
                return String(text || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },

            renderMessage(text) {
                const escaped = this.escapeHtml(text);
                return escaped
                    .replace(/```([\s\S]*?)```/g, (_, code) => `<pre class="mt-3 overflow-x-auto rounded-2xl bg-slate-950/80 px-4 py-3 text-xs text-slate-200"><code>${code.trim()}</code></pre>`)
                    .replace(/`([^`]+)`/g, '<code class="rounded-lg bg-white/10 px-1.5 py-0.5 text-[0.92em]">$1</code>')
                    .replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold text-white">$1</strong>')
                    .replace(/\n/g, '<br>');
            },

            formatCitation(citation) {
                const name = citation.document_name || 'Unknown document';
                const page = citation.page_number ? ` - page ${citation.page_number}` : '';
                return `${name}${page}`;
            }
        };
    }
</script>
@endpush
@endsection
