<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Tables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use J87NL\Mailbox\Actions\ArchiveMessages;
use J87NL\Mailbox\Actions\DeleteMessages;
use J87NL\Mailbox\Actions\MarkJunk;
use J87NL\Mailbox\Actions\MarkMessages;
use J87NL\Mailbox\Actions\MoveMessages;
use J87NL\Mailbox\Enums\FolderRole;
use J87NL\Mailbox\Enums\SpamStatus;
use J87NL\Mailbox\Models\MailboxFolder;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\Mailbox\Support\DisplayTime;
use J87NL\VueMailbox\Support\FolderListQuery;
use J87NL\VueMailbox\Support\ShortDate;
use J87NL\VueMailbox\Support\SpamBadge;
use J87NL\VueMailbox\Support\SpamSuggestion;
use TranquilTools\TableBuilder\TableBuilder;

final class MessagesTable extends MailboxTable
{
    public const NAME = 'messages';

    public const string SHORT_DATE = 'received_short';

    public function __construct(
        private readonly MailboxFolder $folder,
        private readonly ?bool $grouped = null,
    ) {}

    public static function fromSignedParameters(array $parameters, Request $request): static
    {
        return new self(
            MailboxFolder::query()
                ->with('mailbox')
                ->findOrFail($parameters['folder']),
            (bool) ($parameters['grouped'] ?? true),
        );
    }

    public function authorize(Request $request): bool
    {
        return Gate::allows('accessMailbox', $this->folder->mailbox);
    }

    public function authorizeBulkAction(Request $request, int $key): bool
    {
        return Gate::allows('workInMailbox', $this->folder->mailbox);
    }

    public function signedParameters(): array
    {
        return [
            'folder' => $this->folder->id,
            'grouped' => $this->grouped ?? ! $this->filtering(),
        ];
    }

    public function for(): Builder
    {
        $query = MailboxMessage::query()
            ->select([
                'id',
                'mailbox_id',
                'mailbox_folder_id',
                'uid',
                'subject',
                'from_email',
                'from_name',
                'sent_at',
                'is_seen',
                'is_flagged',
                'is_answered',
                'has_attachments',
                'thread_key',
                'spam_status',
                'spam_score',
                'spam_reason',
            ])
            ->whereBelongsTo($this->folder, 'folder');

        if (! $this->groupsConversations()) {
            return $query;
        }

        return $query
            ->addSelect([
                'thread_count' => $this->threadMessages(),
                'thread_unseen' => $this->threadMessages()->where('thread.is_seen', false),
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('mailbox_messages.thread_key')
                    ->orWhereNotExists(function (QueryBuilder $newer): void {
                        $newer->selectRaw('1')
                            ->from('mailbox_messages', 'newer')
                            ->whereColumn('newer.mailbox_folder_id', 'mailbox_messages.mailbox_folder_id')
                            ->whereColumn('newer.thread_key', 'mailbox_messages.thread_key')
                            ->where(function (QueryBuilder $later): void {
                                $later->whereColumn('newer.sent_at', '>', 'mailbox_messages.sent_at')
                                    ->orWhere(function (QueryBuilder $same): void {
                                        $same->whereColumn('newer.sent_at', 'mailbox_messages.sent_at')
                                            ->whereColumn('newer.id', '>', 'mailbox_messages.id');
                                    })
                                    ->orWhere(function (QueryBuilder $dated): void {
                                        $dated->whereNull('mailbox_messages.sent_at')
                                            ->whereNotNull('newer.sent_at');
                                    })
                                    ->orWhere(function (QueryBuilder $undated): void {
                                        $undated->whereNull('mailbox_messages.sent_at')
                                            ->whereNull('newer.sent_at')
                                            ->whereColumn('newer.id', '>', 'mailbox_messages.id');
                                    });
                            });
                    });
            });
    }

    public function groupsConversations(): bool
    {
        return $this->conversations() && ! $this->filtering();
    }

