<?php

declare(strict_types=1);

use DirectoryTree\ImapEngine\Enums\ImapFlag;
use DirectoryTree\ImapEngine\Testing\FakeMessage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Jobs\FlagRemoteMessagesJob;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\Mailbox\Testing\RecordingFolder;
use J87NL\VueMailbox\Support\InlineUrls;
use Symfony\Component\Mime\Email;

/**
 * @return array{0: Mailbox, 1: MailboxMessage, 2: RecordingFolder}
 */
function newsletter(): array
{
    $mailbox = mailbox();
    $message = storedMessage(folder($mailbox), 1, [
        'body_fetched_at' => null,
        'body_html' => null,
    ]);
    $raw = (new Email)
        ->from('sender@example.org')
        ->to('team@example.com')
        ->subject('Newsletter')
        ->html('<p>Hi</p><img src="cid:logo"><img src="cid:banner"><img src="cid:footer">')
        ->embed('LOGO', 'logo', 'image/png')
        ->embed('BANNER', 'banner', 'image/png')
        ->embed('FOOTER', 'footer', 'image/png')
        ->attach('PDF', 'report.pdf', 'application/pdf')
        ->toString();
    $remote = test()->connector->remote($mailbox)->folder('INBOX');
    $remote->setMessages([
        new FakeMessage(1, [], $raw),
    ]);

    return [
        $mailbox,
        $message,
        $remote,
    ];
}

/**
 * @return array<int, string>
 */
function inlineContentIds(MailboxMessage $message): array
{
    return collect($message->refresh()->attachments)
        ->where('inline', true)
        ->pluck('content_id')
        ->values()
        ->all();
}

it('opens a message, shows its inline images and downloads its attachment with one fetch', function (): void {
    [$mailbox, $message, $remote] = newsletter();
    $user = member($mailbox, AccessLevel::Read);

    $this->actingAs($user)
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('attachments.0.filename', 'report.pdf'));

    $inline = app(InlineUrls::class)->for($message->refresh());
    $images = collect(inlineContentIds($message))
        ->map(fn (string $contentId): string => $this->get($inline($contentId))->assertOk()->streamedContent())
        ->all();
    $index = collect($message->attachments)->search(fn (array $attachment): bool => $attachment['filename'] === 'report.pdf');
    $download = $this->get(route('mailbox.attachments.download', [$mailbox, $message, $index]))->assertOk();

    expect($images)->toBe([
        'LOGO',
        'BANNER',
        'FOOTER',
    ])
        ->and($download->streamedContent())->toBe('PDF')
        ->and($remote->messageFetches)->toBe(1);
});

it('still checks access before serving a cached attachment or inline image', function (): void {
    [$mailbox, $message, $remote] = newsletter();
    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertOk();
    $contentId = inlineContentIds($message)[0];
    $other = mailbox([
        'email' => 'other@example.com',
    ]);

    $this->actingAs(user())
        ->get(route('mailbox.attachments.download', [$mailbox, $message, 0]))
        ->assertForbidden();
    $this->actingAs(member($other, AccessLevel::Manage))
        ->get(route('mailbox.attachments.download', [$other, $message, 0]))
        ->assertNotFound();
    $this->get(route('mailbox.inline', [$message, $contentId]))->assertForbidden();
    $this->get(URL::temporarySignedRoute('mailbox.inline', now()->subMinute(), [$message, $contentId]))->assertForbidden();
    $this->get(sprintf('%s0', app(InlineUrls::class)->for($message)($contentId)))->assertForbidden();

    expect($remote->messageFetches)->toBe(1);
});

it('marks an opened message read before the response and flags it on the server after it', function (): void {
    Bus::fake([FlagRemoteMessagesJob::class]);
    [$mailbox, $message, $remote] = newsletter();

    $this->actingAs(member($mailbox, AccessLevel::Write))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertOk();

    expect($message->refresh()->is_seen)->toBeTrue()
        ->and($remote->operations)->toBe([]);

    Bus::assertDispatchedAfterResponse(FlagRemoteMessagesJob::class, fn (FlagRemoteMessagesJob $job): bool => $job->folderId === $message->mailbox_folder_id
        && $job->uids === [1]
        && $job->flag === ImapFlag::Seen);
});

