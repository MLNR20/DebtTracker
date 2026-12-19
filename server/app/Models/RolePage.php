<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Schema;

/**
 * Join model granting a Role access to a Page (composite key: role_id + page_id).
 */
class RolePage extends Pivot
{
    protected $table = 'role_pages';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'page_id',
    ];

    /**
     * A newly assigned page starts with every built-in permission.
     */
    protected static function booted()
    {
        static::created(function (RolePage $assignment) {
            // Earlier migrations assign pages before the permission tables exist.
            if (! Schema::hasTable('role_page_permissions')) {
                return;
            }

            Permission::whereIn('permission_key', Permission::BUILT_IN)
                ->pluck('permission_id')
                ->each(fn (string $permissionId) => RolePagePermission::create([
                    'role_id' => $assignment->role_id,
                    'page_id' => $assignment->page_id,
                    'permission_id' => $permissionId,
                ]));
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id', 'page_id');
    }
}
