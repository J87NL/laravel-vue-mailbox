import { inject } from 'vue'

export interface MailboxMenuItem {
    key: string
    label: string
    href?: string
    /** Open `href` in a new tab as a plain link instead of an Inertia visit, for a page outside the app such as a file. */
    external?: boolean
    onSelect?: () => void | Promise<void>
    disabled?: boolean
    icon?: string
    title?: string
    checked?: boolean
}

export type MailboxMenuItems = () => MailboxMenuItem[]

export const MAILBOX_MENU = 'mailboxMenu'

export function useMailboxMenu(): MailboxMenuItems {
    return inject<MailboxMenuItems>(MAILBOX_MENU, () => [])
}
