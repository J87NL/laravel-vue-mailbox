<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Contracts\AttachmentAction;
use J87NL\VueMailbox\Exceptions\AttachmentActionFailed;
use J87NL\VueMailbox\Support\AttachmentActions;
use J87NL\VueMailbox\Support\AttachmentFile;
use J87NL\VueMailbox\Support\AttachmentMedia;
use J87NL\VueMailbox\Support\MessageBodyLoader;

class AttachmentActionController extends Controller
{
    public function __invoke(
        Request $request,
        Mailbox $mailbox,
        MailboxMessage $message,
        int $index,
        AttachmentActions $actions,
        MessageBodyLoader $loader,
    ): RedirectResponse {
        $user = $request->user();
        $action = $actions->find($request->string('action')->toString());

        abort_if(is_null($user), 403);
        abort_if(is_null($action), 404);
        abort_unless($action->authorize($user, $mailbox, $message), 403);

        $target = $this->target($request, $action, $user, $mailbox);
        $attachment = $loader->attachment($message->load('folder'), $index);

        abort_if(is_null($attachment), 404);

        $file = new AttachmentFile(
            contents: $attachment->contents(),
            filename: AttachmentMedia::filename($attachment),
            contentType: AttachmentMedia::type($attachment->contentType()),
            mailbox: $mailbox,
            message: $message,
            user: $user,
        );

        try {
            $result = $action->handle($file, $target);
        } catch (AttachmentActionFailed $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $result);
    }

    private function target(Request $request, AttachmentAction $action, Authenticatable $user, Mailbox $mailbox): string
    {
        $targets = array_column($action->targets($user, $mailbox), 'value');

        $data = $request->validate([
            'target' => [
                'required',
                'string',
                Rule::in($targets),
            ],
        ], [], [
            'target' => $action->targetLabel(),
        ]);

        return $data['target'];
    }
}
