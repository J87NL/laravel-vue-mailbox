# Address book

Every mailbox has its own address book. The contacts feed the recipient suggestions of the compose form, see
[Address suggestions](compose.md#address-suggestions).

Readers (`accessMailbox`) can view the list. Writers (`workInMailbox`) can add, edit and delete contacts; a click on a
row, or Tab and Enter on it, opens the contact form.

## List

Route `mailbox.contacts.index` (`GET {mailbox}/contacts`) renders the `vue-mailbox.pages.contacts_index` page, default
`mailbox/Contacts/Index`.

| Prop | Type | Description |
|---|---|---|
| `backUrl` | `string` | The mailbox's inbox |
| `createUrl` | `string \| null` | "New contact" URL, `null` without `workInMailbox` |
| `folders` | `MailboxFolder[]` | Folder list, see [Folders and message list](folders.md#folder-list) |
| `mailbox` | `object` | `email`, `id`, `name` of the mailbox |
| `table` | `TableData` | The `ContactsTable`, see [Tables](../tables.md#contactstable) |

The page keeps the layout of the folder page: on a wide screen the sidebar shows "Nieuw contact" on top (instead of
"Nieuw bericht"), the folder list and the address book as the active item, without the form to add a folder. On a phone the sidebar is hidden and "Nieuw
contact" stays in the header next to Back.

## Create and edit

Routes `mailbox.contacts.create` and `mailbox.contacts.edit` render the `vue-mailbox.pages.contacts_edit` page,
default `mailbox/Contacts/Edit`.

| Prop | Type | Description |
|---|---|---|
| `backUrl` | `string` | The address book |
| `destroyUrl` | `string \| null` | Delete URL, `null` for a new contact |
| `form` | `FormSchema` | The core `ContactForm` |
| `mailbox` | `object` | `email`, `id`, `name` of the mailbox |
| `title` | `string` | The contact's label, or "New contact" |

The form is the core [`ContactForm`](https://github.com/J87NL/laravel-mailbox/blob/main/docs/forms.md#contactform).
Before validation the controller trims the address and turns it into lower case.

`store`, `update` and `destroy` redirect to the address book with a `success` flash message.

## From a message

The message view can add the sender to the address book through `mailbox.messages.contact`. An address that is
already in the address book is not added twice. See [Message view](messages.md#add-the-sender-to-the-address-book).
