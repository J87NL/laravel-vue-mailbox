<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Http\Controllers\Settings;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use J87NL\Mailbox\Forms\SpamBlocklistRuleForm;
use J87NL\Mailbox\Models\MailboxSpamBlocklistRule;
use J87NL\Mailbox\Spam\SpamBlocklistRules;
use J87NL\VueMailbox\Tables\SpamBlocklistTable;
use TranquilTools\FormBuilder\FormConfig;

class SpamBlocklistController extends Controller
{
    public const string CREATE_PARAMETER = 'create';

    public const string EDIT_PARAMETER = 'edit';

    public const array MODAL_PARAMETERS = [
        self::CREATE_PARAMETER,
        self::EDIT_PARAMETER,
    ];

    public function __construct(
        private readonly SpamBlocklistRules $rules,
    ) {}

    public function index(Request $request): Response
    {
        $rule = $this->ruleToEdit($request);
        $query = $request->except(self::MODAL_PARAMETERS);

        return Inertia::render(config('vue-mailbox.pages.settings_spam_blocklist'), [
            'backUrl' => route($this->routes().'settings.index'),
            'closeUrl' => route($this->routes().'settings.spam-blocklist.index', $query),
            'createUrl' => route($this->routes().'settings.spam-blocklist.index', [
                ...$query,
                self::CREATE_PARAMETER => 1,
            ]),
            'destroyUrl' => is_null($rule) ? null : route($this->routes().'settings.spam-blocklist.destroy', $rule),
            'form' => $this->form($request, $rule),
            'formTitle' => __(is_null($rule) ? 'vue-mailbox::mailbox.spam_blocklist_add_title' : 'vue-mailbox::mailbox.spam_blocklist_edit_title'),
            'table' => SpamBlocklistTable::build(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $this->rules->save(new MailboxSpamBlocklistRule, $this->validated($request, $user, null), $user);

        return $this->backToIndex(__('vue-mailbox::mailbox.spam_blocklist_added'));
    }

    public function update(Request $request, MailboxSpamBlocklistRule $rule): RedirectResponse
    {
        Gate::authorize('manageSpamBlocklistRule', $rule);

        $user = $this->user($request);

        $this->rules->save($rule, $this->validated($request, $user, $rule), $user);

        return $this->backToIndex(__('vue-mailbox::mailbox.spam_blocklist_saved'));
    }

    public function destroy(MailboxSpamBlocklistRule $rule): RedirectResponse
    {
        Gate::authorize('manageSpamBlocklistRule', $rule);

        $rule->delete();

        return $this->backToIndex(__('vue-mailbox::mailbox.spam_blocklist_deleted'));
    }

    private function ruleToEdit(Request $request): ?MailboxSpamBlocklistRule
    {
        $id = filter_var($request->query(self::EDIT_PARAMETER), FILTER_VALIDATE_INT);

        if ($id === false) {
            return null;
        }

        $rule = MailboxSpamBlocklistRule::query()
            ->findOrFail($id);

        Gate::authorize('manageSpamBlocklistRule', $rule);

        return $rule;
    }

    private function form(Request $request, ?MailboxSpamBlocklistRule $rule): ?FormConfig
    {
        if (! is_null($rule)) {
            return SpamBlocklistRuleForm::make(
                route($this->routes().'settings.spam-blocklist.update', $rule),
                $this->rules->mailboxOptions($this->user($request)),
                $rule,
            );
        }

        if (! $request->boolean(self::CREATE_PARAMETER)) {
            return null;
        }

        return SpamBlocklistRuleForm::make(
            route($this->routes().'settings.spam-blocklist.store'),
            $this->rules->mailboxOptions($this->user($request)),
        );
    }

    /**
     * @return array{mailbox_id: string, type: string, pattern: string}
     */
    private function validated(Request $request, Authenticatable $user, ?MailboxSpamBlocklistRule $rule): array
    {
        /** @var array{mailbox_id: string, type: string, pattern: string} $validated */
        $validated = (new SpamBlocklistRuleForm('', $this->rules->mailboxOptions($user), $rule))->validate($request);

        return $validated;
    }

    private function backToIndex(string $message): RedirectResponse
    {
        return redirect()
            ->to($this->indexUrl())
            ->with('success', $message);
    }

    private function indexUrl(): string
    {
        $index = route($this->routes().'settings.spam-blocklist.index');
        $previous = url()->previous();

        if (parse_url($previous, PHP_URL_PATH) !== parse_url($index, PHP_URL_PATH)) {
            return $index;
        }

        parse_str((string) parse_url($previous, PHP_URL_QUERY), $query);

        return route($this->routes().'settings.spam-blocklist.index', collect($query)->except(self::MODAL_PARAMETERS)->all());
    }

    private function user(Request $request): Authenticatable
    {
        $user = $request->user();

        abort_if(is_null($user), 403);

        return $user;
    }

    private function routes(): string
    {
        return config('vue-mailbox.routes.name');
    }
}
