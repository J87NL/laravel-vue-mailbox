<?php

declare(strict_types=1);

use DirectoryTree\ImapEngine\Testing\FakeMessage;
use Inertia\Testing\AssertableInertia;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use Symfony\Component\Mime\Email;

/**
 * @param  list<array{0: string, 1: string, 2: string}>  $attachments
 */
function messageWithAttachments(Mailbox $mailbox, array $attachments): MailboxMessage
{
    $email = (new Email)
        ->from('sender@example.org')
        ->to('team@example.com')
        ->text('See attached');

    foreach ($attachments as [$body, $name, $type]) {
        $email->attach($body, $name, $type);
    }

    test()->connector->remote($mailbox)->folder('INBOX')->setMessages([
        new FakeMessage(1, [], $email->toString()),
    ]);

    return storedMessage(folder($mailbox), 1, [
        'attachments' => array_map(fn (array $attachment): array => [
            'content_id' => null,
            'content_type' => $attachment[2],
            'filename' => $attachment[1],
            'inline' => false,
        ], $attachments),
    ]);
}

it('serves images and pdfs inline for preview', function (string $type, ?string $policy): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['content', 'file', $type],
    ]);

    $response = $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 0]))
        ->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith($type)
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->headers->get('Content-Security-Policy'))->toBe($policy)
        ->and($response->streamedContent())->toBe('content');
})->with([
    'gif' => ['image/gif', null],
    'jpeg' => ['image/jpeg', null],
    'png' => ['image/png', null],
    'webp' => ['image/webp', null],
    'pdf' => ['application/pdf', "frame-ancestors 'self'"],
    'svg' => ['image/svg+xml', "default-src 'none'; style-src 'unsafe-inline'; sandbox"],
]);

it('refuses to preview other types', function (string $type): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['<script>alert(1)</script>', 'file', $type],
    ]);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 0]))
        ->assertNotFound();
})->with([
    'text/html',
    'application/xhtml+xml',
    'text/javascript',
    'application/octet-stream',
    'application/zip',
]);

it('answers 404 for a preview of an unknown attachment', function (): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['content', 'photo.png', 'image/png'],
    ]);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 1]))
        ->assertNotFound();
});

it('refuses a preview from a user without access to the mailbox', function (): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['content', 'photo.png', 'image/png'],
    ]);

    $this->actingAs(user())
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 0]))
        ->assertForbidden();
});

it('gives only previewable attachments a preview url', function (): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['content', 'photo.png', 'image/png'],
        ['content', 'report.pdf', 'application/pdf'],
        ['content', 'page.html', 'text/html'],
    ]);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachments.0.preview_url', route('mailbox.attachments.preview', [$mailbox, $message, 0]))
            ->where('attachments.1.preview_url', route('mailbox.attachments.preview', [$mailbox, $message, 1]))
            ->where('attachments.2.preview_url', null));
});

it('judges the preview on the part on the server, not on the stored type', function (): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['<script>alert(1)</script>', 'photo.png', 'text/html'],
    ]);
    $message->update([
        'attachments' => [
            [
                'content_id' => null,
                'content_type' => 'image/png',
                'filename' => 'photo.png',
                'inline' => false,
            ],
        ],
    ]);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 0]))
        ->assertNotFound();
});

it('previews a type with parameters and upper case under its plain media type', function (): void {
    $mailbox = mailbox();
    $message = messageWithAttachments($mailbox, [
        ['%PDF-1.4', 'report.pdf', 'Application/PDF; name=report.pdf'],
    ]);

    $response = $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.attachments.preview', [$mailbox, $message, 0]))
        ->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf');
});
