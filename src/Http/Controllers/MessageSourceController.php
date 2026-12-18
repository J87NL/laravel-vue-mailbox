<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Support\MessageBodyLoader;
use J87NL\VueMailbox\Support\MessageSourceHeaders;
use Symfony\Component\HttpFoundation\Response;

/**
 * The message as the server keeps it, every header included, so a user can check what the sender actually wrote.
 * Always plain text in a sandbox: the source is the sender's content and is never rendered.
 */
class MessageSourceController extends Controller
{
    public function __invoke(Request $request, Mailbox $mailbox, MailboxMessage $message, MessageBodyLoader $loader): Response|RedirectResponse
    {
        $source = $loader->source($message->load('folder'));

        if (is_null($source)) {
            return $loader->backToFolder($message);
        }

        $download = $request->boolean('download');

        return response($download ? $source : $this->withDecodedHeaders($source), 200, [
            'Cache-Control' => 'no-store, private',
            'Content-Disposition' => sprintf('%s; filename="message-%d.eml"', $download ? 'attachment' : 'inline', $message->id),
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'Content-Type' => $download ? 'message/rfc822' : 'text/plain; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The decoded summary first, then the source unchanged below a divider, so encoded headers stay checkable.
     */
    private function withDecodedHeaders(string $source): string
    {
        $headers = MessageSourceHeaders::decoded($source);

        if ($headers === []) {
            return $source;
        }

        $lines = array_map(fn (string $name, string $value): string => sprintf('%s: %s', $name, $value), array_keys($headers), $headers);

        return implode("\n", [
            __('vue-mailbox::mailbox.show_original_decoded'),
            '',
            ...$lines,
            '',
            str_repeat('-', 72),
            __('vue-mailbox::mailbox.show_original_raw'),
            str_repeat('-', 72),
            '',
            $source,
        ]);
    }
}
