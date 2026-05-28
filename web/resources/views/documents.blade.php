@extends('layouts.dashboard')

@section('page-kicker', 'Docksy Vault')
@section('page-title', 'Document Hub')

@section('dashboard-content')
<div class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-8" x-data="documentsApp()" x-init="init()">
    <section class="panel rounded-[32px] p-6 md:p-8">
        <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-end">
            <div>
                <p class="kicker">Docksy Vault</p>
                <h2 class="mt-4 font-display text-3xl font-bold text-white md:text-4xl">A cleaner way to manage every source file your AI relies on.</h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">
                    Upload new materials, monitor ingestion, and keep the knowledge layer behind Docksy healthy and searchable.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Indexed</p>
                    <p class="mt-2 text-2xl font-bold text-white" x-text="readyCount()"></p>
                    <p class="text-xs text-slate-400">documents ready</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Processing</p>
                    <p class="mt-2 text-2xl font-bold text-white" x-text="processingCount()"></p>
                    <p class="text-xs text-slate-400">currently indexing</p>
                </div>
                <div class="metric-card p-5">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Storage</p>
                    <p class="mt-2 text-sm font-semibold text-white" x-text="totalStorage()"></p>
                    <p class="text-xs text-slate-400">workspace footprint</p>
                </div>
            </div>
        </div>

        <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap gap-2">
                <span class="dock-chip px-4 py-2 text-sm">PDF, DOCX, XLSX, DOC, XLS</span>
                <span class="dock-chip px-4 py-2 text-sm">Up to 50 MB each</span>
                <span class="dock-chip px-4 py-2 text-sm">Background ingestion enabled</span>
            </div>

            <button @click="showUploadModal = true" class="dock-button inline-flex items-center justify-center gap-2 px-5 py-3 text-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Upload Documents
            </button>
        </div>
    </section>

    <section class="panel-soft rounded-[28px] p-4 md:p-5">
        <div class="grid gap-4 lg:grid-cols-[1fr_220px]">
            <div class="relative">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    @input.debounce.400ms="fetchDocuments()"
                    class="dock-input px-12 py-3.5 text-sm"
                    placeholder="Search by file name or browse the latest workspace uploads..."
                >
            </div>

            <select x-model="statusFilter" @change="fetchDocuments()" class="dock-input px-4 py-3.5 text-sm">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="ready">Ready</option>
                <option value="failed">Failed</option>
            </select>
        </div>
    </section>

    <template x-if="loading">
        <div class="panel-soft rounded-[28px] px-6 py-16 text-center">
            <div class="inline-flex items-center gap-3 text-slate-400">
                <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                </svg>
                <span class="text-sm">Loading documents from Docksy...</span>
            </div>
        </div>
    </template>

    <template x-if="!loading && documents.length === 0">
        <div class="panel-soft rounded-[30px] px-6 py-18 text-center">
            <div class="mx-auto flex max-w-md flex-col items-center">
                <div class="inline-flex h-16 w-16 items-center justify-center rounded-[24px] bg-brand-400/12 text-brand-300">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m-7 5h8a2 2 0 0 0 2-2V8.414a2 2 0 0 0-.586-1.414l-3.414-3.414A2 2 0 0 0 12.586 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z" />
                    </svg>
                </div>
                <h3 class="mt-6 font-display text-2xl font-bold text-white">No documents found</h3>
                <p class="mt-3 text-sm leading-6 text-slate-400">
                    Upload your first files to start building the searchable knowledge layer behind Docksy.
                </p>
                <button @click="showUploadModal = true" class="dock-button mt-6 px-5 py-3 text-sm">Upload First Documents</button>
            </div>
        </div>
    </template>

    <template x-if="!loading && documents.length > 0">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <template x-for="doc in documents" :key="doc.id">
                <article class="panel-soft flex flex-col rounded-[28px] p-5 transition hover:-translate-y-1 hover:border-brand-400/25">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/5 text-slate-200">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m-7 5h8a2 2 0 0 0 2-2V8.414a2 2 0 0 0-.586-1.414l-3.414-3.414A2 2 0 0 0 12.586 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-white" x-text="doc.original_name"></h3>
                                <p class="mt-1 text-xs text-slate-500" x-text="formatDate(doc.created_at)"></p>
                            </div>
                        </div>

                        <span
                            :class="statusClass(doc.status)"
                            class="rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.14em]"
                            x-text="doc.status"
                        ></span>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-3">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Size</p>
                            <p class="mt-2 font-semibold text-white" x-text="formatSize(doc.size_bytes)"></p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-3">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Uploader</p>
                            <p class="mt-2 truncate font-semibold text-white" x-text="doc.uploader?.name || 'Unknown'"></p>
                        </div>
                    </div>

                    <template x-if="doc.status === 'failed' && doc.error_message">
                        <div class="mt-4 rounded-2xl border border-red-400/15 bg-red-500/10 px-4 py-3 text-sm text-red-300" x-text="doc.error_message"></div>
                    </template>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <button @click="downloadDoc(doc.id)" class="dock-button-secondary px-4 py-2.5 text-sm font-semibold">Download</button>
                        <button @click="deleteDoc(doc.id, doc.original_name)" class="rounded-full border border-red-400/18 bg-red-500/10 px-4 py-2.5 text-sm font-semibold text-red-300 transition hover:bg-red-500/15">Delete</button>
                    </div>
                </article>
            </template>
        </div>
    </template>

    <div x-show="showUploadModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 px-4 backdrop-blur-sm" style="display: none;" @keydown.escape.window="closeUploadModal()">
        <div @click.away="closeUploadModal()" x-transition.scale class="panel w-full max-w-2xl rounded-[32px] p-6 md:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="kicker">Upload Pipeline</p>
                    <h3 class="mt-3 font-display text-2xl font-bold text-white">Add new source documents to Docksy</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-400">
                        Drop files here and Docksy will ingest them in the background so they are ready for grounded chat.
                    </p>
                </div>

                <button @click="closeUploadModal()" class="dock-button-secondary inline-flex h-11 w-11 items-center justify-center">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div
                @click="$refs.fileInput.click()"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop($event)"
                :class="isDragging ? 'border-brand-400 bg-brand-400/8' : 'border-white/12 hover:border-brand-400/35 hover:bg-white/[0.03]'"
                class="mt-6 cursor-pointer rounded-[28px] border-2 border-dashed p-8 text-center transition"
            >
                <div class="mx-auto flex max-w-md flex-col items-center">
                    <div class="inline-flex h-16 w-16 items-center justify-center rounded-[24px] bg-white/5 text-brand-300">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7 16a4 4 0 0 1-.88-7.903A5 5 0 1 1 15.9 6L16 6a5 5 0 0 1 1 9.9M15 13l-3-3m0 0-3 3m3-3v12" />
                        </svg>
                    </div>
                    <p class="mt-5 text-base font-semibold text-white">Click to browse or drag and drop files</p>
                    <p class="mt-2 text-sm leading-6 text-slate-400">Supported: PDF, DOCX, XLSX, DOC, XLS. Up to 50 MB per file, maximum 10 files at once.</p>
                </div>

                <input type="file" x-ref="fileInput" class="hidden" multiple accept=".pdf,.docx,.xlsx,.doc,.xls" @change="handleFileSelect($event)">
            </div>

            <template x-if="selectedFiles.length > 0">
                <div class="mt-5 space-y-3">
                    <template x-for="(file, index) in selectedFiles" :key="file.name + file.size + index">
                        <div class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white" x-text="file.name"></p>
                                <p class="mt-1 text-xs text-slate-500" x-text="formatSize(file.size)"></p>
                            </div>

                            <button @click="removeFile(index)" class="dock-button-secondary px-3 py-2 text-xs font-semibold">Remove</button>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="uploading">
                <div class="mt-5">
                    <div class="mb-2 flex items-center justify-between text-sm">
                        <span class="text-slate-400">Uploading to Docksy</span>
                        <span class="font-semibold text-brand-300" x-text="uploadProgress + '%'"></span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-white/10">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand-400 via-sky-400 to-accent-400 transition-all duration-300" :style="'width: ' + uploadProgress + '%'"></div>
                    </div>
                </div>
            </template>

            <template x-if="uploadError">
                <div class="mt-5 rounded-2xl border border-red-400/18 bg-red-500/10 px-4 py-3 text-sm text-red-300" x-text="uploadError"></div>
            </template>

            <template x-if="uploadSuccess">
                <div class="mt-5 rounded-2xl border border-emerald-400/18 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300" x-text="uploadSuccess"></div>
            </template>

            <div class="mt-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <p class="text-xs leading-5 text-slate-500">The files will appear here once the upload starts and their indexing status will update automatically.</p>

                <div class="flex items-center justify-end gap-2">
                    <button @click="closeUploadModal()" class="dock-button-secondary px-4 py-2.5 text-sm font-semibold">Cancel</button>
                    <button
                        @click="uploadFiles()"
                        :disabled="selectedFiles.length === 0 || uploading"
                        class="dock-button px-5 py-2.5 text-sm"
                    >
                        <span x-show="!uploading">Upload <span x-text="selectedFiles.length"></span> file(s)</span>
                        <span x-show="uploading">Uploading...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function documentsApp() {
        return {
            documents: [],
            loading: true,
            searchQuery: '',
            statusFilter: '',

            showUploadModal: false,
            selectedFiles: [],
            isDragging: false,
            uploading: false,
            uploadProgress: 0,
            uploadError: '',
            uploadSuccess: '',

            async init() {
                await this.fetchDocuments();
            },

            async fetchDocuments() {
                this.loading = true;
                try {
                    let url = '/api/documents?per_page=100';
                    if (this.searchQuery) url += `&search=${encodeURIComponent(this.searchQuery)}`;
                    if (this.statusFilter) url += `&status=${this.statusFilter}`;

                    const res = await fetch(url, { headers: this.headers() });
                    const data = await res.json();
                    this.documents = data.data || [];
                } catch (error) {
                    console.error('Failed to load documents', error);
                } finally {
                    this.loading = false;
                }
            },

            readyCount() {
                return this.documents.filter(doc => doc.status === 'ready').length;
            },

            processingCount() {
                return this.documents.filter(doc => doc.status === 'processing' || doc.status === 'pending').length;
            },

            totalStorage() {
                const total = this.documents.reduce((sum, doc) => sum + (Number(doc.size_bytes) || 0), 0);
                return this.formatSize(total);
            },

            statusClass(status) {
                return {
                    pending: 'bg-amber-400/12 text-amber-200 border border-amber-400/12',
                    processing: 'bg-sky-400/12 text-sky-200 border border-sky-400/12',
                    ready: 'bg-emerald-400/12 text-emerald-200 border border-emerald-400/12',
                    failed: 'bg-red-500/12 text-red-200 border border-red-400/12'
                }[status] || 'bg-white/10 text-slate-200 border border-white/10';
            },

            handleFileSelect(event) {
                const files = Array.from(event.target.files || []);
                this.addFiles(files);
                event.target.value = '';
            },

            handleDrop(event) {
                this.isDragging = false;
                const files = Array.from(event.dataTransfer.files || []);
                this.addFiles(files);
            },

            addFiles(files) {
                const allowedExtensions = ['pdf', 'docx', 'xlsx', 'doc', 'xls'];
                this.uploadError = '';

                for (const file of files) {
                    if (this.selectedFiles.length >= 10) {
                        this.uploadError = 'You can upload a maximum of 10 files at once.';
                        break;
                    }

                    const extension = file.name.split('.').pop()?.toLowerCase();
                    const alreadySelected = this.selectedFiles.some(existing => existing.name === file.name && existing.size === file.size);

                    if (!allowedExtensions.includes(extension)) {
                        this.uploadError = `File "${file.name}" is not a supported format.`;
                        continue;
                    }

                    if (file.size > 50 * 1024 * 1024) {
                        this.uploadError = `File "${file.name}" exceeds the 50 MB limit.`;
                        continue;
                    }

                    if (alreadySelected) {
                        continue;
                    }

                    this.selectedFiles.push(file);
                }
            },

            removeFile(index) {
                this.selectedFiles.splice(index, 1);
            },

            async uploadFiles() {
                if (this.selectedFiles.length === 0) return;

                this.uploading = true;
                this.uploadProgress = 0;
                this.uploadError = '';
                this.uploadSuccess = '';

                const formData = new FormData();
                this.selectedFiles.forEach(file => formData.append('files[]', file));

                try {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', '/api/documents');

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
                    xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                    xhr.setRequestHeader('Accept', 'application/json');

                    xhr.upload.onprogress = (event) => {
                        if (event.lengthComputable) {
                            this.uploadProgress = Math.round((event.loaded / event.total) * 100);
                        }
                    };

                    const result = await new Promise((resolve, reject) => {
                        xhr.onload = () => {
                            if (xhr.status >= 200 && xhr.status < 300) {
                                resolve(JSON.parse(xhr.responseText));
                            } else {
                                try {
                                    const err = JSON.parse(xhr.responseText);
                                    reject(new Error(err.message || 'Upload failed'));
                                } catch {
                                    reject(new Error('Upload failed with status ' + xhr.status));
                                }
                            }
                        };
                        xhr.onerror = () => reject(new Error('Network error'));
                        xhr.send(formData);
                    });

                    this.uploadSuccess = result.message || `${this.selectedFiles.length} file(s) uploaded successfully.`;
                    this.selectedFiles = [];
                    await this.fetchDocuments();

                    setTimeout(() => this.closeUploadModal(), 1800);
                } catch (error) {
                    this.uploadError = error.message || 'Failed to upload files.';
                    console.error('Upload error', error);
                } finally {
                    this.uploading = false;
                }
            },

            async downloadDoc(id) {
                try {
                    const res = await fetch(`/api/documents/${id}/download`, { headers: this.headers() });
                    const data = await res.json();

                    if (data.url) {
                        const link = document.createElement('a');
                        link.href = data.url;
                        link.download = data.filename || 'download';
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                    }
                } catch (error) {
                    console.error('Download failed', error);
                }
            },

            async deleteDoc(id, name) {
                if (!confirm(`Delete "${name}"? This action cannot be undone.`)) return;

                try {
                    await fetch(`/api/documents/${id}`, {
                        method: 'DELETE',
                        headers: this.headers()
                    });
                    await this.fetchDocuments();
                } catch (error) {
                    console.error('Delete failed', error);
                }
            },

            closeUploadModal() {
                this.showUploadModal = false;
                this.selectedFiles = [];
                this.uploadError = '';
                this.uploadSuccess = '';
                this.uploadProgress = 0;
                this.uploading = false;
                this.isDragging = false;
            },

            formatSize(bytes) {
                if (!bytes) return '0 B';
                const units = ['B', 'KB', 'MB', 'GB'];
                let size = bytes;
                let unitIndex = 0;

                while (size >= 1024 && unitIndex < units.length - 1) {
                    size /= 1024;
                    unitIndex++;
                }

                return size.toFixed(unitIndex === 0 ? 0 : 1) + ' ' + units[unitIndex];
            },

            formatDate(dateStr) {
                if (!dateStr) return 'Unknown date';
                const date = new Date(dateStr);
                return date.toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                });
            },

            headers() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                };
            }
        };
    }
</script>
@endpush
@endsection
