<?php

namespace Database\Seeders;

use App\Models\CurriculumUnit;
use App\Support\ProgramContext;
use Illuminate\Database\Seeder;

/**
 * SAMPLE curriculum (K-010, K-011): kana + 35 chapters following a common
 * beginner grammar progression. Titles, summaries, vocabulary and example
 * sentences are original content written for this demo, not taken from
 * Tekisuto or any published textbook. Replace with the real Tekisuto
 * table of contents when the LPK provides it.
 */
class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $program = ProgramContext::program();

        CurriculumUnit::query()->where('program_id', $program->id)->delete();

        $kana = [
            ['KANA-H', 'Hiragana', 'ひらがな', 'Membaca dan menulis 46 huruf hiragana, dakuten, dan bunyi panjang.', 'Dapat membaca nama dan kata sederhana dalam hiragana.'],
            ['KANA-K', 'Katakana', 'カタカナ', 'Membaca dan menulis katakana untuk kata serapan dan nama asing.', 'Dapat membaca nama sendiri dan kata serapan sederhana dalam katakana.'],
        ];

        $sequence = 0;

        foreach ($kana as [$code, $title, $titleJa, $summary, $canDo]) {
            CurriculumUnit::query()->create([
                'program_id' => $program->id,
                'code' => $code,
                'sequence' => ++$sequence,
                'level' => 0,
                'title' => $title,
                'title_ja' => $titleJa,
                'summary' => $summary,
                'can_do' => $canDo,
                'target_cefr' => 'A1',
                'is_selection_critical' => true,
                'estimated_sessions' => 8,
            ]);
        }

        foreach ($this->chapters() as $number => [$title, $grammar, $canDo]) {
            CurriculumUnit::query()->create([
                'program_id' => $program->id,
                'code' => sprintf('BAB-%02d', $number),
                'sequence' => ++$sequence,
                'level' => match (true) {
                    $number <= 13 => 1,
                    $number <= 25 => 2,
                    default => 3,
                },
                'title' => "Bab {$number} — {$title}",
                'title_ja' => $grammar,
                'summary' => "Pola utama: {$grammar}",
                'can_do' => $canDo,
                'target_cefr' => $number <= 25 ? 'A1' : 'A2',
                'is_selection_critical' => $number <= 12,
                'estimated_sessions' => 3,
            ]);
        }

        $this->items();
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function chapters(): array
    {
        return [
            1 => ['Perkenalan diri', 'わたしは〜です・〜じゃありません・〜ですか', 'Dapat memperkenalkan nama, asal, dan pekerjaan.'],
            2 => ['Benda di sekitar', 'これ・それ・あれ／この〜／〜の〜', 'Dapat menanyakan dan menjelaskan benda di sekitar.'],
            3 => ['Tempat dan lokasi', 'ここ・そこ・あそこ／〜はどこですか', 'Dapat menanyakan letak tempat dan barang.'],
            4 => ['Waktu dan kegiatan', '〜時〜分／〜ます・〜ません／〜から〜まで', 'Dapat menyebut jam dan jadwal kegiatan.'],
            5 => ['Pergi dan pulang', '行きます・来ます・帰ります／〜で（乗り物）', 'Dapat menjelaskan tujuan dan alat transportasi.'],
            6 => ['Kegiatan sehari-hari', '〜を〜ます／〜で（場所）／〜ませんか', 'Dapat bercerita tentang kegiatan dan mengajak teman.'],
            7 => ['Memberi dan menerima', 'あげます・もらいます／〜で（道具）', 'Dapat menyebut barang yang diberi dan diterima.'],
            8 => ['Kata sifat', 'い形容詞・な形容詞／とても・あまり', 'Dapat menjelaskan sifat orang, benda, dan tempat.'],
            9 => ['Suka dan paham', '〜が好きです／〜がわかります／〜から', 'Dapat menyatakan kesukaan dan alasan sederhana.'],
            10 => ['Keberadaan', 'あります・います／〜に〜があります', 'Dapat menjelaskan keberadaan orang dan benda.'],
            11 => ['Menghitung', '〜つ・〜人・〜枚・〜台／期間', 'Dapat menghitung barang dan orang, menyebut lama waktu.'],
            12 => ['Perbandingan dan lampau', '〜は〜より／〜でした・〜かったです', 'Dapat membandingkan dua hal dan menceritakan kesan masa lalu.'],
            13 => ['Keinginan', '〜がほしいです／〜たいです', 'Dapat menyatakan keinginan dan tujuan pergi.'],
            14 => ['Meminta tolong', 'て形／〜てください／〜ています', 'Dapat meminta tolong dan menyebut kegiatan yang sedang berlangsung.'],
            15 => ['Izin dan larangan', '〜てもいいです／〜てはいけません', 'Dapat meminta izin dan memahami larangan di tempat kerja.'],
            16 => ['Urutan kegiatan', '〜て、〜て／〜てから', 'Dapat menjelaskan urutan kegiatan atau prosedur.'],
            17 => ['Kewajiban', 'ない形／〜なければなりません／〜なくてもいいです', 'Dapat memahami aturan yang wajib dan tidak wajib.'],
            18 => ['Kemampuan', '辞書形／〜ことができます／〜まえに', 'Dapat menyebut kemampuan dan kegiatan sebelum sesuatu.'],
            19 => ['Pengalaman', 'た形／〜たことがあります／〜たり〜たり', 'Dapat bercerita tentang pengalaman.'],
            20 => ['Gaya bahasa biasa', '普通形', 'Dapat memahami percakapan santai dengan teman kerja.'],
            21 => ['Pendapat', '〜と思います／〜と言いました', 'Dapat menyampaikan pendapat dan pesan orang lain.'],
            22 => ['Menerangkan kata benda', '名詞修飾', 'Dapat menjelaskan orang atau benda dengan kalimat keterangan.'],
            23 => ['Waktu dan kondisi', '〜とき／〜と', 'Dapat menjelaskan cara memakai alat dan kondisi tertentu.'],
            24 => ['Bantuan', 'くれます／〜てあげます・〜てもらいます・〜てくれます', 'Dapat berterima kasih atas bantuan dengan tepat.'],
            25 => ['Pengandaian', '〜たら／〜ても', 'Dapat membicarakan rencana dengan syarat.'],
            26 => ['Penjelasan', '〜んです', 'Dapat meminta dan memberi penjelasan situasi.'],
            27 => ['Bentuk potensial', '可能形／見えます・聞こえます', 'Dapat menyatakan bisa atau tidak bisa melakukan sesuatu.'],
            28 => ['Dua kegiatan', '〜ながら／〜し', 'Dapat menjelaskan kebiasaan dan alasan berlapis.'],
            29 => ['Keadaan', '〜ています（状態）／〜てしまいます', 'Dapat melaporkan kerusakan atau kesalahan di tempat kerja.'],
            30 => ['Persiapan', '〜てあります／〜ておきます', 'Dapat menjelaskan persiapan yang sudah dilakukan.'],
            31 => ['Rencana', '意向形／〜つもりです／〜予定です', 'Dapat menjelaskan rencana dan niat.'],
            32 => ['Saran dan kemungkinan', '〜たほうがいいです／〜かもしれません', 'Dapat memberi saran dan menyebut kemungkinan.'],
            33 => ['Perintah dan rambu', '命令形・禁止形／〜という意味です', 'Dapat memahami rambu keselamatan dan perintah singkat.'],
            34 => ['Mengikuti instruksi', '〜とおりに／〜あとで', 'Dapat mengikuti instruksi kerja langkah demi langkah.'],
            35 => ['Syarat', '〜ば／〜なら', 'Dapat membicarakan syarat dan saran berdasarkan kondisi.'],
        ];
    }

    /**
     * Sample items for the first chapters (original example sentences).
     */
    private function items(): void
    {
        $units = CurriculumUnit::query()->whereIn('code', ['BAB-01', 'BAB-02', 'BAB-03'])->get()->keyBy('code');

        $data = [
            'BAB-01' => [
                ['kosakata', 'わたし', 'わたし', 'watashi', 'saya'],
                ['kosakata', 'がくせい', 'がくせい', 'gakusei', 'pelajar'],
                ['kosakata', 'かいしゃいん', 'かいしゃいん', 'kaishain', 'karyawan perusahaan'],
                ['kosakata', 'インドネシアじん', 'インドネシアじん', 'Indoneshia-jin', 'orang Indonesia'],
                ['kosakata', 'なんさい', 'なんさい', 'nansai', 'umur berapa'],
                ['kosakata', 'はじめまして', 'はじめまして', 'hajimemashite', 'salam kenal (pertama bertemu)'],
                ['kosakata', 'よろしくおねがいします', 'よろしくおねがいします', 'yoroshiku onegaishimasu', 'mohon bimbingannya'],
                ['pola_kalimat', 'Ｎ１はＮ２です', null, 'N1 wa N2 desu', 'N1 adalah N2', 'わたしはアグスです。', 'Saya Agus.'],
                ['pola_kalimat', 'Ｎ１はＮ２じゃありません', null, 'N1 wa N2 ja arimasen', 'N1 bukan N2', 'わたしはがくせいじゃありません。', 'Saya bukan pelajar.'],
                ['pola_kalimat', 'Ｎ１はＮ２ですか', null, 'N1 wa N2 desu ka', 'Apakah N1 adalah N2?', 'あなたはインドネシアじんですか。', 'Apakah Anda orang Indonesia?'],
            ],
            'BAB-02' => [
                ['kosakata', 'これ', 'これ', 'kore', 'ini (dekat pembicara)'],
                ['kosakata', 'それ', 'それ', 'sore', 'itu (dekat lawan bicara)'],
                ['kosakata', 'あれ', 'あれ', 'are', 'itu (jauh dari keduanya)'],
                ['kosakata', 'ほん', 'ほん', 'hon', 'buku'],
                ['kosakata', 'かぎ', 'かぎ', 'kagi', 'kunci'],
                ['kosakata', 'ヘルメット', 'ヘルメット', 'herumetto', 'helm'],
                ['pola_kalimat', 'これはＮです', null, 'kore wa N desu', 'Ini adalah N', 'これはヘルメットです。', 'Ini helm.'],
                ['pola_kalimat', 'Ｎ１のＮ２', null, 'N1 no N2', 'N2 milik/tentang N1', 'それはわたしのかぎです。', 'Itu kunci saya.'],
            ],
            'BAB-03' => [
                ['kosakata', 'ここ', 'ここ', 'koko', 'di sini'],
                ['kosakata', 'そこ', 'そこ', 'soko', 'di situ'],
                ['kosakata', 'あそこ', 'あそこ', 'asoko', 'di sana'],
                ['kosakata', 'トイレ', 'トイレ', 'toire', 'toilet'],
                ['kosakata', 'じむしょ', 'じむしょ', 'jimusho', 'kantor'],
                ['kosakata', 'しょくどう', 'しょくどう', 'shokudō', 'kantin'],
                ['pola_kalimat', 'Ｎはどこですか', null, 'N wa doko desu ka', 'N ada di mana?', 'トイレはどこですか。', 'Toilet di mana?'],
                ['pola_kalimat', 'Ｎはここ・そこ・あそこです', null, 'N wa koko/soko/asoko desu', 'N ada di sini/situ/sana', 'じむしょはあそこです。', 'Kantor ada di sana.'],
            ],
        ];

        foreach ($data as $code => $items) {
            foreach ($items as $index => $item) {
                $units[$code]->items()->create([
                    'type' => $item[0],
                    'term_ja' => $item[1],
                    'reading' => $item[2],
                    'romaji' => $item[3],
                    'meaning_id' => $item[4],
                    'example_ja' => $item[5] ?? null,
                    'example_id' => $item[6] ?? null,
                    'sort_order' => $index + 1,
                ]);
            }
        }
    }
}
