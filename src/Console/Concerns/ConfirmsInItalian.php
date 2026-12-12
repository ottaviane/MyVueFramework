<?php
/**
 * File: src/Console/Concerns/ConfirmsInItalian.php
 * Versione componente: 0.3.1 — Aggiornamento: 2026-12-11.
 * Conferme SI/NO condivise, estratte dall'installer: default e retry nativi Symfony.
 * Non interattività delegata a Laravel; nessuna modifica a consensi o opzioni CLI.
 */
namespace MyVueFramework\Console\Concerns;

trait ConfirmsInItalian
{
    private bool $wizardHelpShown = false;

    public function run(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int
    {
        $this->wizardHelpShown = false;
        try { return parent::run($input, $output); }
        catch (\Symfony\Component\Console\Exception\RuntimeException $error) {
            if (!$this->isWizardCancellation($error)) throw $error;
            $this->warn('Procedura annullata. Le operazioni già confermate restano conservate.');
            return 130;
        }
    }

    protected function isWizardCancellation(\Throwable $error): bool
    {
        return $error instanceof \Symfony\Component\Console\Exception\RuntimeException
            && $error->getCode() === 130 && $error->getMessage() === 'Annullamento volontario';
    }

    protected function wizardAnswer($answer)
    {
        if (is_string($answer) && trim($answer) === ':annulla') throw new \Symfony\Component\Console\Exception\RuntimeException('Annullamento volontario', 130);
        return $answer;
    }

    protected function wizardHelp(): void
    {
        if ($this->input->isInteractive() && !$this->wizardHelpShown) {
            $this->cliText(':annulla annulla la procedura; Ctrl+C interrompe.');
            $this->wizardHelpShown = true;
        }
    }

    protected function askValidated(string $question, $default, callable $validate, bool $secret = false)
    {
        if ($secret) $default = null; // Nessun default, neppure implicito, per i segreti.
        if (!$this->input->isInteractive()) return parent::ask($question, $default);
        $this->wizardHelp();
        $display = $default === null ? '' : ' ['.(is_scalar($default) && !is_bool($default) ? (string)$default : json_encode($default, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)).']';
        $prompt = new \Symfony\Component\Console\Question\Question(\Symfony\Component\Console\Formatter\OutputFormatter::escape($question.$display).': ', $default);
        if ($secret) { $prompt->setHidden(true); $prompt->setHiddenFallback(false); }
        $prompt->setNormalizer(fn ($answer) => $this->wizardAnswer($answer));
        $prompt->setValidator(static function ($answer) use ($validate) {
            try { return $validate($answer); }
            catch (\InvalidArgumentException $error) { throw $error; }
            catch (\Throwable $error) { throw new \Symfony\Component\Console\Exception\RuntimeException('Validazione non disponibile: verificare i prerequisiti HOST. Nessun nuovo salvataggio eseguito.', 0, $error); }
        });
        return (new \Symfony\Component\Console\Helper\QuestionHelper())->ask($this->input, $this->output, $prompt);
    }

    /** Presentazione condivisa dei menu numerati: il parser resta askValidated(). */
    protected function cliWidth(): int
    {
        return min(80, max(20, (new \Symfony\Component\Console\Terminal())->getWidth()));
    }

    protected function cliText(string $text, string $indent = '  '): void
    {
        $width = max(8, $this->cliWidth() - mb_strwidth($indent));
        // Nessuna sequenza di controllo o markup proveniente dai valori HOST.
        $text = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', ' ', $text) ?? '';
        foreach (explode("\n", $text) as $paragraph) {
            $remaining = trim($paragraph);
            while (mb_strwidth($remaining) > $width) {
                $part = mb_strimwidth($remaining, 0, $width, '', 'UTF-8');
                $space = mb_strrpos($part, ' ');
                if ($space !== false && $space > 0) $part = mb_substr($part, 0, $space);
                $this->line(\Symfony\Component\Console\Formatter\OutputFormatter::escape($indent.$part));
                $remaining = ltrim(mb_substr($remaining, mb_strlen($part)));
            }
            $this->line(\Symfony\Component\Console\Formatter\OutputFormatter::escape($indent.$remaining));
        }
    }

    protected function cliHeading(string $title): void
    {
        $rule = str_repeat('=', min(64, $this->cliWidth()));
        $this->newLine();
        $this->line($rule);
        $this->cliText($title);
        $this->line($rule);
        $this->newLine();
    }

    protected function cliValue(mixed $value, array $labels = []): string
    {
        if (is_bool($value)) return $value ? 'Sì' : 'No';
        if ($value === null) return 'Non impostato';
        if (is_string($value)) return $labels[$value] ?? $value;
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** Chiavi esplicite: 0 indietro/esci, S salva, R ripristina. Nessun indice implicito. */
    protected function cliMenu(array $choices, ?string $default = null, array $details = [], array $aliases = []): string
    {
        $keyWidth = max(array_map(fn ($key) => strlen((string)$key), array_keys($choices)));
        foreach ($choices as $key => $label) {
            $this->cliText($key.'.'.str_repeat(' ', 1 + $keyWidth - strlen((string)$key)).$label, '  ');
            if (isset($details[$key])) $this->cliText($details[$key], '     ');
        }
        $this->newLine();
        return $this->askValidated('Scelta', $default, static function ($value) use ($choices, $aliases): string {
            $value = mb_strtoupper(trim((string) $value), 'UTF-8');
            $value = (string)($aliases[$value] ?? $value);
            if (!array_key_exists($value, $choices)) throw new \InvalidArgumentException('Scelta non valida. Inserire una delle opzioni mostrate.');
            return $value;
        });
    }

    public function ask($question, $default = null)
    {
        if (!$this->input->isInteractive()) return parent::ask($question, $default);
        $this->wizardHelp();
        return $this->wizardAnswer(parent::ask($question, $default));
    }

    public function secret($question, $fallback = true)
    {
        $this->wizardHelp();
        return $this->wizardAnswer(parent::secret($question, $fallback));
    }

    public function choice($question, array $choices, $default = null, $attempts = null, $multiple = false)
    {
        if (!$this->input->isInteractive()) return parent::choice($question, $choices, $default, $attempts, $multiple);
        $this->wizardHelp(); $choices[] = 'Annulla procedura';
        $answer = parent::choice($question, $choices, $default, $attempts, $multiple);
        if ($answer === 'Annulla procedura' || (is_array($answer) && in_array('Annulla procedura', $answer, true))) $this->wizardAnswer(':annulla');
        return $answer;
    }

    public function confirm($question, $default = false)
    {
        if (!$this->input->isInteractive()) return parent::confirm($question, $default);
        $prompt = \Symfony\Component\Console\Formatter\OutputFormatter::escape((string) $question)
            .($default ? ' [S/n]: ' : ' [s/N]: ');
        return $this->askItalianConfirmation($prompt, $default);
    }

    /** Riceve il prompt già formattato: l'installer conserva larghezza, colori e indentazione. */
    protected function askItalianConfirmation(string $prompt, bool $default): bool
    {
        $this->wizardHelp();
        $confirmation = new \Symfony\Component\Console\Question\ConfirmationQuestion($prompt, $default);
        $confirmation->setNormalizer(fn ($answer) => is_bool($answer) ? $answer : mb_strtolower(trim((string) $this->wizardAnswer($answer)), 'UTF-8'));
        $confirmation->setValidator(static function ($answer) use ($default): bool {
            return match ($answer) {
                true, 's', 'si', 'sì', 'y', 'yes' => true,
                false, 'n', 'no' => false,
                '' => $default,
                default => throw new \InvalidArgumentException('Risposta non valida. Digitare S oppure N.'),
            };
        });
        return (new \Symfony\Component\Console\Helper\QuestionHelper())->ask($this->input, $this->output, $confirmation);
    }
}
