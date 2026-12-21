<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use J87NL\Mailbox\Actions\ArchiveMessages;
use J87NL\Mailbox\Actions\DeleteMessages;
use J87NL\Mailbox\Actions\MarkJunk;
use J87NL\Mailbox\Actions\MarkMessages;
use J87NL\Mailbox\Actions\MoveMessages;
use J87NL\Mailbox\Enums\FolderRole;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxFolder;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Support\ConversationMessages;
use J87NL\VueMailbox\Support\FolderListQuery;
use J87NL\VueMailbox\Support\MessageNeighbours;
use J87NL\VueMailbox\Support\SpamSuggestion;
use J87NL\VueMailbox\Tables\MessagesTable;

class MessageActionController extends Controller
{
    public function __invoke(Request $request, Mailbox $mailbox): RedirectResponse
    {
        $data = $request->validate([
            'action' => [
                'required',
                Rule::in([
                    'archive',
                    'delete',
                    'delete_conversation',
                    'flag',
                    'junk',
                    'move',
                    'move_conversation',
                    'move_listed',
                    'not_junk',
                    'read',
                    'unflag',
                    'unread',
                ]),
            ],
            'folder_id' => [
                'required_if:action,move,move_conversation,move_listed',
                'nullable',
                'integer',
            ],
            'ids' => [
                'required',
                'array',
                'max:500',
            ],
            'ids.*' => [
                'integer',
            ],
            'open_next' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $messages = $mailbox->messages()->with('folder')->whereKey($data['ids'])->get();
        $back = $messages->first()?->folder;
        $user = $request->user();

        abort_unless($this->fitsFolders($mailbox, $data['action'], $messages), 422);
        abort_if($this->isConversationAction($data['action']) && (count($data['ids']) !== 1 || $messages->count() !== 1), 422);

        $next = $this->opensNext($request, $data, $messages)
            ? app(MessageNeighbours::class)->next($mailbox, $messages->sole(), $messages->modelKeys())
            : null;

        match ($data['action']) {
            'archive' => app(ArchiveMessages::class)->handle($mailbox, $messages, $user),
            'delete' => app(DeleteMessages::class)->handle($mailbox, $messages, $user),
            'delete_conversation' => app(DeleteMessages::class)->handle($mailbox, app(ConversationMessages::class)->toDelete($mailbox, $messages->sole()), $user),
            'flag' => app(MarkMessages::class)->flag($messages, $user),
            'junk' => app(MarkJunk::class)->junk($mailbox, $messages, $user),
            'not_junk' => app(MarkJunk::class)->notJunk($mailbox, $messages, $user),
            'move' => app(MoveMessages::class)->handle($messages, $mailbox->folders()->findOrFail($data['folder_id']), $user),
            'move_conversation' => app(MoveMessages::class)->handle(app(ConversationMessages::class)->toMove($mailbox, $messages->sole()), $mailbox->folders()->findOrFail($data['folder_id']), $user),
            'move_listed' => app(MoveMessages::class)->handle($this->listedMessages($mailbox, $messages), $this->listedTarget($mailbox, $messages, (int) $data['folder_id']), $user),
            'read' => app(MarkMessages::class)->read($messages, $user),
            'unflag' => app(MarkMessages::class)->unflag($messages, $user),
            'unread' => app(MarkMessages::class)->unread($messages, $user),
            default => abort(422),
        };

        if (in_array($data['action'], [
            'flag',
            'read',
            'unflag',
        ], true)) {
            return back();
        }

        if (! is_null($next)) {
            return redirect()->route(config('vue-mailbox.routes.name').'messages.show', [
                $mailbox,
                $next,
                ...FolderListQuery::from($request),
            ]);
        }

        return redirect()->route(config('vue-mailbox.routes.name').'folders.show', [
            ...array_filter([$mailbox, $back]),
            ...FolderListQuery::from($request),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, MailboxMessage>  $messages
     */
    private function opensNext(Request $request, array $data, Collection $messages): bool
    {
        return $data['action'] === 'archive'
            && $request->boolean('open_next')
            && count($data['ids']) === 1
            && $messages->count() === 1;
    }

    /**
     * @param  EloquentCollection<int, MailboxMessage>  $messages
     * @return EloquentCollection<int, MailboxMessage>
     */
    private function listedMessages(Mailbox $mailbox, EloquentCollection $messages): EloquentCollection
    {
        return (new MessagesTable($messages->firstOrFail()->folder->setRelation('mailbox', $mailbox)))->listedMessages($messages->modelKeys());
    }

    /**
     * @param  EloquentCollection<int, MailboxMessage>  $messages
     */
    private function listedTarget(Mailbox $mailbox, EloquentCollection $messages, int $folderId): MailboxFolder
    {
        return $mailbox->folders()
            ->where('selectable', true)
            ->whereKeyNot($messages->firstOrFail()->mailbox_folder_id)
            ->findOrFail($folderId);
    }

    private function isConversationAction(string $action): bool
    {
        return in_array($action, [
            'delete_conversation',
            'move_conversation',
        ], true);
    }

    /**
     * @param  Collection<int, MailboxMessage>  $messages
     */
    private function fitsFolders(Mailbox $mailbox, string $action, Collection $messages): bool
    {
        if ($action === 'junk') {
            return ! $messages->contains(fn (MailboxMessage $message): bool => in_array($message->folder->role, [
                FolderRole::Drafts,
                FolderRole::Sent,
            ], true));
        }

        if ($action === 'move_listed') {
            return $messages->isNotEmpty() && $messages->pluck('mailbox_folder_id')->unique()->count() === 1;
        }

        if ($action === 'not_junk') {
            return $messages->every(fn (MailboxMessage $message): bool => $message->folder->role === FolderRole::Junk || SpamSuggestion::offersNotJunk($mailbox, $message));
        }

        return true;
    }
}
