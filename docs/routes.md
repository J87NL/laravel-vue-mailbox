# Routes and authorization

The routes are registered by the package. They live under `config('vue-mailbox.routes.prefix')` (default `/mailbox`)
and their names start with `config('vue-mailbox.routes.name')` (default `mailbox.`). The tables below use the defaults.

## Abilities

Every route except the signed inline image route checks a Gate ability. The core package defines
`accessAnyMailbox`, `accessMailbox` (read), `workInMailbox` (write), `manageMailbox` (manage) and `manageMailboxes`
(admin). This package adds `manageAnyMailbox` for the settings list: it passes with `manageMailboxes`, or with
`manageMailbox` on at least one mailbox. Like the core abilities it is only defined when your app has not defined it
itself, and it follows your own `manageMailboxes` and `manageMailbox` definitions. With core 0.8 a manager of an
inactive mailbox passes `manageMailbox` and the settings routes on it, but not the read and write routes, see
[Inactive mailboxes](pages/settings.md#inactive-mailboxes). What each level means, and how the access mode, admins and access rows decide who passes, is
documented in the core [access control](https://github.com/J87NL/laravel-mailbox/blob/main/docs/access.md) docs. The
tables below show which route needs which ability.

The pages hide controls the user cannot use. The controllers pass `null` for a URL the user is not allowed to call,
for example `composeUrl` for a reader.

## Menu links

```blade
@canany(['accessAnyMailbox', 'manageAnyMailbox'])
    <a href="{{ route('mailbox.index') }}">Mailbox</a>
@endcanany

@can('manageAnyMailbox')
    <a href="{{ route('mailbox.settings.index') }}">Mailbox settings</a>
@endcan
```

In a Vue page with an ability helper, use `$canAny(['accessAnyMailbox', 'manageAnyMailbox'])` and
`$can('manageAnyMailbox')` in the same way. `manageAnyMailbox` in the first gate lets a user who passes an app-defined
`manageMailboxes` without any mailbox reach the settings, see [Navigation](navigation.md#menu-gate).

## Mailbox routes

All routes below run behind `config('vue-mailbox.routes.middleware')` (default `web`, `auth`). In this group the
`{mailbox}` parameter only matches numbers. Nested models (`{folder}`, `{message}`, `{contact}`, `{template}`) are scoped to the
mailbox, so a message of another mailbox answers `404`.

| Method | URI | Name | Ability |
|---|---|---|---|
| GET | `/` | `mailbox.index` | `accessAnyMailbox` or `manageAnyMailbox` (checked in the controller) |
| GET | `notifications?after=` | `mailbox.notifications` | `accessAnyMailbox`, `throttle:vue-mailbox-notifications` |
| GET | `{mailbox}/folders/{folder?}` | `mailbox.folders.show` | `accessMailbox` |
| POST | `{mailbox}/folders/{folder}/refresh` | `mailbox.folders.refresh` | `accessMailbox`, `throttle:vue-mailbox-refresh` |
| POST | `{mailbox}/folders/{folder}/older` | `mailbox.folders.older` | `accessMailbox`, `throttle:vue-mailbox-refresh` |
| GET | `{mailbox}/messages/{message}` | `mailbox.messages.show` | `accessMailbox` |
| GET | `{mailbox}/messages/{message}/source` | `mailbox.messages.source` | `accessMailbox` |
| GET | `{mailbox}/messages/{message}/attachments/{index}` | `mailbox.attachments.download` | `accessMailbox` |
| GET | `{mailbox}/messages/{message}/attachments/{index}/preview` | `mailbox.attachments.preview` | `accessMailbox` |
| POST | `{mailbox}/messages/{message}/attachments/{index}/actions` | `mailbox.attachments.actions` | `accessMailbox`, then the action's own `authorize()`, `throttle:vue-mailbox-attachment-actions`, see [Attachment actions](attachment-actions.md) |
| GET | `{mailbox}/contacts` | `mailbox.contacts.index` | `accessMailbox` |
| POST | `{mailbox}/folders` | `mailbox.folders.store` | `workInMailbox` |
| DELETE | `{mailbox}/folders/{folder}` | `mailbox.folders.destroy` | `manageMailbox` |
| POST | `{mailbox}/messages/actions` | `mailbox.messages.actions` | `workInMailbox` |
| GET | `{mailbox}/compose` | `mailbox.compose.create` | `workInMailbox` |
| POST | `{mailbox}/compose` | `mailbox.compose.store` | `workInMailbox` |
| GET | `{mailbox}/addresses` | `mailbox.addresses` | `workInMailbox` |
| GET | `{mailbox}/templates/{template}/render` | `mailbox.templates.render` | `workInMailbox` |
| GET | `{mailbox}/contacts/create` | `mailbox.contacts.create` | `workInMailbox` |
| POST | `{mailbox}/contacts` | `mailbox.contacts.store` | `workInMailbox` |
| GET | `{mailbox}/contacts/{contact}/edit` | `mailbox.contacts.edit` | `workInMailbox` |
| PUT | `{mailbox}/contacts/{contact}` | `mailbox.contacts.update` | `workInMailbox` |
| DELETE | `{mailbox}/contacts/{contact}` | `mailbox.contacts.destroy` | `workInMailbox` |
| POST | `{mailbox}/messages/{message}/contact` | `mailbox.messages.contact` | `workInMailbox` |

`mailbox.messages.show` fetches the body on first open and marks the message read for a user with `workInMailbox`. The
row and the unread count change right away; the `\Seen` flag is set on the server after the response (core
`MarkMessages::readInBackground()`), so opening does not wait for IMAP. The attachment download, the preview, the attachment actions and the inline route
read the raw message the core cached on that first fetch (core `cache.raw_hours`), after the same checks as always.

`mailbox.notifications` returns, as JSON, the new unread inbox messages since the `after` cursor, only from the mailboxes the user passes `accessMailbox` for (narrowed to the optional `mailboxes[]` ids), limited to 60 requests per minute per user (`VueMailboxServiceProvider::NOTIFICATIONS_LIMITER`). See [Browser notifications](notifications.md).

`mailbox.addresses` takes the search text as the `q` query parameter, see
[Address suggestions](pages/compose.md#address-suggestions).

`mailbox.index` redirects to the first active mailbox the user can open, sorted by name. When there is none, it redirects a user with `manageAnyMailbox` to `mailbox.settings.index`, and renders the `vue-mailbox.pages.empty` page (default `mailbox/Empty`) for anyone else instead of answering `404`.

## Settings routes

| Method | URI | Name | Ability |
|---|---|---|---|
| GET | `settings` | `mailbox.settings.index` | `manageAnyMailbox` |
| GET | `settings/create` | `mailbox.settings.create` | `manageMailboxes` |
| POST | `settings` | `mailbox.settings.store` | `manageMailboxes` |
| GET | `settings/spam-blocklist` | `mailbox.settings.spam-blocklist.index` | `manageAnyMailbox`; `?edit=` also `manageSpamBlocklistRule` |
| POST | `settings/spam-blocklist` | `mailbox.settings.spam-blocklist.store` | `manageAnyMailbox`, the mailbox must be one the user manages |
| PUT | `settings/spam-blocklist/{rule}` | `mailbox.settings.spam-blocklist.update` | `manageAnyMailbox` and `manageSpamBlocklistRule` |
| DELETE | `settings/spam-blocklist/{rule}` | `mailbox.settings.spam-blocklist.destroy` | `manageAnyMailbox` and `manageSpamBlocklistRule` |
| DELETE | `settings/{mailbox}` | `mailbox.settings.destroy` | `manageMailboxes` and `manageMailbox` |
| GET | `settings/{mailbox}` | `mailbox.settings.edit` | `manageMailbox` |
| PUT | `settings/{mailbox}` | `mailbox.settings.update` | `manageMailbox` |
| GET | `settings/{mailbox}/accessors` | `mailbox.settings.accessors` | `manageMailbox`, throttled |
| POST | `settings/{mailbox}/access` | `mailbox.settings.access.store` | `manageMailbox` |
| DELETE | `settings/{mailbox}/access/{access}` | `mailbox.settings.access.destroy` | `manageMailbox` |
| GET | `settings/{mailbox}/templates/create` | `mailbox.settings.templates.create` | `manageMailbox` |
| POST | `settings/{mailbox}/templates` | `mailbox.settings.templates.store` | `manageMailbox` |
| GET | `settings/{mailbox}/templates/{template}` | `mailbox.settings.templates.edit` | `manageMailbox` |
| PUT | `settings/{mailbox}/templates/{template}` | `mailbox.settings.templates.update` | `manageMailbox` |
| DELETE | `settings/{mailbox}/templates/{template}` | `mailbox.settings.templates.destroy` | `manageMailbox` |
| POST | `settings/{mailbox}/spam-allowlist` | `mailbox.settings.spam-allowlist.store` | `manageMailbox` |
| DELETE | `settings/{mailbox}/spam-allowlist/{entry}` | `mailbox.settings.spam-allowlist.destroy` | `manageMailbox` |

`mailbox.settings.accessors` is the search behind the access form, limited to 60 requests per minute per user
(`VueMailboxServiceProvider::ACCESSOR_SEARCH_LIMITER`).

`mailbox.settings.index` needs `manageAnyMailbox`; other users get a 403. Its table only lists the mailboxes the user
can manage. See
[Mailbox settings](pages/settings.md).

## Inline image route

| Method | URI | Name | Middleware |
|---|---|---|---|
| GET | `inline/{message}/{cid}` | `mailbox.inline` | `web`, `signed` |

This route does not use the configured middleware and checks no ability. It only answers a valid, unexpired signature.
See [Inline images](inline-images.md).

## Translations middleware

Every route above also runs `J87NL\VueMailbox\Http\Middleware\ShareMailboxTranslations`. See
[Translations](frontend/translations.md).
