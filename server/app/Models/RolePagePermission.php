<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Grants a Role one Permission on one of its assigned pages (composite key:
 * role_id + page_id + permission_id).
 */
class RolePagePermission extends Model
{
    protected $table = 'role_page_permissions';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'page_id',
        'permission_id',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id', 'page_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id', 'permission_id');
    }
}
