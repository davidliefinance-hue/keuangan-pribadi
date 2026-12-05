<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Baca total belanja dari foto nota via OCR.space (opsional — tanpa API key,
 * bot tetap jalan dan user mengetik nominal manual).
 */
class ReceiptOcrService
{
    public function isConfigured(): bool
    {
        return trim((string) Setting::get('ocr_api_key', '')) !== '';
    }

    /**
     * @return array{amount: ?float, text: ?string}
     */
    public function extractAmount(string $imageBytes): array
    {
        if (! $this->isConfigured()) {
            return ['amount' => null, 'text' => null];
        }

        try {
            $response = Http::timeout(40)
                ->attach('file', $imageBytes, 'nota.jpg')
                ->post('https://api.ocr.space/parse/image', [
                    'apikey' => (string) Setting::get('ocr_api_key'),
                    'language' => 'eng', // angka & "TOTAL" terbaca baik dengan engine default
                    'scale' => 'true',
                    'OCREngine' => '2',
                ]);

            $text = $response->json('ParsedResults.0.ParsedText');

            if (! is_string($text) || trim($text) === '') {
                return ['amount' => null, 'text' => null];
            }

            return ['amount' => $this->parseAmount($text), 'text' => $text];
        } catch (\Throwable) {
            return ['amount' => null, 'text' => null];
        }
    }

    /**
     * Heuristik nota Indonesia: utamakan baris berkata kunci TOTAL/JUMLAH/
     * TAGIHAN/BAYAR; selain itu ambil angka terbesar yang masuk akal.
     */
    public function parseAmount(string $text): ?float
    {
        $best = null;
        $bestScore = -1;

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $keywordScore = preg_match('/total|jumlah|grand|tagihan|bayar|amount/i', $line) ? 1 : 0;

            // Lewati baris kembalian/tunai agar tidak salah ambil uang pembayaran.
            if (preg_match('/kembali|change|tunai|cash|diskon/i', $line) && ! $keywordScore) {
                continue;
            }

            if (! preg_match_all('/(?:rp\.?\s*)?([0-9]{1,3}(?:[.,][0-9]{3})+|[0-9]{4,9})(?:[.,]([0-9]{2}))?\b/i', $line, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($matches as $match) {
                $value = (float) preg_replace('/[^0-9]/', '', $match[1]);

                if ($value < 100 || $value > 1_000_000_000) {
                    continue; // terlalu kecil/besar untuk total nota
                }

                // Skor: baris berkata kunci menang; seri → nilai terbesar.
                $score = $keywordScore * 1_000_000_000_000 + $value;

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $value;
                }
            }
        }

        return $best;
    }
}
