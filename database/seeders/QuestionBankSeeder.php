<?php

namespace Database\Seeders;

use App\Enums\ExamKind;
use App\Enums\QuestionCategory;
use App\Models\CurriculumUnit;
use App\Models\ExamBlueprint;
use App\Models\Question;
use App\Support\Exams\MathSheetGenerator;
use App\Support\ProgramContext;
use Illuminate\Database\Seeder;

/**
 * SAMPLE question bank and exam blueprints (K-020, K-022).
 *
 * All questions are original and flagged is_sample. Math packets follow the
 * layout of the LPK's sample sheet and are generated with computed answers
 * (MathSheetGenerator, K-014). Listening questions carry a Japanese script
 * that is read by TTS until the LPK's own recordings are uploaded (K-013).
 */
class QuestionBankSeeder extends Seeder
{
    /** Math packets generated from the LPK sample layout; one seed per packet. */
    private const MATH_PACKETS = ['A' => 2026_1201, 'B' => 2026_1202, 'C' => 2026_1203];

    public function run(): void
    {
        $program = ProgramContext::program();
        $units = CurriculumUnit::query()->where('program_id', $program->id)->pluck('id', 'code');

        Question::query()->where('is_sample', true)->delete();

        foreach ($this->questions() as $row) {
            [$category, $unitCode, $prompt, $options, $answer, $explanation] = $row;
            $script = $row[6] ?? null;

            Question::query()->create([
                'program_id' => $program->id,
                'curriculum_unit_id' => $unitCode ? $units[$unitCode] ?? null : null,
                'category' => $category,
                'type' => $options ? 'pilihan_ganda' : 'isian',
                'prompt' => $prompt,
                'options' => $options ? collect($options)->map(fn ($text, $key) => ['key' => $key, 'text' => $text])->values()->all() : null,
                'answer_key' => $answer,
                'explanation' => $explanation,
                'audio_source' => $script ? 'tts' : null,
                'audio_script' => $script,
                'is_sample' => true,
            ]);
        }

        $this->mathPackets($program->id);
        $this->blueprints($program->id);
    }

    private function mathPackets(int $programId): void
    {
        foreach (self::MATH_PACKETS as $packet => $seed) {
            foreach ((new MathSheetGenerator($seed))->sheet() as $item) {
                Question::query()->create([
                    'program_id' => $programId,
                    'category' => QuestionCategory::Matematika,
                    'type' => 'isian',
                    'prompt' => $item['prompt'],
                    'answer_key' => $item['answer'],
                    'accepted_answers' => $item['accepted'] ?: null,
                    'numeric_tolerance' => $item['tolerance'],
                    'answer_unit' => $item['unit'],
                    'explanation' => $item['explanation'],
                    'tags' => ['paket' => $packet, 'nomor' => $item['nomor'], 'topik' => $item['topik']],
                    'is_sample' => true,
                ]);
            }
        }
    }

