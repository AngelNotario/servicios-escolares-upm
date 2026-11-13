<?php

use App\Providers\AppServiceProvider;
use App\Providers\CoreServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\ModulesServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    FortifyServiceProvider::class,
    ModulesServiceProvider::class,
];
