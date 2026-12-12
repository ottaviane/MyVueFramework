<?php

/** File: src/Groups/Console/GroupsCommand.php — 0.1.2 — 2026-12-11.
 * CLI esplicita: status, bootstrap, grant/revoke, export/import. Nessuna migration/creazione utenti.
 */

namespace MyVueFramework\Groups\Console;

use Illuminate\Console\Command;
use MyVueFramework\Groups\GroupsException;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class GroupsCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected $signature = 'myvue:groups {action=status : status, bootstrap, grant, revoke, export, import} {--actor= : ID HOST del DEVELOPER/ADMIN che autorizza} {--user= : ID utente destinatario} {--admin-user= : ID ADMIN per la prima assegnazione} {--group= : UUID gruppo} {--revision= : Revisione attesa} {--file= : File JSON relativo HOST per import} {--dry-run : Anteprima senza scritture} {--acknowledge-enum-change : Conferma conseguenze della modifica enum} {--yes : Conferma esplicita}';

    protected $description = 'Gestisce MyGroups senza creare utenti o assegnare privilegi implicitamente';

    public function handle(): int
    {
        try {
            $groups = GroupsService::configured();
            $action = $this->argument('action');
            if ($action === 'status') {
                $ready = $groups->ready();
                $this->line($ready ? 'MyGroups: schema pronto; modulo '.(config('myvue-framework.groups.enabled') ? 'attivo' : 'disattivato').'; revisione '.$groups->store->state()->where('id', 1)->value('revision') : 'MyGroups: schema/adapter non pronti. Predisporre la migration con consenso separato.');

                return $ready ? self::SUCCESS : self::FAILURE;
            }
            $actorId = $this->option('actor') ?? config('myvue-framework.groups.console_actor');
            $actor = $actorId ? $groups->users->find((string) $actorId) : null;
            if ($action === 'export') {
                $this->line(json_encode($groups->exportStructure($actor), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }
            if (! in_array($action, ['bootstrap', 'grant', 'revoke', 'import'], true)) {
                throw new GroupsException('comando-non-disponibile');
            }
            if (! config('myvue-framework.groups.console_writes')) {
                throw new GroupsException('scritture-console-non-autorizzate', 403);
            }
            $revision = $this->option('revision');
            if (! is_string($revision) || ! ctype_digit($revision)) {
                throw new GroupsException('specificare-revisione-attesa');
            }$revision = (int) $revision;
            if ($action === 'import') {
                $relative = $this->option('file');
                if (! $relative) {
                    throw new GroupsException('specificare-file-import');
                }$path = app(SafeFileWriter::class)->path($relative);
                if (! is_file($path) || filesize($path) > 1048576) {
                    throw new GroupsException('file-import-non-valido');
                }$document = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
                $plan = $groups->importStructure($actor, $document, $revision, true, (bool) $this->option('acknowledge-enum-change'));
                $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            } elseif ($action === 'bootstrap') {
                $this->warn('Prima assegnazione: DEVELOPER all’ID '.$this->option('user').' e ADMIN all’ID '.$this->option('admin-user').'. Nessun account verrà creato.');
                if (! $this->option('user') || ! $this->option('admin-user')) {
                    throw new GroupsException('specificare-entrambi-gli-utenti-bootstrap');
                }if (! config('myvue-framework.groups.bootstrap_allowed')) {
                    throw new GroupsException('prima-assegnazione-non-autorizzata', 403);
                }
            } else {
                $groups->authorize($actor, 'view');
                $this->line($action.' '.$this->option('group').' → utente '.$this->option('user'));
            }
            if ($this->option('dry-run')) {
                $this->info('Anteprima: nessuna scrittura.');

                return self::SUCCESS;
            }
            if (! $this->option('yes') && (! $this->input->isInteractive() || ! $this->confirm('Confermi questa operazione sulle appartenenze/configurazioni reali?', false))) {
                return self::FAILURE;
            }
            $result = match ($action) {
                'bootstrap' => $groups->bootstrap((string) $this->option('user'), (string) $this->option('admin-user'), $revision),'grant','revoke' => $groups->membership($actor, (string) $this->option('group'), (string) $this->option('user'), $action === 'grant', $revision),'import' => $groups->importStructure($actor, $document, $revision, false, (bool) $this->option('acknowledge-enum-change'))
            };
            $this->info('Operazione completata. Revisione '.$result['revision']);

            return self::SUCCESS;
        } catch (HttpExceptionInterface $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (\Throwable $wizardError) { if ($this->isWizardCancellation($wizardError)) throw $wizardError;
            $this->error('Operazione non completata: verificare schema, adapter e contenuto del file. Nessuna conversione HOST automatica.');

            return self::FAILURE;
        }
    }
}
