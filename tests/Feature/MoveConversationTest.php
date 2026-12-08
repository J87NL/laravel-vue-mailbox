<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Enums\FolderRole;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxFolder;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\Mailbox\Testing\RecordingFolder;

/**
 * @param  array<int, string>  $paths
 * @return array<string, array<int, int>>
 */
function movedUids(Mailbox $mailbox, string $target, array $paths): array
{
    return collect($paths)
        ->mapWithKeys(fn (string $path): array => [
            $path => collect(test()->connector->remote($mailbox)->folder($path)->operations)
                ->where('type', 'move')
                ->where('target', $target)
                ->flatMap(fn (array $operation): array => $operation['uids'])
                ->values()
                ->all(),
        ])
        ->all();
}

/**
 * @param  array<int, string>  $paths
 */
function remoteMoveFolders(Mailbox $mailbox, array $paths): void
{
    foreach ($paths as $path) {
        test()->connector->remote($mailbox)->addFolder(new RecordingFolder($path));
    }
}

function moveConversation(Mailbox $mailbox, MailboxMessage $opened, MailboxFolder $target, AccessLevel $level = AccessLevel::Write): TestResponse
{
    return test()->actingAs(member($mailbox, $level))
        ->post(route('mailbox.messages.actions', $mailbox), [
            'action' => 'move_conversation',
            'folder_id' => $target->id,
            'ids' => [$opened->id],
        ]);
}

beforeEach(function (): void {
    Bus::fake();
});

it('moves every message of the conversation, sent ones included, to the target folder', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    remoteMoveFolders($mailbox, [
        'Sent',
        'Customers',
        'Trash',
        'Junk',
        'Drafts',
    ]);
    $inbox = folder($mailbox);
    $sent = folder($mailbox, 'Sent', FolderRole::Sent);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $trash = folder($mailbox, 'Trash', FolderRole::Trash);
    $junk = folder($mailbox, 'Junk', FolderRole::Junk);
    $drafts = folder($mailbox, 'Drafts', FolderRole::Drafts);
    $opened = threaded($inbox, 1);
    threaded($inbox, 2);
    threaded($sent, 3);
    $alreadyThere = threaded($customers, 4);
    $trashed = threaded($trash, 5);
    $junked = threaded($junk, 6);
    $draft = threaded($drafts, 7);
    $unrelated = storedMessage($inbox, 8, ['thread_key' => 'other@example.org']);

    moveConversation($mailbox, $opened, $customers)
        ->assertRedirect(route('mailbox.folders.show', [$mailbox, $inbox]));

    expect(movedUids($mailbox, 'Customers', [
        'INBOX',
        'Sent',
        'Customers',
        'Trash',
        'Junk',
        'Drafts',
    ]))->toBe([
        'INBOX' => [
            1,
            2,
        ],
        'Sent' => [3],
        'Customers' => [],
        'Trash' => [],
        'Junk' => [],
        'Drafts' => [],
    ])
        ->and(MailboxMessage::query()
            ->orderBy('id')
            ->pluck('id')
            ->all())->toBe([
                $alreadyThere->id,
                $trashed->id,
                $junked->id,
                $draft->id,
                $unrelated->id,
            ]);
});

it('moves the opened message even when it sits in the trash', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    remoteMoveFolders($mailbox, [
        'Trash',
        'Customers',
    ]);
    $inbox = folder($mailbox);
    $trash = folder($mailbox, 'Trash', FolderRole::Trash);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $opened = threaded($trash, 5);
    $sibling = threaded($trash, 6);
    threaded($inbox, 1);

    moveConversation($mailbox, $opened, $customers)
        ->assertRedirect();

    expect(movedUids($mailbox, 'Customers', [
        'INBOX',
        'Trash',
    ]))->toBe([
        'INBOX' => [1],
        'Trash' => [5],
    ])
        ->and(MailboxMessage::query()
            ->pluck('id')
            ->all())->toBe([$sibling->id]);
});

it('leaves the All Mail copy of a conversation message cached in another folder alone', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    remoteMoveFolders($mailbox, [
        'Customers',
        '[Gmail]/All Mail',
    ]);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $allMail = folder($mailbox, '[Gmail]/All Mail', FolderRole::Archive, ['flags' => ['\\All']]);
    $opened = threaded($inbox, 1);
    $copy = storedMessage($allMail, 1, [
        'message_id' => $opened->message_id,
        'thread_key' => 'root@example.org',
    ]);

    moveConversation($mailbox, $opened, $customers)
        ->assertRedirect();

    expect(movedUids($mailbox, 'Customers', [
        'INBOX',
        '[Gmail]/All Mail',
    ]))->toBe([
        'INBOX' => [1],
        '[Gmail]/All Mail' => [],
    ])
        ->and(MailboxMessage::query()
            ->pluck('id')
            ->all())->toBe([$copy->id]);
});

it('moves only the opened message when the mailbox does not group conversations', function (): void {
    $mailbox = mailbox(['conversation_view' => false]);
    remoteMoveFolders($mailbox, ['Customers']);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $opened = threaded($inbox, 1);
    $sibling = threaded($inbox, 2);

    moveConversation($mailbox, $opened, $customers)
        ->assertRedirect();

    expect(MailboxMessage::query()
        ->pluck('id')
        ->all())->toBe([$sibling->id]);
});

it('refuses a conversation move for anything but one message of the mailbox', function (array $ids): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $messages = [
        'first' => threaded($inbox, 1),
        'second' => threaded($inbox, 2),
        'foreign' => threaded(folder(mailbox(), 'INBOX'), 1),
    ];

    $this->actingAs(member($mailbox, AccessLevel::Write))
        ->post(route('mailbox.messages.actions', $mailbox), [
            'action' => 'move_conversation',
            'folder_id' => $customers->id,
            'ids' => array_map(fn (string $key): int => $messages[$key]->id, $ids),
        ])
        ->assertStatus(422);

    expect(MailboxMessage::query()
        ->count())->toBe(3);
})->with([
    'two messages' => [[
        'first',
        'second',
    ]],
    'a message of another mailbox' => [['foreign']],
    'the same message twice' => [[
        'first',
        'first',
    ]],
]);

it('refuses a conversation move to a folder of another mailbox', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $opened = threaded(folder($mailbox), 1);
    $foreign = folder(mailbox(), 'Customers', FolderRole::Custom);

    moveConversation($mailbox, $opened, $foreign)
        ->assertNotFound();

    expect(MailboxMessage::query()
        ->count())->toBe(1);
});

it('refuses a conversation move without write access', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $opened = threaded($inbox, 1);
    threaded($inbox, 2);

    moveConversation($mailbox, $opened, $customers, AccessLevel::Read)
        ->assertForbidden();

    expect(MailboxMessage::query()
        ->count())->toBe(2);
});
