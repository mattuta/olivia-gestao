<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use App\Services\DadosExemploService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('olivia:limpar-exemplo {--force : Não pedir confirmação}')]
#[Description('Remove o cenário de exemplo (contas, equipamento, meios de pagamento e metas de exemplo); faz backup antes')]
class LimparExemplo extends Command
{
    public function handle(DadosExemploService $exemplo, BackupService $backups): int
    {
        $encontrados = $exemplo->encontrar();

        if (! $exemplo->existe()) {
            $this->info('Nenhum dado de exemplo encontrado.');

            return self::SUCCESS;
        }

        $this->line('Será removido:');
        foreach ($encontrados['contas'] as $conta) {
            $this->line("  conta fixa: {$conta->nome} (R$ {$conta->valor}, desde {$conta->vigencia_inicio->format('d/m/Y')})");
        }
        foreach ($encontrados['equipamentos'] as $equipamento) {
            $this->line("  equipamento: {$equipamento->nome}");
        }
        foreach ($encontrados['meios'] as $meio) {
            $this->line("  meio de pagamento: {$meio->nome}");
        }
        foreach ($encontrados['configuracoes'] as $chave) {
            $this->line("  configuração volta ao padrão: {$chave}");
        }

        if (! $this->option('force') && ! $this->confirm('Remover esses dados de exemplo?')) {
            $this->warn('Nada foi removido.');

            return self::FAILURE;
        }

        $this->line('Backup antes de limpar: '.$backups->fazer());
        $removidos = $exemplo->remover();

        $this->info("Removidos: {$removidos['contas']} conta(s), {$removidos['equipamentos']} equipamento(s), {$removidos['meios']} meio(s) de pagamento, {$removidos['configuracoes']} configuração(ões).");

        return self::SUCCESS;
    }
}
