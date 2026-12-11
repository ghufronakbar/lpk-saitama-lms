import { Form, Head } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Lock,
    Play,
    Volume2,
    Wifi,
} from 'lucide-react';
import { useJapaneseVoice } from '@/components/lms/listening-audio';
import { Button } from '@/components/ui/button';
import {
    index as examsIndex,
    prepare as prepareExam,
    start as startExam,
} from '@/routes/exams';

type Props = {
    exam: {
        id: number;
        title: string;
        kindLabel: string;
        description: string | null;
        duration: number;
        questions: number;
        locked: boolean;
        audioLimit: number;
        hasListening: boolean;
        passRule: string | null;
        closesAt: string | null;
        endsEarly: boolean;
        sections: { name: string; count: number; minutes: number | null }[];
    };
    attemptsUsed: number;
    attemptsLeft: number;
    canStart: boolean;
    blockedReason: string | null;
};

export default function PrepareExam({
    exam,
    attemptsUsed,
    attemptsLeft,
    canStart,
    blockedReason,
}: Props) {
    const { state, voice } = useJapaneseVoice();

    const testVoice = () => {
        const utterance = new SpeechSynthesisUtterance(
            'こんにちは。これは おんせいの テストです。',
        );
        utterance.lang = 'ja-JP';
        utterance.voice = voice;
        utterance.rate = 0.9;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    };

    return (
        <>
            <Head title={`Persiapan: ${exam.title}`} />
            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="space-y-1">
                    <p className="text-xs font-medium text-muted-foreground">
                        {exam.kindLabel}
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight">
                        {exam.title}
                    </h1>
                    {exam.description && (
                        <p className="text-sm text-muted-foreground">
                            {exam.description}
                        </p>
                    )}
                </div>

                <div className="rounded-xl border bg-card p-4">
                    <h2 className="text-sm font-semibold">Aturan</h2>
                    <ul className="mt-2 grid gap-2 text-sm">
                        <Rule icon={Clock}>
                            {exam.questions} soal, waktu {exam.duration} menit.
                            Timer berjalan terus walau HP dimatikan atau halaman
                            ditutup.
                            {exam.endsEarly && exam.closesAt && (
                                <strong>
                                    {' '}
                                    Ujian ditutup {exam.closesAt}, jadi waktumu
                                    lebih pendek.
                                </strong>
                            )}
                        </Rule>
                        {exam.locked && (
                            <Rule icon={Lock}>
                                Dikerjakan per bagian. Setelah pindah ke bagian
                                berikutnya, kamu tidak bisa kembali.
                            </Rule>
                        )}
                        {exam.hasListening && exam.audioLimit > 0 && (
                            <Rule icon={Volume2}>
                                Audio menyimak hanya bisa diputar{' '}
                                {exam.audioLimit}× per soal.
                            </Rule>
                        )}
                        <Rule icon={Wifi}>
                            Jawaban tersimpan otomatis setiap kali kamu memilih.
                            Kalau sinyal putus, jawaban dikirim ulang begitu
                            tersambung.
                        </Rule>
                        <Rule icon={AlertTriangle}>
                            Pindah ke aplikasi atau tab lain dicatat dan
                            terlihat oleh guru.
                        </Rule>
                        {exam.passRule && (
                            <Rule icon={CheckCircle2}>{exam.passRule}.</Rule>
                        )}
                    </ul>
                </div>

                {exam.sections.length > 1 && (
                    <div className="rounded-xl border bg-card p-4">
                        <h2 className="text-sm font-semibold">Bagian</h2>
                        <ol className="mt-2 grid gap-1 text-sm">
                            {exam.sections.map((section, index) => (
                                <li
                                    key={index}
                                    className="flex justify-between gap-2"
                                >
                                    <span>
                                        {index + 1}. {section.name}
                                    </span>
                                    <span className="text-muted-foreground tabular-nums">
                                        {section.count} soal
                                        {section.minutes &&
                                            ` · ${section.minutes} mnt`}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </div>
                )}

                {exam.hasListening && (
                    <div className="rounded-xl border bg-card p-4">
                        <h2 className="text-sm font-semibold">Cek suara</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Ujian ini punya soal menyimak. Pakai earphone, lalu
                            tes suara di sini (tidak mengurangi jatah putar).
                        </p>
                        <div className="mt-3 flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={testVoice}
                                disabled={state !== 'ok'}
                            >
                                <Volume2 aria-hidden />
                                Tes suara
                            </Button>
                            <span className="text-sm">
                                {state === 'checking' && 'Memeriksa suara…'}
                                {state === 'ok' && (
                                    <span className="text-emerald-700 dark:text-emerald-400">
                                        Suara Jepang tersedia.
                                    </span>
                                )}
                                {(state === 'missing' ||
                                    state === 'unsupported') && (
                                    <span className="text-amber-700 dark:text-amber-400">
                                        HP ini tidak punya suara Jepang. Lapor
                                        ke guru sebelum mulai.
                                    </span>
                                )}
                            </span>
                        </div>
                    </div>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-4">
                    <p className="text-sm text-muted-foreground">
                        Percobaan dipakai {attemptsUsed}, sisa {attemptsLeft}.
                    </p>
                    {canStart ? (
                        <Form {...startExam.form(exam.id)}>
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={processing}
                                >
                                    <Play aria-hidden />
                                    Mulai sekarang
                                </Button>
                            )}
                        </Form>
                    ) : (
                        <p className="text-sm font-medium text-amber-700 dark:text-amber-400">
                            {blockedReason ?? 'Ujian belum bisa dimulai.'}
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}

PrepareExam.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Ujian saya', href: examsIndex() },
        { title: props.exam.title, href: prepareExam(props.exam.id) },
    ],
});

function Rule({
    icon: Icon,
    children,
}: {
    icon: typeof Clock;
    children: React.ReactNode;
}) {
    return (
        <li className="flex gap-2.5">
            <Icon
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <span>{children}</span>
        </li>
    );
}
