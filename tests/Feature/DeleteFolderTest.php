<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Enums\AuditAction;
use J87NL\Mailbox\Enums\FolderRole;
use J87NL\Mailbox\Models\MailboxAuditEntry;
use J87NL\Mailbox\Models\MailboxFolder;
use J87NL\Mailbox\Testing\RecordingFolder;

it('offers deleting an empty custom folder only to a manager of the mailbox', function (): void {
    $mailbox = mailbox();
    folder($mailbox);
    $custom = folder($mailbox, 'INBOX.Prullenbak', FolderRole::Custom, ['delimiter' => '.', 'synced_at' => now()]);

    $this->actingAs(member($mailbox, AccessLevel::Manage))
        ->get(route('mailbox.folders.show', [$mailbox, $custom]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('folderDestroyUrl', route('mailbox.folders.destroy', [$mailbox, $custom])));

    $this->actingAs(member($mailbox, AccessLevel::Write))
        ->get(route('mailbox.folders.show', [$mailbox, $custom]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('folderDestroyUrl', null));
});

it('does not offer deleting a system folder or a custom folder with messages', function (): void {
    $mailbox = mailbox();
    $inbox = folder($mailbox, attributes: ['synced_at' => now()]);
    $custom = folder($mailbox, 'Projects', FolderRole::Custom, ['synced_at' => now()]);
    storedMessage($custom, 1);
    $manager = member($mailbox, AccessLevel::Manage);

    foreach ([$inbox, $custom] as $folder) {
        $this->actingAs($manager)
            ->get(route('mailbox.folders.show', [$mailbox, $folder]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('folderDestroyUrl', null));
    }
});

it('deletes an empty custom folder on the server and redirects to the inbox', function (): void {
    $mailbox = mailbox();
    folder($mailbox);
    $custom = folder($mailbox, 'INBOX.Prullenbak', FolderRole::Custom, ['delimiter' => '.']);
    $remote = new RecordingFolder('INBOX.Prullenbak');
    $this->connector->remote($mailbox)->addFolder($remote);

    $this->actingAs(member($mailbox, AccessLevel::Manage))
        ->delete(route('mailbox.folders.destroy', [$mailbox, $custom]))
        ->assertRedirect(route('mailbox.folders.show', $mailbox))
        ->assertSessionHas('success');

    expect($remote->operations)->toBe([
        [
            'type' => 'delete_folder',
        ],
    ])
        ->and(MailboxFolder::query()
            ->whereKey($custom->id)
            ->exists())->toBeFalse()
        ->and(MailboxAuditEntry::query()
            ->sole()->action)->toBe(AuditAction::FolderDeleted);
});

it('refuses to delete a system folder or a folder with messages', function (): void {
    $mailbox = mailbox();
    $inbox = folder($mailbox);
    $custom = folder($mailbox, 'Projects', FolderRole::Custom);
    storedMessage($custom, 1);
    $manager = member($mailbox, AccessLevel::Manage);

    foreach ([$inbox, $custom] as $folder) {
        $this->actingAs($manager)
            ->from(route('mailbox.folders.show', [$mailbox, $folder]))
            ->delete(route('mailbox.folders.destroy', [$mailbox, $folder]))
            ->assertSessionHasErrors('folder');
    }

    expect(MailboxFolder::query()
        ->count())->toBe(2);
});

it('refuses deleting a folder to a user who only works in the mailbox', function (): void {
    $mailbox = mailbox();
    $custom = folder($mailbox, 'Projects', FolderRole::Custom);

    $this->actingAs(member($mailbox, AccessLevel::Write))
        ->delete(route('mailbox.folders.destroy', [$mailbox, $custom]))
        ->assertForbidden();

    expect($custom->fresh())->not->toBeNull();
});

it('does not delete a folder of another mailbox', function (): void {
    $mailbox = mailbox();
    $other = folder(mailbox(['email' => 'other@example.com', 'name' => 'Other']), 'Projects', FolderRole::Custom);

    $this->actingAs(member($mailbox, AccessLevel::Manage))
        ->delete(route('mailbox.folders.destroy', [$mailbox, $other]))
        ->assertNotFound();

    expect($other->fresh())->not->toBeNull();
});