it('sets the seen flag on the server once the response is sent', function (): void {
    [$mailbox, $message, $remote] = newsletter();

    $this->actingAs(member($mailbox, AccessLevel::Write))
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertOk();

    expect($remote->message(1)?->flags())->toContain(ImapFlag::Seen->value);
});

it('shows the original message with every header as sandboxed plain text, or downloads it', function (): void {
    [$mailbox, $message, $remote] = newsletter();
    $user = member($mailbox, AccessLevel::Read);

    $this->actingAs($user)
        ->get(route('mailbox.messages.show', [$mailbox, $message]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('sourceUrl', route('mailbox.messages.source', [$mailbox, $message])));

    $shown = $this->get(route('mailbox.messages.source', [$mailbox, $message]))->assertOk();
    $download = $this->get(route('mailbox.messages.source', [$mailbox, $message, 'download' => 1]))->assertOk();

    expect($shown->getContent())->toContain('Subject: Newsletter')
        ->and($shown->getContent())->toContain('filename=report.pdf')
        ->and($shown->headers->get('Content-Type'))->toBe('text/plain; charset=utf-8')
        ->and($shown->headers->get('Content-Security-Policy'))->toBe("sandbox; default-src 'none'")
        ->and($shown->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($shown->headers->get('Content-Disposition'))->toBe('inline')
        ->and($download->headers->get('Content-Type'))->toBe('message/rfc822')
        ->and($download->headers->get('Content-Disposition'))->toBe(sprintf('attachment; filename="message-%d.eml"', $message->id))
        ->and($shown->getContent())->toEndWith($download->getContent())
        ->and($download->getContent())->toStartWith('From: sender@example.org')
        ->and($download->getContent())->not->toContain(__('vue-mailbox::mailbox.show_original_decoded'))
        ->and($remote->messageFetches)->toBe(1);
});

it('decodes the main headers above the source, so an encoded subject is readable', function (): void {
    $mailbox = mailbox();
    $message = storedMessage(folder($mailbox), 1);
    $raw = implode("\r\n", [
        'From: =?utf-8?Q?Ren=C3=A9e?= <renee@example.org>',
        'To: team@example.com',
        'Subject: =?utf-8?B?QWZzcHJhYWsgdsOzw7NyIDEyLTEy?=',
        ' =?utf-8?B?IChUcmVmcHVudCk=?=',
        'Date: Fri, 18 Dec 2026 10:00:00 +0100',
        'Received: from mx.example.org',
        '',
        'Hallo',
    ]);
    test()->connector->remote($mailbox)->folder('INBOX')->setMessages([new FakeMessage(1, [], $raw)]);

    $shown = $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.source', [$mailbox, $message]))
        ->assertOk()
        ->getContent();

    expect($shown)->toStartWith(implode("\n", [
        __('vue-mailbox::mailbox.show_original_decoded'),
        '',
        'Subject: Afspraak vóór 12-12 (Trefpunt)',
        'From: Renée <renee@example.org>',
        'To: team@example.com',
        'Date: Fri, 18 Dec 2026 10:00:00 +0100',
        '',
    ]))
        ->and($shown)->toContain(__('vue-mailbox::mailbox.show_original_raw')."\n")
        ->and($shown)->toContain('Subject: =?utf-8?B?QWZzcHJhYWsgdsOzw7NyIDEyLTEy?=')
        ->and($shown)->toEndWith('Hallo');
});

it('answers the in-app view with the gone message instead of a redirect when the original is gone', function (): void {
    [$mailbox, $message, $remote] = newsletter();
    $remote->setMessages([]);

    $response = $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.source', [$mailbox, $message]), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertStatus(410)
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'no-store, private');

    expect($response->getContent())->toBe(__('mailbox::mailbox.message_gone'))
        ->and(MailboxMessage::query()->find($message->id))->toBeNull();
});

it('sends the user back to the folder when the original is gone from the server', function (): void {
    [$mailbox, $message, $remote] = newsletter();
    $remote->setMessages([]);

    $this->actingAs(member($mailbox, AccessLevel::Read))
        ->get(route('mailbox.messages.source', [$mailbox, $message]))
        ->assertRedirect(route('mailbox.folders.show', [$mailbox, $message->mailbox_folder_id]))
        ->assertSessionHas('error');

    expect(MailboxMessage::query()->find($message->id))->toBeNull();
});
