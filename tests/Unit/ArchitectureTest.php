<?php

use App\Services\Auth\OAuthPasswordGrantClient;

arch('controllers extend the base controller')
    ->expect('App\Http\Controllers')
    ->toExtend('App\Http\Controllers\Controller')
    ->ignoring('App\Http\Controllers\Controller');

arch('policies extend the base policy')
    ->expect('App\Policies')
    ->toExtend('App\Policies\BasePolicy')
    ->ignoring('App\Policies\BasePolicy');

arch('actions expose an execute method')
    ->expect('App\Services')
    ->toHaveMethod('execute')
    ->ignoring([
        'App\Services\Attendances\Queries',
        'App\Services\Audit\ActivityLogger',
        'App\Services\Auth\Concerns',
        'App\Services\Concerns',
        'App\Services\Auth\LoginTokenIssuer',
        'App\Services\Auth\TestingLoginTokenIssuer',
        'App\Services\Employees\Queries',
        'App\Services\Users\Queries',
        OAuthPasswordGrantClient::class,
    ]);

arch('attendance queries expose a build method')
    ->expect('App\Services\Attendances\Queries')
    ->toHaveMethod('build');

arch('employee queries expose a build method')
    ->expect('App\Services\Employees\Queries')
    ->toHaveMethod('build');

arch('user queries expose a build method')
    ->expect('App\Services\Users\Queries')
    ->toHaveMethod('build');
