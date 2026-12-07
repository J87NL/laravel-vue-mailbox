import { inject } from 'vue'

export interface MailboxMenuItem {
    key: string
    label: string
    href?: string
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
