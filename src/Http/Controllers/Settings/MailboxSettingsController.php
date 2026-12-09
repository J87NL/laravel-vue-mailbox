<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers\Settings;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use J87NL\Mailbox\Actions\GrantAccess;
use J87NL\Mailbox\Actions\SaveMailbox;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Forms\AccessForm;
use J87NL\Mailbox\Forms\MailboxForm;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\VueMailbox\Forms\SpamAllowlistForm;
use J87NL\VueMailbox\Tables\MailboxAccessTable;
use J87NL\VueMailbox\Tables\MailboxesTable;
use J87NL\VueMailbox\Tables\MailboxTemplatesTable;
use J87NL\VueMailbox\Tables\SpamAllowlistTable;
use Throwable;

class MailboxSettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render(config('vue-mailbox.pages.settings_index'), [
            'createUrl' => Gate::allows('manageMailboxes') ? route($this->routes().'settings.create') : null,
            'spamBlocklistUrl' => Gate::allows('manageAnyMailbox') ? route($this->routes().'settings.spam-blocklist.index') : null,
            'table' => MailboxesTable::build(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render(config('vue-mailbox.pages.settings_edit'), [
            'accessForm' => null,
            'accessOpen' => false,
            'accessTable' => null,
            'backUrl' => route($this->routes().'settings.index'),
            'destroyUrl' => null,
            'form' => MailboxForm::make(route($this->routes().'settings.store')),
            'spamAllowlistForm' => null,
            'spamAllowlistTable' => null,
            'templateCreateUrl' => null,
            'templatesTable' => null,
            'title' => __('mailbox::mailbox.new_mailbox'),
        ]);
    }

    public function store(Request $request, SaveMailbox $save, GrantAccess $grant): RedirectResponse
    {
        $data = (new MailboxForm(''))->validate($request);

        $user = $request->user();

        $mailbox = $save->handle(null, $data, $user);

        if ($user instanceof Model && Gate::denies('manageMailbox', $mailbox)) {
            $this->grantCreator($grant, $mailbox, $user);
        }

        return redirect()
            ->route($this->routes().'settings.edit', $mailbox)
            ->with('success', __('mailbox::mailbox.saved'));
    }

    public function edit(Mailbox $mailbox): Response
    {
        $accessOpen = config('mailbox.access.mode') === 'open';

        return Inertia::render(config('vue-mailbox.pages.settings_edit'), [
            'accessForm' => $accessOpen ? null : AccessForm::make(
                route($this->routes().'settings.access.store', $mailbox),
                route($this->routes().'settings.accessors', $mailbox),
            ),
            'accessOpen' => $accessOpen,
            'accessTable' => MailboxAccessTable::build($mailbox),
            'backUrl' => route($this->routes().'settings.index'),
            'destroyUrl' => Gate::allows('manageMailboxes') ? route($this->routes().'settings.destroy', $mailbox) : null,
            'form' => MailboxForm::make(route($this->routes().'settings.update', $mailbox), $mailbox),
            'spamAllowlistForm' => SpamAllowlistForm::make(route($this->routes().'settings.spam-allowlist.store', $mailbox)),
            'spamAllowlistTable' => SpamAllowlistTable::build($mailbox),
            'templateCreateUrl' => route($this->routes().'settings.templates.create', $mailbox),
            'templatesTable' => MailboxTemplatesTable::build($mailbox),
            'title' => $mailbox->name,
        ]);
    }

    public function update(Request $request, Mailbox $mailbox, SaveMailbox $save): RedirectResponse
    {
        $data = (new MailboxForm('', $mailbox))->validate($request);

        $save->handle($mailbox, $data, $request->user());

        return back()->with('success', __('mailbox::mailbox.saved'));
    }

    public function destroy(Mailbox $mailbox): RedirectResponse
    {
        $mailbox->delete();

        return redirect()->route($this->routes().'settings.index');
    }

    private function grantCreator(GrantAccess $grant, Mailbox $mailbox, Authenticatable&Model $user): void
    {
        try {
            $grant->handle($mailbox, $user->getMorphClass(), $user->getKey(), AccessLevel::Manage, $user);
        } catch (Throwable $exception) {
            $mailbox->delete();

            throw $exception;
        }
    }

    private function routes(): string
    {
        return config('vue-mailbox.routes.name');
    }
}
