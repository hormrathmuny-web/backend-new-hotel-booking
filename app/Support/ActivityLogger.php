<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogger
{
    public static function actor(Request $request): User|Admin|null
    {
        return $request->user() ?: ($request->bearerToken() ? ApiToken::findValid($request->bearerToken())?->user : null);
    }

    public static function record(
        User|Admin|null $user,
        string $type,
        string $description,
        ?string $subjectType = null,
        ?int $subjectId = null,
    ): ActivityLog {
        return ActivityLog::query()->create([
            'user_id' => $user instanceof User ? $user->id : null,
            'admin_id' => $user instanceof Admin ? $user->id : null,
            'activity_type' => $type,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'status' => 'success',
        ]);
    }
}
