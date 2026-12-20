@props([
    'blog' => null,
])

@php
    $status = $blog ? \App\Enums\BlogStatus::from($blog->status) : null;
    $isPublished = $status === \App\Enums\BlogStatus::PUBLISHED;
    $currentCover = $blog?->banner_path ? $blog->bannerUrl() : null;
@endphp

@if(session('success'))
    {{-- Shown as a toast once Alpine (and the toast listener) has started. --}}
    <div x-data x-init="setTimeout(() => $dispatch('show-message', { message: @js(session('success')), type: 'success' }))"></div>
@endif

<form
    id="blog-form"
    method="POST"
    action="{{ $blog ? route('dashboard.blogs.update', $blog) : route('dashboard.blogs.store') }}"
    enctype="multipart/form-data"
    x-data="{
        cover: @js($currentCover),
        coverName: null,
        dragging: false,
        chooseCover(files) {
            if (! files.length) return;
            this.$refs.cover.files = files;
            this.cover = URL.createObjectURL(files[0]);
            this.coverName = files[0].name;
        },
        undoCover() {
            this.$refs.cover.value = '';
            this.cover = @js($currentCover);
            this.coverName = null;
        },
    }"
>
    @csrf
    @if($blog)
        @method('PUT')
    @endif

    <header class="sticky top-0 z-10 flex h-14 items-center gap-2 border-b border-line bg-surface/85 px-3 backdrop-blur-md sm:gap-3 sm:px-5">
        <flux:sidebar.toggle icon="bars-2" class="lg:hidden" />

        <a href="{{ route('dashboard.blogs.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-1.5 py-1 text-sm font-medium text-ink-muted transition hover:text-ink">
            <flux:icon.arrow-left variant="micro" />
            Blogs
        </a>

        <span class="h-4 w-px bg-line max-sm:hidden"></span>

        <div class="flex min-w-0 items-center gap-2 text-sm max-sm:hidden">
            @if($status)
                <flux:badge size="sm" :color="$status->badgeColor()">{{ $status->label() }}</flux:badge>
                <span class="truncate text-ink-subtle">Saved <time datetime="{{ $blog->updated_at->toIso8601String() }}">{{ $blog->updated_at->diffForHumans() }}</time></span>
            @else
                <span class="chip">New post</span>
            @endif
        </div>

        <flux:spacer />

        <x-theme-toggle class="max-md:hidden" />

        @if($isPublished)
            <flux:button :href="route('blog.show', $blog)" target="_blank" variant="ghost" size="sm" icon="arrow-up-right" class="max-md:hidden">View</flux:button>
        @endif

        @if($blog)
            <flux:modal.trigger name="post-details">
                <flux:button variant="ghost" size="sm" icon="information-circle" icon:variant="outline" aria-label="Post details" />
            </flux:modal.trigger>
        @endif

        @if($isPublished)
            <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" variant="ghost" size="sm" class="max-sm:hidden">Unpublish</flux:button>
            <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::PUBLISHED->value" variant="primary" size="sm">Update</flux:button>
        @else
            <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" variant="ghost" size="sm">Save draft</flux:button>
            <flux:button type="submit" name="status" :value="\App\Enums\BlogStatus::PUBLISHED->value" variant="primary" size="sm">Publish</flux:button>
        @endif
    </header>

    <div class="mx-auto w-full max-w-3xl px-5 pt-8 pb-32 sm:px-8 sm:pt-12">
        @if($errors->any())
            <x-alert type="error" icon="x-circle" class="mb-8">
                <ul class="space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <input x-ref="cover" type="file" name="banner" accept="image/*" class="sr-only" id="banner" x-on:change="chooseCover($event.target.files)">

        <div
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.prevent="dragging = false"
            x-on:drop.prevent="dragging = false; chooseCover($event.dataTransfer.files)"
        >
            <figure x-show="cover" class="group relative mb-10 overflow-hidden rounded-2xl border border-line" @if(! $currentCover) style="display: none" @endif>
                <img :src="cover" alt="" class="aspect-21/9 w-full object-cover" @if($currentCover) src="{{ $currentCover }}" @endif>
                <figcaption class="absolute right-3 bottom-3 flex items-center gap-2 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100">
                    <span x-show="coverName" x-text="coverName" class="max-w-48 truncate rounded-full bg-zinc-950/60 px-2.5 py-1 text-xs text-white backdrop-blur" style="display: none"></span>
                    <button type="button" x-show="coverName" x-on:click="undoCover()" class="cursor-pointer rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-zinc-900 shadow-sm" style="display: none">Undo</button>
                    <label for="banner" class="cursor-pointer rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-zinc-900 shadow-sm">Change cover</label>
                </figcaption>
            </figure>

            <label
                for="banner"
                x-show="! cover"
                :class="dragging ? 'border-primary bg-primary-soft text-primary' : 'border-transparent text-ink-subtle hover:text-ink'"
                class="mb-6 inline-flex cursor-pointer items-center gap-2 rounded-full border border-dashed px-3 py-1.5 text-sm font-medium transition"
                @if($currentCover) style="display: none" @endif
            >
                <flux:icon.photo variant="micro" />
                Add a cover image
            </label>
        </div>

        <label for="title" class="sr-only">Title</label>
        <textarea
            id="title"
            name="title"
            rows="1"
            required
            placeholder="Title"
            x-on:keydown.enter.prevent="$refs.body.querySelector('trix-editor')?.focus()"
            class="field-sizing-content w-full resize-none border-0 bg-transparent p-0 text-4xl leading-tight font-semibold tracking-tight text-ink outline-none placeholder:text-ink-subtle/40 sm:text-5xl"
        >{{ old('title', $blog?->title) }}</textarea>

        @if($blog)
            <p class="mt-4 font-mono text-xs text-ink-subtle">
                {{ $blog->readingTimeInMinutes() }} min read · {{ number_format($blog->hit_count) }} {{ Str::plural('read', $blog->hit_count) }}
            </p>
        @endif

        <div x-ref="body" class="blog-editor mt-8">
            <input id="details" type="hidden" name="details" value="{{ old('details', $blog?->details) }}">
            <trix-editor input="details" class="article-content" placeholder="Tell your story…"></trix-editor>
        </div>
    </div>
</form>

@if($blog)
    <flux:modal name="post-details" variant="flyout" class="w-full max-w-sm">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Post details</flux:heading>
                <flux:text class="mt-1">At a glance, for this post.</flux:text>
            </div>

            <dl class="divide-y divide-line rounded-xl border border-line text-sm">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <dt class="text-ink-muted">Status</dt>
                    <dd><flux:badge size="sm" :color="$status->badgeColor()">{{ $status->label() }}</flux:badge></dd>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <dt class="text-ink-muted">Reads</dt>
                    <dd class="font-mono text-ink tabular-nums">{{ number_format($blog->hit_count) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <dt class="text-ink-muted">Reading time</dt>
                    <dd class="text-ink">{{ $blog->readingTimeInMinutes() }} min</dd>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <dt class="text-ink-muted">Created</dt>
                    <dd class="text-ink"><time datetime="{{ $blog->created_at->toDateString() }}">{{ $blog->created_at->format('M d, Y') }}</time></dd>
                </div>
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <dt class="text-ink-muted">Last saved</dt>
                    <dd class="text-ink"><time datetime="{{ $blog->updated_at->toIso8601String() }}" title="{{ $blog->updated_at->format('M d, Y g:i A') }}">{{ $blog->updated_at->diffForHumans() }}</time></dd>
                </div>
            </dl>

            <div>
                <p class="label-mono">Link</p>
                <div class="mt-2 flex items-center gap-2">
                    <code class="min-w-0 grow truncate rounded-lg bg-surface-raised px-2.5 py-2 font-mono text-xs text-ink-muted">/details/{{ $blog->slug }}</code>
                    @if($isPublished)
                        <flux:button :href="route('blog.show', $blog)" target="_blank" size="sm" icon="arrow-up-right" aria-label="Open post" />
                    @endif
                </div>
            </div>

            @if($isPublished)
                <div class="border-t border-line pt-6">
                    <p class="text-sm text-ink-muted">Take this post off the blog and keep it as a draft.</p>
                    <flux:button type="submit" form="blog-form" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" icon="eye-slash" class="mt-3 w-full">Unpublish</flux:button>
                </div>
            @endif
        </div>
    </flux:modal>
@endif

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