    public function configure(TableBuilder $table): void
    {
        $listQuery = FolderListQuery::from(request());

        $table
            ->name(self::NAME)
            ->defaultSortDesc('sent_at')
            ->withGlobalSearch(columns: [
                'subject',
                'from_email',
                'from_name',
            ])
            ->column('from_name', __('mailbox::mailbox.from'), canBeHidden: false, highlight: true, as: fn (?string $name, MailboxMessage $message): string => $this->sender($name, $message))
            ->column('subject', __('mailbox::mailbox.subject'), canBeHidden: false, as: fn (?string $subject, MailboxMessage $message): HtmlString|string => $this->subject($subject, $message))
            ->column('sent_at', __('mailbox::mailbox.received'), sortable: true, as: fn (mixed $value, MailboxMessage $message): string => $this->received($message))
            ->column(self::SHORT_DATE, __('mailbox::mailbox.received'), canBeHidden: false, hidden: true, as: fn (mixed $value, MailboxMessage $message): string => ShortDate::format($message->sent_at), export: false)
            ->gridBelow('md')
            ->rowLink(fn (MailboxMessage $message): string => route(config('vue-mailbox.routes.name').'messages.show', [
                $this->folder->mailbox,
                $message,
                ...$listQuery,
            ]))
            ->rowClass(fn (MailboxMessage $message): string => $this->isUnread($message) ? 'font-semibold' : '')
            ->poll((int) config('vue-mailbox.poll_seconds', 30))
            ->emptyState(title: __('mailbox::mailbox.empty'))
            ->paginate(config('vue-mailbox.per_page'));

        $this->spamFilter($table);

        if (! Gate::allows('workInMailbox', $this->folder->mailbox)) {
            return;
        }

        $mailbox = $this->folder->mailbox;

        $table
            ->bulkActionsAlwaysVisible()
            ->selectionNoun(__('vue-mailbox::mailbox.selected_message'), __('vue-mailbox::mailbox.selected_messages'))
            ->selectionPreset(__('vue-mailbox::mailbox.select_unread'), fn (MailboxMessage $message): bool => $this->isUnread($message), icon: 'list-checks')
            ->bulkAction(__('mailbox::mailbox.archive'), before: fn (array $ids): int => app(ArchiveMessages::class)->handle($mailbox, $this->listedMessages($ids), auth()->user()), button: true, icon: 'archive')
            ->bulkAction(__('mailbox::mailbox.delete'), before: fn (array $ids): int => app(DeleteMessages::class)->handle($mailbox, $this->listedMessages($ids), auth()->user()), confirm: $mailbox->confirm_delete ? __('mailbox::mailbox.delete_confirm') : false, button: true, icon: 'trash')
            ->bulkAction(__('vue-mailbox::mailbox.bulk_mark_read'), before: function (array $ids): void {
                app(MarkMessages::class)->read($this->listedMessages($ids), auth()->user());
            }, button: true, icon: 'mail-open')
            ->bulkAction(__('vue-mailbox::mailbox.bulk_mark_unread'), before: function (array $ids): void {
                app(MarkMessages::class)->unread($this->listedMessages($ids), auth()->user());
            }, button: true, icon: 'mail')
            ->bulkAction(
                __('vue-mailbox::mailbox.bulk_move'),
                before: fn (array $ids, ?string $choice): int => app(MoveMessages::class)->handle(
                    $this->listedMessages($ids),
                    $mailbox->folders()->findOrFail((int) $choice),
                    auth()->user(),
                ),
                choices: $this->moveChoices(),
                choicesLabel: __('mailbox::mailbox.folder'),
                button: true,
                icon: 'folder-input',
            );

        $this->junkAction($table);
    }