    /**
     * Original sample questions for kana and chapters 1–12 (K-013, K-022):
     * written for this LMS, themed on daily life of a trainee in Japan.
     * Row: category, unit code, prompt, options (null = short answer),
     * answer key, explanation, listening script (read by TTS).
     *
     * @return list<array{0: QuestionCategory, 1: ?string, 2: string, 3: ?array<string, string>, 4: string, 5: ?string, 6?: string}>
     */
    private function questions(): array
    {
        return [...$this->kana(), ...$this->vocabulary(), ...$this->grammar(), ...$this->expressions(), ...$this->listening(), ...$this->reading(), ...$this->programKnowledge()];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function kana(): array
    {
        $k = QuestionCategory::Kana;

        return [
            [$k, 'KANA-H', 'Bagaimana cara membaca 「さくら」?', ['A' => 'sakura', 'B' => 'sakuro', 'C' => 'sekura', 'D' => 'sukura'], 'A', null],
            [$k, 'KANA-H', 'Huruf hiragana untuk bunyi "ki" adalah …', ['A' => 'さ', 'B' => 'き', 'C' => 'ち', 'D' => 'け'], 'B', null],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「がっこう」?', ['A' => 'gakou', 'B' => 'gako', 'C' => 'gakkō', 'D' => 'gakkō-u'], 'C', 'っ kecil menggandakan konsonan berikutnya; こう dibaca panjang "kō".'],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「ねこ」?', ['A' => 'nako', 'B' => 'meko', 'C' => 'nuko', 'D' => 'neko'], 'D', null],
            [$k, 'KANA-H', 'Huruf hiragana untuk bunyi "tsu" adalah …', ['A' => 'し', 'B' => 'つ', 'C' => 'の', 'D' => 'ち'], 'B', null],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「しゃしん」?', ['A' => 'shashin', 'B' => 'shiashin', 'C' => 'sashin', 'D' => 'shashi'], 'A', 'しゃ dibaca "sha" (satu ketukan), bukan "shi-ya".'],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「きょう」?', ['A' => 'kiyo', 'B' => 'kyū', 'C' => 'kyō', 'D' => 'kō'], 'C', null],
            [$k, 'KANA-H', 'Huruf 「ぬ」 dibaca …', ['A' => 'me', 'B' => 'mu', 'C' => 'ne', 'D' => 'nu'], 'D', 'Bandingkan dengan め (me): ぬ punya lengkungan kecil di ujung.'],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「ほん」?', ['A' => 'hon', 'B' => 'han', 'C' => 'hen', 'D' => 'ho'], 'A', null],
            [$k, 'KANA-H', 'Partikel topik "wa" (seperti dalam わたし＿アグスです) ditulis dengan huruf …', ['A' => 'わ', 'B' => 'ば', 'C' => 'は', 'D' => 'ほ'], 'C', 'Sebagai partikel, は dibaca "wa".'],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「おかあさん」?', ['A' => 'okasan', 'B' => 'okāsan', 'C' => 'okaasa', 'D' => 'okāsen'], 'B', null],
            [$k, 'KANA-H', 'Huruf hiragana untuk bunyi "ru" adalah …', ['A' => 'ろ', 'B' => 'れ', 'C' => 'ら', 'D' => 'る'], 'D', null],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「でんしゃ」?', ['A' => 'densha', 'B' => 'denshia', 'C' => 'tensha', 'D' => 'densa'], 'A', null],
            [$k, 'KANA-H', 'Bagaimana cara membaca 「ぎゅうにゅう」?', ['A' => 'giyūniyū', 'B' => 'gūnyū', 'C' => 'gyūnyū', 'D' => 'gyunyu'], 'C', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「テレビ」?', ['A' => 'tarebi', 'B' => 'terebi', 'C' => 'teribe', 'D' => 'torebi'], 'B', null],
            [$k, 'KANA-K', 'Tulisan katakana untuk "Indonesia" adalah …', ['A' => 'イントネシア', 'B' => 'インドネツア', 'C' => 'エンドネシア', 'D' => 'インドネシア'], 'D', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「ヘルメット」?', ['A' => 'herumetto', 'B' => 'harumetto', 'C' => 'herumeto', 'D' => 'hirumetto'], 'A', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「コーヒー」?', ['A' => 'kohi', 'B' => 'kōhē', 'C' => 'kōhī', 'D' => 'kūhī'], 'C', 'Garis 「ー」 memanjangkan bunyi sebelumnya.'],
            [$k, 'KANA-K', 'Huruf katakana untuk bunyi "ta" adalah …', ['A' => 'ク', 'B' => 'タ', 'C' => 'ケ', 'D' => 'ヌ'], 'B', null],
            [$k, 'KANA-K', 'Huruf katakana 「ツ」 dibaca …', ['A' => 'shi', 'B' => 'so', 'C' => 'n', 'D' => 'tsu'], 'D', 'ツ: dua garis kecil di atas, goresan turun dari atas. シ (shi): garis kecil di kiri, goresan naik.'],
            [$k, 'KANA-K', 'Huruf katakana 「ソ」 dibaca …', ['A' => 'so', 'B' => 'n', 'C' => 'shi', 'D' => 'tsu'], 'A', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「バス」?', ['A' => 'pasu', 'B' => 'basu', 'C' => 'basi', 'D' => 'bosu'], 'B', null],
            [$k, 'KANA-K', 'Tulisan katakana untuk "Jakarta" adalah …', ['A' => 'ジャガルタ', 'B' => 'シャカルタ', 'C' => 'ジャカルタ', 'D' => 'ジャカルダ'], 'C', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「パン」?', ['A' => 'ban', 'B' => 'pon', 'C' => 'hon', 'D' => 'pan'], 'D', 'Lingkaran kecil (゜) mengubah h menjadi p.'],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「エレベーター」?', ['A' => 'erebētā', 'B' => 'erebeta', 'C' => 'irebētā', 'D' => 'erebēto'], 'A', null],
            [$k, 'KANA-K', 'Bagaimana cara membaca 「ノート」?', ['A' => 'noto', 'B' => 'nōto', 'C' => 'nēto', 'D' => 'mōto'], 'B', null],
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function vocabulary(): array
    {
        $v = QuestionCategory::Kosakata;

        return [
            [$v, 'BAB-01', '「かいしゃいん」 artinya …', ['A' => 'pelajar', 'B' => 'dokter', 'C' => 'karyawan perusahaan', 'D' => 'guru'], 'C', null],
            [$v, 'BAB-01', 'Ucapan saat pertama kali bertemu adalah …', ['A' => 'おやすみなさい', 'B' => 'はじめまして', 'C' => 'すみません', 'D' => 'いただきます'], 'B', null],
            [$v, 'BAB-01', '「{先生|せんせい}」 artinya …', ['A' => 'pelajar', 'B' => 'insinyur', 'C' => 'dokter', 'D' => 'guru'], 'D', null],
            [$v, 'BAB-01', '「なんさいですか」 dipakai untuk menanyakan …', ['A' => 'usia', 'B' => 'nama', 'C' => 'asal', 'D' => 'pekerjaan'], 'A', null],
            [$v, 'BAB-02', '「かぎ」 artinya …', ['A' => 'buku', 'B' => 'kunci', 'C' => 'meja', 'D' => 'helm'], 'B', null],
            [$v, 'BAB-02', '「{時計|とけい}」 artinya …', ['A' => 'kalender', 'B' => 'telepon', 'C' => 'jam', 'D' => 'kamera'], 'C', null],
            [$v, 'BAB-02', '「かさ」 artinya …', ['A' => 'topi', 'B' => 'tas', 'C' => 'sepatu', 'D' => 'payung'], 'D', null],
            [$v, 'BAB-02', '"Mobil" dalam bahasa Jepang adalah …', ['A' => 'くるま', 'B' => 'いす', 'C' => 'つくえ', 'D' => 'くつ'], 'A', null],
            [$v, 'BAB-03', '「しょくどう」 adalah tempat untuk …', ['A' => 'tidur', 'B' => 'makan', 'C' => 'bekerja', 'D' => 'berbelanja'], 'B', null],
            [$v, 'BAB-03', '「じむしょ」 artinya …', ['A' => 'toilet', 'B' => 'kantin', 'C' => 'kantor', 'D' => 'gudang'], 'C', null],
            [$v, 'BAB-03', '「うけつけ」 adalah …', ['A' => 'tangga', 'B' => 'ruang rapat', 'C' => 'kamar mandi', 'D' => 'meja penerima tamu'], 'D', null],
            [$v, 'BAB-03', '「かいだん」 artinya …', ['A' => 'tangga', 'B' => 'lift', 'C' => 'lorong', 'D' => 'pintu'], 'A', null],
            [$v, 'BAB-04', '「やすみ」 artinya …', ['A' => 'kerja', 'B' => 'libur', 'C' => 'belajar', 'D' => 'pulang'], 'B', null],
            [$v, 'BAB-04', '「きのう」 artinya …', ['A' => 'hari ini', 'B' => 'besok', 'C' => 'kemarin', 'D' => 'lusa'], 'C', null],
            [$v, 'BAB-04', '「まいばん」 artinya …', ['A' => 'setiap pagi', 'B' => 'setiap hari', 'C' => 'setiap minggu', 'D' => 'setiap malam'], 'D', null],
            [$v, 'BAB-05', '「らいしゅう」 artinya …', ['A' => 'minggu depan', 'B' => 'minggu lalu', 'C' => 'minggu ini', 'D' => 'bulan depan'], 'A', null],
            [$v, 'BAB-05', '「ひこうき」 artinya …', ['A' => 'kapal', 'B' => 'pesawat', 'C' => 'kereta', 'D' => 'sepeda'], 'B', null],
            [$v, 'BAB-05', '"Teman" dalam bahasa Jepang adalah …', ['A' => 'かぞく', 'B' => 'せんせい', 'C' => 'ともだち', 'D' => 'こども'], 'C', null],
            [$v, 'BAB-06', '「のみます」 artinya …', ['A' => 'makan', 'B' => 'membaca', 'C' => 'menulis', 'D' => 'minum'], 'D', null],
            [$v, 'BAB-06', '「かいます」 (di toko) artinya …', ['A' => 'membeli', 'B' => 'menjual', 'C' => 'memakai', 'D' => 'membuat'], 'A', null],
            [$v, 'BAB-07', '「はさみ」 artinya …', ['A' => 'pisau', 'B' => 'gunting', 'C' => 'pensil', 'D' => 'penghapus'], 'B', null],
            [$v, 'BAB-07', '「おしえます」 artinya …', ['A' => 'belajar', 'B' => 'meminjam', 'C' => 'mengajar', 'D' => 'mengirim'], 'C', null],
            [$v, 'BAB-07', '「かします」 artinya …', ['A' => 'meminjam', 'B' => 'mengembalikan', 'C' => 'membeli', 'D' => 'meminjamkan'], 'D', 'Bandingkan: かります = meminjam (dari orang lain).'],
            [$v, 'BAB-08', '「むずかしい」 artinya …', ['A' => 'sulit', 'B' => 'mudah', 'C' => 'menarik', 'D' => 'sibuk'], 'A', null],
            [$v, 'BAB-08', 'Lawan kata 「たかい」 (mahal) adalah …', ['A' => 'ひくい', 'B' => 'やすい', 'C' => 'ちいさい', 'D' => 'あたらしい'], 'B', 'ひくい adalah lawan たかい dalam arti "tinggi".'],
            [$v, 'BAB-08', '「しずか」 artinya …', ['A' => 'ramai', 'B' => 'bersih', 'C' => 'tenang', 'D' => 'indah'], 'C', null],
            [$v, 'BAB-08', '「いそがしい」 artinya …', ['A' => 'senggang', 'B' => 'lelah', 'C' => 'senang', 'D' => 'sibuk'], 'D', null],
            [$v, 'BAB-09', '「じょうず」 artinya …', ['A' => 'pandai', 'B' => 'suka', 'C' => 'tidak pandai', 'D' => 'mengerti'], 'A', null],
            [$v, 'BAB-09', '「わかります」 artinya …', ['A' => 'lupa', 'B' => 'mengerti', 'C' => 'menunggu', 'D' => 'mendengar'], 'B', null],
            [$v, 'BAB-10', '「れいぞうこ」 artinya …', ['A' => 'lemari', 'B' => 'kompor', 'C' => 'kulkas', 'D' => 'mesin cuci'], 'C', null],
            [$v, 'BAB-10', '「となり」 artinya …', ['A' => 'depan', 'B' => 'belakang', 'C' => 'dalam', 'D' => 'sebelah'], 'D', null],
            [$v, 'BAB-11', 'Kata bantu bilangan untuk benda tipis seperti kertas dan kaos adalah …', ['A' => '〜まい', 'B' => '〜だい', 'C' => '〜にん', 'D' => '〜ほん'], 'A', null],
            [$v, 'BAB-11', '「ふたり」 artinya …', ['A' => 'satu orang', 'B' => 'dua orang', 'C' => 'tiga orang', 'D' => 'dua buah'], 'B', null],
            [$v, 'BAB-12', '「{天気|てんき}」 artinya …', ['A' => 'musim', 'B' => 'suhu', 'C' => 'cuaca', 'D' => 'hujan'], 'C', null],
            [$v, 'BAB-12', '「きせつ」 artinya …', ['A' => 'cuaca', 'B' => 'bulan', 'C' => 'tahun', 'D' => 'musim'], 'D', null],
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function grammar(): array
    {
        $g = QuestionCategory::TataBahasa;

        return [
            [$g, 'BAB-01', 'わたし（　）アグスです。', ['A' => 'は', 'B' => 'を', 'C' => 'に', 'D' => 'で'], 'A', 'Partikel topik は.'],
            [$g, 'BAB-01', 'あなたは がくせいです（　）。 — Apakah Anda pelajar?', ['A' => 'ね', 'B' => 'か', 'C' => 'よ', 'D' => 'の'], 'B', 'か membentuk kalimat tanya.'],
            [$g, 'BAB-01', 'わたしは がくせい（　）ありません。', ['A' => 'を', 'B' => 'に', 'C' => 'じゃ', 'D' => 'へ'], 'C', '〜じゃありません = bukan.'],
            [$g, 'BAB-01', 'サントさん（　）インドネシアじんです。 — Santo juga orang Indonesia.', ['A' => 'を', 'B' => 'に', 'C' => 'で', 'D' => 'も'], 'D', 'も = juga.'],
            [$g, 'BAB-02', 'それは わたし（　）かぎです。', ['A' => 'が', 'B' => 'の', 'C' => 'を', 'D' => 'と'], 'B', 'の menyatakan kepemilikan.'],
            [$g, 'BAB-02', '（　）は なんですか。 — Itu (benda dekat lawan bicara) apa?', ['A' => 'これ', 'B' => 'あれ', 'C' => 'それ', 'D' => 'どれ'], 'C', null],
            [$g, 'BAB-02', 'この かさは （　）ですか。 — Payung ini milik siapa?', ['A' => 'だれの', 'B' => 'だれ', 'C' => 'なんの', 'D' => 'どこの'], 'A', null],
            [$g, 'BAB-03', 'トイレは（　）ですか。 — Toilet di mana?', ['A' => 'なん', 'B' => 'だれ', 'C' => 'どこ', 'D' => 'いつ'], 'C', null],
            [$g, 'BAB-03', 'しょくどうは （　）です。 — Kantinnya di sana (jauh dari kita berdua).', ['A' => 'ここ', 'B' => 'そこ', 'C' => 'どこ', 'D' => 'あそこ'], 'D', null],
            [$g, 'BAB-04', 'まいにち ６じ（　）おきます。', ['A' => 'に', 'B' => 'で', 'C' => 'を', 'D' => 'へ'], 'A', 'Partikel に untuk waktu yang spesifik.'],
            [$g, 'BAB-04', 'しごとは ８じ（　）５じまでです。', ['A' => 'まで', 'B' => 'から', 'C' => 'に', 'D' => 'で'], 'B', '〜から〜まで = dari … sampai ….'],
            [$g, 'BAB-04', 'きのう べんきょうし（　）。 — Kemarin saya tidak belajar.', ['A' => 'ました', 'B' => 'ません', 'C' => 'ませんでした', 'D' => 'ます'], 'C', null],
            [$g, 'BAB-05', 'バス（　）こうじょうへ いきます。 — Pergi ke pabrik naik bus.', ['A' => 'を', 'B' => 'に', 'C' => 'が', 'D' => 'で'], 'D', 'で untuk alat transportasi.'],
            [$g, 'BAB-05', 'らいげつ にほん（　）いきます。', ['A' => 'へ', 'B' => 'を', 'C' => 'が', 'D' => 'の'], 'A', 'へ menunjukkan arah tujuan.'],
            [$g, 'BAB-05', 'ともだち（　）スーパーへ いきました。 — Pergi ke supermarket bersama teman.', ['A' => 'を', 'B' => 'と', 'C' => 'が', 'D' => 'へ'], 'B', null],
            [$g, 'BAB-06', 'まいあさ コーヒー（　）のみます。', ['A' => 'が', 'B' => 'に', 'C' => 'を', 'D' => 'で'], 'C', 'を menandai objek.'],
            [$g, 'BAB-06', 'しょくどう（　）ひるごはんを たべます。', ['A' => 'に', 'B' => 'を', 'C' => 'へ', 'D' => 'で'], 'D', 'で untuk tempat kegiatan.'],
            [$g, 'BAB-06', 'いっしょに ひるごはんを たべ（　）か。 — Maukah makan siang bersama?', ['A' => 'ません', 'B' => 'ました', 'C' => 'でした', 'D' => 'じゃ'], 'A', '〜ませんか = ajakan halus.'],
            [$g, 'BAB-07', 'はし（　）ごはんを たべます。 — Makan dengan sumpit.', ['A' => 'を', 'B' => 'で', 'C' => 'に', 'D' => 'と'], 'B', 'で untuk alat.'],
            [$g, 'BAB-07', 'わたしは ともだち（　）プレゼントを あげました。', ['A' => 'で', 'B' => 'を', 'C' => 'に', 'D' => 'が'], 'C', null],
            [$g, 'BAB-07', 'A：もう しゅくだいを しましたか。　B：いいえ、（　）です。', ['A' => 'もう', 'B' => 'また', 'C' => 'よく', 'D' => 'まだ'], 'D', 'まだです = belum.'],
            [$g, 'BAB-08', 'この こうじょうは あまり おおきく（　）。', ['A' => 'ないです', 'B' => 'です', 'C' => 'でした', 'D' => 'じゃありません'], 'A', 'あまり + bentuk negatif = tidak terlalu.'],
            [$g, 'BAB-08', 'しずか（　）まちですね。 — Kota yang tenang, ya.', ['A' => 'の', 'B' => 'な', 'C' => 'い', 'D' => 'に'], 'B', 'Kata sifat-な + な + kata benda.'],
            [$g, 'BAB-09', 'わたしは サッカー（　）すきです。', ['A' => 'を', 'B' => 'に', 'C' => 'が', 'D' => 'で'], 'C', '〜が すきです.'],
            [$g, 'BAB-09', 'じかんが ありません（　）、パーティーに いきません。', ['A' => 'まで', 'B' => 'と', 'C' => 'も', 'D' => 'から'], 'D', 'から = karena.'],
            [$g, 'BAB-10', 'つくえの うえに ほん（　）あります。', ['A' => 'が', 'B' => 'を', 'C' => 'で', 'D' => 'へ'], 'A', null],
            [$g, 'BAB-10', 'こうえんに こどもが （　）。 — Ada anak-anak di taman.', ['A' => 'あります', 'B' => 'います', 'C' => 'です', 'D' => 'いきます'], 'B', 'います untuk makhluk hidup, あります untuk benda.'],
            [$g, 'BAB-11', 'りんごを （　）かいました。 — Membeli tiga buah apel.', ['A' => 'さんまい', 'B' => 'さんだい', 'C' => 'みっつ', 'D' => 'さんにん'], 'C', null],
            [$g, 'BAB-11', 'いえから かいしゃまで ３０ぷん（　）かかります。 — Kira-kira 30 menit.', ['A' => 'ごろ', 'B' => 'まで', 'C' => 'から', 'D' => 'ぐらい'], 'D', 'ぐらい untuk perkiraan jumlah/lama; ごろ untuk perkiraan titik waktu.'],
            [$g, 'BAB-12', 'ジャカルタは とうきょう（　）あついです。', ['A' => 'より', 'B' => 'ほど', 'C' => 'から', 'D' => 'まで'], 'A', 'A は B より 〜 = A lebih … daripada B.'],
            [$g, 'BAB-12', 'きのうは さむ（　）。 — Kemarin dingin.', ['A' => 'いでした', 'B' => 'かったです', 'C' => 'いです', 'D' => 'くないです'], 'B', null],
            [$g, 'BAB-12', 'A：サッカーと バレーボールと （　）が すきですか。　B：サッカーの ほうが すきです。', ['A' => 'どれ', 'B' => 'なに', 'C' => 'どちら', 'D' => 'どこ'], 'C', 'どちら untuk memilih dari dua hal.'],
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function expressions(): array
    {
        $e = QuestionCategory::Ungkapan;

        return [
            [$e, null, 'Ucapan saat masuk ke ruangan atasan adalah …', ['A' => 'しつれいします', 'B' => 'いただきます', 'C' => 'おやすみなさい', 'D' => 'いってきます'], 'A', null],
            [$e, null, 'Ucapan sebelum makan adalah …', ['A' => 'ごちそうさまでした', 'B' => 'いただきます', 'C' => 'いってきます', 'D' => 'ただいま'], 'B', null],
            [$e, null, 'Kamu pulang kerja lebih dulu dari rekan. Ucapan yang tepat …', ['A' => 'おかえりなさい', 'B' => 'いらっしゃいませ', 'C' => 'おさきに しつれいします', 'D' => 'おめでとうございます'], 'C', null],
            [$e, null, 'Rekan kerja berkata 「おさきに しつれいします」. Jawaban yang tepat …', ['A' => 'いただきます', 'B' => 'はじめまして', 'C' => 'どういたしまして', 'D' => 'おつかれさまでした'], 'D', null],
            [$e, null, 'Kamu tidak mendengar instruksi dengan jelas. Ucapan yang tepat …', ['A' => 'もう いちど おねがいします', 'B' => 'ありがとうございました', 'C' => 'おげんきですか', 'D' => 'しつれいしました'], 'A', null],
            [$e, null, 'Kamu datang terlambat ke tempat kerja. Ucapan pertama yang tepat …', ['A' => 'おさきに しつれいします', 'B' => 'おくれて すみません', 'C' => 'いってらっしゃい', 'D' => 'おだいじに'], 'B', null],
            [$e, null, 'Pagi hari bertemu atasan. Salam yang tepat …', ['A' => 'こんばんは', 'B' => 'おやすみなさい', 'C' => 'おはようございます', 'D' => 'さようなら'], 'C', null],
            [$e, null, 'Ucapan pertama yang umum saat menelepon …', ['A' => 'では、また', 'B' => 'はい、どうぞ', 'C' => 'いただきます', 'D' => 'もしもし'], 'D', null],
            [$e, null, 'Teman berkata 「ありがとうございます」. Jawaban yang tepat …', ['A' => 'どういたしまして', 'B' => 'ごめんなさい', 'C' => 'いただきます', 'D' => 'おねがいします'], 'A', null],
            [$e, null, 'Ucapan saat kamu pulang ke asrama …', ['A' => 'いってきます', 'B' => 'ただいま', 'C' => 'おかえりなさい', 'D' => 'いってらっしゃい'], 'B', 'Orang di asrama menjawab: おかえりなさい.'],
            [$e, null, 'Kamu belum paham penjelasan atasan. Ucapan yang tepat …', ['A' => 'はい、わかりました', 'B' => 'だいじょうぶです', 'C' => 'すみません、よく わかりません', 'D' => 'けっこうです'], 'C', 'Lebih baik bertanya daripada pura-pura paham, terutama soal keselamatan kerja.'],
            [$e, null, 'Teman sedang sakit. Ucapan yang tepat saat berpisah …', ['A' => 'おめでとう', 'B' => 'いってきます', 'C' => 'いただきます', 'D' => 'おだいじに'], 'D', null],
        ];
    }

    /**
     * Listening: the script is read by the browser's Japanese voice (TTS)
     * until the LPK uploads its own recordings (K-013). Speaker labels are
     * not spoken.
     *
     * @return list<array<int, mixed>>
     */
    private function listening(): array
    {
        $l = QuestionCategory::Menyimak;
        $note = 'Audio dibacakan TTS dari naskah orisinal (K-013).';

        return [
            [$l, 'BAB-01', 'Dengarkan percakapan. Dari mana asal laki-laki itu?', ['A' => 'Jepang', 'B' => 'Indonesia', 'C' => 'Vietnam', 'D' => 'Filipina'], 'B', $note,
                "女：はじめまして。わたしは さとうです。\n男：はじめまして。アグスです。インドネシアから きました。\n女：アグスさんは がくせいですか。\n男：いいえ、かいしゃいんです。どうぞ よろしく おねがいします。"],
            [$l, 'BAB-03', 'Dengarkan percakapan. Toilet ada di mana?', ['A' => 'Di sebelah kantin', 'B' => 'Di lantai dua', 'C' => 'Di sebelah lift', 'D' => 'Di depan kantor'], 'C', $note,
                "男：すみません。トイレは どこですか。\n女：トイレですか。あそこです。エレベーターの となりです。\n男：ありがとうございます。"],
            [$l, 'BAB-04', 'Dengarkan percakapan. Besok laki-laki itu bangun jam berapa?', ['A' => '05.00', 'B' => '07.00', 'C' => '06.30', 'D' => '05.30'], 'D', $note,
                "女：あしたは なんじに おきますか。\n男：５じはんに おきます。しごとは ７じからです。"],
            [$l, 'BAB-05', 'Dengarkan percakapan. Kemarin perempuan itu pertama-tama pergi ke mana?', ['A' => 'Supermarket', 'B' => 'Taman', 'C' => 'Stasiun', 'D' => 'Rumah teman'], 'A', $note,
                "男：きのう どこへ いきましたか。\n女：ともだちと スーパーへ いきました。それから、こうえんを さんぽしました。"],
            [$l, 'BAB-11', 'Dengarkan percakapan. Berapa harga tas itu?', ['A' => '300 yen', 'B' => '3.000 yen', 'C' => '1.300 yen', 'D' => '30.000 yen'], 'B', $note,
                "女：すみません。この かばんは いくらですか。\n店員：３０００えんです。\n女：じゃ、これを ください。"],
            [$l, 'BAB-05', 'Dengarkan percakapan. Perempuan itu pergi ke kantor naik apa?', ['A' => 'Bus', 'B' => 'Kereta', 'C' => 'Sepeda', 'D' => 'Jalan kaki'], 'C', $note,
                "男：かいしゃまで なんで いきますか。\n女：じてんしゃで いきます。１５ふん ぐらいです。"],
            [$l, 'BAB-07', 'Dengarkan pengumuman guru. Apa yang harus dibawa besok?', ['A' => 'Buku catatan', 'B' => 'Sepatu olahraga', 'C' => 'Bekal makan siang', 'D' => 'Helm'], 'D', $note,
                '先生：みなさん、あしたは ８じに こうどうに きて ください。ヘルメットも もって きて ください。'],
            [$l, 'BAB-12', 'Dengarkan percakapan. Makanan apa yang paling disukai perempuan itu?', ['A' => 'Sushi', 'B' => 'Ramen', 'C' => 'Tempura', 'D' => 'Kare'], 'A', $note,
                "男：にほんの たべもので なにが いちばん すきですか。\n女：すしが いちばん すきです。ラーメンも すきです。"],
            [$l, 'BAB-10', 'Dengarkan percakapan. Apa yang TIDAK ada di kamar laki-laki itu?', ['A' => 'Tempat tidur', 'B' => 'Televisi', 'C' => 'Meja', 'D' => 'Lemari'], 'B', $note,
                "女：へやに なにが ありますか。\n男：ベッドと つくえと たなが あります。テレビは ありません。"],
            [$l, 'BAB-06', 'Dengarkan percakapan. Apa yang biasanya dilakukan perempuan itu pada hari libur?', ['A' => 'Menonton film', 'B' => 'Berbelanja', 'C' => 'Bermain sepak bola', 'D' => 'Belajar'], 'C', $note,
                "男：やすみの ひは なにを しますか。\n女：たいてい サッカーを します。ときどき えいがを みます。"],
            [$l, 'BAB-12', 'Dengarkan percakapan. Apa ajakan perempuan itu?', ['A' => 'Pulang bersama', 'B' => 'Makan ramen', 'C' => 'Membeli jaket', 'D' => 'Minum kopi hangat'], 'D', $note,
                "男：きょうは さむいですね。\n女：ええ、きのうより さむいです。あたたかい コーヒーを のみませんか。\n男：いいですね。"],
            [$l, 'BAB-11', 'Dengarkan percakapan. Ada berapa orang di keluarga laki-laki itu?', ['A' => '5 orang', 'B' => '4 orang', 'C' => '3 orang', 'D' => '6 orang'], 'A', $note,
                "女：かぞくは なんにんですか。\n男：５にんです。ちちと ははと あにと いもうとと わたしです。"],
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function reading(): array
    {
        $r = QuestionCategory::Membaca;

        return [
            [$r, 'BAB-04', "Bacalah.\n「わたしは アグスです。{毎日|まいにち} ７じから ４じまで {工場|こうじょう}で はたらきます。どようびと にちようびは やすみです。」\nKapan Agus libur?", ['A' => 'Setiap hari', 'B' => 'Jumat dan Sabtu', 'C' => 'Sabtu dan Minggu', 'D' => 'Hanya Minggu'], 'C', null],
            [$r, 'BAB-06', "Bacalah pengumuman.\n「おしらせ：あしたは しょくどうが やすみです。ひるごはんは コンビニで かって ください。」\nMengapa besok harus membeli makan siang di minimarket?", ['A' => 'Kantin libur', 'B' => 'Makanan kantin mahal', 'C' => 'Ada acara di luar', 'D' => 'Kantin pindah tempat'], 'A', null],
            [$r, 'BAB-06', "Bacalah.\n「きのうは あめでした。わたしは どこも いきませんでした。へやで にほんごを べんきょうしました。」\nApa yang dilakukan penulis kemarin?", ['A' => 'Pergi berbelanja', 'B' => 'Belajar bahasa Jepang di kamar', 'C' => 'Bermain hujan', 'D' => 'Bekerja di pabrik'], 'B', null],
            [$r, 'BAB-04', "Bacalah jadwal bus.\n「えき → こうじょう　７：１０　７：３０　７：５０（バスで ２５ふん かかります）」\nPekerjaan mulai pukul 08.00. Bus paling akhir yang bisa dinaiki supaya tidak terlambat adalah …", ['A' => '07.10', 'B' => '07.50', 'C' => '08.00', 'D' => '07.30'], 'D', '07.30 + 25 menit = 07.55. Bus 07.50 baru tiba 08.15.'],
            [$r, 'BAB-10', "Bacalah.\n「サリさんの へやは ２かいです。へやに ベッドが ふたつ あります。ルームメートは ベトナムじんの リンさんです。」\nSiapa teman sekamar Sari?", ['A' => 'Orang Jepang', 'B' => 'Orang Indonesia', 'C' => 'Lin dari Vietnam', 'D' => 'Tidak ada'], 'C', null],
            [$r, 'BAB-04', "Bacalah papan toko.\n「えいぎょう　１０：００〜２１：００　やすみ：まいしゅう すいようび」\nKapan toko itu libur?", ['A' => 'Setiap Senin', 'B' => 'Setiap Rabu', 'C' => 'Setiap Minggu', 'D' => 'Setiap hari pukul 21.00'], 'B', null],
            [$r, 'BAB-08', "Bacalah.\n「わたしの まちは ちいさいですが、きれいです。やまが ちかいです。ふゆは とても さむいです。」\nBagaimana musim dingin di kota itu?", ['A' => 'Tidak terlalu dingin', 'B' => 'Panas', 'C' => 'Hangat', 'D' => 'Sangat dingin'], 'D', null],
            [$r, 'BAB-06', "Bacalah pesan.\n「リナさん、きょう ６じに えきの まえで まって います。いっしょに ばんごはんを たべましょう。ユキ」\nDi mana Yuki menunggu?", ['A' => 'Di depan stasiun', 'B' => 'Di restoran', 'C' => 'Di asrama', 'D' => 'Di kantor'], 'A', null],
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function programKnowledge(): array
    {
        $p = QuestionCategory::PengetahuanProgram;

        return [
            [$p, null, 'Berapa lama masa magang program IM Japan (tanpa perpanjangan)?', ['A' => '1 tahun', 'B' => '2 tahun', 'C' => '3 tahun', 'D' => '5 tahun'], 'C', 'Dapat diperpanjang hingga 5 tahun.'],
            [$p, null, 'Lembaga pemerintah Indonesia yang menjadi mitra G-to-G IM Japan adalah …', ['A' => 'Kemenlu', 'B' => 'Kemnaker', 'C' => 'Kemendikbud', 'D' => 'BP2MI'], 'B', null],
            [$p, null, 'Mulai 1 April 2027, sistem magang teknis Jepang digantikan oleh …', ['A' => 'Tokutei Ginou', 'B' => 'Ikusei Shūrō (育成就労)', 'C' => 'JET Programme', 'D' => 'Working Holiday'], 'B', null],
            [$p, null, 'Apa yang biasanya ditanyakan pewawancara IM Japan tentang rencana setelah pulang?', ['A' => 'Rencana wirausaha', 'B' => 'Rencana kuliah di Jepang', 'C' => 'Rencana pindah negara', 'D' => 'Tidak ditanyakan'], 'A', null],
        ];
    }

    private function blueprints(int $programId): void
    {
        $blueprints = [
            [
                'code' => 'KUIS-BAB', 'name' => 'Kuis bab', 'kind' => ExamKind::KuisBab, 'duration_minutes' => 15, 'pass_percent' => 70,
                'navigation' => 'bebas', 'description' => 'Kuis singkat setelah satu bab selesai.',
                'sections' => [['name' => 'Kuis', 'categories' => ['kosakata', 'tata_bahasa'], 'question_count' => 10, 'minutes' => null]],
            ],
            [
                'code' => 'KUIS-KANA', 'name' => 'Kuis huruf kana', 'kind' => ExamKind::KuisBab, 'duration_minutes' => 10, 'pass_percent' => 70,
                'navigation' => 'bebas', 'audio_play_limit' => 0, 'description' => 'Kuis hiragana dan katakana untuk bulan pertama.',
                'sections' => [['name' => 'Hiragana & katakana', 'categories' => ['kana'], 'question_count' => 10, 'minutes' => null]],
            ],
            [
                'code' => 'TRYOUT-IMJ-12', 'name' => 'Tryout bahasa IM Japan (kana + bab 1–12)', 'kind' => ExamKind::TryoutImJapan, 'duration_minutes' => 50, 'pass_percent' => 70,
                'navigation' => 'bebas', 'description' => 'Format bawaan sementara (K-022): tertulis pilihan ganda, 3 bagian. Bisa diubah admin.',
                'sections' => [
                    ['name' => 'Huruf kana', 'categories' => ['kana'], 'question_count' => 15, 'minutes' => null],
                    ['name' => 'Kosakata', 'categories' => ['kosakata'], 'question_count' => 15, 'minutes' => null],
                    ['name' => 'Tata bahasa', 'categories' => ['tata_bahasa'], 'question_count' => 15, 'minutes' => null],
                ],
            ],
            [
                'code' => 'SIMULASI-MTK', 'name' => 'Simulasi tes matematika IM Japan', 'kind' => ExamKind::SimulasiMatematika, 'duration_minutes' => 30, 'pass_percent' => 70,
                'navigation' => 'bebas', 'shuffle_questions' => false, 'shuffle_options' => false,
                'description' => 'Mengikuti lembar contoh LPK (K-014): 50 soal isian, 30 menit, minimal 35 benar. Urutan topik tetap sama dengan lembar tes; angka berbeda per paket.',
                'sections' => collect(MathSheetGenerator::TOPICS)->map(fn (array $topic, string $key) => [
                    'name' => $topic['label'],
                    'categories' => ['matematika'],
                    'topics' => [$key],
                    'question_count' => $topic['to'] - $topic['from'] + 1,
                    'minutes' => null,
                ])->values()->all(),
            ],
            [
                'code' => 'JFT-BASIC-MOCK', 'name' => 'Contoh JFT-Basic', 'kind' => ExamKind::JftBasic, 'duration_minutes' => 60, 'pass_percent' => null,
                'scoring_mode' => 'skala_jft', 'navigation' => 'terkunci_per_bagian', 'description' => 'Meniru struktur JFT-Basic: 4 bagian, tidak bisa kembali ke bagian sebelumnya, audio sekali putar. Skor perkiraan skala 10–250 (A1 145, A2.1 175, A2.2 200).',
                'sections' => [
                    ['name' => '文字と語彙 — Huruf & kosakata', 'categories' => ['kana', 'kosakata'], 'question_count' => 12, 'minutes' => null],
                    ['name' => '会話と表現 — Percakapan & ungkapan', 'categories' => ['ungkapan', 'tata_bahasa'], 'question_count' => 12, 'minutes' => null],
                    ['name' => '聴解 — Menyimak', 'categories' => ['menyimak'], 'question_count' => 12, 'minutes' => null],
                    ['name' => '読解 — Membaca', 'categories' => ['membaca'], 'question_count' => 8, 'minutes' => null],
                ],
            ],
            [
                'code' => 'JLPT-N5-MOCK', 'name' => 'Contoh JLPT N5', 'kind' => ExamKind::JlptN5, 'duration_minutes' => 90, 'pass_percent' => null,
                'scoring_mode' => 'skala_jlpt', 'navigation' => 'terkunci_per_bagian', 'description' => 'Meniru struktur JLPT N5: kosakata 20 menit, tata bahasa & membaca 40 menit, menyimak 30 menit. Skor perkiraan; lulus 80/180.',
                'sections' => [
                    ['name' => '言語知識（文字・語彙）', 'categories' => ['kana', 'kosakata'], 'question_count' => 20, 'minutes' => 20],
                    ['name' => '言語知識（文法）・読解', 'categories' => ['tata_bahasa', 'membaca'], 'question_count' => 25, 'minutes' => 40],
                    ['name' => '聴解', 'categories' => ['menyimak'], 'question_count' => 20, 'minutes' => 30],
                ],
            ],
        ];

        foreach ($blueprints as $blueprint) {
            ExamBlueprint::query()->updateOrCreate(['code' => $blueprint['code']], [
                'program_id' => $programId,
                'scoring_mode' => 'persentase',
                'audio_play_limit' => 1,
                ...$blueprint,
            ]);
        }
    }
}
