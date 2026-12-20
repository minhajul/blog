<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Models\Contact;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.dashboard')]
#[Title('Contacts')]
final class ContactList extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $keywords = '';

    /**
     * The id of the message being read. Kept as a string because it comes from the URL; render() validates it.
     */
    #[Url]
    public ?string $selected = null;

    public ?int $deletingContactId = null;

    public string $deletingContactName = '';

    public function updatedKeywords(): void
    {
        $this->resetPage();

        $this->selected = null;
    }

    public function select(int $contactId): void
    {
        $this->selected = (string) $contactId;
    }

    public function deselect(): void
    {
        $this->selected = null;
    }

    public function confirmDelete(int $contactId): void
    {
        $this->deletingContactId = $contactId;
        $this->deletingContactName = (string) Contact::whereKey($contactId)->value('name');

        Flux::modal('delete-contact')->show();
    }

    public function delete(): void
    {
        $contact = Contact::findOrFail($this->deletingContactId);

        if ($this->selectedContactId() === $contact->id) {
            $neighbourId = $this->neighbourOf($contact);
            $this->selected = $neighbourId !== null ? (string) $neighbourId : null;
        }

        $contact->delete();

        $this->reset('deletingContactId', 'deletingContactName');

        Flux::modal('delete-contact')->close();

        $this->dispatch('show-message', message: 'Message deleted.', type: 'success');
    }

    public function render(): View
    {
        $contacts = $this->matchingContacts()
            ->select(['id', 'name', 'email', 'message', 'created_at'])
            ->paginate(20);

        $selectedContactId = $this->selectedContactId();
        $selectedContact = $selectedContactId !== null
            ? $contacts->firstWhere('id', $selectedContactId) ?? $this->matchingContacts()->whereKey($selectedContactId)->first()
            : null;

        return view('livewire.dashboard.contact-list', [
            'contacts' => $contacts,
            'activeContact' => $selectedContact ?? $contacts->first(),
            'isShowingSelection' => $selectedContact !== null,
            'totalContacts' => $this->keywords === '' ? $contacts->total() : Contact::count(),
        ]);
    }

    /**
     * Messages matching the search, newest first.
     *
     * @return Builder<Contact>
     */
    private function matchingContacts(): Builder
    {
        return $this->searchedContacts()->latest()->orderByDesc('id');
    }

    /**
     * Messages whose sender name, email or message contains the search keywords.
     *
     * @return Builder<Contact>
     */
    private function searchedContacts(): Builder
    {
        return Contact::query()
            ->when($this->keywords !== '', fn (Builder $query) => $query->whereLikes(['name', 'email', 'message'], $this->keywords));
    }

    private function selectedContactId(): ?int
    {
        $contactId = filter_var($this->selected, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $contactId === false ? null : $contactId;
    }

    /**
     * The message to read once the given one is gone: the next older match, otherwise the next newer one.
     */
    private function neighbourOf(Contact $contact): ?int
    {
        $olderContactId = $this->matchingContacts()
            ->where(fn (Builder $query) => $query
                ->where('created_at', '<', $contact->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $contact->created_at)->where('id', '<', $contact->id)))
            ->value('id');

        return $olderContactId ?? $this->searchedContacts()
            ->where(fn (Builder $query) => $query
                ->where('created_at', '>', $contact->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $contact->created_at)->where('id', '>', $contact->id)))
            ->oldest()
            ->orderBy('id')
            ->value('id');
    }
}
