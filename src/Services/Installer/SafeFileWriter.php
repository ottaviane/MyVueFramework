<?php
/**
 * File: src/Services/Installer/SafeFileWriter.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-03
 * Scopo: Pianificazione e scrittura prudente con hash, backup privati e sostituzione atomica.
 * Rifiuta symlink nelle destinazioni; nessuna modifica in operation(). Checkpoint indipendenti anche in presenza di interventi bloccati.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class SafeFileWriter
{
    public function path(string $relative): string
    {
        if ($relative === '' || preg_match('~(^/|^[A-Za-z]:|\\\\|(^|/)\.\.(/|$)|\x00)~', $relative)) {
            throw new \RuntimeException('Percorso di integrazione non consentito: '.$relative);
        }
        $root = realpath(base_path()) ?: base_path(); $path = $root;
        foreach (explode('/', $relative) as $part) {
            if ($part === '' || $part === '.') continue;
            $path .= DIRECTORY_SEPARATOR.$part;
            if (is_link($path)) throw new \RuntimeException('File/directory symlink da integrare manualmente: '.$relative);
        }
        return $path;
    }

    public function operation(string $relative, string $content, string $reason, bool $managed = false, array $state = []): array
    {
        try {
            $path = $this->path($relative);
            if (file_exists($path) && !is_file($path)) throw new \RuntimeException('La destinazione non è un file regolare.');
            $before = is_file($path) ? file_get_contents($path) : null;
            if ($before === false) throw new \RuntimeException('File non leggibile.');
            $status = $before === $content ? 'UNCHANGED' : ($before === null ? 'CREATE' : 'MODIFY');
            if ($managed && $before !== null && $status === 'MODIFY' && ($state['hashes'][$relative] ?? null) !== hash('sha256', $before)) {
                return $this->blocked($relative, 'File generato già esistente o personalizzato: integrazione manuale, nessuna sovrascrittura.');
            }
            return compact('relative', 'content', 'reason', 'status') + ['before' => $before === null ? null : hash('sha256', $before)];
        } catch (\Throwable $e) { return $this->blocked($relative, $e->getMessage()); }
    }

    public function blocked(string $relative, string $reason): array
    {
        return ['relative' => $relative, 'status' => 'BLOCKED', 'reason' => $reason];
    }

    /** Solo il comando chiama apply dopo anteprima/conferma; dry-run non passa mai da qui. */
    public function apply(array $operations): array
    {
        $results = [];
        $run = gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
        foreach ($operations as $operation) {
            if ($operation['status'] === 'BLOCKED') { $results[] = $operation; continue; }
            if ($operation['status'] === 'UNCHANGED') { $results[] = $operation; continue; }
            $temp = null;
            try {
                $path = $this->path($operation['relative']);
                $before = is_file($path) ? hash_file('sha256', $path) : null;
                if ($before !== $operation['before']) throw new \RuntimeException('File cambiato dopo l’anteprima; operazione interrotta.');
                if ($before !== null) {
                    $backup = $this->path('storage/app/myvue-framework/installer/backups/'.$run.'/'.$operation['relative'].'.bak');
                    $this->directory(dirname($backup), 0700);
                    if (!copy($path, $backup)) throw new \RuntimeException('Backup non riuscito; file preservato.');
                    if (!chmod($backup, 0600)) throw new \RuntimeException('Impossibile proteggere il backup; file HOST preservato.');
                    if (hash_file('sha256', $backup) !== $before) throw new \RuntimeException('Backup incoerente; file preservato.');
                }
                $this->directory(dirname($path), 0755);
                $temp = tempnam(dirname($path), '.myvue-');
                if ($temp === false || file_put_contents($temp, $operation['content'], LOCK_EX) !== strlen($operation['content'])) throw new \RuntimeException('Scrittura temporanea non riuscita.');
                if (hash_file('sha256', $temp) !== hash('sha256', $operation['content'])) throw new \RuntimeException('Contenuto temporaneo incoerente; file HOST preservato.');
                if (!chmod($temp, $before !== null ? (fileperms($path) & 0777) : 0644)) throw new \RuntimeException('Permessi del file temporaneo non impostabili.');
                if ((is_file($path) ? hash_file('sha256', $path) : null) !== $before) throw new \RuntimeException('Modifica concorrente rilevata; file preservato.');
                if (!rename($temp, $path)) throw new \RuntimeException('Sostituzione atomica non riuscita.');
                $temp = null; $results[] = $operation + ['applied' => true];
            } catch (\Throwable $e) {
                $results[] = $this->blocked($operation['relative'], $e->getMessage());
            } finally { if ($temp && is_file($temp)) unlink($temp); }
        }
        return $results;
    }

    /** Snapshot privato prima dei package manager; registra anche i file originariamente assenti. */
    public function backup(array $relatives): string
    {
        $run = 'storage/app/myvue-framework/installer/backups/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
        $manifest = [];
        foreach ($relatives as $relative) {
            $path = $this->path($relative);
            $manifest[$relative] = is_file($path) ? hash_file('sha256', $path) : null;
            if (!is_file($path)) continue;
            $target = $this->path($run.'/'.$relative.'.bak');
            $this->directory(dirname($target), 0700);
            if (!copy($path, $target) || !chmod($target, 0600) || hash_file('sha256', $target) !== $manifest[$relative]) {
                throw new \RuntimeException('Backup dei manifest non riuscito; processo non avviato.');
            }
        }
        $path = $this->path($run.'/manifest.json');
        $this->directory(dirname($path), 0700);
        if (file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false || !chmod($path, 0600)) {
            throw new \RuntimeException('Impossibile registrare il backup; processo non avviato.');
        }
        return $run;
    }

    private function directory(string $path, int $mode): void
    {
        if (!is_dir($path) && !mkdir($path, $mode, true) && !is_dir($path)) throw new \RuntimeException('Directory non creabile: '.$path);
    }
}
