<?php

namespace App\Support\Fmd;

use App\Support\ProgramContext;

/**
 * Mock interview rubric (K-027, K-081): six criteria scored 1–5 by the
 * teacher. Whether a session counts as "siap" comes from the rule set, not
 * from code. The wording and practice questions are original LPK-style
 * material; the real IM Japan interview is not published.
 */
final class InterviewRubric
{
    public const CRITERIA = [
        'penampilan' => [
            'label' => 'Penampilan',
            'hint' => 'Rambut, pakaian, kuku, dan postur saat masuk, duduk, dan berdiri.',
            'levels' => [
                1 => 'Tidak rapi atau postur membungkuk.',
                3 => 'Rapi, masih ada satu-dua hal yang perlu dibenahi.',
                5 => 'Sangat rapi dan tegap sejak masuk sampai keluar ruangan.',
            ],
        ],
        'sikap' => [
            'label' => 'Sikap & sopan santun',
            'hint' => 'Mengetuk pintu, salam, membungkuk (ojigi), cara duduk, kontak mata.',
            'levels' => [
                1 => 'Lupa salam atau sikap kurang sopan.',
                3 => 'Salam dan ojigi benar, kadang ragu atau kaku.',
                5 => 'Urutan masuk–salam–duduk–pamit lancar dan sopan.',
            ],
        ],
        'komunikasi' => [
            'label' => 'Komunikasi',
            'hint' => 'Suara jelas dan tegas, jawaban runtut, tidak bertele-tele.',
            'levels' => [
                1 => 'Suara pelan, jawaban tidak menjawab pertanyaan.',
                3 => 'Cukup jelas, sesekali berhenti lama atau mengulang.',
                5 => 'Jelas, tegas, singkat, dan langsung ke inti.',
            ],
        ],
        'motivasi' => [
            'label' => 'Motivasi',
            'hint' => 'Alasan ikut magang jelas, sungguh-sungguh, dan meyakinkan.',
            'levels' => [
                1 => 'Alasan tidak jelas atau hanya ikut-ikutan.',
                3 => 'Alasan masuk akal, belum terasa sungguh-sungguh.',
                5 => 'Alasan pribadi yang kuat dan konsisten dengan rencananya.',
            ],
        ],
        'rencana_wirausaha' => [
            'label' => 'Rencana wirausaha',
            'hint' => 'Rencana usaha setelah pulang: jenis usaha, modal, langkah pertama.',
            'levels' => [
                1 => 'Belum punya rencana.',
                3 => 'Ada gambaran usaha, belum rinci.',
                5 => 'Rencana rinci: jenis usaha, perkiraan modal, dan langkah awal.',
            ],
        ],
        'pengetahuan_program' => [
            'label' => 'Pengetahuan program',
            'hint' => 'Memahami program magang: lama program, hak dan kewajiban, aturan selama di Jepang.',
            'levels' => [
                1 => 'Belum tahu gambaran program.',
                3 => 'Tahu garis besar, beberapa jawaban keliru.',
                5 => 'Menjawab hak, kewajiban, dan aturan program dengan benar.',
            ],
        ],
    ];

    /** Practice questions the teacher can pick from during a mock interview. */
    public const QUESTIONS = [
        'Perkenalkan diri Anda: nama, asal, umur, dan pendidikan terakhir.',
        'Mengapa Anda ingin ikut program magang ke Jepang?',
        'Apa yang Anda ketahui tentang program magang ini?',
        'Apa yang akan Anda lakukan bila pekerjaan di Jepang terasa berat?',
        'Bagaimana pendapat keluarga Anda tentang keputusan ini?',
        'Usaha apa yang akan Anda buka setelah pulang, dan bagaimana modalnya?',
        'Ceritakan pengalaman kerja atau organisasi yang pernah Anda ikuti.',
        'Apa kelebihan dan kekurangan Anda?',
        'Bagaimana Anda menjaga kesehatan selama latihan di LPK?',
        'Aturan apa yang harus ditaati selama magang di Jepang?',
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::CRITERIA);
    }

    /**
     * @return array{readyAverage: float, minScore: int}
     */
    public static function threshold(): array
    {
        return [
            'readyAverage' => (float) ProgramContext::rule('interview.ready_average', 3.5),
            'minScore' => (int) ProgramContext::rule('interview.min_score', 2),
        ];
    }

    /**
     * @param  array<string, int|string>  $scores
     */
    public static function average(array $scores): float
    {
        $values = array_map('intval', array_intersect_key($scores, self::CRITERIA));

        return $values === [] ? 0.0 : round(array_sum($values) / count($values), 2);
    }

    /**
     * "siap" when the average reaches the rule set and no criterion is below
     * the minimum, otherwise "perlu_latihan".
     *
     * @param  array<string, int|string>  $scores
     */
    public static function result(array $scores): string
    {
        $threshold = self::threshold();
        $values = array_map('intval', array_intersect_key($scores, self::CRITERIA));

        return self::average($scores) >= $threshold['readyAverage'] - 1e-9 && min($values ?: [0]) >= $threshold['minScore']
            ? 'siap'
            : 'perlu_latihan';
    }

    public static function resultLabel(string $result): string
    {
        return $result === 'siap' ? 'Siap' : 'Perlu latihan';
    }

    /** The rule in words, for the form and the student page. */
    public static function ruleText(): string
    {
        $threshold = self::threshold();

        return 'Siap bila rata-rata minimal '.str_replace('.', ',', (string) $threshold['readyAverage'])
            .' dan tidak ada kriteria di bawah '.$threshold['minScore'];
    }
}
