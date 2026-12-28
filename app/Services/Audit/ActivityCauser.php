<?php

namespace App\Services\Audit;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\CauserResolver;

class ActivityCauser
{
    public function __construct(
        private CauserResolver $resolver
    ) {}

    public function execute(Model $causer, callable $callback): mixed
    {
        return $this->resolver->withCauser($causer, $callback);
    }
}
