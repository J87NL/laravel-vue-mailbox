# Changelog

## 0.28.0 - 2026-12-21
- Messages can be dragged from the message list onto a folder in the folder list to move them there, on a screen from `md` up. A row that is not selected drags only itself, a selected row drags the selected messages of the current page. In the conversation view the whole conversation in the folder moves, like the bulk action "Verplaatsen"; while a search or filter is active only the dragged messages move. The open folder takes no drop, and the folder under the pointer is highlighted until the pointer leaves it or the drag ends. On a phone nothing changes: long-press selection and the bulk action stay the way to move. See `docs/pages/folders.md#dragging-messages-to-a-folder`.
- New action `move_listed` on the existing `mailbox.messages.actions` route. It moves the given messages of one folder, expanded to their conversation in that folder by the same rules as the bulk actions of `MessagesTable`, to `folder_id`, which must be another selectable folder of the mailbox (`404` otherwise). Messages from more than one folder answer `422`.
- New prop `moveUrl` on `mailbox/Index`: the `mailbox.messages.actions` URL, `null` without `workInMailbox` or while syncing.
- `FolderList` has the prop `acceptsDrop` and emits `drop` with `{folder, ids}`.
- Requires `tranquil-tools/laravel-vue-table-builder` ^1.35 for `draggableRows`. See `docs/upgrading.md`.

## 0.27.1 - 2026-12-19
- "Origineel bekijken" shows the original in a dialog inside the app instead of a new tab, with "Origineel downloaden (.eml)" next to Close. From a web app on a phone's home screen the new tab did not open, and Safari offered the text as a `.eml` download because the response named a file. The shown text is now `Content-Disposition: inline` without a file name; `?download=1` still downloads `message-{id}.eml`. New component `@mailbox/components/MessageSource.vue`. A message that is gone answers the dialog's request with `410` and the `message_gone` text instead of a redirect, and closing the dialog then goes back to the folder. The dialog shows at most the first 500,000 characters and hides the download link in a home screen web app on iOS. See `docs/pages/messages.md#show-original`.
- New translations `show_original_download`, `show_original_failed`, `show_original_loading` and `show_original_truncated`.

## 0.27.0 - 2026-12-18
- New "Origineel bekijken" in the "⋯" menu of the message view (toolbar, and header on a phone): opens the message as the server keeps it, with every header and the undecoded body, as sandboxed plain text in a new tab, with Subject, From, To, Cc, Date and Message-ID decoded above it (an encoded `=?utf-8?B?…?=` subject is unreadable otherwise), so a user can check what a sender actually wrote (for example whether a date in the subject was typed by the sender). Route `mailbox.messages.source` (`GET {mailbox}/messages/{message}/source`, `accessMailbox`, `?download=1` for a `.eml`), new prop `sourceUrl`. See `docs/pages/messages.md#show-original`.
- `MailboxMenuItem` has `external?: boolean`: an `href` item with it is a plain link that opens in a new tab.
- New translations `show_original`, `show_original_hint`, `show_original_decoded` and `show_original_raw` (nl and en).
- Requires `j87nl/laravel-mailbox` ^0.19.6. See `docs/upgrading.md`.

## 0.26.2 - 2026-12-18
- On a phone, the actions a host adds through the `actions` slot of the message view show between the sender and the message instead of below it. Below the message they ended up under the bottom bar, because the frame filled the rest of the screen, so a host's links (such as the bookings of a mail in Trefpunt) seemed to be missing.
- On a phone the message frame is as tall as its content (at least 320 px) instead of the rest of the viewport, so attachments and "Verplaatsen naar…" below a short mail stay visible. From `md` up nothing changes. See `docs/pages/messages.md#the-message-frame`.
- An app with a published copy of the message page moves the mobile actions block itself; see `docs/upgrading.md`.

## 0.26.1 - 2026-12-11
- Allows `j87nl/laravel-mailbox` ^0.19, which reports a failing IMAP connection only after `sync.report_connection_failures_after_minutes` (default 30) without a successful sync. Update both packages together: `composer update j87nl/laravel-mailbox j87nl/laravel-vue-mailbox`. See `docs/upgrading.md`.
- The install command in the README and `docs/installation.md` asks for `^0.26` instead of `^0.18`, which on a 0.x package installed an old release.

## 0.26.0 - 2026-12-09
- New page "Blokkeerlijst spam" for the core spam blocklist, linked from the mailbox list (new prop `spamBlocklistUrl` on `mailbox/Settings/Index`). Route `mailbox.settings.spam-blocklist.index` (`GET settings/spam-blocklist`, `manageAnyMailbox`) renders the new page key `settings_spam_blocklist`, default `mailbox/Settings/SpamBlocklist`, with the new `J87NL\VueMailbox\Tables\SpamBlocklistTable`: the rules of the mailboxes the user manages and the global rules, with search, sort, a mailbox and a type filter and pagination in the URL. See `docs/pages/settings.md#spam-blocklist`.
- Add and edit a rule in the package's dialog with the core `SpamBlocklistRuleForm` (mailbox, type `sender`, `domain` or `subject`, pattern). The open dialog is part of the URL (`?create=1`, `?edit={rule}`), so a refresh or the back button keeps it. The mailbox select only offers the mailboxes the user manages, plus "Alle mailboxen" with `manageMailboxes`. New routes `mailbox.settings.spam-blocklist.store`, `.update` and `.destroy`; update and delete need the core `manageSpamBlocklistRule` ability (`manageMailbox` on the rule's mailbox, `manageMailboxes` for a global rule), and Edit and Delete only show on the rules the user may change. Delete asks the host's `confirm`. See `docs/routes.md`.
- New translations `spam_blocklist`, `spam_blocklist_add`, `spam_blocklist_add_title`, `spam_blocklist_added`, `spam_blocklist_created_at`, `spam_blocklist_created_by`, `spam_blocklist_delete_confirm`, `spam_blocklist_deleted`, `spam_blocklist_edit`, `spam_blocklist_edit_title`, `spam_blocklist_empty`, `spam_blocklist_intro` and `spam_blocklist_saved` (nl and en).
- Requires `j87nl/laravel-mailbox` ^0.18. Publish its migrations and migrate, then rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.25.0 - 2026-12-08
- Compose: a "Handtekening weghalen" button next to Cancel removes the `<div class="mailbox-signature">` from the body in one click, for a forward or reply without the signature. It then turns into "Handtekening terugzetten", which puts the signature back above the quote, also after more text was typed. Only a signature at the top level of the body counts, so one inside a quoted message stays. The button only shows while the body holds a signature, or one was removed. New translations `signature_remove` and `signature_restore` (nl and en). See `docs/pages/compose.md#removing-the-signature`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.24.0 - 2026-12-08
- Move a whole conversation: `mailbox.messages.actions` accepts `move_conversation` with the id of one message and a `folder_id` (any other selection answers `422`). The server looks up the conversation itself, across folders and without the limit of 50 of the message page, with the same All Mail rule as `delete_conversation`. It moves the open message and every message of the conversation outside the trash, junk and drafts folders to the target, Sent included, and skips the messages already there. Same `workInMailbox` gate as `move`. New method `ConversationMessages::toMove()`. See `docs/pages/folders.md#message-actions`.
- Move in the message view asks "Alleen dit bericht", "Hele conversatie" or "Annuleren" when the conversation lists more than one message, through the host's `mailboxChoice`. Cancel resets the move select. Without `mailboxChoice` it moves only the open message, as before. New translations `move_conversation_title`, `move_this_message` and `move_whole_conversation` (nl and en). See `docs/frontend/components.md#choices`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.23.1 - 2026-12-07
- Message list: the bulk action buttons have short labels, so they fit on one row next to the count: Gelezen, Ongelezen, Verplaatsen and Spam (en: Read, Unread, Move, Spam). New translations `bulk_mark_read`, `bulk_mark_unread`, `bulk_move` and `bulk_mark_junk`. The message view keeps its own labels.
- In the inbox "Geen spam" only shows while the "Spam" filter is on "Voorstellen", where the suggested messages are listed. Elsewhere in the inbox only "Spam" shows.

