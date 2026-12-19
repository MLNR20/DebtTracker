<?php

namespace App\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * A role, page or permission was changed. Each model raises the matching
 * subclass through its $dispatchesEvents map.
 */
abstract class AccessRecordEvent
{
    public const ACTION = '';

    public function __construct(public Model $record)
    {
    }
}
