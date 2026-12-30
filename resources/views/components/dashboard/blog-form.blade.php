@props([
    'blog' => null,
])

@php
    $isPublished = $blog?->isPublished() ?? false;
    $currentCover = $blog?->uploadedBannerUrl();
    $readingTime = $blog?->reading_time;
@endphp

<form
    id="blog-form"
    method="POST"
    action="{{ $blog ? route('dashboard.blogs.update', $blog) : route('dashboard.blogs.store') }}"
    enctype="multipart/form-data"
    x-data="{
        cover: @js($currentCover),
        coverName: null,
        dragging: false,
        isSubmitting: false,
        savedDetails: null,
        init() {
            this.savedDetails = this.$refs.details.dataset.saved;

            // Depending on load order, the editor can be ready before or after this runs.
            if (this.$refs.editor.editor) this.rememberSavedDetails();
        },
        rememberSavedDetails() {
            // The editor tidies the HTML it loads, so compare later edits with the tidied version of what was saved.
            if (this.$refs.editor.defaultValue === this.$refs.details.dataset.saved) {
                this.savedDetails = this.$refs.details.value;
            }
        },
        withoutImageSizes(html) {
            // The editor adds missing image sizes once the images load, which is not an edit.
            return html.replace(/,?&amp;quot;(?:width|height)&amp;quot;:\d+| (?:width|height)=\x22\d+\x22/g, '');
        },
        hasUnsavedChanges() {
            return this.coverName !== null
                || this.$refs.title.value !== this.$refs.title.dataset.saved
                || this.withoutImageSizes(this.$refs.details.value) !== this.withoutImageSizes(this.savedDetails);
        },
        warnBeforeLeaving(event) {
            if (! this.isSubmitting && this.hasUnsavedChanges()) event.preventDefault();
            this.isSubmitting = false;
        },
        openPreview(click) {
            if (! this.hasUnsavedChanges()) return;
            click.preventDefault();
            // On small screens the button is in this flyout, which would cover the message.
            this.$dispatch('modal-close', { name: 'post-details' });
            this.$dispatch('show-message', { message: 'Save your draft first to preview your latest changes.', type: 'warning' });
        },
        chooseCover(files) {
            if (! files.length) return;
            this.releasePreview();
            this.$refs.cover.files = files;
            this.cover = URL.createObjectURL(files[0]);
            this.coverName = files[0].name;
        },
        undoCover() {
            this.releasePreview();
            this.$refs.cover.value = '';
            this.cover = @js($currentCover);
            this.coverName = null;
        },
        releasePreview() {
            if (this.cover?.startsWith('blob:')) URL.revokeObjectURL(this.cover);
        },
    }"
    x-on:submit="isSubmitting = true"
    x-on:trix-initialize="rememberSavedDetails()"
    x-on:beforeunload.window="warnBeforeLeaving($event)"
    {{-- Leave with a full page load, so the browser shows its own unsaved changes warning for sidebar links too. --}}
    x-on:livewire:navigate.document="$event.preventDefault(); window.location.assign($event.detail.url)"
    x-on:open-preview.window="openPreview($event.detail.click)"
>
    @csrf
    @if($blog)
        @method('PUT')
    @endif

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
                    <span x-show="coverName" x-cloak x-text="coverName" class="max-w-48 truncate rounded-full bg-zinc-950/60 px-2.5 py-1 text-xs text-white backdrop-blur"></span>
                    <button type="button" x-show="coverName" x-cloak x-on:click="undoCover()" class="cursor-pointer rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-zinc-900 shadow-sm">Undo</button>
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
            x-ref="title"
            id="title"
            name="title"
            data-saved="{{ $blog?->title }}"
            rows="1"
            required
            placeholder="Title"
            x-on:keydown.enter.prevent="$refs.editor.focus()"
            class="field-sizing-content w-full resize-none border-0 bg-transparent p-0 text-4xl leading-tight font-semibold tracking-tight text-ink outline-none placeholder:text-ink-subtle/40 sm:text-5xl"
        >{{ old('title', $blog?->title) }}</textarea>

        @if($blog)
            <p class="mt-4 font-mono text-xs text-ink-subtle">
                {{ $readingTime }} min read · {{ number_format($blog->hit_count) }} {{ Str::plural('read', $blog->hit_count) }}
            </p>
        @endif

        <div class="blog-editor mt-8">
            <input x-ref="details" id="details" type="hidden" name="details" data-saved="{{ $blog?->details }}" value="{{ old('details', $blog?->details) }}">
            <trix-editor x-ref="editor" input="details" class="article-content" placeholder="Tell your story…"></trix-editor>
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
                    <dd><flux:badge size="sm" :color="$blog->status->badgeColor()">{{ $blog->status->label() }}</flux:badge></dd>
                </div>

                @foreach([
                    'Reads' => number_format($blog->hit_count),
                    'Reading time' => $readingTime.' min',
                    'Created' => $blog->created_at->format('M d, Y'),
                    ...($blog->published_at ? ['Published' => $blog->published_at->format('M d, Y')] : []),
                    'Last saved' => $blog->updated_at->diffForHumans(),
                    ...($blog->subscribers_notified_at ? [] : ['Subscriber email' => 'Sent when published']),
                ] as $label => $value)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <dt class="text-ink-muted">{{ $label }}</dt>
                        <dd class="text-ink tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div>
                <p class="label-mono">Link</p>
                <div class="mt-2 flex items-center gap-2">
                    <code class="min-w-0 grow truncate rounded-lg bg-surface-raised px-2.5 py-2 font-mono text-xs text-ink-muted">{{ route('blog.show', $blog, absolute: false) }}</code>
                    {{-- The top bar's View and Preview buttons are hidden on small screens. --}}
                    @if($isPublished)
                        <flux:button :href="route('blog.show', $blog)" target="_blank" size="sm" icon="arrow-up-right" aria-label="Open post" class="md:hidden" />
                    @else
                        <flux:button :href="route('blog.show', $blog)" target="_blank" size="sm" icon="eye" aria-label="Preview post" class="md:hidden" x-on:click="$dispatch('open-preview', { click: $event })" />
                    @endif
                </div>
            </div>

            @if($isPublished)
                {{-- The top bar's Unpublish button is hidden on phones. --}}
                <div class="border-t border-line pt-6 sm:hidden">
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
                uploadFile(attachment.file, setProgress, setAttributes, rejectAttachment)

                function setProgress(progress) {
                    attachment.setUploadProgress(progress)
                }

                function setAttributes(attributes) {
                    attachment.setAttributes(attributes)
                }

                function rejectAttachment(message) {
                    attachment.remove()
                    Livewire.dispatch('show-message', { message, type: 'error' })
                }
            }

            function uploadFile(file, progressCallback, successCallback, errorCallback) {
                let formData = createFormData(file);
                let xhr = new XMLHttpRequest();

                xhr.open("POST", HOST, true);
                xhr.responseType = "json";
                xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.addEventListener("progress", function (event) {
                    progressCallback(event.loaded / event.total * 100)
                })

                xhr.addEventListener("load", function () {
                    let url = xhr.response?.url;

                    if (! url) {
                        errorCallback(xhr.response?.errors?.file?.[0] || xhr.response?.message || "The image could not be uploaded.")
                        return
                    }

                    successCallback({ url, href: url + "?content-disposition=attachment" })
                })

                xhr.addEventListener("error", function () {
                    errorCallback("The image could not be uploaded. Check your connection and try again.")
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
