<?php

declare(strict_types=1);

return [

    'routes' => [
        'prefix' => 'mailbox',
        'name' => 'mailbox.',
        'middleware' => ['web', 'auth'],
    ],

    'pages' => [
        'compose' => 'mailbox/Compose',
        'contacts_edit' => 'mailbox/Contacts/Edit',
        'contacts_index' => 'mailbox/Contacts/Index',
        'empty' => 'mailbox/Empty',
        'index' => 'mailbox/Index',
        'settings_edit' => 'mailbox/Settings/Edit',
        'settings_index' => 'mailbox/Settings/Index',
        'settings_spam_blocklist' => 'mailbox/Settings/SpamBlocklist',
        'settings_template' => 'mailbox/Settings/Template',
        'show' => 'mailbox/Show',
    ],

    'attachment_actions' => [],

    'browser_notifications' => true,

    'mailbox_switcher' => true,

    'per_page' => 50,

    'poll_seconds' => 30,

    'signed_url_minutes' => 30,

];
