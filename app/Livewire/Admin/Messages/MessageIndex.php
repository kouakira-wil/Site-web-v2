<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Messages;

use App\Models\ContactMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Messages')]
class MessageIndex extends Component
{
    use WithPagination;

    private const PER_PAGE = 25;

    #[Url(as: 'statut', except: '')]
    public string $status = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Expéditeur isolé. Ses coordonnées sont gardées plutôt qu'un numéro de
     * message : le filtre doit survivre à la suppression de ce message.
     *
     * @var array{email: string, ip: ?string}|null
     */
    #[Locked]
    public ?array $sender = null;

    public ?int $openId = null;

    /** @var array<int, int|string> */
    public array $selected = [];

    public function updatedSearch(): void
    {
        $this->resetList();
    }

    public function showFolder(string $status): void
    {
        $this->status = $status;
        $this->sender = null;
        $this->resetList();
    }

    public function updatedStatus(): void
    {
        $this->resetList();
    }

    /**
     * Une sélection ne survit pas au changement de page : on ne supprime
     * jamais un message qu'on n'a plus sous les yeux.
     */
    public function updatedPaginators(): void
    {
        $this->selected = [];
    }

    public function showSender(int $messageId): void
    {
        $message = ContactMessage::query()->findOrFail($messageId);

        $this->sender = ['email' => $message->email, 'ip' => $message->ip_address];
        $this->status = '';
        $this->resetList();
    }

    public function showEveryone(): void
    {
        $this->sender = null;
        $this->resetList();
    }

    public function togglePage(): void
    {
        $ids = $this->messages()->getCollection()->modelKeys();

        $this->selected = array_diff($ids, $this->selectedIds()) === [] ? [] : $ids;
    }

    public function markRead(int $messageId): void
    {
        ContactMessage::query()->findOrFail($messageId)->markAsRead();
        $this->announceUnread();
    }

    public function markSelectedRead(): void
    {
        $this->markAllRead(ContactMessage::query()->whereKey($this->selectedIds()));
        $this->selected = [];
    }

    public function markEverythingRead(): void
    {
        $this->markAllRead($this->filtered());
        $this->selected = [];
    }

    public function deleteSelected(): void
    {
        $count = ContactMessage::query()->whereKey($this->selectedIds())->delete();

        $this->resetList();
        $this->announceUnread();
        $this->dispatch('notify', message: $count > 1 ? "{$count} messages supprimés." : 'Message supprimé.');
    }

    /**
     * Ouvre un message dans la colonne de lecture et le marque comme lu.
     */
    public function open(int $messageId): void
    {
        ContactMessage::query()->findOrFail($messageId)->markAsRead();

        $this->openId = $messageId;
        $this->announceUnread();
    }

    public function close(): void
    {
        $this->openId = null;
    }

    public function setStatus(int $messageId, string $status): void
    {
        if (! in_array($status, [
            ContactMessage::STATUS_NEW,
            ContactMessage::STATUS_READ,
            ContactMessage::STATUS_REPLIED,
            ContactMessage::STATUS_ARCHIVED,
        ], true)) {
            return;
        }

        ContactMessage::query()->findOrFail($messageId)->update([
            'status' => $status,
            ...($status === ContactMessage::STATUS_NEW ? ['read_at' => null] : []),
        ]);

        // Remis en « nouveau », il serait aussitôt relu s'il restait ouvert.
        if ($status === ContactMessage::STATUS_NEW && $this->openId === $messageId) {
            $this->openId = null;
        }

        $this->announceUnread();
    }

    public function delete(int $messageId): void
    {
        ContactMessage::query()->findOrFail($messageId)->delete();

        $this->selected = array_values(array_diff($this->selectedIds(), [$messageId]));

        if ($this->openId === $messageId) {
            $this->openId = null;
        }

        $this->announceUnread();
        $this->dispatch('notify', message: 'Message supprimé.');
    }