    private function junkAction(TableBuilder $table): void
    {
        $mailbox = $this->folder->mailbox;

        if ($this->folder->role === FolderRole::Junk) {
            $table->bulkAction(__('mailbox::mailbox.mark_not_junk'), before: fn (array $ids): int => app(MarkJunk::class)->notJunk($mailbox, $this->listedMessages($ids), auth()->user()), button: true, icon: 'shield-check');

            return;
        }

        if (in_array($this->folder->role, [
            FolderRole::Drafts,
            FolderRole::Sent,
        ], true)) {
            return;
        }

        $table->bulkAction(__('vue-mailbox::mailbox.bulk_mark_junk'), before: fn (array $ids): int => app(MarkJunk::class)->junk($mailbox, $this->listedMessages($ids), auth()->user()), button: true, icon: 'shield-alert');

        if ($this->folder->role !== FolderRole::Inbox || ! $mailbox->spamFilterMode()->isActive() || ! $this->showsSuggestedSpam()) {
            return;
        }

        $table->bulkAction(__('mailbox::mailbox.mark_not_junk'), before: fn (array $ids): int => $this->releaseSuggested($ids), button: true, icon: 'shield-check');
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    private function releaseSuggested(array $ids): int
    {
        $mailbox = $this->folder->mailbox;
        $suggested = $this->listedMessages($ids)
            ->filter(fn (MailboxMessage $message): bool => SpamSuggestion::offersNotJunk($mailbox, $message))
            ->values();

        if ($suggested->isEmpty()) {
            return 0;
        }

        return app(MarkJunk::class)->notJunk($mailbox, $suggested, auth()->user());
    }

    private function spamFilter(TableBuilder $table): void
    {
        if (! $this->folder->mailbox->spamFilterMode()->isActive()) {
            return;
        }

        $table->selectFilter(
            'spam_status',
            [
                SpamStatus::Suggested->value => __('vue-mailbox::mailbox.spam_filter_suggested'),
            ],
            label: __('vue-mailbox::mailbox.spam_filter'),
            noFilterOptionLabel: __('vue-mailbox::mailbox.spam_filter_all'),
        );
    }

    /**
     * @return array<int, string>
     */
    private function moveChoices(): array
    {
        return $this->folder->mailbox->loadMissing('folders')->folders
            ->where('selectable', true)
            ->reject(fn (MailboxFolder $folder): bool => $folder->id === $this->folder->id)
            ->sortBy(fn (MailboxFolder $folder): string => sprintf('%d-%s', $folder->role->sortOrder(), mb_strtolower($folder->path)))
            ->mapWithKeys(fn (MailboxFolder $folder): array => [$folder->id => $folder->role->label() ?? $folder->name])
            ->all();
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, MailboxMessage>
     */
    public function listedMessages(array $ids): Collection
    {
        $selected = MailboxMessage::query()
            ->whereBelongsTo($this->folder, 'folder')
            ->whereKey($ids)
            ->with('folder')
            ->get();

        $threads = $selected->pluck('thread_key')->filter()->unique()->values()->all();

        if (! $this->conversations() || ! ($this->grouped ?? ! $this->filtering()) || $threads === []) {
            return $selected;
        }

        return MailboxMessage::query()
            ->whereBelongsTo($this->folder, 'folder')
            ->where(function (Builder $query) use ($ids, $threads): void {
                $query->whereKey($ids)
                    ->orWhereIn('thread_key', $threads);
            })
            ->with('folder')
            ->get();
    }

    private function showsSuggestedSpam(): bool
    {
        return ($this->activeFilters()['spam_status'] ?? null) === SpamStatus::Suggested->value;
    }

    private function filtering(): bool
    {
        return collect($this->activeFilters())
            ->flatten()
            ->contains(fn (mixed $value): bool => is_scalar($value) && trim((string) $value) !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function activeFilters(): array
    {
        $filters = request()->query(sprintf('%s_filter', self::NAME));

        return is_array($filters) ? $filters : [];
    }

    private function conversations(): bool
    {
        return (bool) $this->folder->mailbox->conversation_view;
    }

    /**
     * @return Builder<MailboxMessage>
     */
    private function threadMessages(): Builder
    {
        return MailboxMessage::query()
            ->from('mailbox_messages', 'thread')
            ->selectRaw('count(*)')
            ->whereColumn('thread.mailbox_folder_id', 'mailbox_messages.mailbox_folder_id')
            ->whereColumn('thread.thread_key', 'mailbox_messages.thread_key');
    }

    private function isUnread(MailboxMessage $message): bool
    {
        return ! $message->is_seen || (int) $message->getAttribute('thread_unseen') > 0;
    }

    private function received(MailboxMessage $message): string
    {
        if (! $message->sent_at) {
            return '';
        }

        return DisplayTime::format($message->sent_at, DisplayTime::isToday($message->sent_at) ? 'H:i' : 'd-m-Y');
    }

    private function sender(?string $name, MailboxMessage $message): string
    {
        return $name ?: (string) $message->from_email;
    }

    private function subject(?string $subject, MailboxMessage $message): HtmlString|string
    {
        $flag = $message->is_flagged ? '⚑ ' : '';
        $answered = $message->is_answered ? '↩ ' : '';
        $count = (int) $message->getAttribute('thread_count');
        $text = $flag.$answered.($subject ?: '—').($count > 1 ? sprintf(' (%d)', $count) : '');
        $badge = $this->spamBadge($message);

        if (! $message->has_attachments && $badge === '') {
            return $text;
        }

        return new HtmlString(trim(sprintf('%s %s %s', $badge, e($text), $message->has_attachments ? $this->paperclip() : '')));
    }

    private function spamBadge(MailboxMessage $message): string
    {
        $badge = SpamBadge::for($message);

        if (is_null($badge)) {
            return '';
        }

        return sprintf(
            '<span title="%s" style="display:inline-block;padding:0 .4em;border-radius:.25rem;font-size:.75em;font-weight:500;background:#fef3c7;color:#92400e">%s</span>',
            e($badge['detail']),
            e($badge['label']),
        );
    }

    private function paperclip(): string
    {
        $label = e(__('vue-mailbox::mailbox.has_attachments'));

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="%s" style="display:inline;vertical-align:-2px;opacity:.6"><title>%s</title><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>',
            $label,
            $label,
        );
    }
}
