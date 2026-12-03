<?php

declare(strict_types=1);

use DirectoryTree\ImapEngine\Testing\FakeMessage;
use Inertia\Testing\AssertableInertia;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Tests\Support\IconAttachmentAction;
use J87NL\VueMailbox\Tests\Support\RecordingAttachmentAction;
use Symfony\Component\Mime\Email;

beforeEach(function (): void {
    RecordingAttachmentAction::reset();
});

function invoiceMessage(Mailbox $mailbox): MailboxMessage
{
    $raw = (new Email)
        ->from('sender@example.org')
        ->to('team@example.com')
        ->text('Invoice attached')
        ->attach('%PDF-1.4', 'invoice.pdf', 'application/pdf')
        ->toString();

    test()->connector->remote($mailbox)->folder('INBOX')->setMessages([
        new FakeMessage(1, [], $raw),
    ]);

    return storedMessage(folder($mailbox), 1, [
        'attachments' => [
            [
                'content_id' => null,
                'content_type' => 'application/pdf',
                'filename' => 'invoice.pdf',
                'inline' => false,
            ],
        ],
    ]);
}

it('offers no attachment actions when none are configured', function (): void {
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachmentActions', [])
            ->where('attachments.0.actions_url', null));

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => 'root',
        ])
        ->assertNotFound();
});

it('offers a configured action with its targets to an authorized user', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachmentActions', [
                [
                    'icon' => 'folder-input',
                    'key' => 'archive',
                    'label' => 'Save to archive',
                    'target_label' => 'Shelf',
                    'targets' => [
                        [
                            'value' => 'root',
                            'label' => 'Archive',
                        ],
                        [
                            'value' => '7',
                            'label' => 'Archive / Invoices',
                        ],
                    ],
                ],
            ])
            ->where('attachments.0.actions_url', route('mailbox.attachments.actions', [$mailbox, $message, 0])));
});

it('passes the icon of an action that names one', function (): void {
    config()->set('vue-mailbox.attachment_actions', [IconAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachmentActions.0.key', 'archive')
            ->where('attachmentActions.0.icon', 'save'));
});

it('hides and refuses the action for a user the action does not authorize', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    RecordingAttachmentAction::$allowedEmail = 'someone-else@example.com';
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);
    $user = member($mailbox, AccessLevel::Write);

    $this->actingAs($user)
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachmentActions', [])
            ->where('attachments.0.actions_url', null));

    $this->actingAs($user)
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => 'root',
        ])
        ->assertForbidden();

    expect(RecordingAttachmentAction::$handled)->toBe([]);
});

it('refuses the action for a user without access to the mailbox', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(user())
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => 'root',
        ])
        ->assertForbidden();

    expect(RecordingAttachmentAction::$handled)->toBe([]);
});

it('runs the action with the attachment and flashes its result', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);
    $user = member($mailbox, AccessLevel::Read);
    $show = route('mailbox.messages.show', [$mailbox, $message]);

    $this->actingAs($user)
        ->from($show)
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => '7',
        ])
        ->assertRedirect($show)
        ->assertSessionHas('success', 'Saved invoice.pdf.');

    $handled = RecordingAttachmentAction::$handled;

    expect($handled)->toHaveCount(1)
        ->and($handled[0]['target'])->toBe('7')
        ->and($handled[0]['file']->contents)->toBe('%PDF-1.4')
        ->and($handled[0]['file']->filename)->toBe('invoice.pdf')
        ->and($handled[0]['file']->contentType)->toBe('application/pdf')
        ->and($handled[0]['file']->message->is($message))->toBeTrue()
        ->and($handled[0]['file']->mailbox->is($mailbox))->toBeTrue()
        ->and($handled[0]['file']->user->getAuthIdentifier())->toBe($user->id);
});

it('flashes the error of a failed action', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    RecordingAttachmentAction::$fails = true;
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => 'root',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'That file type is not allowed.');
});

it('rejects a target the action does not offer', function (): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, 0]), [
            'action' => 'archive',
            'target' => '99',
        ])
        ->assertSessionHasErrors('target');

    expect(RecordingAttachmentAction::$handled)->toBe([]);
});

it('answers 404 for an unknown action or attachment', function (string $action, int $index): void {
    config()->set('vue-mailbox.attachment_actions', [RecordingAttachmentAction::class]);
    $mailbox = mailbox();
    $message = invoiceMessage($mailbox);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->post(route('mailbox.attachments.actions', [$mailbox, $message, $index]), [
            'action' => $action,
            'target' => 'root',
        ])
        ->assertNotFound();

    expect(RecordingAttachmentAction::$handled)->toBe([]);
})->with([
    'unknown action' => ['delete', 0],
    'unknown attachment' => ['archive', 3],
]);
