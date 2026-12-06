<?php
/**
 * File: src/Pdf/PdfMerger.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-05
 * Ambito: OPTIONAL PDF; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: backend storico: utility PDF; riferimento originale conservato nell’audit privato
 * Scopo: Fusione PDF e numerazione delle pagine: estratti solo i due metodi indipendenti dai model applicativi.
 * API: unisciENumeraPdf(array $input,string $output): void. Richiede setasign/fpdi e una base FPDF compatibile solo quando attivato.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Pdf;

use RuntimeException;
use Throwable;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;

class PdfMerger
{
    public function unisciENumeraPdf(
        array $input,
        string $output
    ): void {
        if (!config('myvue-framework.pdf.enabled', false)) {
            throw new RuntimeException('Il modulo PDF è disattivato.');
        }
        if (!class_exists(\FPDF::class) || !class_exists(Fpdi::class)) {
            throw new RuntimeException(
                'La libreria PDF necessaria non è installata sul server.'
            );
        }

        try {
            $conteggi = [];
            $lettore = new Fpdi();

            foreach ($input as $path) {
                $conteggi[] = $lettore->setSourceFile($path);
            }

            $totalePagine = array_sum($conteggi);

            if ($totalePagine < 1) {
                throw new RuntimeException(
                    'Il fascicolo non contiene pagine stampabili.'
                );
            }

            $pdf = new Fpdi();
            $pdf->SetMargins(0, 0, 0);
            $pdf->SetAutoPageBreak(false);

            $numeroPagina = 0;

            foreach ($input as $indice => $path) {
                $pdf->setSourceFile($path);

                for ($pagina = 1; $pagina <= $conteggi[$indice]; $pagina++) {
                    $template = $pdf->importPage($pagina);
                    $dimensioni = $pdf->getTemplateSize($template);

                    $pdf->AddPage(
                        $dimensioni['orientation'],
                        [$dimensioni['width'], $dimensioni['height']]
                    );
                    $pdf->useTemplate(
                        $template,
                        0,
                        0,
                        $dimensioni['width'],
                        $dimensioni['height']
                    );

                    $numeroPagina++;
                    $this->aggiungiNumeroPagina(
                        $pdf,
                        $dimensioni['width'],
                        $dimensioni['height'],
                        $numeroPagina,
                        $totalePagine
                    );
                }
            }

            $pdf->Output('F', $output);

            if (!is_file($output) || filesize($output) === 0) {
                throw new RuntimeException(
                    'Il fascicolo PDF generato non è valido.'
                );
            }
        } catch (Throwable $e) {
            Log::error('Composizione PDF non riuscita.', [
                'errore' => $e->getMessage(),
                'documenti' => count($input),
            ]);

            throw new RuntimeException(
                'Impossibile comporre o numerare il PDF. Verificare i documenti.',
                previous: $e
            );
        }
    }

    protected function aggiungiNumeroPagina(
        Fpdi $pdf,
        float $larghezza,
        float $altezza,
        int $pagina,
        int $totale
    ): void {
        $larghezzaBox = min(42.0, $larghezza - 10.0);
        $altezzaBox = 5.5;
        $x = ($larghezza - $larghezzaBox) / 2;
        $y = $altezza - 8.0;

        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x, $y, $larghezzaBox, $altezzaBox, 'F');
        $pdf->SetTextColor(40, 40, 40);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetXY($x, $y + 0.3);
        $pdf->Cell(
            $larghezzaBox,
            4.5,
            sprintf('Pagina %d di %d', $pagina, $totale),
            0,
            0,
            'C'
        );
    }
}
