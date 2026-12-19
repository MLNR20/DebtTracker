<?php

namespace App\Events;

use App\Models\Role;

/**
 * A role's page assignments or per-page permissions changed. These live in join
 * tables, so no model event on the role covers them.
 */
class RoleAccessChanged
{
    public const PAGES = 'pages';

    public const PERMISSIONS = 'permissions';

    public function __construct(public Role $role, public string $what)
    {
    }
}
