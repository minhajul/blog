@props([
    'blog' => null,
])

@php
    $status = $blog ? \App\Enums\BlogStatus::from($blog->status) : null;
    $currentBanner = $blog?->banner_path ? $blog->bannerUrl() : null;
@endphp

@if(session('success'))
    {{-- Shown as a toast once Alpine (and the toast listener) has started. --}}
    <div x-data x-init="setTimeout(() => $dispatch('show-message', { message: @js(session('success')), type: 'success' }))"></div>
@endif

<form
    method="POST"
    action="{{ $blog ? route('dashboard.blogs.update', $blog) : route('dashboard.blogs.store') }}"
    enctype="multipart/form-data"
    class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_19rem]"
>
    @csrf
    @if($blog)
        @method('PUT')
    @endif

    <div class="card min-w-0">
        <div class="px-5 pt-6 sm:px-8 sm:pt-8">
            <label for="title" class="sr-only">Title</label>
            <textarea
                id="title"
                name="title"
                rows="1"
                required
                placeholder="Post title"
                x-on:keydown.enter.prevent
                class="field-sizing-content w-full resize-none border-0 bg-transparent p-0 text-3xl leading-tight font-semibold tracking-tight text-ink outline-none placeholder:text-ink-subtle/50 sm:text-4xl"
            >{{ old('title', $blog?->title) }}</textarea>

            @error('title')
                <p class="mt-2 text-sm font-medium text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="blog-editor mt-5">
            <input id="details" type="hidden" name="details" value="{{ old('details', $blog?->details) }}">
            <trix-editor input="details" class="article-content" placeholder="Start writing…"></trix-editor>
        </div>

        @error('details')
            <p class="border-t border-line px-5 py-3 text-sm font-medium text-red-500 sm:px-8">{{ $message }}</p>
        @enderror
    </div>

    <aside class="space-y-4 lg:sticky lg:top-0">
        <section class="card p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="label-mono">Publishing</h2>
                @if($status)
                    <flux:badge size="sm" :color="$status->badgeColor()">{{ $status->label() }}</flux:badge>
                @else
                    <span class="chip">New</span>
                @endif
            </div>

            @if($blog)
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-muted">Reads</dt>
                        <dd class="font-mono text-ink tabular-nums">{{ number_format($blog->hit_count) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-muted">Reading time</dt>
                        <dd class="text-ink">{{ $blog->readingTimeInMinutes() }} min</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-muted">Created</dt>
                        <dd class="text-ink"><time datetime="{{ $blog->created_at->toDateString() }}">{{ $blog->created_at->format('M d, Y') }}</time></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-muted">Last saved</dt>
                        <dd class="text-ink"><time datetime="{{ $blog->updated_at->toIso8601String() }}" title="{{ $blog->updated_at->format('M d, Y g:i A') }}">{{ $blog->updated_at->diffForHumans() }}</time></dd>
                    </div>
                </dl>

                <p class="mt-4 truncate rounded-lg bg-surface-raised px-2.5 py-1.5 font-mono text-xs text-ink-subtle" title="{{ route('blog.show', $blog) }}">/details/{{ $blog->slug }}</p>
            @else
                <p class="mt-3 text-sm text-ink-muted">Save a draft to keep working on it later, or publish it straight away.</p>
            @endif

            <div class="mt-5 flex flex-col gap-2">
                @if($status === \App\Enums\BlogStatus::PUBLISHED)
                    <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::PUBLISHED->value" variant="primary" icon="check" class="w-full">Update post</flux:button>
                    <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" variant="ghost" class="w-full">Move to drafts</flux:button>
                @else
                    <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::PUBLISHED->value" variant="primary" icon="paper-airplane" class="w-full">Publish</flux:button>
                    <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" class="w-full">Save draft</flux:button>
                @endif
            </div>

            @error('status')
                <p class="mt-2 text-sm font-medium text-red-500">{{ $message }}</p>
            @enderror
        </section>

        <section
            class="card p-5"
            x-data="{
                preview: @js($currentBanner),
                fileName: null,
                dragging: false,
                choose(files) {
                    if (! files.length) return;
                    this.$refs.input.files = files;
                    this.preview = URL.createObjectURL(files[0]);
                    this.fileName = files[0].name;
                },
                reset() {
                    this.$refs.input.value = '';
                    this.preview = @js($currentBanner);
                    this.fileName = null;
                },
            }"
        >
            <h2 class="label-mono">Banner</h2>

            <label
                for="banner"
                x-on:dragover.prevent="dragging = true"
                x-on:dragleave.prevent="dragging = false"
                x-on:drop.prevent="dragging = false; choose($event.dataTransfer.files)"
                :class="dragging ? 'border-primary bg-primary-soft' : 'border-line hover:border-line-strong'"
                class="group relative mt-3 grid aspect-16/9 cursor-pointer place-items-center overflow-hidden rounded-xl border border-dashed bg-surface-raised/60 transition"
            >
                <img x-show="preview" :src="preview" alt="" class="absolute inset-0 size-full object-cover" @if(! $currentBanner) style="display: none" @endif>

                <span x-show="preview" class="absolute inset-0 grid place-items-center bg-zinc-950/0 opacity-0 transition group-hover:bg-zinc-950/40 group-hover:opacity-100" @if(! $currentBanner) style="display: none" @endif>
                    <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-zinc-900">Replace image</span>
                </span>

                <span x-show="! preview" class="flex flex-col items-center gap-2 px-4 text-center" @if($currentBanner) style="display: none" @endif>
                    <flux:icon.photo class="text-ink-subtle" />
                    <span class="text-sm font-medium text-ink">Drop an image or <span class="text-primary">browse</span></span>
                </span>
            </label>

            <input id="banner" x-ref="input" type="file" name="banner" accept="image/*" class="sr-only" x-on:change="choose($event.target.files)">

            <div class="mt-2 flex items-center justify-between gap-3 text-xs text-ink-subtle">
                <span x-text="fileName ?? 'PNG, JPG or WebP, up to 1 MB'" class="truncate">PNG, JPG or WebP, up to 1 MB</span>
                <button type="button" x-show="fileName" x-on:click="reset()" class="shrink-0 cursor-pointer font-medium text-ink-muted hover:text-ink" style="display: none">Undo</button>
            </div>

            @error('banner')
                <p class="mt-2 text-sm font-medium text-red-500">{{ $message }}</p>
            @enderror
        </section>
    </aside>
</form>

@push('scripts')
    <script>
        (function () {
            let HOST = "{{ route('dashboard.blogs.upload.file') }}";

            addEventListener("trix-attachment-add", function (event) {
                if (event.attachment.file) {
                    uploadFileAttachment(event.attachment)
                }
            })

            function uploadFileAttachment(attachment) {
                uploadFile(attachment.file, setProgress, setAttributes)

                function setProgress(progress) {
                    attachment.setUploadProgress(progress)
                }

                function setAttributes(attributes) {
                    attachment.setAttributes(attributes)
                }
            }

            function uploadFile(file, progressCallback, successCallback) {
                let formData = createFormData(file);
                let xhr = new XMLHttpRequest();

                xhr.open("POST", HOST, true);
                xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);

                xhr.upload.addEventListener("progress", function (event) {
                    progressCallback(event.loaded / event.total * 100)
                })

                xhr.addEventListener("load", function () {
                    successCallback({
                        url: xhr.responseText,
                        href: xhr.responseText + "?content-disposition=attachment"
                    })
                })

                xhr.send(formData)
            }

            function createFormData(file) {
                let data = new FormData();
                data.append("Content-Type", file.type)
                data.append("file", file)
                return data
            }
        })();
    </script>
@endpush
