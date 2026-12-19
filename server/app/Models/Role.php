<?php

namespace App\Models;

use App\Events\AccessRecordCreated;
use App\Events\AccessRecordDeleted;
use App\Events\AccessRecordUpdated;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasUuids;

    public const ADMIN_NAME = 'Admin';

    public const DEFAULT_USER_NAME = 'User';

    protected $primaryKey = 'role_id';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = 'date_created';

    const UPDATED_AT = 'date_updated';

    protected $fillable = [
        'role_name',
        'is_admin',
    ];

    protected $casts = [
        'is_admin' => 'boolean',
    ];

    protected $dispatchesEvents = [
        'created' => AccessRecordCreated::class,
        'updated' => AccessRecordUpdated::class,
        'deleted' => AccessRecordDeleted::class,
    ];

    public function getRouteKeyName(): string
    {
        return 'role_id';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id', 'role_id');
    }

    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'role_pages', 'role_id', 'page_id')
            ->using(RolePage::class);
    }

    public function pagePermissions(): HasMany
    {
        return $this->hasMany(RolePagePermission::class, 'role_id', 'role_id');
    }

    /**
     * The role's permissions grouped by page.
     *
     * @return array<int, array{page_id: string, permission_ids: array<int, string>}>
     */
    public function grantedPermissions(): array
    {
        return $this->pagePermissions()->get()
            ->groupBy('page_id')
            ->map(fn ($grants, string $pageId) => [
                'page_id' => $pageId,
                'permission_ids' => $grants->pluck('permission_id')->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Replace the permissions on each listed page; pages that are not listed
     * keep what they have.
     *
     * @param  array<int, array{page_id: string, permission_ids: array<int, string>}>  $pagePermissions
     * @return bool  whether anything changed
     */
    public function syncPagePermissions(array $pagePermissions): bool
    {
        $changed = false;

        foreach ($pagePermissions as $entry) {
            $grants = $this->pagePermissions()->where('page_id', $entry['page_id']);
            $current = (clone $grants)->pluck('permission_id')->all();
            $wanted = array_values(array_unique($entry['permission_ids']));

            $removed = array_diff($current, $wanted);
            $added = array_diff($wanted, $current);

            if ($removed !== []) {
                $grants->whereIn('permission_id', $removed)->delete();
            }

            foreach ($added as $permissionId) {
                $this->pagePermissions()->create([
                    'page_id' => $entry['page_id'],
                    'permission_id' => $permissionId,
                ]);
            }

            $changed = $changed || $removed !== [] || $added !== [];
        }

        return $changed;
    }
}