## 0.23.0 - 2026-12-07
- Message view: the toolbar has three groups that each wrap on their own, so it never overflows. Navigation on the left (Terug, and Vorige and Volgende as chevron icon buttons with the label in `aria-label` and the J or K hint as `title`), replying (Beantwoorden, Allen beantwoorden, Doorsturen) and organising on the right (Archiveren, Markeren als ongelezen, Markeren or Markering weg, Verplaatsen naar…, Markeer als spam or Geen spam, Verwijderen). See `docs/pages/messages.md#toolbar`.
- The rarely used items moved into a "⋯" menu at the end of the toolbar: Toevoegen aan adresboek, Volledig scherm, Meldingen aanzetten or uitzetten voor deze mailbox, and "Daarna volgende openen" as a checkbox item. The host's `actions` slot sits before that menu. In the full-screen view the menu holds Toevoegen aan adresboek and "Daarna volgende openen".
- Every toolbar button has a Lucide icon next to its label (`arrow-left`, `chevron-left`, `chevron-right`, `reply`, `reply-all`, `forward`, `archive`, `mail`, `flag` / `flag-off`, `folder-input`, `shield-alert` / `shield-check`, `trash-2`, `user-plus`, `maximize-2`, `bell` / `bell-off`). The phone layout's "⋯" menus show the same icons, and its bottom bar uses them too.
- New icons in `@mailbox/icons`: `arrow-left`, `bell`, `bell-off`, `chevron-left`, `chevron-right`, `flag`, `flag-off`, `forward`, `mail`, `maximize-2`, `reply`, `reply-all`, `shield-alert`, `shield-check`, `square`, `square-check`, `trash-2` and `user-plus`.
- `MailboxMenuItem` has the optional keys `icon`, `title` and `checked`. `OverflowMenu` shows the icon before the label and the title as tooltip, and renders an item with `checked` as a `menuitemcheckbox`. See `docs/frontend/components.md#overflowmenu`.
- `MessageActions` uses `extraItems` and a default slot in the toolbar variant too. See `docs/frontend/components.md#messageactions`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.22.0 - 2026-12-07
- Message list: every bulk action (Archiveren, Verwijderen, Markeren als gelezen, Markeren als ongelezen, Verplaatsen naar map, Markeer als spam, Geen spam) is a button on the bulk actions bar, disabled until a message is selected, with "Selectie wissen" next to them. On a phone or another touch screen they fold into the "Bulk acties" menu. See `docs/tables.md#messagestable`.
- The bar has "Selecteer ongelezen", which selects the unread messages and conversations on the current page. New translation `select_unread` (nl and en).
- On a phone the bar shows in selection mode also with nothing selected, so "Selecteer ongelezen" is reachable. It is hidden outside selection mode. `Index.vue` reads the selection from the bar's `data-selected-count` instead of its disabled buttons.
- In the conversation view an unseen message without a conversation key shows bold as unread. It showed as read before.
- Every button on the bar has an icon: Archiveren `archive`, Verwijderen `trash`, Markeren als gelezen `mail-open`, Markeren als ongelezen `mail`, Verplaatsen naar map `folder-input`, Markeer als spam `shield-alert`, Geen spam `shield-check`, and `list-checks` on "Selecteer ongelezen". The bar is one compact row, with "Selectie wissen" next to "Selecteer ongelezen". `Index.vue` passes the table builder's `DEFAULT_ROW_ACTION_ICONS`, so the app registers nothing.
- The bar counts with a noun: "1 bericht geselecteerd", "3 berichten geselecteerd", and on the contacts page "1 contact geselecteerd". New translations `selected_message`, `selected_messages`, `selected_contact` and `selected_contacts` (nl and en). The count sits above "Selecteer ongelezen" and "Selectie wissen", the action buttons to the right of them.
- Needs `tranquil-tools/laravel-vue-table-builder` ^1.30 (with `tranquil-tools/laravel-table-builder` ^1.16). Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.21.1 - 2026-12-05
- Allow j87nl/laravel-mailbox 0.17, which can store a copy of the mail your app sends in the Sent folder. Nothing changes in this package.

