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
            // The page reads the source with fetch, which would follow a redirect to the folder page silently.
            return $request->ajax()
                ? response(__('mailbox::mailbox.message_gone'), 410, [
                    'Cache-Control' => 'no-store, private',
                    'Content-Type' => 'text/plain; charset=utf-8',
                    'X-Content-Type-Options' => 'nosniff',
                ])
                : $loader->backToFolder($message);
        }

        $download = $request->boolean('download');

        return response($download ? $source : $this->withDecodedHeaders($source), 200, [
            'Cache-Control' => 'no-store, private',
            // No file name when shown: with one, Safari offers the text as a .eml download instead of showing it.
            'Content-Disposition' => $download ? sprintf('attachment; filename="message-%d.eml"', $message->id) : 'inline',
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

        $divider = str_repeat('-', 40);
        $lines = array_map(fn (array $header): string => sprintf('%s: %s', ...$header), $headers);

        return implode("\n", [
            __('vue-mailbox::mailbox.show_original_decoded'),
            '',
            ...$lines,
            '',
            $divider,
            __('vue-mailbox::mailbox.show_original_raw'),
            $divider,
            '',
            '',
        ]).$source;
    }
}
