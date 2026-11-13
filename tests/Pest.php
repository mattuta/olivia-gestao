<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Backup (VACUUM INTO) não roda dentro da transação do RefreshDatabase: migra do zero a cada teste
pest()->extend(TestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Sistema');
