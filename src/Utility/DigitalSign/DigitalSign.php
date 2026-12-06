<?php
/**
 * File: src/Utility/DigitalSign/DigitalSign.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL DigitalSign; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Utility/DigitalSign/DigitalSign.php
 * Scopo: Rilevamento strutturale delle firme PDF; API analyze/isSignedPdf/signatureCount/signatureSigners preservate.
 * Non valida crittograficamente certificati o firme; nessuna dipendenza da DomPDF/FPDI.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Utility\DigitalSign;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class DigitalSign
{
    /**
     * Analizza un PDF e restituisce informazioni sulle firme trovate.
     *
     * @param  UploadedFile|string  $pdf
     * @return array{
     *     signed: bool,
     *     count: int,
     *     signers: string[],
     *     signatures: array<int, array<string, mixed>>
     * }
     */
    public function analyze(UploadedFile|string $pdf): array
    {
        $content = $this->loadPdfContent($pdf);

        $signatureBlocks = $this->extractSignatureBlocks($content);

        $signatures = array_map(
            fn (string $block): array => $this->parseSignatureBlock($block),
            $signatureBlocks
        );

        $signers = [];

        foreach ($signatures as $signature) {
            if (!empty($signature['signer'])) {
                $signers[] = $signature['signer'];
            }
        }

        $signers = array_values(array_unique($signers));

        return [
            'signed' => count($signatures) > 0,
            'count' => count($signatures),
            'signers' => $signers,
            'signatures' => $signatures,
        ];
    }

    public function isSignedPdf(UploadedFile|string $pdf): bool
    {
        return $this->signatureCount($pdf) > 0;
    }

    public function signatureCount(UploadedFile|string $pdf): int
    {
        $content = $this->loadPdfContent($pdf);

        return count($this->extractSignatureBlocks($content));
    }

    public function signatureSigners(UploadedFile|string $pdf): array
    {
        return $this->analyze($pdf)['signers'];
    }

    protected function loadPdfContent(UploadedFile|string $pdf): string
    {
        if (!config('myvue-framework.digital_sign.enabled', false)) {
            throw new RuntimeException('Il modulo DigitalSign è disattivato.');
        }
        if ($pdf instanceof UploadedFile) {
            $path = $pdf->getRealPath();

            if ($path === false || !is_file($path)) {
                throw new RuntimeException('Uploaded PDF file is not available.');
            }
        } elseif (is_string($pdf)) {
            $path = $pdf;

            if (!is_file($path)) {
                throw new RuntimeException(sprintf('PDF file not found at path: %s', $path));
            }
        } else {
            throw new RuntimeException('Unsupported PDF source.');
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('Unable to read PDF content.');
        }

        return $content;
    }

    protected function extractSignatureBlocks(string $content): array
    {
        $matches = [];

        preg_match_all('/<<[\s\S]*?\/Type\s*\/Sig[\s\S]*?>>/i', $content, $matches);

        return $matches[0] ?? [];
    }

    protected function parseSignatureBlock(string $block): array
    {
        $signer = $this->extractFieldValue($block, 'Name');
        $subFilter = $this->extractFieldValue($block, 'SubFilter', true);
        $reason = $this->extractFieldValue($block, 'Reason');
        $location = $this->extractFieldValue($block, 'Location');
        $contactInfo = $this->extractFieldValue($block, 'ContactInfo');
        $byteRange = $this->extractByteRange($block);

        return [
            'signer' => $signer,
            'subfilter' => $subFilter,
            'reason' => $reason,
            'location' => $location,
            'contact_info' => $contactInfo,
            'byte_range' => $byteRange,
        ];
    }

    protected function extractFieldValue(string $block, string $field, bool $allowNameObject = false): ?string
    {
        $pattern = sprintf('/\/%s\s*\((.*?)\)/s', preg_quote($field, '/'));

        if (preg_match($pattern, $block, $match)) {
            return $this->normalizeString($match[1]);
        }

        if ($allowNameObject) {
            $pattern = sprintf('/\/%s\s*\/([^\s<>\[\(\/]+)/', preg_quote($field, '/'));

            if (preg_match($pattern, $block, $match)) {
                return $this->normalizeString($match[1]);
            }
        }

        return null;
    }

    protected function extractByteRange(string $block): ?array
    {
        if (!preg_match('/\/ByteRange\s*\[\s*(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*\]/', $block, $match)) {
            return null;
        }

        return [
            (int) $match[1],
            (int) $match[2],
            (int) $match[3],
            (int) $match[4],
        ];
    }

    protected function normalizeString(string $value): string
    {
        return $this->normalizeUtf8(
            trim(preg_replace('/\s+/', ' ', $value))
        );
    }

    protected function normalizeBlock(string $block): string
    {
        return $this->normalizeUtf8(
            trim(preg_replace('/\s+/', ' ', $block))
        );
    }

    protected function normalizeUtf8(string $value): string
    {
        if (preg_match('//u', $value)) {
            return $value;
        }

        $normalized = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

        if ($normalized === false) {
            $normalized = @mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }

        if ($normalized === false) {
            $normalized = preg_replace('/[\x00-\x1F\x7F-\xFF]+/', '', $value);
        }

        return trim((string) $normalized);
    }
}
