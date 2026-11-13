<?php

return [

    /*
    | Usuário inicial do painel, criado pelo UsuarioAdminSeeder.
    | Sem senha configurada o seeder não cria o usuário.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Pasta dos backups do banco (olivia:backup e Sistema → Backups).
    */
    'backups' => env('OLIVIA_BACKUPS', storage_path('app'.DIRECTORY_SEPARATOR.'backups')),

];
