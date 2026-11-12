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

];
