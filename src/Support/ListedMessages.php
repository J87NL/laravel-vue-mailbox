<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxFolder;
use J87NL\Mailbox\Models\MailboxMessage;

class ListedMessages
{
    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, MailboxMessage>
     */
    public function expand(Mailbox $mailbox, MailboxFolder $folder, array $ids, bool $grouped): Collection
    {
        $selected = MailboxMessage::query()
            ->whereBelongsTo($folder, 'folder')
            ->whereKey($ids)
            ->with('folder')
            ->get();

        $threads = $selected->pluck('thread_key')->filter()->unique()->values()->all();

        if (! $mailbox->conversation_view || ! $grouped || $threads === []) {
            return $selected;
        }

        return MailboxMessage::query()
            ->whereBelongsTo($folder, 'folder')
            ->where(function (Builder $query) use ($ids, $threads): void {
                $query->whereKey($ids)
                    ->orWhereIn('thread_key', $threads);
            })
            ->with('folder')
            ->get();
    }
}
