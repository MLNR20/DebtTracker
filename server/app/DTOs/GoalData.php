<?php

namespace App\DTOs;

use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Models\Goal;

/**
 * Transfer object for goal input (from validated requests) and output
 * (from the model), so the controller never handles raw arrays or models directly.
 */
class GoalData
{
    public function __construct(
        public ?string $id,
        public ?string $userId,
        public ?string $name,
        public ?string $description,
        public ?string $targetAmount,
        public ?string $currentAmount,
        public ?string $targetDate,
        public ?string $status,
        public ?string $dateCreated = null,
        public ?string $dateUpdated = null,
    ) {
    }

    /**
     * Build from a validated store/update request. The owning user id is
     * taken from the authenticated user, never from request input.
     */
    public static function fromRequest(StoreGoalRequest|UpdateGoalRequest $request): self
    {
        $data = $request->validated();

        return new self(
            id: null,
            userId: $request->user()?->getKey(),
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            targetAmount: isset($data['target_amount']) ? (string) $data['target_amount'] : null,
            currentAmount: isset($data['current_amount']) ? (string) $data['current_amount'] : null,
            targetDate: $data['target_date'] ?? null,
            status: $data['status'] ?? null,
        );
    }

    public static function fromModel(Goal $goal): self
    {
        return new self(
            id: $goal->goal_id,
            userId: $goal->user_id,
            name: $goal->name,
            description: $goal->description,
            targetAmount: $goal->target_amount,
            currentAmount: $goal->current_amount,
            targetDate: $goal->target_date?->format('Y-m-d'),
            status: $goal->status,
            dateCreated: optional($goal->date_created)->toIso8601String(),
            dateUpdated: optional($goal->date_updated)->toIso8601String(),
        );
    }

    /**
     * Attributes to persist. On create (`$only === null`) the owning user id is
     * included and omitted optional values get their defaults; on update only the
     * given keys are written, so the owner is kept and a partial update does not
     * blank other columns.
     *
     * @param  array<int, string>|null  $only  Limit to these keys (e.g. the validated request keys).
     * @return array<string, mixed>
     */
    public function toPersistable(?array $only = null): array
    {
        $attributes = [
            'name' => $this->name,
            'description' => $this->description,
            'target_amount' => $this->targetAmount,
            'current_amount' => $this->currentAmount,
            'target_date' => $this->targetDate,
            'status' => $this->status,
        ];

        if ($only === null) {
            $attributes['user_id'] = $this->userId;
            $attributes['current_amount'] ??= '0';
            $attributes['status'] ??= Goal::STATUS_ACTIVE;

            return $attributes;
        }

        return array_intersect_key($attributes, array_flip($only));
    }

    /**
     * Response shape; keys match the other API resources (snake_case, PK as `goal_id`).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'goal_id' => $this->id,
            'user_id' => $this->userId,
            'name' => $this->name,
            'description' => $this->description,
            'target_amount' => $this->targetAmount,
            'current_amount' => $this->currentAmount,
            'target_date' => $this->targetDate,
            'status' => $this->status,
            'date_created' => $this->dateCreated,
            'date_updated' => $this->dateUpdated,
        ];
    }
}
