<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use DirectoryTree\ImapEngine\Testing\FakeMessage;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Enums\FolderRole;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Tables\MessagesTable;
use TranquilTools\TableBuilder\Routing\SignedTableUrl;

it('only lets writers run bulk actions on the message table', function (AccessLevel $level, int $status, int $remaining): void {
    Bus::fake();
    $mailbox = mailbox();
    $folder = folder($mailbox);
    $message = storedMessage($folder, 1);
    $this->connector->remote($mailbox)->folder('INBOX')->setMessages([
        new FakeMessage(1, [], "Subject: Hi\r\n\r\nBody"),
    ]);

    $url = SignedTableUrl::make('table.bulk-action', MessagesTable::class, ['folder' => $folder->id], [
        'action' => base64_encode('0'),
    ]);

    $this->actingAs(member($mailbox, $level))
        ->postJson($url, ['ids' => [$message->id]])
        ->assertStatus($status);

    expect(MailboxMessage::query()
        ->count())->toBe($remaining);
})->with([
    'reader' => [
        AccessLevel::Read,
        403,
        1,
    ],
    'writer' => [
        AccessLevel::Write,
        200,
        0,
    ],
]);

it('moves selected messages to a chosen folder of the same mailbox', function (): void {
    Bus::fake();
    $mailbox = mailbox();
    $folder = folder($mailbox);
    $target = folder($mailbox, 'Projects', FolderRole::Custom);
    $foreign = folder(mailbox(['name' => 'Other']), 'Elsewhere', FolderRole::Custom);
    $message = storedMessage($folder, 1);
    $this->connector->remote($mailbox)->folder('INBOX')->setMessages([
        new FakeMessage(1, [], "Subject: Hi\r\n\r\nBody"),
    ]);
    $writer = member($mailbox, AccessLevel::Write);

    $url = SignedTableUrl::make('table.bulk-action', MessagesTable::class, ['folder' => $folder->id], [
        'action' => base64_encode('4'),
    ]);

    foreach ([
        $foreign->id,
        $folder->id,
        'nonsense',
    ] as $invalid) {
        $this->actingAs($writer)
            ->postJson($url, [
                'choice' => (string) $invalid,
                'ids' => [$message->id],
            ])
            ->assertStatus(422);
    }

    $this->actingAs($writer)
        ->postJson($url, [
            'choice' => (string) $target->id,
            'ids' => [$message->id],
        ])
        ->assertOk();

    expect(MailboxMessage::query()
        ->count())->toBe(0)
        ->and($this->connector->remote($mailbox)->folder('INBOX')->operations)->toBe([
            [
                'target' => 'Projects',
                'type' => 'move',
                'uids' => [1],
            ],
        ]);
});

it('marks unread rows bold and polls for new mail', function (): void {
    $this->actingAs(user());
    $folder = folder(mailbox());
    storedMessage($folder, 1, ['is_seen' => false]);
    storedMessage($folder, 2, ['is_seen' => true]);

    $table = MessagesTable::build($folder)->toArray();
    $classes = collect($table['data'])->mapWithKeys(fn (array $row): array => [$row['uid'] => $row['__class'] ?? null])->all();

    expect($table['poll'])->toBe(30)
        ->and($classes)->toBe([
            2 => null,
            1 => 'font-semibold',
        ]);
});

it('queries the folders of the mailbox once per page view', function (): void {
    $mailbox = mailbox();
    $folder = folder($mailbox);
    folder($mailbox, 'Projects', FolderRole::Custom);
    $writer = member($mailbox, AccessLevel::Write);
    $queries = 0;

    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        if (str_contains($query->sql, 'from "mailbox_folders"') && ! str_contains($query->sql, '"id" = ?') && ! str_contains($query->sql, '"role" = ?')) {
            $queries++;
        }
    });

    $this->actingAs($writer)
        ->get(route('mailbox.folders.show', [
            $mailbox,
            $folder,
        ]))
        ->assertOk();

    expect($queries)->toBe(1);
});

