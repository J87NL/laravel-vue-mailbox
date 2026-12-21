# Folders and message list

Route `mailbox.folders.show` (`GET {mailbox}/folders/{folder?}`) renders the `vue-mailbox.pages.index` page, default
`mailbox/Index`. It shows the folders of the mailbox and the messages of one folder.

## Opening a mailbox

`mailbox.index` redirects to the first active mailbox the user can open, sorted by name. It answers `403` without the
`accessAnyMailbox` ability. When the user can open no active mailbox:

- a user with `manageAnyMailbox` is redirected to `mailbox.settings.index`, to set one up;
- anyone else gets the `vue-mailbox.pages.empty` page, default `mailbox/Empty`, instead of a `404`. It shows "No mailbox
  has been set up for you yet" and asks the user to contact an administrator.

### Empty state props

| Prop | Type | Description |
|---|---|---|
| `hint` | `string` | Translated `vue-mailbox::mailbox.no_mailbox_hint` |
| `title` | `string` | Translated `vue-mailbox::mailbox.no_mailbox_title` |

Without a `{folder}`, the page opens the folder with the inbox role. When the mailbox has no inbox yet, the controller
fetches the folder list from the server once and tries again. If there is still no inbox, it queues a
[`SyncMailboxJob`](https://github.com/J87NL/laravel-mailbox/blob/main/docs/sync.md) and renders the page with `folder`
and `table` set to `null` and a `syncing` message, instead of answering `404`.

When the opened folder was not synced in the last 60 seconds, the controller queues a `SyncFolderJob` for it. The page
renders the messages already stored; the table picks up new mail on its next poll.

## Folders that are not synced

The core does not sync folders with a special use in `mailbox.sync.skip_special_use`, by default `\Important` and
`\Flagged` (Gmail's Important and Starred; since core 0.12 Gmail's All Mail syncs, unless `\All` is added), see the core's
[Skipped folders](https://github.com/J87NL/laravel-mailbox/blob/main/docs/sync.md#skipped-folders)). They stay in the
list and can be opened, but only show messages cached before, and their unread count is 0.

- Every entry of `folders` and the `folder` prop has `syncs`: `false` for such a folder.
- `syncNotice` is the translated `vue-mailbox::mailbox.not_synced_hint` for such a folder, `null` otherwise. The default
  page shows it above the list.
- `FolderList` mutes the folder, adds a "Niet gesynct" badge (`not_synced`) and shows the hint as tooltip.

## Refreshing

The folder view refreshes itself: the message table reloads every `vue-mailbox.poll_seconds` seconds while the tab is
visible (the TableBuilder pauses while the tab is hidden), and every reload of the page queues a folder sync when the
folder was not synced in the last 60 seconds. The default page reloads `table` and `folders` on each poll, so the unread
counts in the folder list follow.

The Refresh button posts to `mailbox.folders.refresh` (`POST {mailbox}/folders/{folder}/refresh`, `accessMailbox`,
at most 12 a minute per user through the package's own rate limiter `vue-mailbox-refresh`,
`VueMailboxServiceProvider::REFRESH_LIMITER`, so it shares no counter with other throttled routes). A host
changes the limit by defining the limiter again in a service provider's `boot()`, which runs after the package's:

```php
RateLimiter::for('vue-mailbox-refresh', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()->id));
``` It queues a `SyncFolderJob` for the folder whether or not it was synced recently and
returns to the folder. With a `sync` queue the new mail shows right away; with a queue worker it shows on the next poll.
The core job is unique per folder for 120 seconds, so repeated clicks do not stack syncs.

## Older messages

The core sync only goes back `mailbox.sync.initial_days` (90) days on the first sync of a folder. When the server holds
more messages in the open folder than are stored (the core's `message_count`, filled by the sync from the folder
status, against the stored rows) and the core has not marked the folder `older_exhausted`, `olderMessagesUrl` holds the `mailbox.folders.older` URL and the default page shows
an "Oudere berichten ophalen" button (`fetch_older`, `ui.button`) in the toolbar. A folder that is not synced never
offers it.

The button posts to `mailbox.folders.older` (`POST {mailbox}/folders/{folder}/older`, `accessMailbox`, the same
`vue-mailbox-refresh` limiter as Refresh, so both count towards one limit). It queues the core
`FetchOlderMessagesJob` for the folder and returns to the folder. The job stores the next `mailbox.sync.older_batch_size`
(100) older messages, newest first, without browser notifications, and waits for a running sync of the folder. See
the core's [Older messages](https://github.com/J87NL/laravel-mailbox/blob/main/docs/sync.md#older-messages).

A folder that is not selectable, not synced or `older_exhausted` answers the route with `404` and queues nothing.

While the job runs the button reads "Bezig met ophalen…" (`fetching_older`) and is disabled. After a successful post
the page reloads `table`, `folders` and `olderMessagesUrl` every five seconds, at most four times, and stops as soon as
the table total or `olderMessagesUrl` changes. A failed post, or opening another folder, ends the pending state; the button disappears once everything is stored or the core
marked the folder `older_exhausted` (nothing older on the server, also when only messages flagged `\Deleted` are left),
and otherwise fetches the next batch on the next click.

## Notifications

The toolbar has a toggle for browser notifications on new mail in this mailbox while the app is open. A new message in the folder on
screen gets no notification while the tab is visible and has focus. See [Browser notifications](../notifications.md).

## Props

| Prop | Type | Description |
|---|---|---|
| `composeUrl` | `string \| null` | Compose URL, `null` without `workInMailbox` |
| `contactsUrl` | `string` | Address book URL |
| `folder` | `object \| null` | `id`, `label`, `name`, `role`, `syncs` of the open folder, `null` while syncing |
| `folderDestroyUrl` | `string \| null` | `mailbox.folders.destroy` URL of the open folder when it can be deleted (role `custom`, no messages, no subfolders) and the user has `manageMailbox`, otherwise `null`, see [Deleting a folder](#deleting-a-folder) |
| `folderForm` | `FormSchema \| null` | Form to add a folder, `null` without `workInMailbox` |
| `folders` | `MailboxFolder[]` | Selectable folders of the mailbox, see below |
| `mailbox` | `object` | `email`, `id`, `name` of the mailbox |
| `mailboxes` | `MailboxSummary[]` | Active mailboxes the user can open, sorted by name, with the unread count of their inbox (`unseen`); empty when `vue-mailbox.mailbox_switcher` is `false` |
| `moveUrl` | `string \| null` | `mailbox.messages.actions` URL, `null` without `workInMailbox` and while syncing, see [Dragging messages to a folder](#dragging-messages-to-a-folder) |
| `olderMessagesUrl` | `string \| null` | `mailbox.folders.older` URL when the server holds older messages of the open folder than are stored and the folder is not `older_exhausted`, otherwise `null`, see [Older messages](#older-messages) |
| `refreshUrl` | `string \| null` | `mailbox.folders.refresh` URL of the open folder, `null` while syncing |
| `settingsUrl` | `string \| null` | Settings URL, `null` without `manageMailbox` |
| `syncNotice` | `string \| null` | Translated explanation for a folder that is not synced, otherwise `null` |
| `syncing` | `string \| null` | Translated "syncing" notice while there is no folder yet |
| `table` | `TableData \| null` | The message table, `null` while syncing |

`folderDestroyUrl`, `folderForm`, `folders`, `mailboxes` and `olderMessagesUrl` are lazy closures. A partial reload that asks only for
`table` does not compute them, so polling the message list does not query the folder list again.

### Mailbox switcher

The page shows only the folders of the open mailbox. When `mailboxes` holds more than one mailbox, the default page
shows a compact select at the top to switch to another mailbox. A host that lists every mailbox in its own menu (see
[Navigation](../navigation.md)) turns the switcher off with `vue-mailbox.mailbox_switcher` set to `false`.

### Folder list

`folders` holds the selectable folders, sorted by role (inbox, drafts, sent, ...) and then by path. Each item:

| Key | Description |
|---|---|
| `id` | Folder id |
| `label` | Translated role name (Inbox, Sent, ...) or, for a custom folder, its name |
| `name` | Folder name |
| `path` | Full IMAP path |
| `role` | `inbox`, `drafts`, `sent`, `archive`, `junk`, `trash` or `custom` |
| `depth` | Nesting depth, for indenting |
| `syncs` | `false` when the core does not sync the folder |
| `unseen` | Number of unread messages |
| `url` | `mailbox.folders.show` URL of the folder |

The message view, compose and address book pages receive the same `folders` prop.

## Message table

The table is a `MessagesTable` (TableBuilder). It polls every `vue-mailbox.poll_seconds` seconds. Render it with
`:only="['table']"` so a poll only reloads the table:

```vue
<TableBuilder :table="table" :only="['table', 'folders']" :row-action-icons="DEFAULT_ROW_ACTION_ICONS" />
```

`DEFAULT_ROW_ACTION_ICONS` (from `@table-builder/lib/row-action-icons`) gives the bulk action buttons their icons.

With the conversation view of the mailbox on, the table shows one row per conversation. See
[Tables](../tables.md#conversations).

Columns, the spam badge and the "Voorstellen" filter, bulk actions and row styling are described in
[Tables](../tables.md#messagestable).

## Dragging messages to a folder

On a screen from `md` up, a writer can drag messages from the message list onto a folder in the folder list to move
them there. The default page passes `draggable-rows` to the `TableBuilder` (see its
[draggable rows](https://github.com/comfycodersbv/laravel-vue-table-builder/blob/main/docs/vue-component.md#dragging-rows-out-of-the-table))
and `accepts-drop` to the `FolderList`, both only while `moveUrl` is set and the screen is not a phone.

- A row that is not selected drags only itself; a selected row drags the selected messages of the current page.
- The folder under the pointer gets a blue ring. The open folder takes no drop. `folders` only holds selectable
  folders, so every other folder does.
- On the drop the page posts `action` `move_listed` with the dragged `ids` and the folder as `folder_id` to `moveUrl`,
  with the query string of the list, so the server sees the same search and filter as the table. It reloads `table`
  and `folders` with `preserveScroll`, and remounts the table, which clears the selection, like after the bulk action
  "Verplaatsen".
- In the conversation view a dragged row moves every message of its conversation in the folder, the same as the bulk
  action. While a search or filter is active only the dragged messages move. See
  [Message actions](#message-actions).

On a phone the browser offers no drag, and long-press selection with the bulk action stays the way to move messages.

## On a phone

Below the `md` breakpoint (768 px) the folder page switches to a mail-app layout. The desktop layout does not change.

- **Header**: the folder name ("Postvak IN ▾", or the mailbox name when no folder is open) opens a drawer with the
  whole folder tree of the mailbox (nested folders indented, unread counts, the "Niet gesynct" label), the address
  book and "Map toevoegen" (component `FolderSheet`). Choosing a folder closes it; Esc, the close button and a tap
  next to it do too. The mailbox address is one truncated muted line, and next to it sit an icon-only Vernieuwen button
  (circular arrows, labelled "Vernieuwen" for screen readers and as tooltip, spinning while it refreshes), one "⋯"
  overflow menu and the "Nieuw" button. The header sticks to the top of the screen while the list scrolls
  (`sticky top-0`, with its own background and bottom border), so Vernieuwen stays in reach. In an app whose own top bar
  is sticky too, the header slides under it; override that in a copied `Index.vue`. The menu lists Oudere berichten ophalen (when there is older mail), Selecteren (for writers),
  Adresboek, Instellingen (for managers), Map verwijderen (when `folderDestroyUrl` is set), the in-tab notifications toggle (unless switched off), the items your app
  adds through the [mailbox menu](../frontend/components.md#mailbox-menu) and, with the mailbox switcher on, "Naar
  {mailbox}" for every other mailbox. The sidebar with the folders is hidden; the drawer replaces it.
- **List**: `MessagesTable` uses the TableBuilder tile layout below `md` (`gridBelow('md')`) and the page fills the
  `tile` slot with a two-line list item: the sender (bold when unread, with a dot before it) and the short date on the
  first line, the subject with the paperclip, flag, answered mark, spam badge and conversation count on the second,
  both truncated to one line. The whole row (at least 48 px high) opens the message. The date is "17:45" today, the
  weekday ("ma") for the six days before, "24 nov" earlier this year and "24-11-2025" before that, in the display
  timezone and the app locale (`received_short`, see [Tables](../tables.md#messagestable)).
- **Toolbar**: full-width search with the filter as an icon button. The column picker and the sort select are hidden.
- **Selection**: rows have no checkboxes until the user picks Selecteren in the menu or long-presses a row (500 ms,
  touch only). In selection mode a tap toggles a row, the title reads "Selecteren" and "Klaar" ends it and clears the
  selection, also on other pages of the list. A selection made on a wider screen opens selection mode when the screen
  gets narrower, and Selecteren is not offered in an empty folder. The TableBuilder bulk actions bar is hidden outside
  selection mode. In selection mode it sticks to the bottom of the screen, above the home indicator
  (`env(safe-area-inset-bottom)`), with "Selecteer ongelezen" and the actions in the "Bulk acties" menu.

The layout uses only the TableBuilder's public slots and data attributes (`data-testid="table-tile"`,
`data-tile-checkbox`, `data-bulk-actions-bar` with its `data-selected-count`, `data-table-sort`,
`data-testid="table-columns"`), styled by a small
stylesheet in `Index.vue`. A copied `Index.vue` keeps the desktop layout unless you copy those parts too.

## Adding a folder

`folderForm` posts to `mailbox.folders.store`. It uses the core
[`FolderForm`](https://github.com/J87NL/laravel-mailbox/blob/main/docs/forms.md#folderform): a `name` and an optional
`parent_id`. A parent folder of another mailbox answers `404`. The folder is created on the IMAP server through the core
[`CreateFolder`](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md#creating-folders) action,
and the user lands on the new folder.

## Deleting a folder

A manager of the mailbox (`manageMailbox`) can delete an empty folder they or someone else created, for example a stray
`INBOX.Prullenbak` next to the real trash. The folder page then shows "Map verwijderen" in the toolbar (on a phone in
the "⋯" menu). It asks for confirmation through the `confirm` injection ("Map "…" verwijderen? Dit kan niet ongedaan
worden gemaakt."), never `window.confirm`, and sends `DELETE {mailbox}/folders/{folder}` (`mailbox.folders.destroy`).

The button only shows when `folderDestroyUrl` is set: the folder has the role `custom`, no stored messages, a
`message_count` of 0 and no subfolders. The route runs the core
[`DeleteFolder`](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md#deleting-folders) action,
which checks the same again, also asks the IMAP server whether the folder is empty, deletes it there, writes a
`folder_deleted` audit entry and removes the folder row. The user lands on the inbox with a `success` flash message
("Map verwijderd."). When the core refuses (system folder, messages, subfolders) nothing is deleted and the error is set
on `folder`; the default page shows it above the message list. A folder of another mailbox answers `404`, a user without
`manageMailbox` gets `403`.

## Message actions

`POST {mailbox}/messages/actions` (`mailbox.messages.actions`, `workInMailbox`) runs an action on messages of the
mailbox. The message view uses it for its buttons; you can use it from your own pages. Each action calls the matching
core action, see [message actions](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md).

| Field | Rules |
|---|---|
| `action` | required, one of `archive`, `delete`, `delete_conversation`, `flag`, `junk`, `move`, `move_conversation`, `move_listed`, `not_junk`, `read`, `unflag`, `unread` |
| `ids` | required array of message ids, at most 500 |
| `folder_id` | required when `action` is `move`, `move_conversation` or `move_listed`, a folder of the same mailbox |
| `open_next` | optional boolean, only used by `archive` of a single message, see below |

Ids of messages in other mailboxes are ignored. A `folder_id` of another mailbox answers `404`.

`delete_conversation` deletes the conversation of one message: `ids` holds exactly that message, anything else answers
`422`. The server looks up the conversation itself, all messages of the mailbox with the same conversation key across
folders, with the same All Mail rule as the [conversation on the message page](messages.md#conversation) but without
its limit of 50. Outside the trash every message of the conversation that is not in the trash moves to the trash, also
from Sent or Archive, and messages already in the trash stay there. On a message in the trash it permanently deletes
only the messages of the conversation that are in the trash. Without the conversation view, or for a message without a
conversation key, it deletes only that message. Both go through the core `DeleteMessages`.

`move_conversation` moves the conversation of one message to `folder_id`: `ids` holds exactly that message, anything
else answers `422`. The server looks up the conversation the same way as `delete_conversation`, across folders and
without the limit of 50. It moves the open message and every message of the conversation outside the trash, junk and
drafts folders, also from Sent, and leaves the messages already in the target folder alone. Without the conversation
view, or for a message without a conversation key, it moves only that message. It goes through the core
`MoveMessages`.

`move_listed` moves rows of the message list, as [dragging to a folder](#dragging-messages-to-a-folder) does: `ids`
holds messages of one folder, anything else answers `422`. Like the bulk actions of the table, it adds every message of
the same conversation in that folder when the mailbox has the conversation view on and the query string of the request
holds no active `messages_filter`; otherwise it moves only the given messages. `folder_id` must be another selectable
folder of the mailbox; the open folder, a folder that is not selectable or a folder of another mailbox answers `404`.
It goes through the core `MoveMessages` and redirects to the folder of the messages with the list query.

`junk` ("Markeer als spam") and `not_junk` ("Geen spam") call the core `MarkJunk`: `junk` sets the IMAP keyword
`$Junk` and moves the messages to the junk folder, `not_junk` sets `$NotJunk` and moves them to the inbox. Both are
written to the audit trail (`marked_junk`, `marked_not_junk`). `junk` on a message in Sent or Drafts answers `422`,
like the button that is not offered there. `not_junk` accepts messages in the junk folder and messages in the inbox that the spam
filter suggested (`spam_status` `suggested`) while the mailbox's `spam_filter_mode` is not `off`; any other message, also a suggested one in Trash, Archive, Sent or Drafts, answers
`422`. A suggested message is already in the inbox, so `not_junk` does not move it: the core sets `spam_status` to
`released` and adds the sender to the mailbox's allowlist (source `not_junk`), because the action passes the user.
`junk` on a suggested message moves it to the junk folder and clears `suggested`. See the core
[spam action](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md#spam) and
[spam filter](https://github.com/J87NL/laravel-mailbox/blob/main/docs/spam-filter.md#not-spam).

After `flag`, `read` and `unflag` the user goes back to the previous page. After the other actions the user lands on
the folder of the first matched message, or on the inbox when none of the ids matched, with the list query parameters
(`messages_*`) of the request kept. See [Back to the list](messages.md#back-to-the-list).

`archive` with `open_next` true and exactly one id lands on the next message of the list instead, the one `nextUrl`
of the [message page](messages.md#previous-and-next) pointed to, found before the message is moved and with the same
list query kept. At the end of the list it lands on the folder as usual. The message page sends it when the user turned
on "Daarna volgende openen", see [Open the next message after archiving](messages.md#open-the-next-message-after-archiving).

```ts
import { router } from '@inertiajs/vue3';

router.post(actionsUrl, { action: 'move', ids: [messageId], folder_id: targetFolderId });
```
