<?php

namespace App\Services\Audit;

use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Log an application activity.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(string $event, ?object $subject = null, array $properties = []): void
    {
        if (! function_exists('activity') || ! app()->bound('config')) {
            return;
        }

        $logger = activity();

        if ($subject instanceof Model) {
            $logger->performedOn($subject);
        }

        if ($properties !== []) {
            $logger->withProperties($properties);
        }

        $logger->log($event);
    }
}
