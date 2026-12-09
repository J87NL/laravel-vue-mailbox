<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use J87NL\Mailbox\Enums\AccessLevel;
use J87NL\Mailbox\Enums\SpamBlocklistType;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxSpamBlocklistRule;
use J87NL\VueMailbox\Tests\Support\User;

beforeEach(function (): void {
    $this->mailbox = mailbox();
    $this->manager = member($this->mailbox, AccessLevel::Manage);
    $this->otherMailbox = mailbox(['email' => 'other@example.com', 'name' => 'Other']);
});

function blocklistAdmin(): User
{
    config()->set('mailbox.access.admins', ['admin@example.com']);

    return user(['email' => 'admin@example.com']);
}

function storedBlocklistRule(?Mailbox $mailbox, SpamBlocklistType $type, string $pattern): MailboxSpamBlocklistRule
{
    return MailboxSpamBlocklistRule::query()
        ->create([
            'mailbox_id' => $mailbox?->id,
            'pattern' => $pattern,
            'type' => $type,
        ]);
}

/**
 * @param  array<string, string>  $attributes
 * @return array<string, string>
 */
function blocklistInput(Mailbox|string $mailbox, array $attributes = []): array
{
    return [
        'mailbox_id' => $mailbox instanceof Mailbox ? (string) $mailbox->id : $mailbox,
        'pattern' => 'new@spam.example',
        'type' => 'sender',
        ...$attributes,
    ];
}

