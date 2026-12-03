export interface MailboxFolder {
    id: number
    label: string
    name: string
    path: string
    role: 'inbox' | 'drafts' | 'sent' | 'archive' | 'junk' | 'trash' | 'custom'
    depth: number
    syncs: boolean
    unseen: number
    url: string
}

export interface SpamBadge {
    detail: string
    label: string
    status: 'suggested' | 'moved'
}

export interface MailboxSummary {
    id: number
    name: string
    email: string
    url?: string
    synced_at?: string | null
    unseen?: number
    active_path?: string
}

export interface MailAddress {
    email: string
    name: string
}

export interface MailboxAttachment {
    filename: string | null
    content_type: string
    content_id: string | null
    inline: boolean
    index?: number
    url: string
    preview_url?: string | null
    actions_url?: string | null
}

export interface MailboxAttachmentActionTarget {
    value: string
    label: string
}

export interface MailboxAttachmentAction {
    icon: string
    key: string
    label: string
    target_label: string
    targets: MailboxAttachmentActionTarget[]
}

export interface AuditEntry {
    action: string
    at: string | null
    target: string | null
    user: string | null
}

export interface ConversationEntry {
    current: boolean
    folder: string
    from: string
    id: number
    sent_at: string | null
    subject: string | null
    url: string
}

export interface MailboxTemplate {
    id: number
    name: string
    url: string
}
