<?php

namespace App\Console\Commands;

use App\Support\Media\MediaArchive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:prune-archive {--days='.MediaArchive::RETENTION_DAYS.' : Dias que as imagens removidas ficam guardadas}')]
#[Description('Apaga do arquivo morto as imagens removidas há mais dias que o prazo')]
class PruneMediaArchive extends Command
{
    public function handle(MediaArchive $mediaArchive): int
    {
        $days = $this->option('days');

        if (! is_numeric($days) || (int) $days < 1) {
            $this->error('Informe em --days um número inteiro de dias maior que zero.');

            return self::FAILURE;
        }

        $removed = $mediaArchive->prune((int) $days);
        $this->info(count($removed) === 0
            ? 'Nenhum dia do arquivo morto passou do prazo.'
            : 'Dias removidos do arquivo morto: '.implode(', ', $removed).'.');

        return self::SUCCESS;
    }
}