## 0.21.0 - 2026-12-03
- Attachments on the message view are one joined split button each: the main segment shows an icon for the file type (image, PDF or text, spreadsheet, archive, audio, video or a plain file, judged on the content type and else the extension) and the filename, and opens the preview or downloads as before (a click with a modifier key or the middle button still downloads). Directly attached to its right, behind a thin divider and sharing the border, is a narrow icon-only segment per allowed attachment action, with the action label as tooltip (`title`) and in its `aria-label`, which opens the target dialog. Each segment has its own focus ring, and on a phone the segments are at least 44 px tall and round off as a pill. The preview dialog keeps its own action buttons. New components `AttachmentButton` and `MailboxIcon`, and new helper `@mailbox/icons` (`mailboxIcons`, `attachmentIcon()`, `actionIcon()`, `MAILBOX_DEFAULT_ACTION_ICON`) with a small set of Lucide icons. See `docs/pages/messages.md#attachments`.
- Attachment actions can name an icon: an optional `icon(): string` method on the action class returns a Lucide icon name (`folder-input`, `folder-plus`, `folder`, `save`, `archive`, `download`, `file-down`, `file-input`, `upload`, `inbox`, `paperclip` or `share`). It is not part of the `AttachmentAction` interface, so existing actions keep working and get `folder-input`; an unknown name shows `folder-input` too. The `attachmentActions` prop carries the new key `icon`. See `docs/attachment-actions.md#icon`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.20.0 - 2026-12-03
- Attachment preview: images (GIF, JPEG, PNG, WebP, SVG) and PDFs open in a dialog on the message view instead of downloading, with the filename, the image or the browser's PDF viewer, Download and Close (Esc, the backdrop and Close close it, focus returns to the attachment). Other types keep downloading, and a click with a modifier key or the middle button still downloads. New route `mailbox.attachments.preview` (`accessMailbox`, like the download): only those six media types, judged on the part on the server, are served inline with their own `Content-Type`, `nosniff` and a private cache; every other type answers `404`. SVG gets the locked-down `sandbox` policy of inline images, PDF only `frame-ancestors 'self'` and no sandbox, so Chrome's viewer renders it. See `docs/pages/messages.md#preview`.
- Attachment actions: an app can offer its own actions on an attachment, such as saving a copy to a document library. New config key `attachment_actions` (default `[]`, so nothing changes without it) lists classes implementing `J87NL\VueMailbox\Contracts\AttachmentAction` (`key`, `label`, `targetLabel`, `authorize`, `targets`, `handle`), which get a `J87NL\VueMailbox\Support\AttachmentFile` with the contents, filename, content type, mailbox, message and user, and can refuse with `AttachmentActionFailed`. The message view shows a button per allowed action next to each attachment and in the preview; it opens a dialog to pick the target and posts to the new route `mailbox.attachments.actions` (`accessMailbox` plus the action's `authorize()`), which is throttled to 30 requests per minute per user and redirects back with a `success` or `error` flash message. See `docs/attachment-actions.md`.
- New prop `attachmentActions` on the message view, and the attachments carry `index`, `preview_url` and `actions_url`. New components `ModalDialog`, `AttachmentPreview` and `AttachmentActionDialog`, new types `MailboxAttachmentAction` and `MailboxAttachmentActionTarget`, and new translations `download` and `preview` (nl and en). See `docs/frontend/components.md#modaldialog`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.19.1 - 2026-12-01
- Address book page: "Nieuw contact" moved from the header into the sidebar, on top as a full-width button like "Nieuw bericht" on the folder page, and the sidebar shows the address book as the active item. On a phone the sidebar stays hidden and "Nieuw contact" stays in the header. See `docs/pages/contacts.md#list`.
- Rebuild the frontend (`npm run build`).

## 0.19.0 - 2026-12-01
- Delete an empty folder: a manager of the mailbox (`manageMailbox`) gets "Map verwijderen" on the folder page (on a phone in the "⋯" menu) for a folder with the role `custom`, no messages and no subfolders. It confirms through the `confirm` injection and sends `DELETE {mailbox}/folders/{folder}` (new route `mailbox.folders.destroy`, `manageMailbox`), which runs the core `DeleteFolder`: it deletes the folder on the IMAP server, writes a `folder_deleted` audit entry and removes the folder row, then redirects to the inbox. A system folder, a folder with messages (stored or on the server) or with subfolders is refused with an error on `folder`, shown above the message list. New prop `folderDestroyUrl` and new translations `folder_delete`, `folder_delete_confirm` and `folder_deleted` (nl and en). See `docs/pages/folders.md#deleting-a-folder`.
- Folder page on a phone: the header with the folder name sticks to the top of the screen while the list scrolls, and Vernieuwen moved from the "⋯" menu into that header as an icon-only button (circular arrows, `aria-label` and `title` "Vernieuwen", spinning while it refreshes), so it no longer scrolls away. The desktop layout does not change. See `docs/pages/folders.md#on-a-phone`.
- Requires `j87nl/laravel-mailbox` ^0.16. Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.18.1 - 2026-12-01
- Settings edit page in open mode (core `access.mode` `open`): the access section shows the notice "Open modus: iedereen met een account heeft Lezen en werken op elke actieve mailbox. Toegangsregels hieronder hebben geen effect." above the access table and no longer offers the form to add access, because open mode never reads the access rows. Existing rows stay listed with their delete button, so they can be cleaned up. New prop `accessOpen`, and `accessForm` is `null` in open mode. Restricted mode does not change. See `docs/pages/settings.md#open-mode`.
- `mailbox.settings.access.store` refuses new access in open mode with a validation error on `accessor`, so the route matches the page.
- New translation `access_open` (nl and en).
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.18.0 - 2026-11-30
- Phone layout below 768 px. Folder page: the folder name opens a drawer with the whole folder tree, unread counts, the address book and "Map toevoegen" (new component `FolderSheet`), the address one truncated line, and the toolbar buttons move into one "⋯" menu (new component `OverflowMenu`) next to "Nieuw". The message list becomes a two-line mail-app list (sender and date, subject with paperclip and conversation count, a dot and bold for unread) through the TableBuilder tile layout (`MessagesTable` now has `gridBelow('md')`), with a full-width search and no column picker or sort select. Checkboxes and the bulk actions bar only appear in selection mode (menu "Selecteren" or a long press), and the bar sticks to the bottom of the screen once a row is selected. The desktop layout, including the always visible bulk actions bar of 0.17, does not change; on desktop only the frame change below and long subjects wrapping instead of overflowing are new. See `docs/pages/folders.md#on-a-phone`.
- Short dates in the phone list: "17:45" today, the weekday for the six days before, "24 nov" this year, "24-11-2025" before, in the display timezone and the app locale. New hidden column `received_short` (`MessagesTable::SHORT_DATE`) and class `J87NL\VueMailbox\Support\ShortDate`. See `docs/tables.md#messagestable`.
- Message view on a phone: a top bar with a back arrow and a "⋯" menu (previous, next, notifications), sender and date under the subject with the recipients behind "Details", attachments as chips, a move select, and a sticky bottom bar with Reply, Forward, Archive, Delete and a "⋯" menu for the other actions (`MessageActions` with the new `variant="bar"` and `extraItems` props). See `docs/pages/messages.md#on-a-phone`.
- The message frame limits images and tables to its width and breaks long words and links, so a wide newsletter no longer widens the page.
- Compose on a phone fills the screen width and the HugeRTE toolbar scrolls sideways instead of wrapping. See `docs/pages/compose.md#on-a-phone`.
- Mailbox menu: an app can add entries to the phone menus by providing a function under `mailboxMenu` (`MAILBOX_MENU` and `useMailboxMenu()` from `@mailbox/menu`). See `docs/frontend/components.md#mailbox-menu`.
- New config key `browser_notifications` (default `true`): `false` hides the in-tab notifications toggle and answers `404` on `mailbox.notifications`, for apps that send Web Push themselves. See `docs/notifications.md#turning-them-off-for-the-whole-app`.
- New translations `cancel_selection`, `details`, `folders`, `more_actions`, `open_mailbox`, `select_messages` and `unread` (nl and en).
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.17.0 - 2026-11-23
- The bulk actions bar of the messages table stays visible without a selection for users with `workInMailbox`: it shows 0 selected and its menu is disabled until a message is selected, so the actions are discoverable before selecting. Readers have no bulk actions and see no bar. See `docs/tables.md#messagestable`.
- Requires `tranquil-tools/laravel-vue-table-builder` ^1.20 (with `tranquil-tools/laravel-table-builder` ^1.6). Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.16.1 - 2026-11-23
- Allows `j87nl/laravel-mailbox` ^0.15 next to ^0.13 and ^0.14, so apps can install the core release that keeps a spam verdict when a message moves to another folder (new table `mailbox_spam_verdicts`). Nothing changes in this package. See `docs/upgrading.md`.

## 0.16.0 - 2026-11-17
- Previous and next on the message page: new props `previousUrl` and `nextUrl` link the message above and below the open one in the message list it came from, same folder, with the search, filters and sort of the list query (`messages_*`), which the links keep. In the conversation view they step from conversation to conversation. `null` at the ends of the list. The server finds each neighbour with at most two `limit 1` queries on the core's `(mailbox_folder_id, sent_at)` index. New class `J87NL\VueMailbox\Support\MessageNeighbours` and new method `MessagesTable::groupsConversations()`. See `docs/pages/messages.md#previous-and-next`.
- The message view shows "Vorige" and "Volgende" next to Back, disabled at the ends of the list, and J opens the next message and K the previous one, as in Gmail. The keys are ignored while typing in an input, textarea, select or editable element, inside a modal dialog and with a modifier key. New helper `useMessageHotkeys()` from `@mailbox/hotkeys` and new translations `next_message`, `next_message_hint`, `previous_message` and `previous_message_hint` (nl and en). See `docs/pages/messages.md#keyboard-shortcuts` and `docs/frontend/components.md#message-hotkeys`.
- `mailbox.messages.actions` accepts `open_next` (boolean). With `archive` of exactly one message it redirects to the next message of the list, with the list query kept, instead of the folder; at the end of the list it still lands on the folder. See `docs/pages/folders.md#message-actions`.
- "Daarna volgende openen" next to Archive on the message view: with it on, Archive sends `open_next` and opens the next message of the list instead of returning to it, or the list when there is no next one. The choice is stored per browser in `localStorage` (`vue-mailbox.open-next-after-archive`), like the notification toggle, because it is a personal reading habit and not a setting of a shared mailbox. Off by default. New helper `useOpenNextAfterArchive()` and `MAILBOX_OPEN_NEXT_STORAGE_KEY` from `@mailbox/archiveNext` and new translations `open_next_after_archive` and `open_next_after_archive_hint` (nl and en). See `docs/pages/messages.md#open-the-next-message-after-archiving`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.15.0 - 2026-11-13
- Delete a whole conversation: `mailbox.messages.actions` accepts `delete_conversation` with the id of one message (any other selection answers `422`). The server looks up the conversation itself, across folders and without the limit of 50 of the message page, with the same All Mail rule. Outside the trash it moves every message of the conversation that is not in the trash to the trash and leaves the messages already there alone. On a message in the trash it permanently deletes only the conversation's messages in the trash. Same `workInMailbox` gate as `delete`. New class `J87NL\VueMailbox\Support\ConversationMessages`, which the message page now also uses for its conversation list. See `docs/pages/folders.md#message-actions`.
- Delete in the message view asks "Alleen dit bericht", "Hele conversatie" or "Annuleren" when the conversation lists more than one message, also when the mailbox has "Bevestigen bij verwijderen" off. It asks through the new Vue injection `mailboxChoice` (`MAILBOX_CHOICE` and `useMailboxChoice()` from `@mailbox/choice`): `(options: { title: string, choices: { value: string, label: string, destructive?: boolean }[] }) => Promise<string | null>`. Without it the message view deletes only the open message, with the existing `confirm` when `confirmDelete` is true. New prop `conversationCount` on `MessageActions`, passed by the message view to the toolbar and the full-screen actions, and new translations `delete_conversation_title`, `delete_this_message` and `delete_whole_conversation` (nl and en). See `docs/frontend/components.md#choices`.
- Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.14.1 - 2026-11-11
- Allows `j87nl/laravel-mailbox` ^0.14 next to ^0.13, so apps can install the core release that stores the mail server's spam verdict (`server_spam_flag`, `server_spam_score`). Nothing changes in this package. See `docs/upgrading.md`.

## 0.14.0 - 2026-11-11

- **Requires `j87nl/laravel-mailbox` ^0.13**, which adds the spam filter: the mailbox's `spam_filter_mode`, the verdict on each message (`spam_score`, `spam_reason`, `spam_status`) and the allowlist. Publish the core migrations again and migrate. The "Spamfilter" select of the core `MailboxForm` shows on the mailbox settings page without changes here. See `docs/upgrading.md`.
- Spam badges: a message the core spam filter marked shows "Mogelijk spam" (`spam_status` `suggested`) or "Door filter naar spam" (`moved`) before its subject in the message list, with the score and reason as tooltip, and after its subject on the message page with the score and reason below it. New prop `spam` (`{ status, label, detail }` or `null`) on the message view, new type `SpamBadge`, new class `J87NL\VueMailbox\Support\SpamBadge` and new translations `spam_suggested`, `spam_moved` and `spam_score` (nl and en). See `docs/pages/messages.md#spam-filter` and `docs/tables.md#messagestable`.
- "Geen spam" on a message the spam filter suggested: `mailbox.messages.actions` accepts `not_junk` for a message with `spam_status` `suggested` in the inbox while the mailbox's `spam_filter_mode` is not `off` (other messages outside the junk folder, also suggested ones in Trash, Archive, Sent or Drafts, still answer `422`). It calls the core `MarkJunk::notJunk()` with the user, so the message stays in the inbox, gets `released` and its sender lands on the mailbox's allowlist. The message view gets the prop `spamSuggested` and `MessageActions` shows "Geen spam" next to "Markeer als spam" when it is true. The inbox list of such a mailbox gets a "Geen spam" bulk action that only touches the selected suggested messages and does nothing for a selection without one. Same `workInMailbox` gate as the other spam actions. See `docs/pages/folders.md#message-actions`.
- Filter "Voorstellen": the message list of a mailbox whose `spam_filter_mode` is not `off` has a "Spam" select filter on `spam_status` that lists the messages the spam filter suggested. It is kept in the URL as `messages_filter[spam_status]=suggested`, like the search. New translations `spam_filter`, `spam_filter_all` and `spam_filter_suggested` (nl and en). See `docs/tables.md#messagestable`.
- Trusted senders per mailbox: the mailbox settings page has a "Vertrouwde afzenders" section (`spamAllowlistTable`, `spamAllowlistForm`) with the new `SpamAllowlistTable` and `J87NL\VueMailbox\Forms\SpamAllowlistForm`, and the routes `mailbox.settings.spam-allowlist.store` (`POST settings/{mailbox}/spam-allowlist`) and `mailbox.settings.spam-allowlist.destroy` (`DELETE settings/{mailbox}/spam-allowlist/{entry}`), both `manageMailbox`. Adding goes through the core `SpamAllowlist::add()` (source `manual`), removing through `SpamAllowlist::remove()`. Global entries (`mailbox_id` `null`) are listed read-only; an entry of another mailbox or a global one answers `404` on delete. New translations `spam_allowlist*` (nl and en). See `docs/pages/settings.md#trusted-senders`.
- **Migration:** publish the core migrations again and migrate (`php artisan vendor:publish --tag=mailbox-migrations` and `php artisan migrate`). Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.13.1 - 2026-11-05

- A message the mail server refuses (for example `550 5.7.1` for suspected spam) no longer ends in a server error page. Nothing is sent, the compose form keeps the message and shows the server's answer on the body field (new translation `send_failed`). See `docs/pages/compose.md#sending`.
- Back from a message keeps the search, filters, sort and page of the message list. The row link carries the list's `messages_*` query parameters, and the message page passes them on to `backUrl`, `composeUrl`, `actionsUrl` and the conversation links. The redirects after sending a reply and after an action keep them too, and "Load images" keeps the current query. See `docs/pages/messages.md#back-to-the-list`.

## 0.13.0 - 2026-11-04

- **Requires `j87nl/laravel-mailbox` ^0.12**, which syncs Gmail's All Mail within `sync.initial_days`. All Mail now shows as synced, with its unread count and the "Oudere berichten ophalen" button.
- The conversation on the message page lists each message once: a copy with the same `Message-ID` as the open message is left out, and so is a copy in Gmail's All Mail of a message that is also cached in another folder. Before, with All Mail synced, every Gmail message showed up twice.
- Tests that used All Mail as the example of a skipped folder use Important.

## 0.12.0 - 2026-11-03

- **Requires `tranquil-tools/laravel-vue-table-builder` ^1.14** for row links that Tab and Enter reach.
- The tables are compact: every table extends the new `J87NL\VueMailbox\Tables\MailboxTable`, which sets the cell and header classes to `px-3 py-2`.
- A contact row opens the contact form (`mailbox.contacts.edit`) on a click or with Tab and Enter, only with `workInMailbox`, the ability that route needs. The separate Edit row action is gone. The message, mailbox and template rows keep their row links; `MailboxAccessTable` has none. See `docs/tables.md`.

## 0.11.0 - 2026-11-03

- **Requires `j87nl/laravel-mailbox` ^0.11** for message templates, `MarkJunk` and `mailboxes.confirm_delete`. Publish the core migrations again and migrate.
- Message templates: the mailbox settings page has a "Berichtsjablonen" section (`templatesTable`, `templateCreateUrl`) with the new `MailboxTemplatesTable` and the routes `mailbox.settings.templates.create|store|edit|update|destroy` (`manageMailbox`). The new page `settings_template` (default `mailbox/Settings/Template`) edits a template with the core `TemplateForm`, the placeholders listed below the editor. Compose gets the `templates` prop and a "Sjabloon kiezen" select. Choosing one calls the new `mailbox.templates.render` (`GET {mailbox}/templates/{template}/render`, `workInMailbox`), which fills the placeholders with the core `RenderTemplate` for the first recipient and the current subject, and puts the result above the body. The subject is only filled when it is empty. See `docs/pages/compose.md#templates` and `docs/pages/settings.md#message-templates`.
- Spam: `mailbox.messages.actions` accepts `junk` and `not_junk` (core `MarkJunk`). The message view shows "Markeer als spam", or "Geen spam" in the junk folder (none in Sent and Drafts), based on the new `folderRole` prop. The message list has the same as bulk action. See `docs/pages/folders.md#message-actions`.
- **Behaviour change:** deleting messages, from the message view and the bulk action, only asks for confirmation when the mailbox has "Bevestigen bij verwijderen" (`confirm_delete`) on. It is off by default, also for existing mailboxes. New `confirmDelete` prop on the message view. See `docs/pages/settings.md#delete-confirmation`.
- The compose header wraps on narrow screens, so the template select and Cancel stay visible.
- **Migration:** publish the core migrations again and migrate (`php artisan vendor:publish --tag=mailbox-migrations` and `php artisan migrate`). Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.10.0 - 2026-10-30

- **Requires `j87nl/laravel-mailbox` ^0.10.** This release drops support for core 0.5.3 up to 0.9 and needs the core 0.10 migration: publish the core migrations again and migrate.
- New route `mailbox.folders.older` (`POST {mailbox}/folders/{folder}/older`, `accessMailbox`, `throttle:vue-mailbox-refresh`): queues the core `FetchOlderMessagesJob` for the folder and returns to it. A folder that is not selectable, not synced or `older_exhausted` answers `404`. See `docs/routes.md`.
- New lazy prop `olderMessagesUrl` on `mailbox/Index`: the `mailbox.folders.older` URL when the core's `message_count` of the open folder is higher than its stored messages and the folder is not `older_exhausted`, `null` otherwise and for folders that are not selectable or not synced. One count query for the open folder only, and only when the prop is asked for.
- The folder page shows "Oudere berichten ophalen" (`fetch_older`, `ui.button`) in the toolbar when `olderMessagesUrl` is set. A click posts to it and shows "Bezig met ophalen…" (`fetching_older`). After a successful post the page reloads `table`, `folders` and `olderMessagesUrl` every five seconds, at most four times, until the table total or `olderMessagesUrl` changes. A failed post or another folder ends the pending state. Before, a folder could show unread mail from before the sync window in its count while its list stayed empty. See `docs/pages/folders.md#older-messages`.
- `composer.json` requires `j87nl/laravel-mailbox` `^0.10` (was `^0.5.3||^0.6||^0.7||^0.8||^0.9`): the route and prop use `FetchOlderMessagesJob`, `message_count` and `older_exhausted` from core 0.10.
- **Migration:** publish the core migrations again and migrate (`php artisan vendor:publish --tag=mailbox-migrations` and `php artisan migrate`) to add `mailbox_folders.message_count`. Rebuild the frontend (`npm run build`). See `docs/upgrading.md`.

## 0.9.4 - 2026-10-30

- `FolderList` shows hover and the active folder with a translucent background, so both stay visible on a gray host page. The active folder no longer lightens on hover.
- `ui.select` keeps room on the right (`pr-8`) for the caret, which ran through the text of the mailbox switcher and the "Move to" select with `@tailwindcss/forms`.
- Docs: `docs/frontend/components.md` describes the folder states and the right padding of `ui.select`.
- No migration and no config publish. Rebuild the frontend (`npm run build`).

## 0.9.3 - 2026-10-29

- `composer.json` allows `j87nl/laravel-mailbox` 0.9 (`^0.5.3||^0.6||^0.7||^0.8||^0.9`). Core 0.9 marks its MCP tools as open world and adds `MailboxMcp::readTools()`; nothing changes in the UI. See `docs/upgrading.md`.
- Docs: `docs/installation.md` names the supported core versions (0.5.3 up to 0.9).
- No migration, no config publish and no frontend rebuild needed.

## 0.9.2 - 2026-10-29

- `composer.json` allows `j87nl/laravel-mailbox` 0.8 (`^0.5.3||^0.6||^0.7||^0.8`). With core 0.8 a user with `Manage` on an inactive mailbox, through their own row or a group, passes `manageAnyMailbox`, sees the mailbox in the `MailboxesTable`, opens `mailbox.settings.edit` and can set it active again through `mailbox.settings.update`, also without `MAILBOX_ADMINS`. The folder, message, compose, refresh and notification routes still refuse them, and `mailbox.index` sends them to the settings when they have no active mailbox. A non-admin creator of an inactive mailbox now reaches its edit page through the `Manage` row `store` grants. No code change in this package was needed.
- Docs: new section `docs/pages/settings.md#inactive-mailboxes`, and `docs/installation.md`, `docs/routes.md`, `docs/tables.md` and `docs/upgrading.md` describe managers of inactive mailboxes.
- No migration, no config publish and no frontend rebuild needed.

## 0.9.1 - 2026-10-28

- Docs: `docs/installation.md` and `docs/navigation.md` state the menu gate as `@canany(['accessAnyMailbox', 'manageAnyMailbox'])`, say that `manageAnyMailbox` comes from this package and not from the core, and what an app without this package gates on. `docs/installation.md` notes that from `j87nl/laravel-mailbox` 0.7 a user filtered out by `access.user_query` passes no mailbox ability, also as admin or in open mode.
- `composer.json` allows `j87nl/laravel-mailbox` 0.7 (`^0.5.3||^0.6||^0.7`), so the core with `access.user_query` for admins and open mode can be installed next to this package.
- No migration, no config publish and no frontend rebuild needed.

## 0.9.0 - 2026-10-28

- `mailbox.index` lets in users who pass `accessAnyMailbox` or `manageAnyMailbox`. A user who passes an app-defined `manageMailboxes` but has no mailbox to open is now redirected to `mailbox.settings.index` instead of getting a 403. The route no longer has the `can:accessAnyMailbox` middleware; `FolderController::index()` checks both abilities. Gate the menu item on both, see `docs/navigation.md#menu-gate`.
- `mailbox:install` adds the `@mailbox` alias to a Vite config whose `resolve.alias` is an array of `{ find, replacement }` entries, and imports `fileURLToPath` from `node:url` when needed. Before, it could only patch the object form. New `J87NL\VueMailbox\Support\ViteAliasArray`.
- `docs/installation.md`: `composer require j87nl/laravel-vue-mailbox:^0.9 -W` and why (an app with older `tranquil-tools/*` locked otherwise silently gets 0.1.x), the alias array, an example for apps on `resolvePageComponent()` with `./Pages`, wrapping the package pages in the app layout (`page.layout ??= Layout`), the `confirm` provide, and the lazy registration of the HugeRTE editor with the plugins imported after it.
- Allows `j87nl/laravel-mailbox` ^0.6 next to ^0.5.3, for its `access.user_query` and per-group `query`.
- No migration, no config publish and no frontend rebuild needed. See `docs/upgrading.md`.

## 0.8.2 - 2026-10-26

- Folders that the core does not sync (Gmail's All Mail, Important and Starred, `mailbox.sync.skip_special_use` in `j87nl/laravel-mailbox` 0.5.3) are marked. Every entry of the `folders` prop and the `folder` prop have a new boolean `syncs`, `false` when `MailboxFolder::skipsSync()` is true. The folder page has a new prop `syncNotice`: the translated explanation for such a folder, `null` otherwise.
- `FolderList` shows these folders muted with a "Niet gesynct" badge and a tooltip with the explanation. They stay clickable. The default `Index` page shows the explanation above the list.
- New translations `not_synced` and `not_synced_hint` in `vue-mailbox::mailbox` (nl and en).
- Requires `j87nl/laravel-mailbox` ^0.5.3. Rebuild the frontend after updating. See `docs/upgrading.md`.

## 0.8.1 - 2026-10-26

- Browser notifications are switched per mailbox. The toggle on the folder page and the message view now switches the open mailbox only ("Meldingen aanzetten voor deze mailbox" / "Meldingen uitzetten voor deze mailbox", nl and en). `NotificationToggle` and `useMailboxNotifications()` take a `mailboxId`; without it they switch all mailboxes at once as before.
- The choice is stored per browser as a map of mailbox ids in `localStorage` (`vue-mailbox.notifications`). The value `on` of 0.8.0 means all mailboxes the user may read and becomes that map on the first poll, so existing users keep their notifications. The tab does not poll when no mailbox has notifications on.
- `mailbox.notifications` takes optional `mailboxes[]` ids and only returns messages of those mailboxes the user may read; ids of other mailboxes are ignored, ids that are not whole numbers answer `422`. The answer has a new `mailboxes` key with the ids it used.
- Copied `Index` or `Show` pages pass `:mailbox-id="mailbox.id"` to the toggle. See `docs/upgrading.md`.

## 0.8.0 - 2026-10-26

- Browser notifications for new mail while a page of the app is open (no service worker, no web push). The folder page and the message view have a toggle, the new `NotificationToggle` component ("Meldingen aanzetten" / "Meldingen uitzetten", disabled with "Meldingen geblokkeerd door browser" when the user denied the permission). It asks the browser for permission only on a click, never on load, and remembers the choice per browser in `localStorage` (`vue-mailbox.notifications`). See `docs/notifications.md`.
- While notifications are on, the open tab polls the new route `GET notifications?after=<cursor>` (`mailbox.notifications`) every `vue-mailbox.poll_seconds` seconds. It needs `accessAnyMailbox`, is throttled to 60 requests per minute per user (`VueMailboxServiceProvider::NOTIFICATIONS_LIMITER`) and returns the unread INBOX messages newer than the cursor and sent in the last 24 hours (or undated) of the active mailboxes the user passes `accessMailbox` for, skipping messages sent from those mailbox addresses or the user's own address: `count`, the newest ten as `messages` (`MailboxNotifications::LIMIT`) and the next `cursor`. The first poll only fetches the cursor, so messages that were already there get no notification.
- One notification per new message (sender, subject and mailbox name), or one "N nieuwe berichten" notification when more than three arrive in one poll. Clicking focuses the tab and opens the message. A message in the folder on screen is skipped while the tab is visible and focused.
- The logic is the composable `useMailboxNotifications()` in `@mailbox/notifications`, so a host can put the toggle in its own layout. `ShareMailboxTranslations` and `ShareMailboxNavigation` share the new prop `vueMailboxNotifications` (`url`, `poll_seconds`, translated `labels`), `null` without `accessAnyMailbox`.
- New `MailboxNavigation::visible($user)`: the active mailboxes the user may open, as models.
- New translations `new_messages` and `notifications_*` in `vue-mailbox::mailbox` (nl and en).
- Rebuild the frontend after updating. See `docs/upgrading.md`.

## 0.7.0 - 2026-10-24

- The access form on the mailbox settings page no longer sends every user and group to the browser. Its `accessor` select searches the new route `GET settings/{mailbox}/accessors?q=<term>` (`mailbox.settings.accessors`) from two characters on, which returns at most 20 matching users (by name or e-mail) and groups (by label) as `[{value, label}]`. The route needs `manageMailbox`, like the rest of the access section, and is throttled to 60 requests per minute per user (`ACCESSOR_SEARCH_LIMITER`).
- Granting access validates the accessor with the core `ExistingAccessor` rule instead of comparing it with the full list.
- Requires `j87nl/laravel-mailbox` ^0.5.0 and `tranquil-tools/laravel-vue-form-builder` ^1.13. Rebuild the frontend after updating. See `docs/upgrading.md`.

## 0.6.0 - 2026-10-24

This release needs the core migration of `j87nl/laravel-mailbox` 0.4.0 and drops the attachment column. After deploying, run `php artisan mailbox:threads` once.

- Requires `j87nl/laravel-mailbox` ^0.4.0 (publish and run its new migration `add_conversations_to_mailbox_tables`, then run `php artisan mailbox:threads` once).
- New `J87NL\VueMailbox\Support\MailboxNavigation::for($user)`: the active mailboxes the user may open, sorted by name, with `id`, `name`, `email`, `unseen` (inbox unread count), `url` and `active_path`, for a host menu with one item per mailbox. The new `ShareMailboxNavigation` middleware shares it as the Inertia prop `mailboxNavigation`. See `docs/navigation.md`.
- The folder page shows only the folders of the open mailbox. The stacked list of all mailboxes is replaced by a compact mailbox switcher at the top, shown when the user has more than one mailbox; the new config key `mailbox_switcher` (default `true`) turns it off for hosts that list the mailboxes in their own menu. The `mailboxes` prop items now carry `unseen` and `active_path`.
- The message list has no attachment column any more: a paperclip icon (with a translated accessible label) follows the subject of a message with attachments.
- Conversation view: when a mailbox has the core `conversation_view` setting on, the message list shows one row per conversation (latest message, message count, bold while any message is unread), a bulk action on that row runs on the whole conversation in the folder, and the message view gets a `conversation` prop with up to 50 messages of the conversation across folders, around the open message. While a search or filter is active the list shows the matching messages instead of conversations, and bulk actions run on the selected messages only.
- The reading pane uses the height left in the viewport and keeps growing with its content when images load. A Full screen button opens the message in a package-owned full-screen dialog with the message actions; Esc and Close close it, the rest of the page is `inert` while it is open, and flag and unflag keep it open. The actions are the new `MessageActions` component. The page has an `actions` slot for host actions, rendered in the toolbar and in the full-screen dialog. The frame's title is translated (`message_frame_title`).
- Refresh button on the folder page: `POST {mailbox}/folders/{folder}/refresh` (`mailbox.folders.refresh`, `accessMailbox`, 12 a minute per user through the package's own rate limiter `vue-mailbox-refresh`) queues a sync of the folder even when it synced less than a minute ago. The table poll now also reloads the folder list, so unread counts follow.
- The shared `vue_mailbox_translations` prop also holds this package's own `vue-mailbox::mailbox` keys (`close`, `conversation`, `has_attachments`, `message_frame_title`, `open_fullscreen`, `refresh`, `refreshing`, `switch_mailbox`).
- The compose body sanitises the mailbox signature again with the core `MessageHtml::sanitizeSignature()`, so a signature stored outside `SaveMailbox` cannot bring active content into the editor.
- Opening a message whose remote copy is gone (moved or relabelled in another client) is no longer reported as an error: `MessageBodyLoader` writes an info line to the log, forgets the row and returns to the folder with the "no longer on the server" message.
- New `configureMailboxUi()` in `@mailbox/ui`: an app replaces the button, select, panel and text classes of the default pages with its own (for example its button variants and theme colours) once in its entrypoint. `ui` is now typed as `MailboxUi`. Without a call nothing changes.
- The message view shows a flag before the subject of a flagged message (new translation `flagged`, nl and en).
- Creating a mailbox grants the creator `Manage` on it when they could not manage it otherwise, for apps that let non-admins pass `manageMailboxes`. Before, such a creator was sent to the edit page of the new mailbox and got a 403. Admins (`MAILBOX_ADMINS`) get no row, as before. When the grant fails, the new mailbox is deleted again; the connection test and the queued sync run outside any database transaction. The core still lets only admins manage an inactive mailbox, so a non-admin who creates an inactive mailbox gets a 403 on its edit page unless the app defines `manageMailbox` itself.
- `mailbox.settings.destroy` now needs `manageMailbox` on the mailbox as well as `manageMailboxes`, so an app that lets non-admins pass `manageMailboxes` no longer lets them delete a mailbox they have no access to. Admins (`MAILBOX_ADMINS`) manage every mailbox, so nothing changes for them.
- The mailbox settings pages drop their `p-4` padding when a layout provides `pagePadding` as `false` (`useMailboxPagePadding()` from `@mailbox/padding`), so a host can render them inside a settings layout that pads its content itself. Without a provider nothing changes.

## 0.5.3 - 2026-10-23

- Bulk actions and row actions in the message list, the contacts list, the mailbox settings list and the access table ask through the app's `confirm` function (the same one the message view uses) instead of the browser's `window.confirm`.

## 0.5.2 - 2026-10-23

- Requires `j87nl/laravel-mailbox` ^0.3.4.
- Opening a message marks it read with the core's `MarkMessages::readInBackground()`: the row, the unread count and the audit trail change right away, the `\Seen` flag is set on the server after the response. Opening no longer waits for that IMAP round trip.
- Inline images and attachment downloads are served from the raw message the core caches on the first fetch, so a message with many inline images costs one IMAP fetch instead of one per image. The routes keep their signature and access checks.

## 0.5.1 - 2026-10-23

- `mailbox.index` no longer answers `404` when the user can open no active mailbox. A user with `manageAnyMailbox` is redirected to `mailbox.settings.index`; anyone else gets the new empty state page `vue-mailbox.pages.empty` (default `mailbox/Empty`, props `title` and `hint`): "No mailbox has been set up for you yet", ask an administrator.
- The package ships its own translation file `vue-mailbox::mailbox` (nl and en) for the empty state, publishable with the `vue-mailbox-translations` tag.
- The default pages ask for delete confirmations through `useMailboxConfirm()` from `@mailbox/confirm`, which injects the host's `confirm` function (the same key as `j87nl/laravel-vue-cms`), instead of `window.confirm`. Without a provided function a delete does nothing.
- Upgrade: an app with copied pages and no `mailbox/` resolver branch points the new `empty` page name at a copy. See `docs/upgrading.md`.

## 0.5.0 - 2026-10-23

- **Breaking:** the Vue pages stay in the package by default (like `j87nl/laravel-vue-cms`). The default page names in `vue-mailbox.pages.*` start with `mailbox/` (`mailbox/Index`, `mailbox/Show`, `mailbox/Compose`, `mailbox/Contacts/Index`, `mailbox/Contacts/Edit`, `mailbox/Settings/Index`, `mailbox/Settings/Edit`), and the files moved inside the package from `resources/js/pages/Mailbox/*` to `resources/js/pages/*`. The host's Inertia resolver loads names that start with `mailbox/` from `@mailbox/pages` (also in `ssr.ts`). The components, `types.ts`, `translations.ts` and `ui.ts` did not move.
- **Upgrade:** compatibility runs only through the config. An app whose published `config/vue-mailbox.php` names its own copies for every key (such as Trefpunt) needs no app change. These apps break at runtime ("page not found") until they act: an app with copies in `resources/js/pages/Mailbox` but no published config or no `pages` in it, and an app that loaded `Mailbox/*` from the vendor directory as the 0.4 docs suggested. They point the names at their copies, or switch to `mailbox/` and add the resolver branch. See `docs/upgrading.md`.
- A `pages` array in the published config is merged with the defaults per key, so a key left out keeps its default instead of rendering `null` (which threw).
- `mailbox:install --pages` still copies the pages to `resources/js/pages/Mailbox` with the same file names as before, and now also changes every default page name in `config/vue-mailbox.php` (single or double quoted) to its copy (`mailbox/Index` becomes `Mailbox/Index`). Names the app changed itself are left alone.
- `mailbox:install` warns when `resources/js/pages/Mailbox/Index.vue` exists while the `index` page name starts with `mailbox/`, so unused copies do not go unnoticed, and when a `Mailbox/...` page name has no file in `resources/js/pages`, so an app that loaded the pages from the vendor directory hears about it. Without `--pages` it reminds you to add the resolver branch.
- The docs describe the resolver (typed as `import.meta.glob<{ default: DefineComponent }>`), apps on the `@inertiajs/vite` plugin without a resolver of their own, SSR, the Tailwind source `vendor/j87nl/laravel-vue-mailbox/resources/js` (the whole folder, `ui.ts` included) and an upgrade page.

## 0.4.0 - 2026-10-21

- **Breaking:** `mailbox.settings.index` needs the new ability `manageAnyMailbox` (`manageMailboxes`, or `manageMailbox` on at least one mailbox). It is only defined when the host has not defined it, and follows the host's own `manageMailboxes` and `manageMailbox`. Gate the host's settings menu link on it. `MailboxesTable::authorize()` checks the same ability. Upgrade: users who manage no mailbox now get a 403 instead of an empty list, so show the host's settings link only with `@can('manageAnyMailbox')`. A host that already shows it only for `manageMailboxes` (such as Trefpunt) needs no change.
- `InlineUrls::urlPrefix()` ends with a slash again, so it no longer matches URLs that merely start with the same path.
- Compose with a source message refuses an unknown `?mode=` with a 404 instead of treating it as a reply; a non-string `mode` (such as `mode[]=`) also gives a 404 instead of a 500.
- The README says the host's Inertia page resolver must find the `Mailbox/*` pages.

## 0.3.1 - 2026-10-19

- Requires `j87nl/laravel-mailbox` ^0.3.2, which no longer allows vulnerable versions of `directorytree/imapengine`, `symfony/html-sanitizer` and `symfony/mailer`.

## 0.3.0 - 2026-10-14

- Reply, reply all and forward quote the original HTML like Gmail: "On … wrote:" above a bordered blockquote, or a "Forwarded message" header block with From, Date, Subject, To and Cc. Inline images show in the editor and are sent as embedded parts.
- `InlineUrls` signs and parses the inline image URLs and implements the core `ResolvesInlineImageUrls`.
- Inline SVG images are served with `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` and `nosniff`.
- After sending a reply or forward the app returns to the folder of the original message.
- Requires `j87nl/laravel-mailbox` ^0.3.
- `InlineUrls` parses with a copy of the inline route, so it never changes the route the app is handling, and reports the inline URL prefix so sent mail never carries a signed inline URL.

## 0.2.0 - 2026-10-13

- Requires `j87nl/laravel-mailbox` ^0.2, `tranquil-tools/laravel-vue-form-builder` ^1.10 and `tranquil-tools/laravel-vue-table-builder` ^1.9.
- Message list polls every 30 s (`vue-mailbox.poll_seconds`), marks unread rows bold on the server and has a "Move to folder" bulk action.
- Recipient chips with suggestions from the new `mailbox.addresses` endpoint.
- Forward with the original attachments, each removable.
- Address book pages and routes (`mailbox.contacts.*`) and "Add to address book" on the message view (`mailbox.messages.contact`).
- Signature in new messages, replies and forwards, above the quote.
- Default pages are fully translated through the `vue_mailbox_translations` prop, shared only on the mailbox routes (`ShareMailboxTranslations` middleware).
- Forwarding reloads pruned attachment metadata before offering the originals.
- One folders query per page view, also while the message list polls.
- `mailbox:install` publishes config and migrations and adds the `@mailbox` alias and tsconfig paths (`--pages` copies the pages).
- Page contract changes: see the README table (`contactsUrl`, `contactUrl`, `:only="['table']"`, no `row-class`, recipients as lists).

## 0.1.2 - 2026-10-13

- Show a "being synchronised" state instead of a 404 before the first sync.
- Reply to the original recipients when replying to a message the mailbox sent itself.
- Format list dates and the reply quote in the display timezone.
- Show translated labels for inbox, drafts, sent, archive, junk and trash.
- Replace the host-specific `btn` classes with self-contained Tailwind utility classes.
- Require j87nl/laravel-mailbox ^0.1.2.
- Document the Tailwind source path and the local development setup; add `.gitattributes`.
- Only fetch the folder list on demand when the mailbox has no inbox yet.
- Compare own-sender reply recipients case-insensitively.

## 0.1.0 - 2026-10-13

- First release.
