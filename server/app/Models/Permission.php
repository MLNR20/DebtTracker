<?php

namespace App\Models;

use App\Events\AccessRecordCreated;
use App\Events\AccessRecordDeleted;
use App\Events\AccessRecordUpdated;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * An action a role can be allowed to perform on a page.
 */
class Permission extends Model
{
    use HasUuids;

    public const VIEW = 'view';

    public const CREATE = 'create';

    public const UPDATE = 'update';

    public const DELETE = 'delete';

    /**
     * The API middleware checks these, so their keys are fixed and they cannot be deleted.
     */
    public const BUILT_IN = [self::VIEW, self::CREATE, self::UPDATE, self::DELETE];

    protected $primaryKey = 'permission_id';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = 'date_created';

    const UPDATED_AT = 'date_updated';

    protected $fillable = [
        'permission_key',
        'permission_name',
        'description',
    ];

    protected $appends = ['is_built_in'];

    protected $dispatchesEvents = [
        'created' => AccessRecordCreated::class,
        'updated' => AccessRecordUpdated::class,
        'deleted' => AccessRecordDeleted::class,
    ];

    public function getRouteKeyName(): string
    {
        return 'permission_id';
    }

    public function getIsBuiltInAttribute(): bool
    {
        return in_array($this->permission_key, self::BUILT_IN, true);
    }
}
