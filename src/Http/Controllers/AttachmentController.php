<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers;

use DirectoryTree\ImapEngine\Attachment;
use Illuminate\Routing\Controller;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Support\AttachmentMedia;
use J87NL\VueMailbox\Support\MessageBodyLoader;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Mailbox $mailbox, MailboxMessage $message, int $index, MessageBodyLoader $loader): StreamedResponse
    {
        $attachment = $loader->attachment($message->load('folder'), $index);

        abort_if(is_null($attachment), 404);

        return $this->stream($attachment, 'attachment', 'application/octet-stream');
    }

    public function preview(Mailbox $mailbox, MailboxMessage $message, int $index, MessageBodyLoader $loader): Response
    {
        $attachment = $loader->attachment($message->load('folder'), $index);

        abort_if(is_null($attachment), 404);
        abort_unless(AttachmentMedia::isPreviewable($attachment->contentType()), 404);

        return $this->inlineResponse($attachment);
    }

    public function inline(MailboxMessage $message, string $cid, MessageBodyLoader $loader): Response
    {
        $attachment = $loader->inlineAttachment($message->load('folder'), $cid);

        abort_if(is_null($attachment), 404);
        abort_unless(AttachmentMedia::isImage($attachment->contentType()), 404);

        return $this->inlineResponse($attachment);
    }

    private function inlineResponse(Attachment $attachment): Response
    {
        $type = AttachmentMedia::type($attachment->contentType());

        $response = $this->stream($attachment, 'inline', $type)->setPrivate()->setMaxAge(3600);

        if ($type === AttachmentMedia::SVG) {
            $response->headers->set('Content-Security-Policy', AttachmentMedia::SVG_POLICY);
        }

        if ($type === AttachmentMedia::PDF) {
            $response->headers->set('Content-Security-Policy', AttachmentMedia::PDF_POLICY);
        }

        return $response;
    }

    private function stream(Attachment $attachment, string $disposition, string $contentType): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($attachment): void {
                echo $attachment->contents();
            },
            AttachmentMedia::filename($attachment),
            [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposition,
        );
    }
}