    public function render(): View
    {
        $messages = $this->messages();

        // On ne garde cochés que les messages visibles : aucun ne doit être
        // supprimé depuis une page qu'on ne regarde plus.
        $this->selected = array_values(array_intersect($this->selectedIds(), $messages->getCollection()->modelKeys()));

        $opened = $this->openId === null ? null : ContactMessage::query()->find($this->openId);
        $counts = ContactMessage::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.admin.messages.index', [
            'messages' => $messages,
            'opened' => $opened,
            'newerId' => $opened ? $this->neighbourId($opened, '>') : null,
            'olderId' => $opened ? $this->neighbourId($opened, '<') : null,
            'position' => $opened ? $this->position($opened) : null,
            'sameSenderCount' => $opened ? ContactMessage::query()->fromSameSender($opened->email, $opened->ip_address)->count() : 0,
            'folders' => [
                ['status' => '', 'label' => 'Tous', 'icon' => 'inbox', 'count' => $counts->sum()],
                ['status' => ContactMessage::STATUS_NEW, 'label' => 'Nouveaux', 'icon' => 'mail', 'count' => $counts->get(ContactMessage::STATUS_NEW, 0)],
                ['status' => ContactMessage::STATUS_READ, 'label' => 'Lus', 'icon' => 'check', 'count' => $counts->get(ContactMessage::STATUS_READ, 0)],
                ['status' => ContactMessage::STATUS_REPLIED, 'label' => 'Répondus', 'icon' => 'reply', 'count' => $counts->get(ContactMessage::STATUS_REPLIED, 0)],
                ['status' => ContactMessage::STATUS_ARCHIVED, 'label' => 'Archivés', 'icon' => 'archive', 'count' => $counts->get(ContactMessage::STATUS_ARCHIVED, 0)],
            ],
            'unreadCount' => $this->filtered()->unread()->count(),
            'selectedCount' => count($this->selectedIds()),
            'isPageSelected' => $messages->isNotEmpty() && array_diff($messages->getCollection()->modelKeys(), $this->selectedIds()) === [],
        ]);
    }

    private function messages(): LengthAwarePaginator
    {
        $messages = $this->filtered()->latest()->latest('id')->paginate(self::PER_PAGE);

        // La dernière page vient d'être vidée : on recule au lieu d'afficher un dossier vide.
        if ($messages->isEmpty() && $messages->currentPage() > 1) {
            $this->setPage($messages->lastPage());

            return $this->filtered()->latest()->latest('id')->paginate(self::PER_PAGE);
        }

        return $messages;
    }

    private function filtered(): Builder
    {
        return ContactMessage::query()
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->whereAny(['name', 'email', 'subject', 'message'], 'like', '%'.addcslashes(trim($this->search), '%_'.chr(92)).'%'))
            ->when($this->sender !== null, fn (Builder $query) => $query->fromSameSender($this->sender['email'], $this->sender['ip']));
    }

    /**
     * Message voisin dans la liste affichée, du plus récent au plus ancien.
     *
     * @param  '<'|'>'  $operator
     */
    private function neighbourId(ContactMessage $message, string $operator): ?int
    {
        $direction = $operator === '>' ? 'asc' : 'desc';

        return $this->onSide($message, $operator)
            ->orderBy('created_at', $direction)
            ->orderBy('id', $direction)
            ->value('id');
    }

    /**
     * Rang du message dans la liste, ou null s'il n'en fait plus partie
     * (ouvert depuis « Nouveaux », il vient de passer dans « Lus »).
     */
    private function position(ContactMessage $message): ?int
    {
        return $this->filtered()->whereKey($message->id)->exists()
            ? $this->onSide($message, '>')->count() + 1
            : null;
    }

    /**
     * Messages de la liste plus récents ou plus anciens que celui donné.
     *
     * @param  '<'|'>'  $operator
     */
    private function onSide(ContactMessage $message, string $operator): Builder
    {
        return $this->filtered()
            ->where(fn (Builder $query) => $query
                ->where('created_at', $operator, $message->created_at)
                ->orWhere(fn (Builder $tie) => $tie->where('created_at', $message->created_at)->where('id', $operator, $message->id)));
    }

    /** Met à jour les compteurs du menu, hors de ce composant. */
    private function announceUnread(): void
    {
        $this->dispatch('unread-updated', count: ContactMessage::query()->unread()->count());
    }

    private function markAllRead(Builder $messages): void
    {
        $count = $messages->unread()->update([
            'status' => ContactMessage::STATUS_READ,
            'read_at' => now(),
        ]);

        $this->announceUnread();
        $this->dispatch('notify', message: match (true) {
            $count === 0 => 'Ces messages étaient déjà lus.',
            $count === 1 => 'Message marqué comme lu.',
            default => "{$count} messages marqués comme lus.",
        });
    }

    /**
     * La sélection vient du navigateur : on n'en garde que des entiers.
     *
     * @return array<int, int>
     */
    private function selectedIds(): array
    {
        return array_values(array_unique(array_map('intval', array_filter($this->selected, 'is_numeric'))));
    }

    private function resetList(): void
    {
        $this->selected = [];
        $this->openId = null;
        $this->resetPage();
    }
}
