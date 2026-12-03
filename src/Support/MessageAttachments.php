<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;

class MessageAttachments
{
    /**
     * @return array{attachments: list<array<string, mixed>>}
     */
    public function for(Mailbox $mailbox, MailboxMessage $message): array
    {
        $routes = config('vue-mailbox.routes.name');

        return [
            'attachments' => collect($message->attachments ?? [])
                ->map(fn (array $attachment, int $index): array => [
                    ...$attachment,
                    'index' => $index,
                    'preview_url' => AttachmentMedia::isPreviewable($attachment['content_type'])
                        ? route($routes.'attachments.preview', [$mailbox, $message, $index])
                        : null,
                    'url' => route($routes.'attachments.download', [$mailbox, $message, $index]),
                ])
                ->reject(fn (array $attachment): bool => $attachment['inline'] && ! is_null($attachment['content_id']))
                ->values()
                ->all(),
        ];
    }
}
