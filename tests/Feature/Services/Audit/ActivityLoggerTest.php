<?php

use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Spatie\Activitylog\Models\Activity;

it('logs an activity with a subject and properties', function () {
    $user = User::factory()->create();

    (new ActivityLogger)->log('test.event', $user, ['key' => 'value']);

    $activity = Activity::query()->where('description', 'test.event')->first();

    expect($activity)->not->toBeNull();
    expect($activity->subject_id)->toBe($user->id);
    expect($activity->subject_type)->toBe(User::class);
});
