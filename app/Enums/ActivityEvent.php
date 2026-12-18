<?php

namespace App\Enums;

enum ActivityEvent: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case Replied = 'replied';
    case Tagged = 'tagged';
    case AttachmentAdded = 'attachment_added';
}
