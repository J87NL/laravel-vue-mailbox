# Attachment actions

An app can offer its own actions on the attachments of a message, such as "Opslaan in Documenten". The package has no
actions of its own: with the default empty `attachment_actions` config nothing changes for an app.

An action copies the attachment. The message and the attachment stay on the IMAP server: moving an attachment out of a
mail is impossible over IMAP, and a link to it would break once the core prunes the stored body.

## Registering an action

List the action classes in `config/vue-mailbox.php`:

```php
'attachment_actions' => [
    App\Domain\Mailbox\SaveAttachmentToDocuments::class,
],
```

Each class is resolved from the container, so its constructor can ask for dependencies, and must implement
`J87NL\VueMailbox\Contracts\AttachmentAction`. A class that does not implement it throws an `InvalidArgumentException`
when the message view or the action route resolves the list.

## The contract

| Method | Returns | Description |
|---|---|---|
| `key()` | `string` | Stable key the UI posts back, unique among the actions |
| `label()` | `string` | Button text and dialog title, for example "Opslaan in Documenten" |
| `targetLabel()` | `string` | Label of the target select in the dialog, for example "Map" |
| `authorize(Authenticatable $user, Mailbox $mailbox, MailboxMessage $message)` | `bool` | Whether this user may run the action on this message. Checked for the message view and again on every run |
| `targets(Authenticatable $user, Mailbox $mailbox)` | `list<array{value: string, label: string}>` | The choices of the target select, in order. The first is preselected |
| `handle(AttachmentFile $file, string $target)` | `string` | Runs the action and returns the success message. Throw `J87NL\VueMailbox\Exceptions\AttachmentActionFailed` with a message for the user when it cannot be done |
| `icon()` (optional) | `string` | Lucide icon name of the action's button, see [Icon](#icon) |

`J87NL\VueMailbox\Support\AttachmentFile` is a read-only value object with:

| Property | Type | Description |
|---|---|---|
| `contents` | `string` | The decoded attachment bytes |
| `filename` | `string` | The filename with path separators and control characters replaced by `-`, `attachment` when empty |
| `contentType` | `string` | The media type from the message, lower-cased and without parameters |
| `mailbox` | `Mailbox` | The mailbox of the message |
| `message` | `MailboxMessage` | The message the attachment belongs to |
| `user` | `Authenticatable` | The user who runs the action |

The content type comes from the sender. Check the contents yourself before you trust it, as you would for an upload.

```php
use Illuminate\Contracts\Auth\Authenticatable;
use J87NL\Mailbox\Models\Mailbox;
use J87NL\Mailbox\Models\MailboxMessage;
use J87NL\VueMailbox\Contracts\AttachmentAction;
use J87NL\VueMailbox\Exceptions\AttachmentActionFailed;
use J87NL\VueMailbox\Support\AttachmentFile;

class SaveAttachmentToArchive implements AttachmentAction
{
    public function key(): string
    {
        return 'archive';
    }

    public function label(): string
    {
        return __('archive.save');
    }

    public function targetLabel(): string
    {
        return __('archive.shelf');
    }

    public function authorize(Authenticatable $user, Mailbox $mailbox, MailboxMessage $message): bool
    {
        return $user->can('create', ArchivedFile::class);
    }

    public function targets(Authenticatable $user, Mailbox $mailbox): array
    {
        return Shelf::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Shelf $shelf): array => [
                'value' => (string) $shelf->id,
                'label' => $shelf->name,
            ])
            ->all();
    }

    public function handle(AttachmentFile $file, string $target): string
    {
        $stored = app(StoreArchivedFile::class)->store($file->contents, $file->filename, (int) $target, $file->user);

        if (! $stored) {
            throw new AttachmentActionFailed(__('archive.refused', ['name' => $file->filename]));
        }

        return __('archive.saved', ['name' => $file->filename]);
    }
}
```

## Icon

An action shows as an icon-only segment attached to the attachment's button. Name its icon with an optional `icon()`
method that returns a Lucide icon name. The method is not part of the interface, so an action without it keeps
working and gets `folder-input`.

```php
public function icon(): string
{
    return 'folder-plus';
}
```

The package ships a small set of icons, so the frontend does not pull in the whole icon library: `folder-input`,
`folder-plus`, `folder`, `save`, `archive`, `download`, `file-down`, `file-input`, `upload`, `inbox`, `paperclip` and
`share`. Another name, or an empty string, shows `folder-input` (`MAILBOX_DEFAULT_ACTION_ICON` from `@mailbox/icons`).

## In the message view

The message view gets the prop `attachmentActions`: the actions whose `authorize()` passes for the user, each with
`icon`, `key`, `label`, `target_label` and `targets`. Each attachment gets an `actions_url`
(`mailbox.attachments.actions`), `null` when no action is allowed. The default page joins an icon-only segment per
action to the right of each attachment's button, with the label as tooltip (`title`) and in its `aria-label` (see
[Attachments](pages/messages.md#attachments)), shows a text button per action in the
[preview](pages/messages.md#preview), and hides them when the list is empty. The button opens a dialog with the target
select; submitting it posts `action` and `target` to the `actions_url`.

`authorize()` and `targets()` run on every message view with at least one visible attachment, for each action, so
keep `targets()` to one query.

The route only asks `accessMailbox`, so readers of a mailbox may run an action too. An action that should need more,
such as `workInMailbox`, checks that in its own `authorize()`.

## The route

`POST {mailbox}/messages/{message}/attachments/{index}/actions` (`mailbox.attachments.actions`, `accessMailbox`):

- `action` is the key of a configured action, otherwise `404`;
- the action's `authorize()` must pass, otherwise `403`;
- `target` must be one of the `value`s of `targets()`, otherwise a validation error on `target`;
- an unknown attachment index, or a message that no longer exists on the server, answers `404`;
- it is limited to 30 requests per minute per user (`VueMailboxServiceProvider::ATTACHMENT_ACTIONS_LIMITER`);
- on success it redirects back with a `success` flash message (the string `handle()` returned), and when `handle()`
  throws `AttachmentActionFailed`, back with an `error` flash message (its message). Show both in your layout.
