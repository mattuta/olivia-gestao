<?php

namespace App\Services;

use App\Models\RegistroAtividade;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * Cópia do banco SQLite com data no nome (`VACUUM INTO`: cópia consistente mesmo com o sistema em uso).
 * Mantém as últimas 30.
 */
class BackupService
{
    public const MANTER = 30;

    private const PADRAO_NOME = '/^olivia-\d{4}-\d{2}-\d{2}-\d{6}\.sqlite$/';

    public function diretorio(): string
    {
        return config('olivia.backups');
    }

    /** Faz o backup agora e apaga os mais antigos. Devolve o caminho do arquivo. */
    public function fazer(): string
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('O backup automático só funciona com o banco SQLite.');
        }

        File::ensureDirectoryExists($this->diretorio());

        $caminho = $this->diretorio().DIRECTORY_SEPARATOR.'olivia-'.now()->format('Y-m-d-His').'.sqlite';

        if (File::exists($caminho)) {
            File::delete($caminho);
        }

        DB::statement('VACUUM INTO ?', [$caminho]);

        foreach (array_slice($this->listar(), self::MANTER) as $antigo) {
            File::delete($this->caminho($antigo['nome']));
        }

        // O registro nunca impede o backup (ex.: backup antes da migration que cria o registro)
        try {
            RegistroAtividade::registrar('acao', 'Backup do banco feito: '.basename($caminho));
        } catch (QueryException) {
        }

        return $caminho;
    }

    /**
     * Backups existentes, o mais recente primeiro.
     *
     * @return list<array{nome: string, tamanho: int, data: CarbonImmutable}>
     */
    public function listar(): array
    {
        if (! File::isDirectory($this->diretorio())) {
            return [];
        }

        $arquivos = collect(File::files($this->diretorio()))
            ->filter(fn ($arquivo) => preg_match(self::PADRAO_NOME, $arquivo->getFilename()))
            ->map(fn ($arquivo) => [
                'nome' => $arquivo->getFilename(),
                'tamanho' => $arquivo->getSize(),
                'data' => CarbonImmutable::createFromFormat('Y-m-d-His', substr($arquivo->getFilename(), 7, 17)),
            ])
            ->sortByDesc('nome')
            ->values()
            ->all();

        return $arquivos;
    }

    /** Caminho de um backup pelo nome (só nomes gerados aqui: nada de "../"). */
    public function caminho(string $nome): string
    {
        if (! preg_match(self::PADRAO_NOME, $nome)) {
            throw new InvalidArgumentException('Backup inválido.');
        }

        return $this->diretorio().DIRECTORY_SEPARATOR.$nome;
    }
}
