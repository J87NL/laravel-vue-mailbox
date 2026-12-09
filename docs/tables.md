# Tables

The lists are TableBuilder tables in `J87NL\VueMailbox\Tables`. The controllers build them with `::build(...)` and pass
them as the `table` or `accessTable` prop. Bulk actions run through the TableBuilder's own signed bulk action route;
each table checks the mailbox abilities in its `authorize()` hook, and the tables with bulk actions (`MessagesTable`,
`ContactsTable`) also in `authorizeBulkAction()`.

Every table extends `J87NL\VueMailbox\Tables\MailboxTable`, which sets the cell and header classes to the compact
`px-3 py-2`. A row link opens the row on a click anywhere on the row, and with Tab and Enter through the hidden link
that TableBuilder 1.14 puts in the first cell. `MailboxAccessTable` has no row link, an access entry has no screen of
its own.

Column labels and texts come from the core translation file `mailbox::mailbox`; the paperclip label comes from
`vue-mailbox::mailbox.has_attachments`.

## MessagesTable

The messages of one folder, on the [Folders and message list](pages/folders.md) page.

```php
MessagesTable::build($folder);
```

| Setting | Value |
|---|---|
| Columns | From (name, or the address), Subject, Received |
| Sort | `sent_at`, newest first |
| Global search | `subject`, `from_email`, `from_name` |
| Filter | "Spam" (`spam_status`), only while the mailbox's `spam_filter_mode` is not `off`: "Voorstellen" lists the messages the spam filter suggested |
| Per page | `config('vue-mailbox.per_page')`, default 50 |
| Poll | `config('vue-mailbox.poll_seconds')`, default 30 |
| Row link | `mailbox.messages.show`, with the current `messages_*` query parameters (search, filters, sort, page) |
| Row class | `font-semibold` for unread messages (for a conversation: when any message in it is unread; a message without a conversation key by its own state) |
| Layout | Tiles below `md` (`gridBelow('md')`), filled by the folder page with the phone list item, see [On a phone](pages/folders.md#on-a-phone) |
| Hidden column | `received_short` (`MessagesTable::SHORT_DATE`): the received date as a mail app shows it, not visible, not in the column picker and not exported. Made by `J87NL\VueMailbox\Support\ShortDate::format()` |

The subject is prefixed with `⚑` for flagged and `↩` for answered messages, and shows `—` when empty. A message with
one or more attachments gets a paperclip icon after the subject (an inline SVG with `role="img"` and a translated
`aria-label` and `<title>`, so it needs no Tailwind class of the host). The subject is escaped before the icon is added. The received
date shows the time (`H:i`) for today and the date (`d-m-Y`) otherwise, in the display timezone of the core package.

A message the core [spam filter](https://github.com/J87NL/laravel-mailbox/blob/main/docs/spam-filter.md) marked gets a
badge before the subject: "Mogelijk spam" (`spam_status` `suggested`) or "Door filter naar spam" (`moved`), with the
score and the classifier's reason as its tooltip (`title`). Like the paperclip it is styled inline. `released` and no
status show nothing.

The "Spam" filter is a TableBuilder select filter on `spam_status` with one option, "Voorstellen" (`suggested`). Like
the search it lives in the URL (`messages_filter[spam_status]=suggested`), so it survives a refresh, Back from a
message and a shared link. While it is set, the table lists messages instead of conversations, see
[Conversations](#conversations).

Viewing needs `accessMailbox`. With `workInMailbox` the table has these bulk actions:

| Bulk action | Does |
|---|---|
| Archive | core `ArchiveMessages` |
| Delete | core `DeleteMessages`, with a confirmation only when the mailbox has `confirm_delete` on |
| Read ("Gelezen") | core `MarkMessages::read()` |
| Unread ("Ongelezen") | core `MarkMessages::unread()` |
| Move ("Verplaatsen") | core `MoveMessages`, with a choice of the other selectable folders of the mailbox |
| Spam | core `MarkJunk::junk()`; not in the junk, sent and drafts folders |
| Not spam | core `MarkJunk::notJunk()`; in the junk folder on every selected message, and in the inbox only while the "Spam" filter is on "Voorstellen" and the mailbox's `spam_filter_mode` is not `off`, on the selected messages the spam filter suggested (others are left alone; a selection without one does not call the core at all) |

Bulk actions only touch messages of the table's folder. Every action is a button with an icon on the bulk actions bar
(`button: true`), disabled until a message is selected, with "Selectie wissen" next to them. On a phone or another
touch screen the buttons fold into the "Bulk acties" menu, so the bar does not overflow. For writers the bar stays
visible without a selection (`bulkActionsAlwaysVisible()`) and offers "Selecteer ongelezen" (`select_unread`), a
TableBuilder selection preset that selects the unread rows on the current page only: unseen messages, and
conversations with at least one unseen message. Readers have no bulk actions and see no bar.

On the left of the bar the count, such as "1 bericht geselecteerd" (`selectionNoun()` with `selected_message` and
`selected_messages`), with "Selecteer ongelezen" and "Selectie wissen" below it. On the right, aligned to the top, the
action buttons, which wrap onto a next row inside the bar when space runs out. The icons are Lucide names the table builder resolves like row action icons: `archive`
(Archiveren), `trash` (Verwijderen), `mail-open` (Gelezen), `mail` (Ongelezen), `folder-input`
(Verplaatsen), `shield-alert` (Spam), `shield-check` (Geen spam) and `list-checks` (Selecteer
ongelezen). `Index.vue` passes the table builder's `DEFAULT_ROW_ACTION_ICONS`, which holds all of them, as
`rowActionIcons`. Those win over icons of the same name the app registered with `registerRowActionIcons()`, on this
table only.

### Conversations

When the folder's mailbox has `conversation_view` on, the table shows one row per conversation: the latest message of
each conversation key in the folder (by `sent_at`, then id), with the number of messages of that conversation in the
folder after the subject (`Re: Question (3)`). Messages without a key (not yet threaded) show on their own. A bulk
action on a row runs on every message of that conversation in the folder. While a search or filter is active, the
table lists every matching message instead of conversations, so a conversation whose only match is an older message
does not disappear, and a bulk action then runs on the selected messages only. The table signs whether it was grouped
(`grouped` in its signed parameters), so the bulk action route knows which of the two the user saw. How the keys are made is described in the core
[conversation docs](https://github.com/J87NL/laravel-mailbox/blob/main/docs/sync.md#conversations). What each core action does on the server is documented in the
core [message actions](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md) docs.

## ContactsTable

The address book of one mailbox, on the [Address book](pages/contacts.md) page.

```php
ContactsTable::build($mailbox);
```

| Setting | Value |
|---|---|
| Columns | Name, Email address, Organisation, all sortable |
| Sort | `name` |
| Global search | `name`, `email`, `organisation` |
| Per page | 50 |

Viewing needs `accessMailbox`. With `workInMailbox` a row links to `mailbox.contacts.edit` and has a Delete action
(with a confirmation), and the table has a "Delete selected" bulk action. Its bar counts "1 contact geselecteerd" (`selected_contact`,
`selected_contacts`). Without it the rows have no link, the edit
route needs `workInMailbox` too.

## MailboxesTable

The mailboxes the user can manage, on the [Mailbox settings](pages/settings.md) list.

```php
MailboxesTable::build();
```

| Setting | Value |
|---|---|
| Columns | Name, Email address, Active (boolean), Last sync (relative time), Last error |
| Sort | `name` |
| Global search | `name`, `email` |
| Per page | 25 |
| Row link | `mailbox.settings.edit` |

Only a user who passes `manageAnyMailbox` may load the table. It only contains mailboxes for which the user passes
`manageMailbox`, inactive ones included: with core 0.8 a manager of an inactive mailbox sees it here and can set it
active again, see [Inactive mailboxes](pages/settings.md#inactive-mailboxes).

## MailboxAccessTable

The access rows of one mailbox, on the [Mailbox settings](pages/settings.md#access) edit page.

```php
MailboxAccessTable::build($mailbox);
```

| Setting | Value |
|---|---|
| Columns | User or group (label from the core accessor resolver), Level |
| Sort | `accessor_type` |
| Search, column toggle | off |
| Per page | 50 |
| Row action | Remove, with a confirmation, to `mailbox.settings.access.destroy` |

Viewing needs `manageMailbox`. An accessor the resolver has no label for shows as `{type} #{id}`.

## SpamAllowlistTable

```php
SpamAllowlistTable::build($mailbox);
```

| Setting | Value |
|---|---|
| Rows | The allowlist entries of the mailbox and the global ones (`mailbox_id` `null`) |
| Columns | E-mail address or domain (sortable), Source ("Handmatig", "Geen spam", "Standaard"), Applies to ("Deze mailbox" or "Alle mailboxen") |
| Sort | `pattern` |
| Global search | `pattern` |
| Column toggle | off |
| Per page | 50 |
| Row action | Delete, with a confirmation, to `mailbox.settings.spam-allowlist.destroy`; only on entries of this mailbox |

Viewing needs `manageMailbox`. See [Trusted senders](pages/settings.md#trusted-senders).

## SpamBlocklistTable

```php
SpamBlocklistTable::build();
```

| Setting | Value |
|---|---|
| Rows | The blocklist rules of the mailboxes the user manages and the global ones (`mailbox_id` `null`) |
| Columns | Pattern (sortable), Type (sortable), Mailbox ("Alle mailboxen" for a global rule), Added by, Added on (sortable) |
| Sort | `pattern` |
| Global search | `pattern` |
| Filters | Mailbox ("Alle mailboxen" lists the global rules), Type |
| Per page | 50 |
| Row actions | Edit (opens the edit form, keeps the query string) and Delete, with a confirmation, to `mailbox.settings.spam-blocklist.destroy`; both only on rules the user passes `manageSpamBlocklistRule` on |

Viewing needs `manageAnyMailbox`. See [Spam blocklist](pages/settings.md#spam-blocklist).

## MailboxTemplatesTable

```php
MailboxTemplatesTable::build($mailbox);
```

| Setting | Value |
|---|---|
| Columns | Template name (sortable), Subject |
| Sort | `name` |
| Search, column toggle | off |
| Per page | 50 |
| Row link | `mailbox.settings.templates.edit` |
| Row action | Delete, with a confirmation, to `mailbox.settings.templates.destroy` |

Viewing needs `manageMailbox`. See [Message templates](pages/settings.md#message-templates).
