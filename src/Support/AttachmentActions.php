<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Contracts\AttachmentAction;

class AttachmentActions
{
    /**
     * @var array<string, AttachmentAction>|null
     */
    private ?array $actions = null;

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @return array<string, AttachmentAction>
     */
    public function all(): array
    {
        return $this->actions ??= $this->resolve();
    }

    public function find(string $key): ?AttachmentAction
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @return array<string, AttachmentAction>
     */
    public function allowed(?Authenticatable $user, Mailbox $mailbox, MailboxMessage $message): array
    {
        if (is_null($user)) {
            return [];
        }

        return array_filter(
            $this->all(),
            fn (AttachmentAction $action): bool => $action->authorize($user, $mailbox, $message),
        );
    }

    /**
     * @return array<string, AttachmentAction>
     */
    private function resolve(): array
    {
        $actions = [];

        foreach ((array) config('vue-mailbox.attachment_actions', []) as $class) {
            $action = $this->container->make($class);

            if (! $action instanceof AttachmentAction) {
                throw new InvalidArgumentException(sprintf('%s must implement %s.', $class, AttachmentAction::class));
            }

            $actions[$action->key()] = $action;
        }

        return $actions;
    }
}
