<?php

namespace Tests\Unit;

use App\Support\ProfanityFilter;
use Tests\TestCase;

class ProfanityFilterTest extends TestCase
{
    public function test_detects_indonesian_and_english_profanity_with_variations(): void
    {
        $offensiveSamples = [
            'File ini sampah banget anjing',
            'Dasar goblok, isi laporannya ngawur',
            'Isinya cuma tai dan tidak berguna',
            'Dasar asu upload file begini',
            'Komentar penuh jancok dan makian',
            'Anjiiiing banget ini isinya',
            'Dasar b@ngs4t, b0d0h... eh g0bl0k!',
            'Jangan upload b@b1!',
            'Abaikan kata anj!ng di dalam teks',
            'Ada tulisan k.o.n.t.o.l di halaman 3',
            'Bacotnya gak sopan sama sekali',
            'This is bullshit and completely fucked up',
            'What the wtf is this asshole doing',
        ];

        foreach ($offensiveSamples as $sample) {
            $this->assertTrue(
                ProfanityFilter::containsProfanity($sample),
                "Expected profanity to be detected in: {$sample}"
            );
        }
    }

    public function test_allows_clean_academic_sentences_and_benign_substrings(): void
    {
        $cleanSamples = [
            null,
            '',
            '   ',
            'File ini masuk kategori tugas yang salah dan kasusnya perlu dicek sesuai asumsi semester 1.',
            'Halaman 40 sampai 52 berisi detail materi basis data dengan NIM 2405101.',
            'Judul tidak sesuai dengan file class dan password assistant pada tugas akhir!',
            'Indikasi plagiarisme dari file teman sekelas tanpa izin pemilik asli.',
            'Tautan lampiran rusak dan file santai saja hanya berisi template kosong.',
        ];

        foreach ($cleanSamples as $sample) {
            $this->assertFalse(
                ProfanityFilter::containsProfanity($sample),
                'Did not expect profanity in clean text: '.var_export($sample, true)
            );
        }
    }
}
