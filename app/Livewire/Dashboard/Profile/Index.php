<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard\Profile;

use Closure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

final class Index extends Component
{
    use WithFileUploads;

    private const int BIO_MAX_TEXT_LENGTH = 1000;

    private const int BIO_MAX_HTML_LENGTH = 10000;

    #[Validate('required|string|max:255')]
    public string $name = '';

    public ?string $bio = null;

    #[Validate('nullable|image|max:2048')]
    public ?TemporaryUploadedFile $avatar = null;

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->bio = $user->bio;
    }

    public function save(): void
    {
        $user = auth()->user();

        $validated = $this->validate();

        if ($this->avatar) {
            if ($user->avatar_url && Storage::disk('public')->exists($user->avatar_url)) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            $fileName = $this->generateAvatarFileName($user->name, $this->avatar->extension());
            $validated['avatar_url'] = $this->avatar->storeAs('avatars', $fileName, 'public');
        }

        $user->update($validated);

        $this->reset('avatar');

        $this->dispatch('show-message', message: 'Profile updated.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.profile.index');
    }

    /**
     * The bio is Trix HTML, so the visible text is capped separately from the raw markup.
     *
     * @return array<string, array<int, string|Closure>>
     */
    protected function rules(): array
    {
        return [
            'bio' => [
                'nullable',
                'string',
                'max:'.self::BIO_MAX_HTML_LENGTH,
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (mb_strlen($this->visibleText((string) $value)) > self::BIO_MAX_TEXT_LENGTH) {
                        $fail('The bio may not be longer than '.number_format(self::BIO_MAX_TEXT_LENGTH).' characters.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'bio.max' => 'The bio has too much formatting. Please shorten it.',
        ];
    }

    private function visibleText(string $html): string
    {
        return mb_trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function generateAvatarFileName(string $userName, string $extension): string
    {
        $slug = Str::slug($userName);
        $randomString = Str::random(8);
        $timestamp = now()->timestamp;

        return "{$slug}-{$timestamp}-{$randomString}.{$extension}";
    }
}
