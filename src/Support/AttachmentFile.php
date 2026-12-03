<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;

final readonly class AttachmentFile
{
    public function __construct(
        public string $contents,
        public string $filename,
        public string $contentType,
        public Mailbox $mailbox,
        public MailboxMessage $message,
        public Authenticatable $user,
    ) {}
}
