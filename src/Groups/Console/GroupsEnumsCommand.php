<?php

/** File: src/Groups/Console/GroupsEnumsCommand.php — 0.1.2 — 2026-12-11.
 * Anteprima/check/generazione/ripristino enum, solo CLI autorizzata; mai FPM.
 */

namespace MyVueFramework\Groups\Console;

use Illuminate\Console\Command;
use MyVueFramework\Groups\EnumGenerator;
use MyVueFramework\Groups\GroupsException;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class GroupsEnumsCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected $signature = 'myvue:groups-enums {--check : Verifica sincronizzazione senza scrivere} {--write : Genera i sorgenti nativi} {--restore : Ripristina l’ultimo backup se hash coerenti} {--typescript : Genera anche TypeScript} {--actor= : ID DEVELOPER HOST} {--dry-run : Mostra piano e sorgenti senza scritture} {--yes : Conferma scrittura o ripristino}';

    protected $description = 'Genera o verifica gli enum UUID MyGroups con anteprima, backup e journal';

    public function handle(): int
    {
        try {
            $groups = GroupsService::configured();
            $generator = new EnumGenerator($groups, app(SafeFileWriter::class));
            if (count(array_filter([$this->option('check'), $this->option('write'), $this->option('restore')])) > 1) {
                throw new GroupsException('opzioni-enum-incompatibili');
            }
            $id = $this->option('actor') ?? config('myvue-framework.groups.console_actor');
            $actor = $id ? $groups->users->find((string) $id) : null;
            $plan = $generator->plan($actor, (bool) $this->option('typescript'));
            foreach ($plan['operations'] as $o) {
                $this->line($o['status'].' '.$o['relative']);
                if ($this->option('dry-run') || (! $this->option('write') && ! $this->option('check') && ! $this->option('restore'))) {
                    $this->line($o['content'] ?? $o['reason']);
                }
            }
            if ($this->option('check')) {
                return $plan['synchronized'] ? self::SUCCESS : self::FAILURE;
            }
            if ($this->option('dry-run') || (! $this->option('write') && ! $this->option('restore'))) {
                return self::SUCCESS;
            }
            if (! $this->option('yes') && (! $this->input->isInteractive() || ! $this->confirm('Confermi la modifica dei sorgenti HOST dopo aver verificato il piano?', false))) {
                return self::FAILURE;
            }
            if ($this->option('restore')) {
                $generator->restore($actor);
            } else {
                $generator->write($actor, (bool) $this->option('typescript'));
            }
            $this->info('Operazione enum completata. Ricompilare il frontend se i sorgenti JS/TS sono cambiati.');

            return self::SUCCESS;
        } catch (HttpExceptionInterface $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (\Throwable $wizardError) { if ($this->isWizardCancellation($wizardError)) throw $wizardError;
            $this->error('Operazione enum non completata. Controllare percorsi, journal e backup; sorgenti personalizzati non forzati.');

            return self::FAILURE;
        }
    }
}
