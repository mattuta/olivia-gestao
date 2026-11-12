<?php

it('usa locale pt_BR', function () {
    expect(app()->getLocale())->toBe('pt_BR')
        ->and(config('app.fallback_locale'))->toBe('pt_BR');
});

it('usa o fuso de Brasília', function () {
    expect(config('app.timezone'))->toBe('America/Sao_Paulo')
        ->and(date_default_timezone_get())->toBe('America/Sao_Paulo');
});

it('traduz mensagens de validação para pt_BR', function () {
    $validator = validator(['email' => ''], ['email' => 'required']);

    expect($validator->errors()->first('email'))->toBe('O campo e-mail é obrigatório.');
});
