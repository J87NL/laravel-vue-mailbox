# Message view

Route `mailbox.messages.show` (`GET {mailbox}/messages/{message}`) renders the `vue-mailbox.pages.show` page, default
`mailbox/Show`.

## Loading the body

The controller loads the message body from the server through the core package when it is not cached, see
[reading a message](https://github.com/J87NL/laravel-mailbox/blob/main/docs/message-actions.md#reading-a-message). When
the message no longer exists on the server (moved or deleted in another mail client), the controller forgets the stored
message and redirects to its folder with an `error` flash message.

When a user with `workInMailbox` opens an unread message, it is marked as read. A reader with only `accessMailbox`
leaves the read state alone.

## Back to the list

The message list puts its own query parameters (every key that starts with `messages_`: search and filters, sort,
page) on the row link. The message page passes them on to `backUrl`, `composeUrl`, `actionsUrl` and the conversation
links, so Back, the redirect after an action and the redirect after sending a reply land on the same list with the same
search. Other query parameters, such as `images`, are not passed on. "Load images" keeps the current query.

## Previous and next

`previousUrl` and `nextUrl` link the message above and below the open one in the message list it was opened from:
the folder of the message, with the search, filters and sort of the list query (`messages_*`), which the links keep.
The list is ordered on `sent_at`, newest first unless the query sorts it oldest first (`messages_sort=sent_at`);
messages with the same date follow their id, and messages without a date come last in the newest-first order. With
the conversation view on and no search or filter, the list has one row per conversation, so the links go to the latest
message in that folder of the previous or next conversation, also when an older message of the conversation is open.
Both are `null` at the ends of the list.

The server finds each neighbour with at most two `limit 1` queries on the list query, on the `(mailbox_folder_id,
sent_at)` index of the core, so it never loads the list. The page number in the query (`messages_page`) is kept as it
was, so Back lands on the page the list was on before, also after stepping past its last row.

The default page shows "Vorige" and "Volgende" (`previous_message`, `next_message`) next to Back as chevron icon
buttons, disabled at the ends of the list.

### Keyboard shortcuts

J opens the next message and K the previous one, the Gmail keys: in the default newest-first list J goes down to an
older message and K up to a newer one. The keys do nothing while the focus is in an input, a textarea, a select, an
editable element or a modal dialog (the full-screen view and the host's dialogs included), with Ctrl, Alt, Shift or
Meta held, or while the message frame has the focus. The page uses `useMessageHotkeys()` from `@mailbox/hotkeys`, see
[Components and helpers](../frontend/components.md#message-hotkeys).

## Open the next message after archiving

The "⋯" menu of the toolbar has the checkbox item "Daarna volgende openen" (`open_next_after_archive`, a
`menuitemcheckbox`). With it on,
Archive posts `open_next: true` and the server lands on the next message of the list (the one "Volgende" pointed to)
instead of the folder, or on the folder when the archived message was the last one. The next message opens with a fresh page state
(full-screen view closed, scrolled to the top). See
[Message actions](folders.md#message-actions).

The choice is a personal reading habit, not a property of a shared mailbox, so it is stored per browser in
`localStorage` under `vue-mailbox.open-next-after-archive` (`on` or `off`), like the
[notification toggle](../notifications.md). It is off until the user turns it on and holds for every mailbox. The
toolbar and the full-screen view share it. A copied page uses `useOpenNextAfterArchive()` from `@mailbox/archiveNext`.

## Props

| Prop | Type | Description |
|---|---|---|
| `actionsUrl` | `string \| null` | `mailbox.messages.actions` URL, `null` without `workInMailbox` |
| `attachmentActions` | `MailboxAttachmentAction[]` | The app's [attachment actions](../attachment-actions.md) this user may run, empty when none are configured or allowed |
| `attachments` | `MailboxAttachment[]` | Downloadable attachments, see below |
| `backUrl` | `string` | URL of the message's folder, with the list query (see below) |
| `composeUrl` | `string \| null` | Compose URL, `null` without `workInMailbox` |
| `confirmDelete` | `boolean` | The mailbox's `confirm_delete`: Delete asks for confirmation first, unless the conversation lists more than one message and the host provides `mailboxChoice` |
| `contactUrl` | `string \| null` | "Add to address book" URL, `null` without `workInMailbox` or without a sender address |
| `conversation` | `ConversationEntry[]` | The messages of the conversation, oldest first, see below; empty when the conversation view is off or the message is alone. With more than one entry Delete and Move ask this message or the whole conversation |
| `folderRole` | `string` | Role of the message's folder (`inbox`, `junk`, …), picks the spam button |
| `folders` | `MailboxFolder[]` | Folder list, see [Folders and message list](folders.md#folder-list) |
| `hasRemoteImages` | `boolean` | The HTML references remote images that are blocked |
| `history` | `AuditEntry[]` | The last 20 audit entries with the message's `Message-ID` in this mailbox, newest first |
| `html` | `string` | The sanitized message HTML, rendered by the core package |
| `imageOrigin` | `string` | Scheme, host and port of the current request, for the image policy of the frame |
| `mailbox` | `object` | `email`, `id`, `name` of the mailbox |
| `message` | `object` | `id`, `subject`, `from_email`, `from_name`, `to`, `cc`, `sent_at`, `is_flagged`, `is_answered` |
| `nextUrl` | `string \| null` | The next message of the list, `null` at its end, see [Previous and next](#previous-and-next) |
| `previousUrl` | `string \| null` | The previous message of the list, `null` at its start |
| `remoteImages` | `boolean` | Remote images are allowed in this render |
| `sourceUrl` | `string` | `mailbox.messages.source` URL of the original message, see [Show original](#show-original) |
| `spamSuggested` | `boolean` | The spam filter suggested the message, it is in the inbox and the mailbox's `spam_filter_mode` is not `off`: offers "Geen spam" next to "Markeer als spam" |
| `spam` | `SpamBadge \| null` | The spam filter's verdict, see [Spam filter](#spam-filter); `null` when the message is not marked |

`to` and `cc` are lists of `{ email, name }`. A flagged message shows a flag before its subject, labelled with the
`flagged` translation.

## Spam filter

For a message the core [spam filter](https://github.com/J87NL/laravel-mailbox/blob/main/docs/spam-filter.md) marked,
`spam` holds `status` (`suggested` or `moved`), `label` ("Mogelijk spam" or "Door filter naar spam", the
`spam_suggested` and `spam_moved` translations) and `detail`: the score with two decimals (`spam_score`, "Spamscore
0.87") and the classifier's reason, joined with `: `, or an empty string when neither is stored. A message with
`spam_status` `released` or without a status gets `null`. The default page shows the label as a badge after the subject
and the detail below it.

## Remote images

Whether remote images are blocked is set in the core config, see
[HTML rendering](https://github.com/J87NL/laravel-mailbox/blob/main/docs/html.md#remote-images). While they are blocked
and the message has any, `hasRemoteImages` is `true` and the default page shows a notice with a link to `?images=1`.
That query parameter renders the message once with remote images allowed.

## The message frame

The default page renders `html` with the `MessageFrame` component. It writes the HTML into an `<iframe srcdoc>` with:

- `sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"`, so scripts never run
- a Content Security Policy of `default-src 'none'`, inline styles, `data:` fonts and images from `data:` and
  `imageOrigin` (inline images), or from anywhere when `remoteImages` is `true`
- `referrerpolicy="no-referrer"` and `<base target="_blank">`, so links open in a new tab

From `md` up the frame is at least as tall as the space left in the viewport below it; on a phone it is as tall as its
content (at least 320 px), so the attachments and the controls below it stay in reach above the bottom bar. It grows
with its content, also when images load later. See [Components and helpers](../frontend/components.md#messageframe).

On every width the frame's stylesheet limits images and tables to the frame width (`max-width: 100%`) and breaks long
words and links (`word-break: break-word`), so a wide newsletter or a long URL does not widen the page.

## On a phone

Below `md` the message view is a full-screen page:

- a top bar with a back arrow (to `backUrl`), the mailbox name and a "⋯" menu with Vorige, Volgende, the in-tab
  notifications toggle and the items of the [mailbox menu](../frontend/components.md#mailbox-menu);
- the subject in full, and under it the sender and date; "Details" opens the full From, To, Cc and Date;
- attachments as pill-shaped split buttons at least 44 px tall that open or download the file, with the attachment
  actions as icon segments, and a "Verplaatsen naar…" select for writers;
- a sticky bottom bar above the home indicator with Beantwoorden, Doorsturen, Archiveren and Verwijderen and a "⋯"
  menu with Allen beantwoorden, Markeer als spam or Geen spam, Markeer als ongelezen, Markeren, and Toevoegen aan
  adresboek (`MessageActions` with `variant="bar"`). Delete asks for confirmation or a choice exactly as on desktop.
  The menu items have the same icons as the desktop toolbar.

From `md` up the page shows the grouped desktop toolbar (see [Toolbar](#toolbar)) and the history; the conversation list moves below
the message on a phone. Actions a host adds through the `actions` slot show in a row between the sender and the message
on a phone, so they are visible without scrolling.

## Full screen

"Volledig scherm" in the "⋯" menu of the toolbar opens the message in a full-screen dialog that the package renders itself (a `role="dialog"`
overlay teleported to `<body>`, `z-40`), so it does not depend on a dialog component of the host. The reply, forward,
archive, delete, flag, move and address book actions stay available in it. Esc (also inside the message) and the Close
button close it, and focus returns to the "⋯" menu button it was opened from. While it is open, every other element directly under `<body>` is
`inert`, so keyboard focus and assistive technology stay inside the dialog; elements added later, such as the host's
confirm dialog, are not affected. Flag and unflag keep the dialog open (`preserveState`); mark unread, archive,
delete and move go to the folder. The host's confirm dialog, which the delete action asks through
`confirm`, and its choice dialog (`mailboxChoice`) need a higher z-index than `40` to show on top; the dialogs of shadcn-vue and reka-ui use `z-50`.

## Show original

"Origineel bekijken" in the "⋯" menu (of the toolbar, and of the header on a phone) shows the message as it was
received in a dialog inside the app (`MessageSource`, a `ModalDialog` of size `large`): every header (`Subject`, `From`, `Date`, `Received`, `Authentication-Results`, …) and the
undecoded body. At the top the text lists Subject, From, To, Cc, Date and Message-ID decoded (`show_original_decoded`),
because a header with one accented letter or an emoji often arrives encoded as `=?utf-8?B?…?=`; the source follows
unchanged below a divider (`show_original_raw`). The summary never says more than the source: every occurrence of a
header is listed (a second From shows up), a word that does not decode is shown as written, an unencoded 8-bit header
is read as Windows-1252, a word in a charset that is not text (`base64`, `HTML-ENTITIES`, `auto`, a list) stays as
written, and line breaks, control characters, line separators and direction marks become a space or `�`, so a sender
cannot fake an extra line or reverse its text. It answers questions such as "did the sender type this subject, or did the app add it?": the app shows
the subject as received and only adds "Re:" or "Fwd:" to a reply or forward.

The route is `GET {mailbox}/messages/{message}/source` (`mailbox.messages.source`, `accessMailbox`). It uses the core's
`FetchMessageBody::source()`, so it shares the fetch and the raw cache with the attachments. It answers
`text/plain; charset=utf-8` with `Content-Security-Policy: sandbox; default-src 'none'`, `nosniff` and `no-store`, so
the sender's HTML is shown as text and never runs; `?download=1` answers the same bytes as `message/rfc822` named
`message-{id}.eml`, without the decoded summary, linked as "Origineel downloaden (.eml)" in the dialog. The shown text
has `Content-Disposition: inline` without a file name, because with one Safari offers it as a download. The dialog
reads the text with `fetch` and shows it as text in a `<pre>`, never as HTML; it is a dialog rather than a new tab
because a web app on a phone's home screen cannot open a new tab. The text is served as
UTF-8, so in the source a body or header in another charset can show replacement characters; the summary above it is
decoded. A
large message with attachments is loaded in memory whole, like a forwarded one. The dialog shows at most the first 500,000 characters, with `show_original_truncated` above them, because a text node
of several megabytes makes a phone slow. In a web app on the home screen of an iPhone or iPad (`navigator.standalone`) the
download link is hidden, because such an app cannot hand a download to the system.

A message that is gone from the server is forgotten. The dialog's request (`X-Requested-With: XMLHttpRequest`) then gets a
`410` with the `message_gone` text, which the dialog shows; closing it goes back to the folder, because the message
page is dead. A plain visit of the URL goes back to the folder with
`message_gone`, as when opening the message.

## Conversation

When the mailbox has the conversation view on (core setting `conversation_view`), `conversation` lists up to 50
messages of the mailbox with the same conversation key, across folders, oldest first. Each message is listed once: a
copy with the same `Message-ID` as the open message is left out, and so is a copy in Gmail's All Mail of a message
that is also cached in another folder. For a longer conversation it is
a window around the open message, so the open message is always in it. Each entry has `id`, `subject`,
`from` (name or address), `folder` (translated role or name), `sent_at` (ISO 8601), `url` and `current`. The default
page shows them above the message, with the open message marked. See the core
[conversation docs](https://github.com/J87NL/laravel-mailbox/blob/main/docs/sync.md#conversations).

## Attachments

Each item of `attachments` is the stored attachment metadata (`filename`, `content_type`, `content_id`, `inline`)
plus `index` (its position among the parts of the message), a `url` to `mailbox.attachments.download`, a
`preview_url` to `mailbox.attachments.preview` for the types that can be previewed (`null` for others) and an
`actions_url` to `mailbox.attachments.actions` (`null` when the user may run no
[attachment action](../attachment-actions.md)). Inline parts with a content id are left out: they show in the message
itself through [Inline images](../inline-images.md).

`GET {mailbox}/messages/{message}/attachments/{index}` streams the attachment as a download:

- `Content-Type: application/octet-stream`, `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`
- path separators and control characters in the filename are replaced by `-`; an empty name becomes `attachment`
- an unknown index, or a message that no longer exists on the server, answers `404`

### Attachments

Each attachment is one split button (`AttachmentButton`). The main segment shows an icon for the file type and the
filename: an image, a PDF or text document, a spreadsheet, an archive, audio, video or a plain file, judged on the
content type and, for a generic type such as `application/octet-stream`, on the extension. It opens the
[preview](#preview) for images and PDFs and downloads other types. To its right, behind a thin divider and sharing the
border, sits a narrow icon-only segment for each [attachment action](../attachment-actions.md) the user may run, with
the action label as tooltip and in its `aria-label`. It opens the action's target dialog. Each segment has its own
focus ring. On a phone both segments are at least 44 px tall and the group is rounded as a pill.

### Preview

Images (GIF, JPEG, PNG, WebP and SVG) and PDFs open in a dialog instead of downloading. The dialog shows the filename,
the image or the PDF in the browser's own PDF viewer, a Download button, the app's attachment actions and Close. Esc,
Close and a click outside the dialog close it, and focus returns to the attachment. Once focus is inside the browser's
PDF viewer, the viewer keeps Esc to itself: Tab back to Close, or click outside. Other types keep downloading on a
click. A click with a modifier key (Ctrl, Cmd, Shift, Alt) or the middle button still downloads, because the chip
stays a link to `url`.

`GET {mailbox}/messages/{message}/attachments/{index}/preview` (`mailbox.attachments.preview`, same ability as the
download) streams the attachment inline:

- only for the media types `image/gif`, `image/jpeg`, `image/png`, `image/webp`, `image/svg+xml` and
  `application/pdf`, judged on the type of the part on the server; every other type answers `404`, so HTML or script is
  never served inline
- `Content-Type` is that media type, with `Content-Disposition: inline`, `X-Content-Type-Options: nosniff` and
  `Cache-Control: private, max-age=3600`
- SVG gets `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox`, like an inline image.
  A PDF gets only `Content-Security-Policy: frame-ancestors 'self'` and no `sandbox`, because `sandbox` stops Chrome's
  PDF viewer from rendering it
- an unknown index, or a message that no longer exists on the server, answers `404`

The dialog is the package component `ModalDialog`, see [Components and helpers](../frontend/components.md#modaldialog).

## History

Entries come from the core [audit trail](https://github.com/J87NL/laravel-mailbox/blob/main/docs/audit-trail.md),
matched on the `Message-ID` across the whole mailbox, so they follow the message through moves. A message without a
`Message-ID` has an empty history.

Each `history` entry has `action` (an
[audit action](https://github.com/J87NL/laravel-mailbox/blob/main/docs/audit-trail.md#actions) value), `at` (ISO 8601),
`target` (a folder path, for moves) and `user` (the user's `name`, or `null` for the system). The default page shows
them with the `audit_*` translations.

## Toolbar

The default page offers, depending on the URLs it gets:

- Reply, Reply all and Forward, linking to `composeUrl` with `?reply={id}&mode=reply|reply_all|forward`. See
  [Compose, reply and forward](compose.md).
- Archive, Mark unread, Flag or Unflag, a "Move to" select (when `conversation` lists more than one message it asks
  "Alleen dit bericht" or "Hele conversatie" first, through the host's `mailboxChoice`), "Markeer als spam" (or "Geen spam" in the junk folder,
  none in Sent and Drafts), "Geen spam" next to "Markeer als spam" when `spamSuggested` is true, and Delete (with a
  confirmation only when `confirmDelete` is true; when `conversation` lists more than one message it asks "Alleen dit
  bericht" or "Hele conversatie" instead, through the host's `mailboxChoice`, see
  [Choices](../frontend/components.md#choices)), all posted to `actionsUrl`. See
  [Message actions](folders.md#message-actions).
- Add to address book, posted to `contactUrl`.
- Previous and Next, see [Previous and next](#previous-and-next).
- Full screen, see above.
- The toggle for browser notifications of this mailbox, see [Browser notifications](../notifications.md).

From `md` up the toolbar has three groups, each wrapping on its own so the row never overflows:

| Group | Controls |
|---|---|
| Navigation, left | Terug, and Vorige and Volgende as icon buttons (chevrons) with the label in `aria-label` and the J or K hint as `title` |
| Replying | Beantwoorden (primary), Allen beantwoorden, Doorsturen |
| Organising, right | Archiveren, Markeren als ongelezen, Markeren or Markering weg, Verplaatsen naar…, Markeer als spam or Geen spam, Verwijderen (last, red), the host's `actions` slot and a "⋯" menu |

On the message view the "⋯" menu holds the rarely used items: Toevoegen aan adresboek, Volledig scherm, Origineel bekijken, the notifications toggle and the
checkbox item "Daarna volgende openen". Every button has a [Lucide](https://lucide.dev) icon next to its label:
`arrow-left`, `chevron-left`, `chevron-right`, `reply`, `reply-all`, `forward`, `archive`, `mail`, `flag` (`flag-off`
on a flagged message), `folder-input`, `shield-alert`, `shield-check`, `trash-2`, `user-plus`, `maximize-2`, `file-code` and
`bell` (`bell-off` while notifications are on).

The actions are the `MessageActions` component, used both in the toolbar and in the full-screen dialog. In the dialog
its "⋯" menu holds Toevoegen aan adresboek and "Daarna volgende openen".

### Extra actions of the host

The page has an `actions` slot, rendered in the organising group before the "⋯" menu in the toolbar and again in the full-screen
dialog, so host actions stay available there too. A host wraps the page and fills the slot:

```vue
<MailboxShow v-bind="props">
    <template #actions>
        <Link :href="todoUrl" class="...">Todo from mail</Link>
    </template>
</MailboxShow>
```

## Add the sender to the address book

`POST {mailbox}/messages/{message}/contact` (`mailbox.messages.contact`) adds the sender's address and name to the
address book of the mailbox through the core `AddContact` action. It answers `404` when the message has no sender
address and redirects back with a `success` flash message. See [Address book](contacts.md).
