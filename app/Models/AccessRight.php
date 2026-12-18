<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessRight extends Model
{
    public const ACTIONS = ['retrieve', 'add', 'edit', 'delete'];

    protected $guarded = ['id'];

    public static function forUser(User $user, string $module)
    {
        return static::query()->where([
            'user_id' => $user->id,
            'company' => config('freedom.company'),
            'module' => $module,
        ]);
    }

    public static function assign(User $user, string $module, array $actions): void
    {
        $attributes = [];
        foreach (self::ACTIONS as $action) {
            $attributes['can_'.$action] = in_array($action, $actions, true);
        }
        static::updateOrCreate([
            'user_id' => $user->id,
            'company' => config('freedom.company'),
            'module' => $module,
        ], $attributes);
    }
}
