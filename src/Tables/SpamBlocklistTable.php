<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Tables;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use J87NL\Mailbox\Enums\SpamBlocklistType;
use J87NL\Mailbox\Models\MailboxSpamBlocklistRule;
use J87NL\Mailbox\Spam\SpamBlocklistRules;
use J87NL\Mailbox\Support\DisplayTime;
use J87NL\VueMailbox\Http\Controllers\Settings\SpamBlocklistController;
use TranquilTools\TableBuilder\TableBuilder;

final class SpamBlocklistTable extends MailboxTable
{
    public function authorize(Request $request): bool
    {
        $user = $request->user();

        if (is_null($user)) {
            return false;
        }

        return Gate::forUser($user)->allows('manageAnyMailbox');
    }

    /**
     * @return Builder<MailboxSpamBlocklistRule>
     */
    public function for(): Builder
    {
        return app(SpamBlocklistRules::class)
            ->visibleTo($this->user())
            ->with([
                'creator',
                'mailbox',
            ]);
    }

    public function configure(TableBuilder $table): void
    {
        $routes = config('vue-mailbox.routes.name');

        $table
            ->name('spam_blocklist')
            ->defaultSort('pattern')
            ->withGlobalSearch(columns: [
                'pattern',
            ])
            ->callbackFilter(
                key: 'mailbox',
                options: $this->mailboxFilterOptions(),
                callback: fn (Builder $query, mixed $value): Builder => $this->filterMailbox($query, $value),
                label: __('mailbox::mailbox.spam_blocklist_mailbox'),
            )
            ->selectFilter(key: 'type', options: SpamBlocklistType::options(), label: __('mailbox::mailbox.spam_blocklist_type'))
            ->column('pattern', __('mailbox::mailbox.spam_blocklist_pattern'), canBeHidden: false, sortable: true, highlight: true)
            ->column('type', __('mailbox::mailbox.spam_blocklist_type'), sortable: true, as: fn (mixed $value, MailboxSpamBlocklistRule $rule): string => $rule->type->label())
            ->column('mailbox_id', __('mailbox::mailbox.spam_blocklist_mailbox'), as: fn (mixed $value, MailboxSpamBlocklistRule $rule): string => $rule->mailboxLabel())
            ->column('created_by', __('vue-mailbox::mailbox.spam_blocklist_created_by'), as: fn (mixed $value, MailboxSpamBlocklistRule $rule): string => $this->creatorLabel($rule))
            ->column('created_at', __('vue-mailbox::mailbox.spam_blocklist_created_at'), sortable: true, as: fn (mixed $value, MailboxSpamBlocklistRule $rule): string => DisplayTime::format($rule->created_at, 'd-m-Y H:i'))
            ->rowAction(
                __('vue-mailbox::mailbox.spam_blocklist_edit'),
                url: fn (MailboxSpamBlocklistRule $rule): string => route($routes.'settings.spam-blocklist.index', [
                    ...request()->except(SpamBlocklistController::MODAL_PARAMETERS),
                    SpamBlocklistController::EDIT_PARAMETER => $rule->id,
                ]),
                visible: fn (MailboxSpamBlocklistRule $rule): bool => Gate::allows('manageSpamBlocklistRule', $rule),
                key: 'edit',
                preserveState: true,
                preserveScroll: true,
            )
            ->rowAction(
                __('mailbox::mailbox.delete'),
                url: fn (MailboxSpamBlocklistRule $rule): string => route($routes.'settings.spam-blocklist.destroy', $rule),
                method: 'delete',
                confirm: __('vue-mailbox::mailbox.spam_blocklist_delete_confirm'),
                variant: 'destructive',
                visible: fn (MailboxSpamBlocklistRule $rule): bool => Gate::allows('manageSpamBlocklistRule', $rule),
                key: 'destroy',
            )
            ->emptyState(title: __('vue-mailbox::mailbox.spam_blocklist_empty'))
            ->paginate(50);
    }

    /**
     * @return array<int|string, string>
     */
    private function mailboxFilterOptions(): array
    {
        return [
            MailboxSpamBlocklistRule::ALL_MAILBOXES => __('mailbox::mailbox.spam_blocklist_all_mailboxes'),
        ] + collect(app(SpamBlocklistRules::class)->mailboxOptions($this->user()))
            ->except(MailboxSpamBlocklistRule::ALL_MAILBOXES)
            ->all();
    }

    /**
     * @param  Builder<MailboxSpamBlocklistRule>  $query
     * @return Builder<MailboxSpamBlocklistRule>
     */
    private function filterMailbox(Builder $query, mixed $value): Builder
    {
        if ($value === MailboxSpamBlocklistRule::ALL_MAILBOXES) {
            return $query->whereNull('mailbox_id');
        }

        $mailboxId = filter_var($value, FILTER_VALIDATE_INT);

        if ($mailboxId === false) {
            return $query;
        }

        return $query->where('mailbox_id', $mailboxId);
    }

    private function creatorLabel(MailboxSpamBlocklistRule $rule): string
    {
        $label = data_get($rule->creator, config('mailbox.access.user_label', 'name'));

        return is_string($label) && $label !== '' ? $label : '—';
    }

    private function user(): Authenticatable
    {
        $user = auth()->user();

        abort_if(is_null($user), 403);

        return $user;
    }
}
