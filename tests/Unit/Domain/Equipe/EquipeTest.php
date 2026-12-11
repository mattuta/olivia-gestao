<?php

use App\Domain\Equipe\Acesso;
use App\Domain\Equipe\Cpf;
use App\Domain\Equipe\DadosRemuneracao;
use App\Domain\Equipe\FormaRemuneracao;
use App\Domain\Equipe\Remuneracoes;

function remuneracao(string $valor, string $inicio, ?string $fim = null, FormaRemuneracao $forma = FormaRemuneracao::Diaria): DadosRemuneracao
{
    return new DadosRemuneracao($forma, $valor, '0', new DateTimeImmutable($inicio), $fim ? new DateTimeImmutable($fim) : null);
}

it('acha a remuneração vigente na data (caso 21.1)', function () {
    $linhas = [
        remuneracao('100.00', '2026-11-01', '2026-11-30'),
        remuneracao('120.00', '2026-12-01'),
    ];

    expect(Remuneracoes::vigente($linhas, new DateTimeImmutable('2026-10-31')))->toBeNull()
        ->and(Remuneracoes::vigente($linhas, new DateTimeImmutable('2026-11-30'))->valor)->toBe('100.00')
        ->and(Remuneracoes::vigente($linhas, new DateTimeImmutable('2026-12-01'))->valor)->toBe('120.00')
        ->and(Remuneracoes::vigente($linhas, new DateTimeImmutable('2030-01-01'))->valor)->toBe('120.00');
});

it('encontra vigências que se cruzam, inclusive com linha sem fim (caso 21.1)', function () {
    expect(Remuneracoes::sobreposicao([
        remuneracao('100.00', '2026-11-01', '2026-11-30'),
        remuneracao('120.00', '2026-12-01'),
    ]))->toBeNull()
        // termina no mesmo dia em que a outra começa
        ->and(Remuneracoes::sobreposicao([
            remuneracao('100.00', '2026-11-01', '2026-12-01'),
            remuneracao('120.00', '2026-12-01'),
        ]))->toBe([0, 1])
        // duas sem fim
        ->and(Remuneracoes::sobreposicao([
            remuneracao('120.00', '2026-12-01'),
            remuneracao('100.00', '2026-01-01', '2026-01-31'),
            remuneracao('2000.00', '2026-11-15', null, FormaRemuneracao::Mensal),
        ]))->toBe([0, 2]);
});

it('valida o CPF pelos dígitos verificadores (caso 21.2)', function () {
    expect(Cpf::valido('529.982.247-25'))->toBeTrue()
        ->and(Cpf::valido('52998224725'))->toBeTrue()
        ->and(Cpf::valido('529.982.247-24'))->toBeFalse()
        ->and(Cpf::valido('111.111.111-11'))->toBeFalse()
        ->and(Cpf::valido('5299822472'))->toBeFalse()
        ->and(Cpf::digitos('529.982.247-25'))->toBe('52998224725')
        ->and(Cpf::formatado('52998224725'))->toBe('529.982.247-25');
});

it('separa usuário de e-mail no login e valida usuário e PIN (caso 21.3)', function () {
    expect(Acesso::identificar(' Ana.Souza '))->toBe(['usuario', 'ana.souza'])
        ->and(Acesso::identificar('ana@olivia.cafe'))->toBe(['email', 'ana@olivia.cafe'])
        ->and(Acesso::usuarioValido('Ana'))->toBeTrue()
        ->and(Acesso::usuarioValido('ana_2'))->toBeTrue()
        ->and(Acesso::usuarioValido('an'))->toBeFalse()
        ->and(Acesso::usuarioValido('ana souza'))->toBeFalse()
        ->and(Acesso::usuarioValido('joão'))->toBeFalse()
        ->and(Acesso::pinValido('1234'))->toBeTrue()
        ->and(Acesso::pinValido('123456'))->toBeTrue()
        ->and(Acesso::pinValido('123'))->toBeFalse()
        ->and(Acesso::pinValido('1234567'))->toBeFalse()
        ->and(Acesso::pinValido('12a4'))->toBeFalse();
});
