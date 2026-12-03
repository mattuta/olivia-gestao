<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PdvPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    PdvPanelProvider::class,
];