it('lists the rules of the mailboxes a manager manages and the global rules', function (): void {
    storedBlocklistRule($this->mailbox, SpamBlocklistType::Sender, 'own@spam.example');
    storedBlocklistRule(null, SpamBlocklistType::Domain, 'global-spam.example');
    storedBlocklistRule($this->otherMailbox, SpamBlocklistType::Sender, 'hidden@spam.example');

    $this->actingAs($this->manager)
        ->get(route('mailbox.settings.spam-blocklist.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('mailbox/Settings/SpamBlocklist')
            ->where('form', null))
        ->assertSee('own@spam.example')
        ->assertSee('global-spam.example')
        ->assertDontSee('hidden@spam.example');
});

it('links the blocklist from the settings index', function (): void {
    $this->actingAs($this->manager)
        ->get(route('mailbox.settings.index'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('spamBlocklistUrl', route('mailbox.settings.spam-blocklist.index')));
});

it('keeps someone who manages no mailbox out of the blocklist', function (): void {
    $reader = member($this->mailbox, AccessLevel::Write);
    $rule = storedBlocklistRule($this->mailbox, SpamBlocklistType::Sender, 'own@spam.example');

    $this->actingAs($reader)->get(route('mailbox.settings.spam-blocklist.index'))->assertForbidden();
    $this->actingAs($reader)->get(route('mailbox.settings.spam-blocklist.index', ['create' => 1]))->assertForbidden();
    $this->actingAs($reader)->post(route('mailbox.settings.spam-blocklist.store'), blocklistInput($this->mailbox))->assertForbidden();
    $this->actingAs($reader)->put(route('mailbox.settings.spam-blocklist.update', $rule), blocklistInput($this->mailbox))->assertForbidden();
    $this->actingAs($reader)->delete(route('mailbox.settings.spam-blocklist.destroy', $rule))->assertForbidden();

    expect($rule->refresh()->pattern)->toBe('own@spam.example');
});

it('opens the add form with only the mailboxes the user manages', function (): void {
    $this->actingAs($this->manager)
        ->get(route('mailbox.settings.spam-blocklist.index', ['create' => 1]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('form.action', route('mailbox.settings.spam-blocklist.store'))
            ->where('closeUrl', route('mailbox.settings.spam-blocklist.index')))
        ->assertSee('Team')
        ->assertDontSee('Other');
});

it('adds a rule for a managed mailbox with its author and returns to the list with its query', function (): void {
    $this->actingAs($this->manager)
        ->from(route('mailbox.settings.spam-blocklist.index', ['create' => 1, 'search' => 'spam']))
        ->post(route('mailbox.settings.spam-blocklist.store'), blocklistInput($this->mailbox, [
            'pattern' => '  .Edu.BR ',
            'type' => 'domain',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('mailbox.settings.spam-blocklist.index', ['search' => 'spam']));

    $rule = MailboxSpamBlocklistRule::query()
        ->sole();

    expect($rule->mailbox_id)->toBe($this->mailbox->id)
        ->and($rule->type)->toBe(SpamBlocklistType::Domain)
        ->and($rule->pattern)->toBe('edu.br')
        ->and((int) $rule->created_by)->toBe($this->manager->id);
});

it('refuses a rule for a mailbox the user does not manage or for all mailboxes', function (string $target): void {
    $this->actingAs($this->manager)
        ->post(route('mailbox.settings.spam-blocklist.store'), blocklistInput($target === 'other' ? $this->otherMailbox : 'all'))
        ->assertSessionHasErrors('mailbox_id');

    expect(MailboxSpamBlocklistRule::query()->count())->toBe(0);
})->with([
    'other mailbox' => ['other'],
    'all mailboxes' => ['all'],
]);

it('lets a mailbox admin add and remove a global rule', function (): void {
    $admin = blocklistAdmin();

    $this->actingAs($admin)
        ->post(route('mailbox.settings.spam-blocklist.store'), blocklistInput('all', [
            'pattern' => 'Casino Bonus',
            'type' => 'subject',
        ]))
        ->assertSessionHasNoErrors();

    $rule = MailboxSpamBlocklistRule::query()
        ->sole();

    expect($rule->mailbox_id)->toBeNull()
        ->and($rule->pattern)->toBe('casino bonus');

    $this->actingAs($admin)
        ->delete(route('mailbox.settings.spam-blocklist.destroy', $rule))
        ->assertRedirect(route('mailbox.settings.spam-blocklist.index'));

    expect(MailboxSpamBlocklistRule::query()->count())->toBe(0);
});

it('lets a manager edit and remove a rule of their own mailbox', function (): void {
    $rule = storedBlocklistRule($this->mailbox, SpamBlocklistType::Sender, 'old@spam.example');

    $this->actingAs($this->manager)
        ->get(route('mailbox.settings.spam-blocklist.index', ['edit' => $rule->id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('form.action', route('mailbox.settings.spam-blocklist.update', $rule))
            ->where('destroyUrl', route('mailbox.settings.spam-blocklist.destroy', $rule)));

    $this->actingAs($this->manager)
        ->put(route('mailbox.settings.spam-blocklist.update', $rule), blocklistInput($this->mailbox))
        ->assertSessionHasNoErrors();

    expect($rule->refresh()->pattern)->toBe('new@spam.example');

    $this->actingAs($this->manager)
        ->put(route('mailbox.settings.spam-blocklist.update', $rule), blocklistInput($this->mailbox))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->manager)
        ->delete(route('mailbox.settings.spam-blocklist.destroy', $rule))
        ->assertRedirect();

    expect(MailboxSpamBlocklistRule::query()->count())->toBe(0);
});

it('keeps a manager away from a global rule and a rule of another mailbox', function (?string $scope): void {
    $rule = storedBlocklistRule($scope === 'other' ? $this->otherMailbox : null, SpamBlocklistType::Sender, 'old@spam.example');

    $this->actingAs($this->manager)->get(route('mailbox.settings.spam-blocklist.index', ['edit' => $rule->id]))->assertForbidden();
    $this->actingAs($this->manager)->put(route('mailbox.settings.spam-blocklist.update', $rule), blocklistInput($this->mailbox))->assertForbidden();
    $this->actingAs($this->manager)->delete(route('mailbox.settings.spam-blocklist.destroy', $rule))->assertForbidden();

    expect($rule->refresh()->pattern)->toBe('old@spam.example');
})->with([
    'global rule' => [null],
    'other mailbox' => ['other'],
]);

it('only offers edit and delete on the rules the user may change', function (): void {
    storedBlocklistRule($this->mailbox, SpamBlocklistType::Sender, 'own@spam.example');
    storedBlocklistRule(null, SpamBlocklistType::Sender, 'global@spam.example');

    $this->actingAs($this->manager)
        ->get(route('mailbox.settings.spam-blocklist.index'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('table.rowActions', fn ($actions): bool => collect($actions)->map(fn ($row): int => count($row))->sort()->values()->all() === [0, 2]));
});
