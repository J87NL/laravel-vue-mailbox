# J87 Laravel Vue Mailbox

Vue 3 / Inertia UI for [`j87nl/laravel-mailbox`](https://github.com/J87NL/laravel-mailbox): folder list, message list (TableBuilder), message view in a sandboxed iframe, compose/reply/forward (FormBuilder) and mailbox settings with access management, the trusted senders and the blocklist of the spam filter. The tables use compact cells and rows that open with a click or with Tab and Enter, see [Tables](docs/tables.md).

## Requirements

- PHP 8.4+, Laravel with Inertia (v2 or v3) and Vue 3
- `tranquil-tools/laravel-vue-form-builder` and `tranquil-tools/laravel-vue-table-builder` ^1.35, with their `@form-builder` and `@table-builder` Vite aliases

## Installation

```bash
composer require j87nl/laravel-vue-mailbox:^0.27 -W
php artisan mailbox:install
php artisan migrate
```

Name the version and pass `-W`: with older `tranquil-tools/*` packages locked, a plain `composer require` silently installs an old 0.1.x release instead of updating them. See [Installation](docs/installation.md#1-install-via-composer).

`mailbox:install` publishes the core and Vue config and the migrations, and adds the `@mailbox` Vite alias (`./vendor/j87nl/laravel-vue-mailbox/resources/js`, in an object or array form of `resolve.alias`) and the `@mailbox/*` tsconfig path. Running it again changes nothing that is already there.

### Pages

The Vue pages stay in the package, like those of `j87nl/laravel-vue-cms`. The controllers render them by name, and every default name starts with `mailbox/` (`mailbox/Index`, `mailbox/Show`, `mailbox/Compose`, `mailbox/Contacts/Index`, `mailbox/Contacts/Edit`, `mailbox/Settings/Index`, `mailbox/Settings/Edit`); the rest of the name is the path below the package's `resources/js/pages`. The package registers no Inertia resolver, so let your app's resolver load those names from `@mailbox/pages`:

```ts
// resources/js/app.ts
type PageModule = { default: DefineComponent };

const appPages = import.meta.glob<PageModule>('./pages/**/*.vue');
const mailboxPages = import.meta.glob<PageModule>('@mailbox/pages/**/*.vue');

function findPage(pages: Record<string, () => Promise<PageModule>>, name: string) {
    const key = Object.keys(pages).find((path) => path.endsWith(`/pages/${name}.vue`));

    return key === undefined ? undefined : pages[key];
}

resolve: async (name) => {
    const page = name.startsWith('mailbox/')
        ? findPage(mailboxPages, name.slice('mailbox/'.length))
        : appPages[`./pages/${name}.vue`];

    if (page === undefined) {
        throw new Error(`Page not found: ${name}`);
    }

    return (await page()).default;
},
```

The pages set no layout: wrap them in yours in the resolver (`page.layout ??= Layout`). An app on `resolvePageComponent()` with `./Pages` keeps it for its own pages and only adds the `mailbox/` branch, see [Installation](docs/installation.md#3-load-the-pages-from-the-package). Provide a confirmation dialog under the key `confirm`, or deleting a contact, template or mailbox (and a message, when the mailbox asks for confirmation) does nothing. An app on the `@inertiajs/vite` plugin without a `resolve` of its own adds this one (the plugin then leaves it alone), and an app with SSR uses the same resolver in `resources/js/ssr.ts`.

To replace one page, point its key in `config/vue-mailbox.php` (`vue-mailbox.pages.*`) at a page of your own. To copy every page into your app instead, run `php artisan mailbox:install --pages`: it copies them to `resources/js/pages/Mailbox` and points the default names in `config/vue-mailbox.php` at the copies (`Mailbox/Index`, ...). See [Installation](docs/installation.md), [Customizing pages](docs/frontend/customizing-pages.md) and, when you update from 0.4, [Upgrading](docs/upgrading.md).

The compose editor defaults to HugeRTE:

```bash
npm install hugerte @hugerte/hugerte-vue
```

```ts
import { registerWysiwygEditor } from '@form-builder/wysiwyg/registry'
import { defineAsyncComponent } from 'vue'

registerWysiwygEditor(
    'hugerte',
    defineAsyncComponent(async () => {
        const editor = await import('@form-builder/wysiwyg/HugeRteEditor.vue')

        await Promise.all([
            import('hugerte/plugins/autolink'),
            import('hugerte/plugins/link'),
            import('hugerte/plugins/lists'),
        ])

        return editor
    }),
)
```

Loading it lazily keeps about 1 MB out of the main bundle. The plugins are imported after the editor because they need `globalThis.hugerte`.

The pages use plain Tailwind utility classes and no host UI kit. Let Tailwind scan the package so those classes are generated, e.g. in Tailwind 4:

```css
@source '../../vendor/j87nl/laravel-vue-mailbox/resources/js';
```

Then follow the core package README for admins, the sync schedule, the queue worker and the configuration keys (`MAILBOX_DISPLAY_TIMEZONE`, `MAILBOX_CONNECTION_TIMEOUT`, …).

## Pages and props

The default pages read their texts from the Inertia prop `vue_mailbox_translations` (the core `mailbox::mailbox` file, nl and en) through `useMailboxTranslations()` from `@mailbox/translations`. The empty state texts come from this package's own `vue-mailbox::mailbox` file (nl and en) and arrive as props. Deletes ask for confirmation (messages only when the mailbox has "Bevestigen bij verwijderen" on) through the function the host provides under the Vue injection key `confirm` (`app.provide('confirm', (message) => Promise<boolean>)`), never `window.confirm`; without it they do nothing. Delete and Move in the message view of a conversation with more than one message ask "Alleen dit bericht" or "Hele conversatie" through the function under the key `mailboxChoice` (`app.provide('mailboxChoice', (options) => Promise<string | null>)`, see [Choices](docs/frontend/components.md#choices)); without it Delete and Move act on the open message only. The prop is shared only on the mailbox routes; a host page outside them that needs it adds the `J87NL\VueMailbox\Http\Middleware\ShareMailboxTranslations` middleware.

| Page (`vue-mailbox.pages.*`) | Props |
|---|---|
| `mailbox/Index` | `composeUrl`, `contactsUrl`, `folder` (`id`, `label`, `name`, `role`, `syncs`) or null, `folderDestroyUrl`, `folderForm`, `folders`, `mailbox`, `mailboxes`, `moveUrl`, `olderMessagesUrl`, `refreshUrl`, `settingsUrl`, `syncNotice`, `syncing`, `table` |
| `mailbox/Show` | `actionsUrl`, `attachmentActions`, `attachments`, `backUrl`, `composeUrl`, `contactUrl`, `conversation`, `folders`, `hasRemoteImages`, `history`, `html`, `imageOrigin`, `mailbox`, `message`, `remoteImages`, `spam`, `spamSuggested` |
| `mailbox/Compose` | `backUrl`, `folders`, `form`, `mailbox`, `mode` |
| `mailbox/Contacts/Index` | `backUrl`, `createUrl`, `folders`, `mailbox`, `table` |
| `mailbox/Contacts/Edit` | `backUrl`, `destroyUrl`, `form`, `mailbox`, `title` |
| `mailbox/Empty` | `hint`, `title` |
| `mailbox/Settings/Index` | `createUrl`, `spamBlocklistUrl`, `table` |
| `mailbox/Settings/Edit` | unchanged |
| `mailbox/Settings/SpamBlocklist` | `backUrl`, `closeUrl`, `createUrl`, `destroyUrl`, `form`, `formTitle`, `table` |

The spam blocklist page (`mailbox.settings.spam-blocklist.index`, linked from the mailbox list, `manageAnyMailbox`) manages the core blocklist: rules for an exact sender, a domain with its subdomains, or text in the subject, per mailbox or for every mailbox. New mail that matches gets spam score `1.0` without the classifier; the trusted senders still win. Add and edit open in a dialog whose state is in the URL (`?create=1`, `?edit={rule}`), delete asks the host's `confirm`. Edit and delete need the core `manageSpamBlocklistRule` ability. See `docs/pages/settings.md#spam-blocklist`.

Reply, reply all and forward put the original HTML in the compose body (Gmail-style header or "On … wrote:" blockquote). Its inline images use signed inline URLs with `data-mailbox-cid`; keep that attribute in your editor (the default HugeRTE options do). Inline SVG images are served with a locked-down CSP. After sending a reply or forward the app returns to the folder of the original message. A "Handtekening weghalen" button takes the mailbox signature out of a single message and can put it back, see [Removing the signature](docs/pages/compose.md#removing-the-signature).

The message table polls every `vue-mailbox.poll_seconds` (30); pass `:only="['table', 'folders']"` to `TableBuilder` so a tick reloads only the table and the folder counts. Unread rows get `font-semibold` from the server, and a paperclip follows the subject of a message with attachments. A message the core spam filter marked gets a "Mogelijk spam" or "Door filter naar spam" badge, in the list and on the message page, and a suggested one offers "Geen spam". The "Voorstellen" filter lists the suggested messages. The Refresh button queues a sync of the folder (`mailbox.folders.refresh`). When the server holds more mail in the folder than is stored (for example from before the core's `sync.initial_days`), an "Oudere berichten ophalen" button queues the core `FetchOlderMessagesJob` (`mailbox.folders.older`) and reloads the list a few seconds later. With the core `conversation_view` setting of a mailbox on, the list shows one row per conversation and the message view lists the conversation.

The message view groups its toolbar into navigation, replying and organising, with an icon on every button and the rarely used items in a "⋯" menu. It has "Vorige" and "Volgende" buttons and the Gmail keys J (next) and K (previous), which step through the list the message was opened from with its search, filters and sort. With "Daarna volgende openen" on (stored per browser), Archive opens the next message instead of returning to the list. See `docs/pages/messages.md#previous-and-next`.

The folder page shows only the folders of the open mailbox, with a compact mailbox switcher when the user has several (`vue-mailbox.mailbox_switcher`, default `true`). To list every mailbox in the host menu, use `J87NL\VueMailbox\Support\MailboxNavigation::for($user)` or the `ShareMailboxNavigation` middleware, which shares it as the `mailboxNavigation` prop (`id`, `name`, `email`, `unseen`, `url`, `active_path`); see `docs/navigation.md`.

Folders the core does not sync (by default Gmail's Important and Starred; All Mail syncs since core 0.12) have `syncs: false`: the folder list mutes them with a "Niet gesynct" badge and the folder page shows `syncNotice` above the list.

Browser notifications: the folder page and the message view have a "Meldingen aanzetten voor deze mailbox" toggle, so notifications are switched per mailbox (stored per browser). Once the user turns it on (the browser asks for permission then, never on load), the open tab polls `mailbox.notifications` every `poll_seconds` and shows a notification per new unread inbox message of the mailboxes that have notifications on and the user may read (one "N nieuwe berichten" notification above three). Clicking it opens the message. No service worker: it only works while a tab of the app is open. See `docs/notifications.md`.

Attachments: images (GIF, JPEG, PNG, WebP, SVG) and PDFs open in a preview dialog with Download and Close (`mailbox.attachments.preview`, inline with `nosniff`, other types `404`); other types download. An app can add its own actions per attachment, such as saving a copy to a document library, by listing classes that implement `J87NL\VueMailbox\Contracts\AttachmentAction` in `vue-mailbox.attachment_actions` (default none); see `docs/attachment-actions.md`. Each attachment is one split button: a file-type icon with the filename, and an icon-only segment per action with the action label as tooltip; an action class can name its icon with an optional `icon()` method.

From `md` up the message view fills the viewport (on a phone the message is as tall as its content); it has a "Volledig scherm" item in its "⋯" menu that opens the message, with its actions, in a package-owned dialog (Esc or Close closes it). It needs no dialog component of the host; the host's `confirm` dialog must sit above `z-40`. "Origineel bekijken" in the same menu shows the message with every header as plain text in a dialog (`mailbox.messages.source`); see `docs/pages/messages.md#show-original`.

## Routes

All routes live under `config('vue-mailbox.routes.prefix')` (default `/mailbox`) with the `web` and `auth` middleware. Menu links: `route('mailbox.index')` (show it with `@canany(['accessAnyMailbox', 'manageAnyMailbox'])`; without an open mailbox it redirects users who pass `manageAnyMailbox` to the settings and shows others the `mailbox/Empty` page) and `route('mailbox.settings.index')` (show it with `@can('manageAnyMailbox')`). Every route except the signed inline image route is gated with the core abilities (`accessAnyMailbox`, `accessMailbox`, `workInMailbox`, `manageMailbox`, `manageMailboxes`) or `manageAnyMailbox`, which this package defines unless the app already has it: `manageMailboxes`, or `manageMailbox` on at least one mailbox. The pages hide controls the user cannot use.

| Route | Ability |
|---|---|
| `mailbox.notifications` `GET notifications?after=` (new unread inbox messages, JSON, throttled) | `accessAnyMailbox`, then `accessMailbox` per message |
| `mailbox.contacts.index` `GET {mailbox}/contacts` | `accessMailbox` |
| `mailbox.contacts.create`, `.store`, `.edit`, `.update`, `.destroy` | `workInMailbox` |
| `mailbox.messages.contact` `POST {mailbox}/messages/{message}/contact` (add the sender to the address book) | `workInMailbox` |
| `mailbox.addresses` `GET {mailbox}/addresses?q=` (recipient suggestions, JSON) | `workInMailbox` |

## Development

The core package comes from Packagist (`j87nl/laravel-mailbox`). To work against a local checkout of the core, add a path repository temporarily and do not commit it:

```bash
composer config repositories.core path ../laravel-mailbox
composer require j87nl/laravel-mailbox:@dev
# when done
git checkout composer.json && composer update j87nl/laravel-mailbox
```

```bash
composer install
composer test
composer analyse
composer format
```

The icons in `resources/js/icons.ts` come from [Lucide](https://lucide.dev) (ISC license, Copyright (c) Lucide Contributors).
