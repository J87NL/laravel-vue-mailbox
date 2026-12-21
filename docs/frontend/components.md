# Components and helpers

Everything below is imported through the `@mailbox` alias, which points to
`vendor/j87nl/laravel-vue-mailbox/resources/js`.

| Import | Holds |
|---|---|
| `@mailbox/components/FolderList.vue` | The folder navigation |
| `@mailbox/components/MessageFrame.vue` | The sandboxed message iframe |
| `@mailbox/components/ModalDialog.vue` | The package's modal dialog, see [ModalDialog](#modaldialog) |
| `@mailbox/components/AttachmentPreview.vue` | The attachment preview dialog of the message view |
| `@mailbox/components/AttachmentActionDialog.vue` | The target dialog of an [attachment action](../attachment-actions.md) |
| `@mailbox/components/AttachmentButton.vue` | The split button of one attachment, see [AttachmentButton](#attachmentbutton) |
| `@mailbox/components/MailboxIcon.vue` | An icon of `@mailbox/icons` by name (`name`, optional `size` in px, default 16) |
| `@mailbox/components/MessageActions.vue` | Reply, forward and message action buttons of the message view |
| `@mailbox/components/NotificationToggle.vue` | The button that turns browser notifications on and off, for one mailbox with `mailbox-id` or for all without it, see [Browser notifications](../notifications.md) |
| `@mailbox/notifications` | `useMailboxNotifications()`, `MAILBOX_NOTIFICATIONS`, `MAILBOX_NOTIFICATIONS_STORAGE_KEY` |
| `@mailbox/icons` | `mailboxIcons` (the bundled Lucide icons by name), `attachmentIcon(contentType, filename)`, `actionIcon(name)` and `MAILBOX_DEFAULT_ACTION_ICON` |
| `@mailbox/archiveNext` | `useOpenNextAfterArchive()` (`{ openNext, setOpenNext }`) and `MAILBOX_OPEN_NEXT_STORAGE_KEY`, the "Daarna volgende openen" preference of this browser, see [Open the next message after archiving](../pages/messages.md#open-the-next-message-after-archiving) |
| `@mailbox/choice` | `useMailboxChoice()`, `MAILBOX_CHOICE` and the types `MailboxChoice`, `MailboxChoiceOptions`, `MailboxChoiceOption` |
| `@mailbox/confirm` | `useMailboxConfirm()`, `MAILBOX_CONFIRM` |
| `@mailbox/hotkeys` | `useMessageHotkeys()` and the type `MessageHotkeysOptions`, see [Message hotkeys](#message-hotkeys) |
| `@mailbox/padding` | `useMailboxPagePadding()`, `MAILBOX_PAGE_PADDING` |
| `@mailbox/translations` | `useMailboxTranslations()`, `MAILBOX_TRANSLATIONS` |
| `@mailbox/types` | `MailboxFolder`, `MailboxSummary`, `MailAddress`, `MailboxAttachment`, `MailboxAttachmentAction`, `MailboxAttachmentActionTarget`, `AuditEntry` |
| `@mailbox/ui` | `ui`, the Tailwind class strings of the default pages, and `configureMailboxUi()` to replace them |

## FolderList

Renders `folders` as a list of Inertia links, indented by `depth`, with the unread count when it is above zero. A folder with `syncs` set to `false` (not synced by the core, see [Folders](../pages/folders.md#folders-that-are-not-synced)) is muted, gets a "Niet gesynct" badge and a tooltip with the explanation, and stays clickable. Hover and the highlighted folder use a translucent background (`bg-gray-900/5`, `bg-gray-900/10`, white in dark mode), so both stay visible on any page background of the host.

| Prop | Type | Description |
|---|---|---|
| `folders` | `MailboxFolder[]` | The `folders` prop of the mailbox pages |
| `activeId` | `number` (optional) | Id of the folder to highlight |
| `acceptsDrop` | `boolean` (optional) | Makes the other folders drop targets for dragged message rows, see below |

```vue
<FolderList :folders="folders" :active-id="folder?.id" />
```

With `acceptsDrop` every folder but the active one is a drop target for rows dragged out of a `TableBuilder` with
`draggableRows`: on `dragover` with the table builder's `TABLE_BUILDER_ROWS_MIME` it accepts the drop and gets a blue
ring (`data-mailbox-drop-target`) until the pointer leaves it or the drag ends anywhere, also on Esc, and on `drop` it
emits `drop` with `{folder, ids}`, the dragged row keys. Without
`acceptsDrop` it ignores drags, as in the `FolderSheet` and on the other pages. See
[Dragging messages to a folder](../pages/folders.md#dragging-messages-to-a-folder).

| Event | Payload | Fired when |
|---|---|---|
| `navigate` | none | A folder is clicked without a modifier key |
| `drop` | `{folder, ids}` | Rows are dropped on a folder, with `acceptsDrop` set |

## AttachmentButton

One attachment as a joined split button: a link with the file-type icon and the filename, and an icon-only button per
action when the attachment has an `actions_url`. Styled with `ui.button`, so it follows `configureMailboxUi()`.

| Prop | Type | Description |
|---|---|---|
| `attachment` | `MailboxAttachment` | The attachment |
| `actions` | `MailboxAttachmentAction[]` | The `attachmentActions` prop of the message view |

| Event | Payload | Description |
|---|---|---|
| `open` | `(event: MouseEvent, attachment)` | A click on the filename. Call `event.preventDefault()` to show a preview instead of the download |
| `action` | `(action, attachment)` | A click on an action segment |

```vue
<AttachmentButton :actions="attachmentActions ?? []" :attachment="attachment" @action="runAction" @open="preview" />
```

## ModalDialog

A centered modal dialog teleported to `body`, styled with `ui.panel` and `ui.button`, so it follows
`configureMailboxUi()`. It sets `role="dialog"`, `aria-modal` and `aria-labelledby` on the title, makes the rest of
the page `inert`, locks the page scroll, focuses the first element with `data-autofocus` (or the dialog itself), closes
on Esc, the close button and a click on the backdrop, and returns focus to the element that had it. Dialogs can be
stacked: the attachment action dialog opens on top of the preview, and Esc closes only the top one.

| Prop | Type | Description |
|---|---|---|
| `open` | `boolean` | Whether the dialog shows |
| `title` | `string` | The heading |
| `size` | `'small' \| 'large'` (optional) | `small` (default) is a narrow form dialog, `large` fills most of the screen |

It emits `close`; the parent sets `open` to `false`. The default slot is the body, the `footer` slot holds the buttons.

```vue
<ModalDialog :open="open" :title="t('details')" @close="open = false">
    <p>...</p>
    <template #footer>
        <button type="button" :class="ui.button" @click="open = false">{{ t('close') }}</button>
    </template>
</ModalDialog>
```

## MessageFrame

Renders message HTML in an `<iframe srcdoc>` that runs no scripts and loads no remote content unless allowed. The frame is at
least 320 pixels tall, from `md` up also at least as tall as the space left in the viewport below it, and grows with its content
(a `ResizeObserver` follows images that load later). With `fill` it takes the height of its flex parent instead.

| Prop | Type | Description |
|---|---|---|
| `html` | `string` | The `html` prop of the message view |
| `imageOrigin` | `string` | The `imageOrigin` prop; images from this origin and `data:` are allowed |
| `remoteImages` | `boolean` | The `remoteImages` prop; `true` allows images from any origin |
| `fill` | `boolean` (optional) | Fill the parent instead of sizing to the content and viewport |

It emits `escape` when Esc is pressed inside the message, so a dialog around it can close.

```vue
<MessageFrame :html="html" :image-origin="imageOrigin" :remote-images="remoteImages" />
```

Pass the props of the message view unchanged. The frame does not sanitize the HTML itself; the server does that before
it sends `html`. See [Message view](../pages/messages.md#the-message-frame).

## MessageActions

The reply, reply all, forward, archive, delete (with a confirmation through `confirm`, or the choice between this message and the
whole conversation through `mailboxChoice`, see [Choices](#choices)), mark unread, flag and move (with the same
choice for a conversation)
controls, and "Add to address book", each with an icon. It renders only the controls whose URL it gets, inside a
`display: contents` wrapper with two groups, so they lay out as items of your toolbar: the replying group
(`data-mailbox-action-group="reply"`) and the organising group (`data-mailbox-action-group="organise"`, pushed right
with `ml-auto`), which ends with the default slot and a "⋯" `OverflowMenu` holding "Add to address book", the
`extraItems` and the checkbox item "Daarna volgende openen". Every action posts with `preserveState`; flag and unflag return to the
message, the other actions go to the folder.

| Prop | Type | Description |
|---|---|---|
| `actionsUrl` | `string \| null` | The `actionsUrl` prop of the message view |
| `composeUrl` | `string \| null` | The `composeUrl` prop |
| `contactUrl` | `string \| null` | The `contactUrl` prop |
| `folders` | `MailboxFolder[]` | The `folders` prop, for the move select |
| `message` | `{ id: number; is_flagged: boolean }` | The `message` prop |
| `confirmDelete` | `boolean` | The `confirmDelete` prop |
| `conversationCount` | `number` | The number of entries in the `conversation` prop: above 1, Delete and Move ask this message or the whole conversation |
| `folderRole` | `MailboxFolder['role']` | The `folderRole` prop, picks "Markeer als spam" or "Geen spam" |
| `spamSuggested` | `boolean` | The `spamSuggested` prop: also offers "Geen spam" on a suggested message in the inbox |
| `variant` | `'toolbar' \| 'bar'` | `toolbar` (default): every control as above. `bar`: the compact bottom bar of the phone layout, with Reply, Forward, Archive and Delete as icon buttons and the other actions in an `OverflowMenu` |
| `extraItems` | `MailboxMenuItem[]` | Extra entries for the "⋯" menu: after "Add to address book" in the `toolbar` variant (the message view passes Full screen, Show original and the notifications toggle), at the end in the `bar` variant |

The default slot of the `toolbar` variant renders in the organising group, before the "⋯" menu.

## FolderSheet

`@mailbox/components/FolderSheet.vue` is the folder drawer of the phone layout: a button with the current folder name
that opens a `role="dialog"` drawer (teleported to `<body>`, `z-40`) with the `FolderList`, the address book link and,
with `folderForm`, the form to add a folder. Props: `folders`, `activeId`, `label`, `mailbox`, `contactsUrl` and
`folderForm`. It closes when a folder or the address book is chosen, on the close button, Esc, a tap outside and when
the viewport grows to `md`. While open it locks page scrolling, makes the rest of the page `inert` and focuses the open
folder. A failed "Map toevoegen" keeps the drawer open with the error (`preserveState: 'errors'`). `FolderList` marks
the open folder with `aria-current="page"` and emits `navigate` on a plain click of a folder.

## MessageSource

`@mailbox/components/MessageSource.vue` is the "Origineel bekijken" dialog of the message view. Props: `open` and `url`
(the `sourceUrl` prop of the page); it emits `close`, and `gone` when the server answers `410` because the message is
gone (the message view then goes back to the folder on close). While open it fetches the URL with `X-Requested-With:
XMLHttpRequest` and shows the text, at most 500,000 characters, in a scrollable `<pre>` (`data-mailbox-source`), with
a link to `?download=1` (hidden in a home screen web app on iOS) and a Close button; a longer text gets the
`show_original_truncated` notice. A response that is not `text/plain`, or another error status than `410`, shows
`show_original_failed`; a reopen or a new `url` ignores the answer of an earlier fetch.

## OverflowMenu

`@mailbox/components/OverflowMenu.vue` is the "⋯" button of the phone layouts and of the message view's toolbar. It
takes `items: MailboxMenuItem[]` and renders nothing without items. An item with `href` is an Inertia link (with
`external: true` a plain link that opens in a new tab with `rel="noopener noreferrer"`), otherwise a
button that calls `onSelect`. An item with `icon` shows that icon of `@mailbox/icons` before its label, and `title`
becomes its tooltip. An item with `checked` (`true` or `false`) is a `menuitemcheckbox` with `aria-checked` and a
checkbox icon; its `onSelect` toggles the value. The
menu closes on a choice, on Escape (focus returns to the button) and on a tap outside, and the arrow keys move between
items. `onSelect` runs inside the click handler, so it may ask for a browser permission.

## Mailbox menu

Your app can add entries to the overflow menus of the folder page and the message view on a phone. Provide a function
under the key `mailboxMenu` (`MAILBOX_MENU` from `@mailbox/menu`) that returns the items; the pages call it inside a
computed property, so it may read reactive state and the items update with it:

```ts
import type { MailboxMenuItem } from '@mailbox/menu';

app.provide('mailboxMenu', (): MailboxMenuItem[] => [
    { key: 'push', label: pushLabel.value, onSelect: togglePush },
    { key: 'help', label: 'Help', href: '/help' },
]);
```

`MailboxMenuItem` is `{ key: string, label: string, href?: string, external?: boolean, onSelect?: () => void | Promise<void>, disabled?: boolean, icon?: string, title?: string, checked?: boolean }`.
Without a provided function the menus show only the package's own entries.

## Types

```ts
import type { AuditEntry, ConversationEntry, MailAddress, MailboxAttachment, MailboxFolder, MailboxSummary, SpamBadge } from '@mailbox/types';
```

| Type | Fields |
|---|---|
| `MailboxFolder` | `id`, `label`, `name`, `path`, `role`, `depth`, `syncs`, `unseen`, `url` |
| `MailboxSummary` | `id`, `name`, `email`, optional `url`, `synced_at`, `unseen` and `active_path` |
| `MailAddress` | `email`, `name` |
| `MailboxAttachment` | `filename` (nullable), `content_type`, `content_id` (nullable), `inline`, `index`, `url`, `preview_url` (nullable), `actions_url` (nullable) |
| `MailboxAttachmentAction` | `key`, `label`, `target_label`, `targets` (`MailboxAttachmentActionTarget[]`: `value`, `label`) |
| `AuditEntry` | `action`, and the nullable `at`, `target`, `user` |
| `ConversationEntry` | `id`, `current`, `folder`, `from`, `url`, and the nullable `subject`, `sent_at` |
| `SpamBadge` | `status` (`'suggested' \| 'moved'`), `label`, `detail` |

`MailboxFolder['role']` is `'inbox' | 'drafts' | 'sent' | 'archive' | 'junk' | 'trash' | 'custom'`.

## UI classes

`ui` holds the class strings the default pages use, with dark mode variants:

| Key | Used for |
|---|---|
| `button` | Secondary buttons and links |
| `primaryButton` | Primary actions (compose, reply) |
| `dangerButton` | Delete buttons |
| `select` | The "Move to" select and the mailbox switcher. Keeps `pr-8` free for the caret of `@tailwindcss/forms`; keep a right padding in an override |
| `panel` | Bordered content panels |
| `toolbar` | A wrapping row of buttons |
| `muted` | Secondary text |

```vue
<script setup lang="ts">
import { ui } from '@mailbox/ui';
</script>

<template>
    <button type="button" :class="ui.primaryButton">Send</button>
</template>
```

Tailwind only generates these classes when it scans the package, see [Installation](../installation.md#5-add-the-tailwind-css-source).

### Your own button and panel styles

The default classes use a neutral gray palette. To make the package pages follow your app's buttons, panels and theme
colours, replace any of the keys with `configureMailboxUi()` once in your app entrypoint, before the app mounts:

```ts
import { configureMailboxUi } from '@mailbox/ui';
import { buttonVariants } from '@/components/ui/button';

configureMailboxUi({
    button: buttonVariants({ variant: 'outline', size: 'sm' }),
    primaryButton: buttonVariants({ size: 'sm' }),
    panel: 'rounded-xl border bg-card p-4 text-card-foreground shadow-xs',
    muted: 'text-sm text-muted-foreground',
});
```

Keys you leave out (or pass as `undefined`) keep their default. The classes you pass live in your own code, so Tailwind finds them there. The
other classes of the pages (folder list, message header, conversation list) stay as they are.

## Confirmations

The default pages never call `window.confirm`. Delete in the message view, the contact form and the mailbox settings
asks through `useMailboxConfirm()` from `@mailbox/confirm`, which injects the function your app provides under the key
`confirm` (`MAILBOX_CONFIRM`). It takes the message and resolves to `true` when the user agrees:

```ts
app.provide('confirm', (message: string): Promise<boolean> => openConfirmDialog(message));
```

Without a provided function every confirmation resolves to `false`, so the delete does nothing. `j87nl/laravel-vue-cms`
uses the same key, so one provide serves both.

## Choices

Delete and Move in the message view of a message whose conversation lists more than one message ask "Alleen dit
bericht", "Hele conversatie" or "Annuleren" through `useMailboxChoice()` from `@mailbox/choice`. It injects the function your app
provides under the key `mailboxChoice` (`MAILBOX_CHOICE`). This is a choice, not a confirmation, so it is asked also when
the mailbox has "Bevestigen bij verwijderen" off. The function gets a title and the choices, and resolves to the `value`
of the chosen one, or `null` when the user closes the dialog:

```ts
import type { MailboxChoiceOptions } from '@mailbox/choice';

app.provide('mailboxChoice', (options: MailboxChoiceOptions): Promise<string | null> => openChoiceDialog(options));
```

`options` is `{ title: string, choices: { value: string, label: string, destructive?: boolean }[] }`. Show one button
per choice in the given order and style a `destructive` one as a danger button. The last choice is the cancel button
(value `cancel`); for Delete any value other than `delete` or `delete_conversation`, and `null`, does nothing. "Hele
conversatie" posts `delete_conversation`. Move asks with the title "Wat wil je verplaatsen?", posts `move` or
`move_conversation` with the chosen folder, and on any other value resets the move select. See
[Message actions](../pages/folders.md#message-actions).

Without a provided function the message view deletes and moves only the open message, as before: with a confirmation through
`confirm` when `confirmDelete` is true. Like the `confirm` dialog, the choice dialog needs a z-index above `40` to show
on top of the full-screen message.

## Padding inside your own layout

The mailbox settings pages (`mailbox/Settings/Index` and `mailbox/Settings/Edit`) wrap their content in `p-4`. When your
app renders them inside a layout that pads its content itself, such as a settings layout with its own menu, provide
`false` under the key `pagePadding` (`MAILBOX_PAGE_PADDING`) in that layout and the pages drop their own padding:

```ts
import { provide } from 'vue'

provide('pagePadding', false)
```

`useMailboxPagePadding()` from `@mailbox/padding` reads the key. Without a provider it returns `true`, so the pages look
as before. The other mailbox pages keep their padding.

## Message hotkeys

`useMessageHotkeys({ next, previous })` from `@mailbox/hotkeys` listens on `window` while the component is mounted and
visits `next()` on J and `previous()` on K with the Inertia router. A function that returns `null` leaves the key alone.
Keys typed in an input, textarea, select, editable element or modal dialog (`aria-modal="true"`), and keys with Ctrl,
Alt, Shift or Meta, and a held key that repeats, are ignored. The host's confirm and choice dialogs need
`aria-modal="true"` on their dialog element (the dialogs of reka-ui and shadcn-vue have it), otherwise J and K still
navigate behind an open dialog. The message view passes its `nextUrl` and `previousUrl`; a copied page does the same:

```ts
import { useMessageHotkeys } from '@mailbox/hotkeys';

useMessageHotkeys({
    next: () => props.nextUrl ?? null,
    previous: () => props.previousUrl ?? null,
});
```
