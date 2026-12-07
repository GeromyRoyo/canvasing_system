<?php

namespace App\Observers;

use App\Models\AuditLog;
use RuntimeException;

/**
 * Audit entries are append-only. Neither administrators nor application code
 * may rewrite or remove history through Eloquent.
 */
class AuditLogObserver
{
    public function updating(AuditLog $log): void
    {
        throw new RuntimeException('Audit log entries cannot be modified.');
    }

    public function deleting(AuditLog $log): void
    {
        throw new RuntimeException('Audit log entries cannot be deleted.');
    }
}
