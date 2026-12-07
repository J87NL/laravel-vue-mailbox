export type MailboxIconNode = [tag: string, attributes: Record<string, string>]

export const mailboxIcons: Record<string, MailboxIconNode[]> = {
    'archive': [
        ['rect', { width: '20', height: '5', x: '2', y: '3', rx: '1' }],
        ['path', { d: 'M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8' }],
        ['path', { d: 'M10 12h4' }],
    ],
    'arrow-left': [
        ['path', { d: 'm12 19-7-7 7-7' }],
        ['path', { d: 'M19 12H5' }],
    ],
    'bell': [
        ['path', { d: 'M10.268 21a2 2 0 0 0 3.464 0' }],
        ['path', { d: 'M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326' }],
    ],
    'bell-off': [
        ['path', { d: 'M10.268 21a2 2 0 0 0 3.464 0' }],
        ['path', { d: 'M17 17H4a1 1 0 0 1-.74-1.673C4.59 13.956 6 12.499 6 8a6 6 0 0 1 .258-1.742' }],
        ['path', { d: 'm2 2 20 20' }],
        ['path', { d: 'M8.668 3.01A6 6 0 0 1 18 8c0 2.687.77 4.653 1.707 6.05' }],
    ],
    'chevron-left': [
        ['path', { d: 'm15 18-6-6 6-6' }],
    ],
    'chevron-right': [
        ['path', { d: 'm9 18 6-6-6-6' }],
    ],
    'download': [
        ['path', { d: 'M12 15V3' }],
        ['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' }],
        ['path', { d: 'm7 10 5 5 5-5' }],
    ],
    'file': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
    ],
    'file-archive': [
        ['path', { d: 'M13.659 22H18a2 2 0 0 0 2-2V8a2.4 2.4 0 0 0-.706-1.706l-3.588-3.588A2.4 2.4 0 0 0 14 2H6a2 2 0 0 0-2 2v11.5' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M8 12v-1' }],
        ['path', { d: 'M8 18v-2' }],
        ['path', { d: 'M8 7V6' }],
        ['circle', { cx: '8', cy: '20', r: '2' }],
    ],
    'file-code': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M10 12.5 8 15l2 2.5' }],
        ['path', { d: 'm14 12.5 2 2.5-2 2.5' }],
    ],
    'file-down': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M12 18v-6' }],
        ['path', { d: 'm9 15 3 3 3-3' }],
    ],
    'file-headphone': [
        ['path', { d: 'M4 6.835V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2h-.343' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M2 19a2 2 0 0 1 4 0v1a2 2 0 0 1-4 0v-4a6 6 0 0 1 12 0v4a2 2 0 0 1-4 0v-1a2 2 0 0 1 4 0' }],
    ],
    'file-image': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['circle', { cx: '10', cy: '12', r: '2' }],
        ['path', { d: 'm20 17-1.296-1.296a2.41 2.41 0 0 0-3.408 0L9 22' }],
    ],
    'file-input': [
        ['path', { d: 'M4 11V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-1' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M2 15h10' }],
        ['path', { d: 'm9 18 3-3-3-3' }],
    ],
    'file-play': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M15.033 13.44a.647.647 0 0 1 0 1.12l-4.065 2.352a.645.645 0 0 1-.968-.56v-4.704a.645.645 0 0 1 .967-.56z' }],
    ],
    'file-spreadsheet': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M8 13h2' }],
        ['path', { d: 'M14 13h2' }],
        ['path', { d: 'M8 17h2' }],
        ['path', { d: 'M14 17h2' }],
    ],
    'file-text': [
        ['path', { d: 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' }],
        ['path', { d: 'M14 2v5a1 1 0 0 0 1 1h5' }],
        ['path', { d: 'M10 9H8' }],
        ['path', { d: 'M16 13H8' }],
        ['path', { d: 'M16 17H8' }],
    ],
    'flag': [
        ['path', { d: 'M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z' }],
        ['line', { x1: '4', x2: '4', y1: '22', y2: '15' }],
    ],
    'flag-off': [
        ['path', { d: 'M8 2c3 0 5 2 8 2s4-1 4-1v11' }],
        ['path', { d: 'M4 22V4' }],
        ['path', { d: 'M4 15s1-1 4-1 5 2 8 2' }],
        ['line', { x1: '2', x2: '22', y1: '2', y2: '22' }],
    ],
    'folder': [
        ['path', { d: 'M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z' }],
    ],
    'folder-input': [
        ['path', { d: 'M2 9V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H20a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-1' }],
        ['path', { d: 'M2 13h10' }],
        ['path', { d: 'm9 16 3-3-3-3' }],
    ],
    'folder-plus': [
        ['path', { d: 'M12 10v6' }],
        ['path', { d: 'M9 13h6' }],
        ['path', { d: 'M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z' }],
    ],
    'forward': [
        ['path', { d: 'm15 17 5-5-5-5' }],
        ['path', { d: 'M4 18v-2a4 4 0 0 1 4-4h12' }],
    ],
    'inbox': [
        ['polyline', { points: '22 12 16 12 14 15 10 15 8 12 2 12' }],
        ['path', { d: 'M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z' }],
    ],
    'mail': [
        ['rect', { width: '20', height: '16', x: '2', y: '4', rx: '2' }],
        ['path', { d: 'm22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7' }],
    ],
    'maximize-2': [
        ['polyline', { points: '15 3 21 3 21 9' }],
        ['polyline', { points: '9 21 3 21 3 15' }],
        ['line', { x1: '21', x2: '14', y1: '3', y2: '10' }],
        ['line', { x1: '3', x2: '10', y1: '21', y2: '14' }],
    ],
    'paperclip': [
        ['path', { d: 'm16 6-8.414 8.586a2 2 0 0 0 2.829 2.829l8.414-8.586a4 4 0 1 0-5.657-5.657l-8.379 8.551a6 6 0 1 0 8.485 8.485l8.379-8.551' }],
    ],
    'reply': [
        ['path', { d: 'm9 17-5-5 5-5' }],
        ['path', { d: 'M20 18v-2a4 4 0 0 0-4-4H4' }],
    ],
    'reply-all': [
        ['path', { d: 'm7 17-5-5 5-5' }],
        ['path', { d: 'm12 17-5-5 5-5' }],
        ['path', { d: 'M22 18v-2a4 4 0 0 0-4-4H7' }],
    ],
    'save': [
        ['path', { d: 'M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z' }],
        ['path', { d: 'M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7' }],
        ['path', { d: 'M7 3v4a1 1 0 0 0 1 1h7' }],
    ],
    'share': [
        ['path', { d: 'M12 2v13' }],
        ['path', { d: 'm16 6-4-4-4 4' }],
        ['path', { d: 'M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8' }],
    ],
    'shield-alert': [
        ['path', { d: 'M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z' }],
        ['path', { d: 'M12 8v4' }],
        ['path', { d: 'M12 16h.01' }],
    ],
    'shield-check': [
        ['path', { d: 'M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z' }],
        ['path', { d: 'm9 12 2 2 4-4' }],
    ],
    'square': [
        ['rect', { width: '18', height: '18', x: '3', y: '3', rx: '2' }],
    ],
    'square-check': [
        ['rect', { width: '18', height: '18', x: '3', y: '3', rx: '2' }],
        ['path', { d: 'm9 12 2 2 4-4' }],
    ],
    'trash-2': [
        ['path', { d: 'M3 6h18' }],
        ['path', { d: 'M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6' }],
        ['path', { d: 'M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2' }],
        ['line', { x1: '10', x2: '10', y1: '11', y2: '17' }],
        ['line', { x1: '14', x2: '14', y1: '11', y2: '17' }],
    ],
    'upload': [
        ['path', { d: 'M12 3v12' }],
        ['path', { d: 'm17 8-5-5-5 5' }],
        ['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' }],
    ],
    'user-plus': [
        ['path', { d: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' }],
        ['circle', { cx: '9', cy: '7', r: '4' }],
        ['line', { x1: '19', x2: '19', y1: '8', y2: '14' }],
        ['line', { x1: '22', x2: '16', y1: '11', y2: '11' }],
    ],
}

export const MAILBOX_DEFAULT_ACTION_ICON = 'folder-input'

const typeIcons: [pattern: RegExp, icon: string][] = [
    [/^image\//, 'file-image'],
    [/^audio\//, 'file-headphone'],
    [/^video\//, 'file-play'],
    [/spreadsheet|excel|^text\/csv$/, 'file-spreadsheet'],
    [/zip|compressed|x-7z|x-rar|x-tar|gzip/, 'file-archive'],
    [/^application\/pdf$|^text\/|wordprocessing|msword|opendocument\.text|rtf/, 'file-text'],
]

const extensionIcons: Record<string, string> = {
    '7z': 'file-archive',
    csv: 'file-spreadsheet',
    doc: 'file-text',
    docx: 'file-text',
    gif: 'file-image',
    gz: 'file-archive',
    heic: 'file-image',
    jpeg: 'file-image',
    jpg: 'file-image',
    m4a: 'file-headphone',
    mov: 'file-play',
    mp3: 'file-headphone',
    mp4: 'file-play',
    odt: 'file-text',
    ods: 'file-spreadsheet',
    pdf: 'file-text',
    png: 'file-image',
    rar: 'file-archive',
    rtf: 'file-text',
    svg: 'file-image',
    txt: 'file-text',
    wav: 'file-headphone',
    webp: 'file-image',
    xls: 'file-spreadsheet',
    xlsx: 'file-spreadsheet',
    zip: 'file-archive',
}

export function attachmentIcon(contentType: string | null | undefined, filename: string | null | undefined): string {
    const type = (contentType ?? '').toLowerCase()
    const match = typeIcons.find(([pattern]) => pattern.test(type))

    if (match) {
        return match[1]
    }

    const extension = (filename ?? '').toLowerCase().split('.').pop() ?? ''

    return extensionIcons[extension] ?? 'file'
}

export function actionIcon(name: string | null | undefined): string {
    return name && name in mailboxIcons ? name : MAILBOX_DEFAULT_ACTION_ICON
}
