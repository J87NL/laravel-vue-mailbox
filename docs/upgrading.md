# Upgrading

Run `composer update j87nl/laravel-vue-mailbox` and read the section for every version you skip. The
[changelog](https://github.com/J87NL/laravel-vue-mailbox/blob/main/CHANGELOG.md) lists every change.

## From 0.27.1 to 0.28.0

- Requires `tranquil-tools/laravel-vue-table-builder` ^1.35 for `draggableRows`. Update both packages together and
  rebuild the frontend:

  ```bash
  composer update tranquil-tools/laravel-vue-table-builder j87nl/laravel-vue-mailbox
  ```

- New prop `moveUrl` on `mailbox/Index` and new action `move_listed` on the existing `mailbox.messages.actions` route.
  An app with a published copy of `pages/Index.vue` takes `moveUrl`, `dragsMessages` and `moveDropped` from the
  package's copy, and passes `:draggable-rows="dragsMessages"` to `TableBuilder` and `:accepts-drop="dragsMessages"
  @drop="moveDropped"` to `FolderList`, or goes without dragging messages to a folder.
- No new translations.

## From 0.27.0 to 0.27.1

- Rebuild the frontend. An app with a published copy of `pages/Show.vue` takes the `source` menu item (now
  `onSelect: openSource`), the `<MessageSource>` dialog and its state (`sourceOpen`, `sourceGone`, `openSource`,
  `closeSource`) from the package's copy; the new tab of 0.27.0 does not open
  from a web app on a phone's home screen, and Safari downloaded the text as a `.eml`.
- New translations `show_original_download`, `show_original_failed`, `show_original_loading` and
  `show_original_truncated`; `show_original_hint`
  no longer mentions a new tab. Add them to published lang files.

## From 0.26.2 to 0.27.0

- Requires `j87nl/laravel-mailbox` ^0.19.6 for `FetchMessageBody::source()`. Update both packages together:

  ```bash
  composer update j87nl/laravel-mailbox j87nl/laravel-vue-mailbox
  ```

- New route `mailbox.messages.source` and prop `sourceUrl` on `mailbox/Inbox/Message`. Rebuild the frontend. An app
  with a published copy of `pages/Show.vue` adds the `sourceUrl` prop and the `source` menu item from the package's
  copy, or goes without "Origineel bekijken".
- New translations `show_original`, `show_original_hint`, `show_original_decoded` and `show_original_raw`: add them
  to published lang files.

## From 0.26.1 to 0.26.2

- Rebuild the frontend. An app with a published copy of `mailbox/Inbox/Message` (`pages/Show.vue`) moves the
  `data-mailbox-mobile-host-actions` block itself, from below the attachments to directly after the `</header>`
  (with `mb-4` instead of `mt-4`); otherwise its host actions stay below the message on a phone.

## From 0.26.0 to 0.26.1

- Allows `j87nl/laravel-mailbox` 0.19. Nothing to change: its new `sync.report_connection_failures_after_minutes`
  defaults to 30. Update both packages together:

  ```bash
  composer update j87nl/laravel-mailbox j87nl/laravel-vue-mailbox
  ```

## From 0.25 to 0.26: spam blocklist

- Requires `j87nl/laravel-mailbox` 0.18. Publish its migrations again and migrate, it adds `mailbox_spam_blocklist`
  (skipped when the table already exists):

  ```bash
  php artisan vendor:publish --tag=mailbox-migrations
  php artisan migrate
  ```

- Rebuild the frontend (`npm run build`). The mailbox list links to the new page "Blokkeerlijst spam"
  (`mailbox.settings.spam-blocklist.index`, page key `settings_spam_blocklist`). A published config without that key
  uses the default page. See [Spam blocklist](pages/settings.md#spam-blocklist).
- An app with a copied `Settings/Index.vue` keeps the old page without the link. Copy it again, or add a link on the
  new `spamBlocklistUrl` prop.
- An app that built a blocklist page of its own on the same table can drop it, together with its override of
  `settings_index` if that only added a link to it.

## From 0.24 to 0.25: remove the signature from one message

- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.
- The compose page has a "Handtekening weghalen" button that takes the signature out of the body and can put it back.
  New translations `signature_remove` and `signature_restore`. See
  [Removing the signature](pages/compose.md#removing-the-signature).
- An app with a copied `Compose.vue` keeps the old page. Copy it again to get the button.

## From 0.23 to 0.24: move a whole conversation

- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.
- Move in the message view of a conversation with more than one message asks "Alleen dit bericht" or "Hele
  conversatie" through the host's `mailboxChoice`, like Delete. See [Choices](frontend/components.md#choices).
- The new action `move_conversation` runs on the existing `mailbox.messages.actions` route. See
  [Message actions](pages/folders.md#message-actions).
- An app with a copied `MessageActions.vue` keeps moving only the open message. Copy it again to get the choice.

## From 0.22 to 0.23: grouped message toolbar with icons

- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.
- The message view's toolbar has three groups with an icon on every button. Toevoegen aan adresboek, Volledig scherm,
  the notifications toggle and "Daarna volgende openen" moved into a "⋯" menu. See
  [Toolbar](pages/messages.md#toolbar).
- A host that fills the `actions` slot sees its actions in the organising group, before the "⋯" menu.
- An app with a copied `Show.vue` or `MessageActions.vue` keeps the old row. Copy `Show.vue`, `MessageActions.vue`,
  `OverflowMenu.vue`, `MailboxIcon.vue`, `icons.ts` and `menu.ts` again to get the new toolbar.

## From 0.21 to 0.22: bulk action buttons and "Selecteer ongelezen"

- Needs `tranquil-tools/laravel-vue-table-builder` ^1.30, which brings `tranquil-tools/laravel-table-builder` ^1.16. Run
  `composer update tranquil-tools/laravel-table-builder tranquil-tools/laravel-vue-table-builder` (or pass `-W`) and
  rebuild the frontend (`npm run build`).
- The message actions are buttons on the bulk actions bar, and the bar has "Selecteer ongelezen". See
  [MessagesTable](tables.md#messagestable).
- Every button on the bar has an icon. `Index.vue` passes the table builder's `DEFAULT_ROW_ACTION_ICONS` as
  `rowActionIcons`, so nothing to register. An app with a copied `Index.vue` copies that prop too.
- An app with a copied `Index.vue` hides the bar on a phone by its `data-selected-count` now, not by its disabled
  buttons. Copy the page again, or copy `hasSelection()` and the bulk actions bar rules of its stylesheet.
- New translations `select_unread`, `selected_message`, `selected_messages`, `selected_contact` and `selected_contacts`
  (nl and en). Nothing to publish or migrate.

## From 0.21.0 to 0.21.1

- Allows `j87nl/laravel-mailbox` ^0.17, which can store a copy of the mail your app sends in the Sent folder
  (`copy_outgoing_mail`). Nothing changes in this package. See the laravel-mailbox docs, `sending.md`.

## From 0.20 to 0.21: attachment split buttons

- Each attachment is one split button with a file-type icon, and the attachment actions are icon-only segments
  attached to it. See [Attachments](pages/messages.md#attachments).
- Attachment actions may add an optional `icon()` method returning a Lucide icon name; without it they get
  `folder-input`. The `attachmentActions` prop has the new key `icon`. See [Icon](attachment-actions.md#icon).
- An app with a copied `Show.vue` keeps the separate buttons. Copy the page again, or render `AttachmentButton`.
- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.

## From 0.19 to 0.20: attachment preview and actions

- Images and PDFs open in a preview dialog on the message view (new route `mailbox.attachments.preview`). Each
  attachment has the new keys `index`, `preview_url` and `actions_url`. See [Preview](pages/messages.md#preview).
- New optional config key `attachment_actions` (default `[]`) and route `mailbox.attachments.actions`, for actions of
  the app on an attachment, such as saving it to a document library. See [Attachment actions](attachment-actions.md).
  Without actions configured nothing else changes.
- An app with a copied `Show.vue` keeps downloading every attachment. Copy the page again, or add
  `AttachmentPreview` and `AttachmentActionDialog` as the default page does.
- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.

## From 0.18 to 0.19: deleting folders

- Needs `j87nl/laravel-mailbox` ^0.16 for the `DeleteFolder` action. Run
  `composer update j87nl/laravel-mailbox j87nl/laravel-vue-mailbox`. Nothing to publish or migrate.
- New route `mailbox.folders.destroy` (`manageMailbox`) and new prop `folderDestroyUrl` on the folder page. An app with a
  copied `Index.vue` gets no delete button until it adds one, see [Deleting a folder](pages/folders.md#deleting-a-folder).
- On a phone the folder header is sticky and Vernieuwen is an icon button in it instead of a menu item. A copied
  `Index.vue` keeps the old header.
- Rebuild the frontend (`npm run build`).

## 0.18.1: access section in open mode

- In open mode the settings edit page passes the new prop `accessOpen` (`true`) and `accessForm` as `null`, and
  `mailbox.settings.access.store` refuses new access. See [Open mode](pages/settings.md#open-mode).
- An app with a copied `Settings/Edit` page that renders the access section only when `accessForm` is set hides the
  whole section in open mode. Copy the page again, or show the section on `accessTable`, the notice on `accessOpen`
  with `t('access_open')`, and the form on `accessForm`.
- Rebuild the frontend (`npm run build`). Nothing to publish or migrate.

## From 0.17 to 0.18: phone layout

- Rebuild the frontend (`npm run build`). Below 768 px the folder page, message view and compose page use the new
  phone layout; from 768 px up nothing changes. Tailwind must scan the package's `resources/js` (it already does when
  you followed the installation), because the pages use `max-md:` variants.
- An app with copied pages keeps its old layout. To adopt the phone layout, copy `Index.vue`, `Show.vue`,
  `Compose.vue`, `MessageActions.vue`, `FolderSheet.vue`, `FolderList.vue` and `OverflowMenu.vue` again, see
  [On a phone](pages/folders.md#on-a-phone).
- New optional config key `browser_notifications` (default `true`). Apps that send Web Push themselves set it to
  `false` and add their own entry with the [mailbox menu](frontend/components.md#mailbox-menu).
- Nothing to publish or migrate.

## From 0.16 to 0.17: bulk actions bar always visible

- Needs `tranquil-tools/laravel-vue-table-builder` ^1.20, which brings `tranquil-tools/laravel-table-builder` ^1.6. Run
  `composer update tranquil-tools/laravel-table-builder tranquil-tools/laravel-vue-table-builder` (or pass `-W`) and
  rebuild the frontend (`npm run build`).
- Nothing to publish or migrate.

## 0.16.1: core 0.15

- Also accepts `j87nl/laravel-mailbox` ^0.15, which keeps a spam verdict when a message moves to another folder. Run
  `composer update j87nl/laravel-mailbox`, publish the core migrations again and migrate.

## From 0.15 to 0.16: previous, next and open next after archiving

- Rebuild the frontend (`npm run build`). The message view gets "Vorige" and "Volgende", the J and K keys and the
  "Daarna volgende openen" checkbox next to Archive.
- An app with copied pages: `Show` gets the new props `previousUrl` and `nextUrl`. Show them as links and call
  `useMessageHotkeys()` from `@mailbox/hotkeys` for the keys, see [Components and helpers](frontend/components.md#message-hotkeys).
  A copied `MessageActions` sends `open_next: true` with `archive` when `useOpenNextAfterArchive()` from
  `@mailbox/archiveNext` is on.
- Nothing to publish or migrate. `open_next` is a new optional field of the existing `mailbox.messages.actions` route.

## From 0.14 to 0.15: delete a whole conversation

- Rebuild the frontend (`npm run build`). Delete in the message view of a conversation with more than one message
  asks "Alleen dit bericht" or "Hele conversatie" through the function the app provides under the Vue injection key
  `mailboxChoice`. Provide one, see [Components and helpers](frontend/components.md#choices). Without it Delete keeps
  removing only the open message.
- An app with copied pages: `Show` passes the new `conversationCount` prop (`conversation?.length ?? 0`) to both
  `MessageActions`. Nothing else changes for it.
- Nothing to publish or migrate. The new action `delete_conversation` runs on the existing `mailbox.messages.actions`
  route.

## 0.14.1: core 0.14

- Also accepts `j87nl/laravel-mailbox` ^0.14, which stores the mail server's spam verdict on each message. Run
  `composer update j87nl/laravel-mailbox`, publish the core migrations again and migrate.

## From 0.13 to 0.14: spam filter

- Needs `j87nl/laravel-mailbox` ^0.13, which adds the spam filter. Read its
  [upgrade notes](https://github.com/J87NL/laravel-mailbox/blob/main/docs/upgrading.md) and
  [spam filter docs](https://github.com/J87NL/laravel-mailbox/blob/main/docs/spam-filter.md). Publish the core
  migrations again and migrate, it adds the spam columns and `mailbox_spam_allowlist`:

  ```bash
  php artisan vendor:publish --tag=mailbox-migrations
  php artisan migrate
  ```

- The mailbox settings page shows the "Spamfilter" select of the core `MailboxForm`, `off` by default. Nothing changes
  for a mailbox until it is set to another mode and the app binds a classifier.
- Rebuild the frontend (`npm run build`). The settings page gets the "Vertrouwde afzenders" section, the message list
  and message page the spam badges, "Geen spam" on suggested messages and the "Voorstellen" filter.
- An app with copied pages: `Show` passes the new `spamSuggested` prop to `MessageActions` and shows the `spam` badge,
  and `Settings/Edit` adds the trusted senders section with `spamAllowlistTable` and `spamAllowlistForm` (see the
  default pages).
- The new routes `mailbox.settings.spam-allowlist.store` and `.destroy` need `manageMailbox`. An app that lists the
  package routes for its own permission sync adds them.

## From 0.12 to 0.13: Gmail All Mail

- Needs `j87nl/laravel-mailbox` ^0.12, which syncs Gmail's All Mail within `sync.initial_days`. Read its
  [upgrade notes](https://github.com/J87NL/laravel-mailbox/blob/main/docs/upgrading.md). All Mail no longer gets the
  "Niet gesynct" badge, shows its server unread count and offers "Oudere berichten ophalen".
- Nothing to publish or build.

## From 0.11 to 0.12: compact tables and contact row links

- Needs `tranquil-tools/laravel-vue-table-builder` ^1.14. Rebuild the frontend (`npm run build`) so the tables pick up
  the keyboard row links and the compact `px-3 py-2` cells.
- The contacts table has no Edit row action any more, a click on the row opens the contact. A page that overrides
  `mailbox/Contacts/Index` and reads that action from `table.rowActions` uses `table.rowLinks` instead.

## From 0.10 to 0.11: templates, spam and delete without confirmation

- Needs `j87nl/laravel-mailbox` ^0.11. Publish the core migrations again and migrate, it adds `mailbox_templates` and
  `mailboxes.confirm_delete`:

  ```bash
  php artisan vendor:publish --tag=mailbox-migrations
  php artisan migrate
  ```

- Rebuild the frontend (`npm run build`). `settings_template` is optional in a published config.
- **Behaviour change:** deleting messages no longer asks for confirmation unless the mailbox has "Bevestigen bij
  verwijderen" on. Existing mailboxes get it off. Turn it on per mailbox in its settings to keep the old behaviour.
- The message view and the message list get "Markeer als spam" and, in the junk folder, "Geen spam".
- Compose gets "Sjabloon kiezen" when the mailbox has templates, managed in the mailbox settings.
- An app with copied pages: `Show` passes the new `confirmDelete` and `folderRole` props to `MessageActions`,
  `Compose` adds the template select (see `pages/Compose.vue`), `Settings/Edit` adds the templates section, and a
  copied `MessageActions` checks `confirmDelete` before asking. Run `mailbox:install --pages` on a copy-free app to get
  the new `Settings/Template` page.

## From 0.9 to 0.10: older messages

- Needs `j87nl/laravel-mailbox` ^0.10. Publish the core migrations again and migrate, it adds
  `mailbox_folders.message_count`:

  ```bash
  php artisan vendor:publish --tag=mailbox-migrations
  php artisan migrate
  ```

- Rebuild the frontend (`npm run build`). No config change.
- The folder page gets an "Oudere berichten ophalen" button when the server holds more mail in the folder than is
  stored, for example mail from before `mailbox.sync.initial_days`. It shows after the next completed sync of the
  folder has filled `message_count`. See [Older messages](pages/folders.md#older-messages).
- An app with a copied `Index` page adds the `olderMessagesUrl` prop and a button that posts to it, see the default
  `pages/Index.vue`. A copied page that sets its own `only` on reloads adds `olderMessagesUrl` where the button
  should follow.

## From 0.9.2 to 0.9.3: core 0.9

- No migration, no config change and no frontend rebuild.
- Allows `j87nl/laravel-mailbox` 0.9. Core 0.9 marks its MCP tools as open world and adds `MailboxMcp::readTools()`;
  the UI is unchanged. An app that serves the core MCP tools should read the core's
  [Keep mail away from write tools](https://github.com/J87NL/laravel-mailbox/blob/main/docs/mcp.md#keep-mail-away-from-write-tools).

## From 0.9.1 to 0.9.2: managers of inactive mailboxes

- No migration, no config change and no frontend rebuild.
- Allows `j87nl/laravel-mailbox` 0.8. With it, a user with `Manage` on an inactive mailbox sees it in the settings
  list and can open its settings and set it active again, without `MAILBOX_ADMINS`. Its folders, messages and compose
  stay closed to everybody but admins. See [Inactive mailboxes](pages/settings.md#inactive-mailboxes).
- An app that defines `manageMailbox` itself only to let creators or managers into an inactive mailbox can drop it.

## From 0.8 to 0.9: menu gate and alias array

- No migration, no config change and no frontend rebuild.
- `mailbox.index` now also lets in users who pass `manageAnyMailbox` and sends them to the settings when they have no
  mailbox to open. When your app defines `manageMailboxes` itself, gate the menu item on `accessAnyMailbox` or
  `manageAnyMailbox`, see [Navigation](navigation.md#menu-gate). With only `MAILBOX_ADMINS` nothing changes.
- An app that registers the HugeRTE editor with a static import can switch to the lazy registration in
  [Installation](installation.md#4-install-the-compose-editor) to keep about 1 MB out of its main bundle.

## From 0.8.1 to 0.8.2: folders that are not synced

- Needs `j87nl/laravel-mailbox` ^0.5.3. Rebuild the frontend (`npm run build`). No migration, no config change.
- Hosts on the default pages get the muted folders and the notice without a change.
- An app with a copied `Index` page adds the `syncNotice` prop and shows it above the list, for example `<div v-if="syncNotice" role="note">{{ syncNotice }}</div>`. A copied folder list can use `folder.syncs`.

## From 0.8.0 to 0.8.1: notifications per mailbox

- Rebuild the frontend (`npm run build`). No migration, no config change.
- Users who had notifications on keep them for every mailbox they may read; the stored `on` turns into a per-mailbox
  choice on the first poll.
- An app with copied `Index` or `Show` pages passes the mailbox to the toggle: `<NotificationToggle
  :folder-id="folder?.id ?? null" :mailbox-id="mailbox.id" />` (folder page) or `<NotificationToggle
  :mailbox-id="mailbox.id" />` (message view). Without `mailbox-id` the toggle switches all mailboxes at once.

## From 0.7 to 0.8: browser notifications

- No migration and no config change. Rebuild the frontend (`npm run build`) so the toggle is bundled.
- Hosts on the default pages (`mailbox/Index`, `mailbox/Show`) get the toggle in the toolbar without a change.
- An app with copied `Index` or `Show` pages adds `<NotificationToggle :folder-id="folder?.id ?? null" />` (folder
  page) or `<NotificationToggle />` (message view) from `@mailbox/components/NotificationToggle.vue` to its toolbar.
- To keep notifications running on other pages of the app, add the toggle to that layout and the
  `ShareMailboxNavigation` middleware to its routes. See [Browser notifications](notifications.md).
- A strict `Content-Security-Policy` needs no change: the poll is a same-origin `fetch`.

## From 0.6 to 0.7: searching the access form

- Requires `j87nl/laravel-mailbox` ^0.5 and `tranquil-tools/laravel-vue-form-builder` ^1.13. Update them together:
  `composer update j87nl/laravel-mailbox j87nl/laravel-vue-mailbox 'tranquil-tools/*' -W`, then rebuild the frontend
  (`npm run build`) so the searchable select of the new form builder is bundled. No migration.
- The access form searches users and groups on the server (new route `mailbox.settings.accessors`) instead of sending
  all of them with the page. An app with a copied `Settings/Edit` page that renders `accessForm` with `<Form>` needs no
  change.
- An app that builds the core `AccessForm` itself passes the search url as second argument, see the core
  [changelog](https://github.com/J87NL/laravel-mailbox/blob/main/CHANGELOG.md). A custom `ResolvesAccessors` needs a
  `search()` method.

## From 0.5 to 0.6: conversations, navigation and full screen

- Requires `j87nl/laravel-mailbox` ^0.4, which adds the migration `add_conversations_to_mailbox_tables`. Publish and
  run it (`php artisan vendor:publish --tag=mailbox-migrations` adds only the new one, then `php artisan migrate`) and
  thread the stored messages once with `php artisan mailbox:threads`. The message table selects `thread_key`, so the
  folder page fails until the migration ran.
- The folder page no longer lists every mailbox above the folders. It shows a compact switcher instead, or nothing
  with `vue-mailbox.mailbox_switcher` set to `false`. List the mailboxes in your own menu with
  [`MailboxNavigation`](navigation.md).
- The attachment column is gone; a paperclip follows the subject. A saved column choice for `has_attachments` is
  ignored.
- The shared translations now also hold the package's own `vue-mailbox::mailbox` keys. An app with copied pages needs
  no change.
- An app with copied pages keeps its own message view and folder page; the new props (`refreshUrl`, `conversation`)
  are extra and can be ignored.

## From 0.5.0 to 0.5.1: empty state and confirmations

- `mailbox.index` no longer answers `404` when the user can open no active mailbox. Users with `manageAnyMailbox` are
  redirected to `mailbox.settings.index`, others get the new page `vue-mailbox.pages.empty` (default `mailbox/Empty`).
  An app that resolves `mailbox/` pages from `@mailbox/pages` needs no change. An app that copied the pages and has no
  `mailbox/` resolver branch points `empty` at a page of its own in `config/vue-mailbox.php` (`mailbox:install --pages`
  copies `Empty.vue` too), otherwise the empty state throws "page not found".
- The default pages ask for delete confirmations through the function the app provides under the Vue injection key
  `confirm` instead of `window.confirm`. Provide one (see [Components and helpers](frontend/components.md#confirmations)),
  or deletes in the message view, contact form and mailbox settings do nothing.

## From 0.4 to 0.5: the pages stay in the package

The pages now live in the package by default, like the pages of `j87nl/laravel-vue-cms`:

- The default page names start with `mailbox/` instead of `Mailbox/`: `mailbox/Index`, `mailbox/Show`,
  `mailbox/Compose`, `mailbox/Contacts/Index`, `mailbox/Contacts/Edit`, `mailbox/Settings/Index` and
  `mailbox/Settings/Edit`.
- The page files moved inside the package from `resources/js/pages/Mailbox/*` to `resources/js/pages/*`, so
  `mailbox/Contacts/Index` is `resources/js/pages/Contacts/Index.vue`. The components, `types.ts`, `translations.ts` and
  `ui.ts` did not move; `@mailbox/components/...`, `@mailbox/types`, `@mailbox/translations` and `@mailbox/ui` stay the
  same.
- `mailbox:install --pages` still copies the pages to `resources/js/pages/Mailbox` with the same file names as before,
  and now also points the page names in `config/vue-mailbox.php` at the copies.

What you do depends on how your app gets its pages today. Your published `config/vue-mailbox.php` decides which names
the controllers render: every key in its `pages` array wins, and only a key that is missing falls back to the new
`mailbox/...` default.

### Your app has its own copies of the pages

Your `config/vue-mailbox.php` names your copies (`Mailbox/Index`, or names of your own) and your resolver finds them in
`resources/js/pages`. **Nothing changes.** The controllers render the names from your config, the props are the same,
and your copies keep importing `@mailbox/components/...` and `@mailbox/types`, which did not move.

This holds as long as your `pages` array has all seven keys, as the one `mailbox:install` published does. A missing
key now renders the package page under its `mailbox/...` name, which your resolver does not know. `mailbox:install`
warns when `resources/js/pages/Mailbox/Index.vue` exists while the `index` page name starts with `mailbox/`, and when a
`Mailbox/...` page name has no file in `resources/js/pages`.

### Your app loaded `Mailbox/*` pages from the vendor directory

A resolver that mapped `Mailbox/Index` to `vendor/j87nl/laravel-vue-mailbox/resources/js/pages/Mailbox/Index.vue` no
longer finds the file. Switch to the package names:

1. In `config/vue-mailbox.php`, change every `Mailbox/...` page name to `mailbox/...`, or remove the `pages` key to use
   the defaults.
2. Load names that start with `mailbox/` from `@mailbox/pages`, as shown in
   [Installation](installation.md#3-load-the-pages-from-the-package).
3. Let Tailwind scan `vendor/j87nl/laravel-vue-mailbox/resources/js` (the whole folder, `ui.ts` included).
4. Run `npm run build`.

### Your app has no `config/vue-mailbox.php`, or no `pages` in it

The controllers now render `mailbox/...`. If you have copies in `resources/js/pages/Mailbox`, they are no longer used
and the page fails to load until you act. Add the resolver branch from
[Installation](installation.md#3-load-the-pages-from-the-package), or run `php artisan mailbox:install --pages` to copy
the pages. Without a published config it publishes one that names the copies. A published config without `pages`
stays as it is: add the seven keys with their `Mailbox/...` names to it yourself (`mailbox:install` warns until you do).

Tests that assert a package page with `->component('mailbox/Index')` pass `false` as the second argument, see
[Testing](testing.md).

### Going back from copies to the package pages

Compare your copies with the package pages first, and keep only the pages you really changed. For every page you drop,
delete the file in `resources/js/pages/Mailbox` and set its key in `config/vue-mailbox.php` back to the `mailbox/...`
default. Add the resolver branch once.

## From 0.3 to 0.4

`mailbox.settings.index` needs the ability `manageAnyMailbox` (`manageMailboxes`, or `manageMailbox` on at least one
mailbox). Show the settings link in your menu with `@can('manageAnyMailbox')`. An app that already shows it only for
`manageMailboxes` needs no change.
