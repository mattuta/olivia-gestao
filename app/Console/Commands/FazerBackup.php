<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('olivia:backup')]
#[Description('Copia o banco SQLite para storage/app/backups (mantém os últimos 30)')]
class FazerBackup extends Command
{
    public function handle(BackupService $backups): int
    {
        $this->info('Backup feito: '.$backups->fazer());

        return self::SUCCESS;
    }
}