it('marks messages with attachments with a paperclip in the subject instead of a column', function (): void {
    $this->actingAs(user());
    $folder = folder(mailbox());
    storedMessage($folder, 1, [
        'has_attachments' => true,
        'subject' => 'Invoice <b>May</b>',
    ]);
    storedMessage($folder, 2, [
        'has_attachments' => false,
        'subject' => 'Plain',
    ]);

    $table = MessagesTable::build($folder)->toArray();
    $subjects = collect($table['data'])->mapWithKeys(fn (array $row): array => [$row['uid'] => (string) $row['subject']])->all();

    expect(collect($table['columns'])->pluck('key')->all())->not->toContain('has_attachments')
        ->and($subjects[1])->toStartWith('Invoice &lt;b&gt;May&lt;/b&gt;')
        ->and($subjects[1])->toContain('<svg')
        ->and($subjects[1])->toContain('aria-label="Has attachments"')
        ->and($subjects[2])->toBe('Plain');
});

it('keeps the bulk actions bar visible for writers only', function (AccessLevel $level, bool $visible): void {
    $mailbox = mailbox();
    $folder = folder($mailbox);
    $this->actingAs(member($mailbox, $level));

    expect(MessagesTable::build($folder)->toArray()['bulkActionsAlwaysVisible'])->toBe($visible);
})->with([
    'reader' => [
        AccessLevel::Read,
        false,
    ],
    'writer' => [
        AccessLevel::Write,
        true,
    ],
]);

it('switches to a list of tiles below the md breakpoint with a short date per row', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 18:00', 'Europe/Amsterdam'));
    config()->set('mailbox.display_timezone', 'Europe/Amsterdam');
    $this->actingAs(user());
    $folder = folder(mailbox());
    storedMessage($folder, 1, ['sent_at' => CarbonImmutable::parse('2026-11-30 16:45', 'UTC')]);

    $table = MessagesTable::build($folder)->toArray();
    $column = collect($table['columns'])->firstWhere('key', MessagesTable::SHORT_DATE);

    expect($table['gridBelow'])->toBe('md')
        ->and($column['hidden'])->toBeTrue()
        ->and($column['can_be_hidden'])->toBeFalse()
        ->and($table['data'][0][MessagesTable::SHORT_DATE])->toBe('17:45')
        ->and($table['data'][0]['sent_at'])->toBe('17:45');
});

it('shows every message action as a button with an icon on the bulk actions bar', function (FolderRole $role, array $icons): void {
    $mailbox = mailbox();
    $folder = folder($mailbox, $role === FolderRole::Inbox ? 'INBOX' : $role->name, $role);
    $this->actingAs(member($mailbox, AccessLevel::Write));

    $actions = collect(json_decode(json_encode(MessagesTable::build($folder)->toArray()['bulkActions']), true));

    expect($actions->pluck('icon', 'label')->all())->toBe($icons)
        ->and($actions->pluck('button')->unique()->all())->toBe([true]);
})->with([
    'inbox' => [
        FolderRole::Inbox,
        [
            'Archive' => 'archive',
            'Delete' => 'trash',
            'Mark as read' => 'mail-open',
            'Mark as unread' => 'mail',
            'Move to folder' => 'folder-input',
            'Mark as spam' => 'shield-alert',
        ],
    ],
    'junk' => [
        FolderRole::Junk,
        [
            'Archive' => 'archive',
            'Delete' => 'trash',
            'Mark as read' => 'mail-open',
            'Mark as unread' => 'mail',
            'Move to folder' => 'folder-input',
            'Not spam' => 'shield-check',
        ],
    ],
]);

it('offers writers a preset that selects the unread messages', function (): void {
    $mailbox = mailbox();
    $folder = folder($mailbox);
    storedMessage($folder, 1, ['is_seen' => false]);
    storedMessage($folder, 2, ['is_seen' => true]);
    $this->actingAs(member($mailbox, AccessLevel::Write));

    $table = MessagesTable::build($folder)->toArray();
    $presets = collect($table['data'])->mapWithKeys(fn (array $row): array => [$row['uid'] => $row['__selectionPresets'] ?? null])->all();

    expect($table['selectionPresets'])->toBe([
        [
            'key' => '0',
            'label' => 'Select unread',
            'icon' => 'list-checks',
        ],
    ])
        ->and($table['selectionNoun'])->toBe([
            'singular' => 'message',
            'plural' => 'messages',
        ])
        ->and($presets)->toBe([
            2 => null,
            1 => ['0'],
        ]);
});

it('offers readers no selection preset', function (): void {
    $mailbox = mailbox();
    $folder = folder($mailbox);
    storedMessage($folder, 1, ['is_seen' => false]);
    $this->actingAs(member($mailbox, AccessLevel::Read));

    $table = MessagesTable::build($folder)->toArray();

    expect($table['selectionPresets'])->toBe([])
        ->and($table['data'][0])->not->toHaveKey('__selectionPresets');
});
