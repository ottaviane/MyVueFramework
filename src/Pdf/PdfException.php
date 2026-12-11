<?php
/** File: src/Pdf/PdfException.php — 0.1.0 — 2026-12-08. Errori redatti PDF_API.md. */
namespace MyVueFramework\Pdf;
final class PdfException extends \RuntimeException
{
    public function __construct(public readonly string $reason,public readonly int $status=422)
    { parent::__construct(match($reason){
        'renderer-unavailable'=>'Generazione PDF non disponibile: verificare runtime WeasyPrint, Bubblewrap e configurazione del server.',
        'render-timeout'=>'La generazione ha superato il tempo consentito. Riduci la selezione o usa la coda configurata.',
        'profile-conflict'=>'Il profilo è stato modificato da un’altra operazione. Rileggi i valori prima di salvare.',
        'profile-access-denied','plan-access-denied','access-denied'=>'Non hai più l’autorizzazione per questa operazione PDF.',
        'artifact-expired','plan-expired'=>'L’anteprima è scaduta. Genera un nuovo documento.',
        'profile-invalid'=>'Controlla le impostazioni editoriali: uno o più valori non sono ammessi.',
        'queue-worker-required'=>'Questa selezione richiede una coda Laravel asincrona. Chiedi allo sviluppatore di predisporre il worker oppure riduci la selezione.',
        'example-static-stale','example-static-not-built','example-state-not-captured'=>'Gli esempi statici devono essere aggiornati durante la produzione della guida. Nessun esempio viene eseguito dal renderer.',
        'concurrency-limit','artifact-quota'=>'Il servizio PDF è occupato o ha raggiunto lo spazio disponibile. Riprova dopo il completamento delle operazioni in corso.',
        default=>'Operazione PDF non completata. Verifica le autorizzazioni e la configurazione; riferimento tecnico: '.$reason.'.',
        }); }
}
