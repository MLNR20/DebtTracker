<?php

namespace App\Listeners;

use App\Events\AccessRecordCreated;
use App\Events\AccessRecordDeleted;
use App\Events\AccessRecordEvent;
use App\Events\AccessRecordUpdated;
use App\Events\RoleAccessChanged;
use App\Traits\LogsActivity;
use Illuminate\Events\Dispatcher;

/**
 * Writes the activity log for changes to roles, pages and permissions. Changes
 * made with nobody signed in (migrations, seeders) are not logged.
 */
class LogAccessChanges
{
    use LogsActivity;

    public function recordChanged(AccessRecordEvent $event): void
    {
        $kind = strtolower(class_basename($event->record));
        $name = $event->record->getAttribute("{$kind}_name");

        $this->logActivity(
            "{$kind}_".$event::ACTION,
            ucfirst($event::ACTION)." {$kind} {$name}",
        );
    }

    public function roleAccessChanged(RoleAccessChanged $event): void
    {
        $subject = $event->what === RoleAccessChanged::PAGES ? 'page access' : 'permissions';

        $this->logActivity(
            "role_{$event->what}_updated",
            "Updated {$subject} for role {$event->role->role_name}",
        );
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            AccessRecordCreated::class => 'recordChanged',
            AccessRecordUpdated::class => 'recordChanged',
            AccessRecordDeleted::class => 'recordChanged',
            RoleAccessChanged::class => 'roleAccessChanged',
        ];
    }
}
