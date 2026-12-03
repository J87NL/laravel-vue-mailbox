<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Contracts\AttachmentAction;

class MessageAttachments
{
    public const DEFAULT_ICON = 'folder-input';

    public function __construct(
        private readonly AttachmentActions $actions,
    ) {}

    /**
     * @return array{attachmentActions: list<array{icon: string, key: string, label: string, target_label: string, targets: list<array{value: string, label: string}>}>, attachments: list<array<string, mixed>>}
     */
    public function for(?Authenticatable $user, Mailbox $mailbox, MailboxMessage $message): array
    {
        $actions = $this->hasVisibleAttachments($message) ? $this->actions->allowed($user, $mailbox, $message) : [];

        return [
            'attachmentActions' => array_values(array_map(fn (AttachmentAction $action): array => [
                'icon' => $this->icon($action),
                'key' => $action->key(),
                'label' => $action->label(),
                'target_label' => $action->targetLabel(),
                'targets' => $action->targets($user, $mailbox),
            ], $actions)),
            'attachments' => $this->attachments($mailbox, $message, $actions !== []),
        ];
    }

    private function icon(AttachmentAction $action): string
    {
        if (! method_exists($action, 'icon')) {
            return self::DEFAULT_ICON;
        }

        $icon = $action->icon();

        return is_string($icon) && $icon !== '' ? $icon : self::DEFAULT_ICON;
    }

    private function hasVisibleAttachments(MailboxMessage $message): bool
    {
        return collect($message->attachments ?? [])
            ->contains(fn (array $attachment): bool => ! $attachment['inline'] || is_null($attachment['content_id']));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function attachments(Mailbox $mailbox, MailboxMessage $message, bool $hasActions): array
    {
        $routes = config('vue-mailbox.routes.name');

        return collect($message->attachments ?? [])
            ->map(fn (array $attachment, int $index): array => [
                ...$attachment,
                'actions_url' => $hasActions ? route($routes.'attachments.actions', [$mailbox, $message, $index]) : null,
                'index' => $index,
                'preview_url' => AttachmentMedia::isPreviewable($attachment['content_type'])
                    ? route($routes.'attachments.preview', [$mailbox, $message, $index])
                    : null,
                'url' => route($routes.'attachments.download', [$mailbox, $message, $index]),
            ])
            ->reject(fn (array $attachment): bool => $attachment['inline'] && ! is_null($attachment['content_id']))
            ->values()
            ->all();
    }
}
