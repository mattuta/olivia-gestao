<?php

use App\Models\User;
use Database\Seeders\UsuarioAdminSeeder;
use Illuminate\Support\Facades\Hash;

it('redireciona visitante para o login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('exibe a tela de login', function () {
    $this->get('/admin/login')->assertOk();
});

it('permite ao usuário acessar o painel', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Olívia');
});

it('cria o usuário admin a partir da configuração', function () {
    config([
        'olivia.admin.name' => 'Dono',
        'olivia.admin.email' => 'dono@olivia.test',
        'olivia.admin.password' => 'segredo-123',
    ]);

    $this->seed(UsuarioAdminSeeder::class);
    $this->seed(UsuarioAdminSeeder::class);

    expect(User::where('email', 'dono@olivia.test')->count())->toBe(1);
    expect(Hash::check('segredo-123', User::firstWhere('email', 'dono@olivia.test')->password))->toBeTrue();
});

it('não cria admin sem senha configurada', function () {
    config(['olivia.admin.email' => 'dono@olivia.test', 'olivia.admin.password' => null]);

    $this->seed(UsuarioAdminSeeder::class);

    expect(User::count())->toBe(0);
});
