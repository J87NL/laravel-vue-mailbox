<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Exceptions\AttachmentActionFailed;
use J87NL\VueMailbox\Support\AttachmentFile;

interface AttachmentAction
{
    public function key(): string;

    public function label(): string;

    public function targetLabel(): string;

    public function authorize(Authenticatable $user, Mailbox $mailbox, MailboxMessage $message): bool;

    /**
     * @return list<array{value: string, label: string}>
     */
    public function targets(Authenticatable $user, Mailbox $mailbox): array;

    /**
     * @throws AttachmentActionFailed
     */
    public function handle(AttachmentFile $file, string $target): string;
}
