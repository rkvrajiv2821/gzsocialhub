<?php

namespace App\Enums;

enum TargetStatus: string
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Publishing = 'publishing';
    case Published = 'published';
    case Failed = 'failed';
    case NeedsReconciliation = 'needs_reconciliation';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
