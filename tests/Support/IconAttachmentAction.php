<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Tests\Support;

class IconAttachmentAction extends RecordingAttachmentAction
{
    public function icon(): string
    {
        return 'save';
    }
}
