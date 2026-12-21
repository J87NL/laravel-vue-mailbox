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
 * @param  array<int, int>  $ids
 * @param  array<string, mixed>  $query
 */
function moveListed(Mailbox $mailbox, array $ids, MailboxFolder $target, array $query = [], AccessLevel $level = AccessLevel::Write): TestResponse
{
    return test()->actingAs(member($mailbox, $level))
        ->post(route('mailbox.messages.actions', [
            $mailbox,
            ...$query,
        ]), [
            'action' => 'move_listed',
            'folder_id' => $target->id,
            'ids' => $ids,
        ]);
}

/**
 * @return array<int, int>
 */
function remainingMessageIds(): array
{
    return MailboxMessage::query()
        ->orderBy('id')
        ->pluck('id')
        ->all();
}

beforeEach(function (): void {
    Bus::fake();
});

it('moves the whole conversation of a dragged row within its folder, like the bulk move', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    test()->connector->remote($mailbox)->addFolder(new RecordingFolder('Customers'));
    $inbox = folder($mailbox);
    $sent = folder($mailbox, 'Sent', FolderRole::Sent);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    threaded($inbox, 1);
    $newest = threaded($inbox, 2);
    $sentReply = threaded($sent, 3);
    $unrelated = storedMessage($inbox, 4, ['thread_key' => 'other@example.org']);

    moveListed($mailbox, [$newest->id], $customers)
        ->assertRedirect(route('mailbox.folders.show', [$mailbox, $inbox]));

    expect(remainingMessageIds())->toBe([
        $sentReply->id,
        $unrelated->id,
    ]);
});

it('moves only the dragged rows while the list is filtered', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    test()->connector->remote($mailbox)->addFolder(new RecordingFolder('Customers'));
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $older = threaded($inbox, 1);
    $newest = threaded($inbox, 2);
    $query = [
        'messages_filter' => [
            'spam_status' => 'suggested',
        ],
    ];

    moveListed($mailbox, [$newest->id], $customers, $query)
        ->assertRedirect(route('mailbox.folders.show', [
            $mailbox,
            $inbox,
            ...$query,
        ]));

    expect(remainingMessageIds())->toBe([$older->id]);
});

it('moves only the dragged rows when the mailbox does not group conversations', function (): void {
    $mailbox = mailbox(['conversation_view' => false]);
    test()->connector->remote($mailbox)->addFolder(new RecordingFolder('Customers'));
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $first = threaded($inbox, 1);
    $second = threaded($inbox, 2);
    $third = threaded($inbox, 3);

    moveListed($mailbox, [
        $first->id,
        $third->id,
    ], $customers)->assertRedirect();

    expect(remainingMessageIds())->toBe([$second->id]);
});

it('refuses a target folder that cannot take the drop', function (string $target): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $inbox = folder($mailbox);
    $message = threaded($inbox, 1);
    $targets = [
        'current' => $inbox,
        'not selectable' => folder($mailbox, 'Parent', FolderRole::Custom, ['selectable' => false]),
        'other mailbox' => folder(mailbox(), 'Customers', FolderRole::Custom),
    ];

    moveListed($mailbox, [$message->id], $targets[$target])
        ->assertNotFound();

    expect(remainingMessageIds())->toBe([$message->id]);
})->with([
    'current',
    'not selectable',
    'other mailbox',
]);

it('refuses rows from more than one folder or from another mailbox', function (string $case): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $message = threaded($inbox, 1);
    $ids = [
        'two folders' => [
            $message->id,
            storedMessage(folder($mailbox, 'Archive', FolderRole::Archive), 2)->id,
        ],
        'other mailbox' => [storedMessage(folder(mailbox(), 'INBOX'), 3)->id],
    ];

    moveListed($mailbox, $ids[$case], $customers)
        ->assertStatus(422);

    expect(MailboxMessage::query()
        ->whereKey($message->id)
        ->exists())->toBeTrue();
})->with([
    'two folders',
    'other mailbox',
]);

it('refuses the move for a member who may only read the mailbox', function (): void {
    $mailbox = mailbox(['conversation_view' => true]);
    $inbox = folder($mailbox);
    $customers = folder($mailbox, 'Customers', FolderRole::Custom);
    $message = threaded($inbox, 1);

    moveListed($mailbox, [$message->id], $customers, level: AccessLevel::Read)
        ->assertForbidden();

    expect(remainingMessageIds())->toBe([$message->id]);
});
