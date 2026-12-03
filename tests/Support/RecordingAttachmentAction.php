<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Tests\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Contracts\AttachmentAction;
use J87NL\VueMailbox\Exceptions\AttachmentActionFailed;
use J87NL\VueMailbox\Support\AttachmentFile;

class RecordingAttachmentAction implements AttachmentAction
{
    /**
     * @var list<array{file: AttachmentFile, target: string}>
     */
    public static array $handled = [];

    public static bool $fails = false;

    public static ?string $allowedEmail = null;

    public static function reset(): void
    {
        self::$handled = [];
        self::$fails = false;
        self::$allowedEmail = null;
    }

    public function key(): string
    {
        return 'archive';
    }

    public function label(): string
    {
        return 'Save to archive';
    }

    public function targetLabel(): string
    {
        return 'Shelf';
    }

    public function authorize(Authenticatable $user, Mailbox $mailbox, MailboxMessage $message): bool
    {
        return is_null(self::$allowedEmail) || $user->getAttribute('email') === self::$allowedEmail;
    }

    public function targets(Authenticatable $user, Mailbox $mailbox): array
    {
        return [
            [
                'value' => 'root',
                'label' => 'Archive',
            ],
            [
                'value' => '7',
                'label' => 'Archive / Invoices',
            ],
        ];
    }

    public function handle(AttachmentFile $file, string $target): string
    {
        if (self::$fails) {
            throw new AttachmentActionFailed('That file type is not allowed.');
        }

        self::$handled[] = [
            'file' => $file,
            'target' => $target,
        ];

        return sprintf('Saved %s.', $file->filename);
    }
}
