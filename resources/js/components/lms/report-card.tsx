import type { Tone } from '@/components/lms/status-badge';
import { cn } from '@/lib/utils';

export type ReportData = {
    period: string;
    periodLabel: string;
    range: string;
    student: {
        name: string;
        nis: string;
        batch: string | null;
        classroom: string | null;
        homeroom: string | null;
    };
    attendance: {
        counts: { label: string; total: number }[];
        sessions: number;
        rate: number | null;
        hours: number;
        target: number | null;
        met: boolean | null;
    };
    language: {
        exams: {
            title: string;
            kind: string;
            date: string | null;
            percent: number;
            passed: boolean | null;
        }[];
        aspects: {
            name: string;
            correct: number;
            total: number;
            percent: number | null;
        }[];
        average: number | null;
    };
    math: {
        attempts: {
            date: string | null;
            raw: number;
            max: number;
            passed: boolean | null;
        }[];
        best: number | null;
        latest: number | null;
        target: number | null;
        questions: number | null;
        minutes: number | null;
    };
    fitness: {
        label: string;
        value: string | null;
        first: string | null;
        target: string | null;
        met: boolean | null;
        count: number;
    }[];
    interview: {
        date: string;
        average: number;
        resultLabel: string;
        scores: { label: string; score: number | null }[];
        feedback: string | null;
    } | null;
    discipline: {
        start: number;
        end: number;
        records: { date: string; rule: string; points: number }[];
        letters: { level: string; date: string | null }[];
        sp1: number | null;
    };
    generatedAt: string;
};

export type ReportCardInfo = {
    id: number;
    status: 'draf' | 'final' | 'terkirim';
    studentId: number;
    studentName: string;
    classroomId: number | null;
    classroom: string | null;
    period: string;
    periodLabel: string;
    teacherNote: string | null;
    nextTarget: string | null;
    finalizedBy: string | null;
    finalizedAt: string | null;
    sentAt: string | null;
    viewedAt: string | null;
};

export type Institution = {
    name: string;
    legalName: string | null;
    address: string | null;
    license: string | null;
};

export const REPORT_STATUS: Record<string, string> = {
    draf: 'Draf',
    final: 'Final',
    terkirim: 'Terkirim',
};

export const REPORT_TONE: Record<string, Tone> = {
    draf: 'neutral',
    final: 'info',
    terkirim: 'good',
};

export function number(value: number | null | undefined, digits = 1): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return value.toLocaleString('id-ID', { maximumFractionDigits: digits });
}

function signedPoints(points: number): string {
    return points > 0 ? `+${points}` : `−${Math.abs(points)}`;
}

function verdict(met: boolean | null | undefined): string {
    if (met === null || met === undefined) {
        return '—';
    }

    return met ? 'Memenuhi' : 'Belum memenuhi';
}

const cell = 'border border-black/70 px-2 py-1';
const head = cn(cell, 'bg-black/5 font-semibold');

function Section({
    letter,
    title,
    children,
}: {
    letter: string;
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section className="mt-5 break-inside-avoid">
            <h2 className="mb-1.5 text-[11pt] font-bold">
                {letter}. {title}
            </h2>
            {children}
        </section>
    );
}

function Muted({ children }: { children: React.ReactNode }) {
    return <p className="text-[10pt] italic">{children}</p>;
}

/**
 * The report card itself, black on white so it prints the same as it
 * shows on screen (K-087). Used by the editor preview, the print page and
 * the guardian's link.
 */
export function ReportDocument({
    report,
    card,
    institution,
}: {
    report: ReportData;
    card: ReportCardInfo;
    institution: Institution;
}) {
    const { attendance, language, math, fitness, interview, discipline } =
        report;
    const identity: [string, string][] = [
        ['Nama', report.student.name],
        ['NIS', report.student.nis],
        [
            'Angkatan / kelas',
            [report.student.batch, report.student.classroom]
                .filter(Boolean)
                .join(' / ') || '—',
        ],
        ['Periode', report.range],
    ];

    return (
        <div className="text-[10.5pt] leading-snug text-black">
            <header className="border-b-[3px] border-double border-black pb-3 text-center">
                <div className="text-[15pt] font-bold tracking-wide uppercase">
                    {institution.name}
                </div>
                {institution.legalName && (
                    <div className="text-[10pt]">{institution.legalName}</div>
                )}
                {institution.license && (
                    <div className="text-[9pt]">{institution.license}</div>
                )}
                {institution.address && (
                    <div className="text-[9pt]">{institution.address}</div>
                )}
            </header>

            <div className="mt-4 text-center">
                <div className="text-[13pt] font-bold tracking-wide">
                    RAPOR BULANAN
                </div>
                <div className="text-[11pt]">{report.periodLabel}</div>
                {card.status === 'draf' && (
                    <div className="mt-1 inline-block border border-black px-2 text-[9pt] font-bold tracking-widest">
                        DRAF — BELUM FINAL
                    </div>
                )}
            </div>

            <table className="mt-4">
                <tbody>
                    {identity.map(([label, value]) => (
                        <tr key={label}>
                            <td className="w-40 py-0.5 pr-2 align-top">
                                {label}
                            </td>
                            <td className="py-0.5 pr-2 align-top">:</td>
                            <td className="py-0.5 align-top font-medium">
                                {value}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <Section letter="A" title="Kehadiran">
                {attendance.sessions === 0 ? (
                    <Muted>Belum ada absensi pada periode ini.</Muted>
                ) : (
                    <>
                        <table className="w-full border-collapse text-center text-[10pt]">
                            <thead>
                                <tr>
                                    {attendance.counts.map((count) => (
                                        <th key={count.label} className={head}>
                                            {count.label}
                                        </th>
                                    ))}
                                    <th className={head}>Kehadiran</th>
                                    <th className={head}>Jam belajar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr className="tabular-nums">
                                    {attendance.counts.map((count) => (
                                        <td key={count.label} className={cell}>
                                            {count.total}
                                        </td>
                                    ))}
                                    <td className={cn(cell, 'font-semibold')}>
                                        {number(attendance.rate)}%
                                    </td>
                                    <td className={cell}>
                                        {number(attendance.hours)} jam
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p className="mt-1 text-[9.5pt]">
                            Dari {attendance.sessions} sesi tercatat.
                            {attendance.target !== null &&
                                ` Target minimal ${number(attendance.target)}%: ${verdict(attendance.met).toLowerCase()}.`}
                        </p>
                    </>
                )}
            </Section>

            <Section letter="B" title="Bahasa Jepang">
                {language.exams.length === 0 ? (
                    <Muted>Belum ada kuis atau tryout bahasa bulan ini.</Muted>
                ) : (
                    <div className="grid gap-3">
                        {language.aspects.length > 0 && (
                            <table className="w-full border-collapse text-[10pt]">
                                <thead>
                                    <tr>
                                        <th className={cn(head, 'text-left')}>
                                            Aspek
                                        </th>
                                        <th className={cn(head, 'w-24')}>
                                            Benar
                                        </th>
                                        <th className={cn(head, 'w-24')}>
                                            Nilai
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {language.aspects.map((aspect) => (
                                        <tr key={aspect.name}>
                                            <td className={cell}>
                                                {aspect.name}
                                            </td>
                                            <td
                                                className={cn(
                                                    cell,
                                                    'text-center tabular-nums',
                                                )}
                                            >
                                                {number(aspect.correct)}/
                                                {number(aspect.total)}
                                            </td>
                                            <td
                                                className={cn(
                                                    cell,
                                                    'text-center tabular-nums',
                                                )}
                                            >
                                                {number(aspect.percent)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        <table className="w-full border-collapse text-[10pt]">
                            <thead>
                                <tr>
                                    <th className={cn(head, 'text-left')}>
                                        Ujian
                                    </th>
                                    <th className={cn(head, 'w-20')}>
                                        Tanggal
                                    </th>
                                    <th className={cn(head, 'w-20')}>Nilai</th>
                                    <th className={cn(head, 'w-28')}>
                                        Keterangan
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {language.exams.map((exam, index) => (
                                    <tr key={index}>
                                        <td className={cell}>
                                            {exam.title}
                                            <span className="block text-[8.5pt]">
                                                {exam.kind}
                                            </span>
                                        </td>
                                        <td
                                            className={cn(
                                                cell,
                                                'text-center whitespace-nowrap',
                                            )}
                                        >
                                            {exam.date ?? '—'}
                                        </td>
                                        <td
                                            className={cn(
                                                cell,
                                                'text-center tabular-nums',
                                            )}
                                        >
                                            {number(exam.percent)}
                                        </td>
                                        <td className={cn(cell, 'text-center')}>
                                            {exam.passed === null
                                                ? '—'
                                                : exam.passed
                                                  ? 'Lulus'
                                                  : 'Belum lulus'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        <p className="text-[9.5pt]">
                            Rata-rata nilai bahasa bulan ini:{' '}
                            <strong>{number(language.average)}</strong> (nilai
                            terbaik per ujian).
                        </p>
                    </div>
                )}
            </Section>

            <Section letter="C" title="Matematika dasar">
                {math.attempts.length === 0 ? (
                    <Muted>Belum ada simulasi matematika bulan ini.</Muted>
                ) : (
                    <>
                        <table className="w-full border-collapse text-center text-[10pt]">
                            <thead>
                                <tr>
                                    <th className={cn(head, 'text-left')}>
                                        Simulasi
                                    </th>
                                    {math.attempts.map((attempt, index) => (
                                        <th key={index} className={head}>
                                            {attempt.date ?? index + 1}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                <tr className="tabular-nums">
                                    <td className={cn(cell, 'text-left')}>
                                        Jawaban benar
                                    </td>
                                    {math.attempts.map((attempt, index) => (
                                        <td key={index} className={cell}>
                                            {number(attempt.raw)}/
                                            {number(attempt.max)}
                                            {attempt.passed !== null && (
                                                <span className="block text-[8.5pt]">
                                                    {attempt.passed
                                                        ? 'lulus'
                                                        : 'belum'}
                                                </span>
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            </tbody>
                        </table>
                        <p className="mt-1 text-[9.5pt]">
                            Terbaik {number(math.best)}, terakhir{' '}
                            {number(math.latest)}.
                            {math.target !== null &&
                                ` Ambang seleksi: minimal ${number(math.target)} benar${math.questions ? ` dari ${math.questions} soal` : ''}${math.minutes ? ` dalam ${math.minutes} menit` : ''}.`}
                        </p>
                    </>
                )}
            </Section>

            <Section letter="D" title="Kebugaran">
                {fitness.every((row) => row.value === null) ? (
                    <Muted>Belum ada tes fisik bulan ini.</Muted>
                ) : (
                    <table className="w-full border-collapse text-[10pt]">
                        <thead>
                            <tr>
                                <th className={cn(head, 'text-left')}>Tes</th>
                                <th className={cn(head, 'w-24')}>Awal bulan</th>
                                <th className={cn(head, 'w-24')}>Terakhir</th>
                                <th className={cn(head, 'w-24')}>Target</th>
                                <th className={cn(head, 'w-32')}>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            {fitness.map((row) => (
                                <tr key={row.label} className="tabular-nums">
                                    <td className={cell}>{row.label}</td>
                                    <td className={cn(cell, 'text-center')}>
                                        {row.first ?? '—'}
                                    </td>
                                    <td
                                        className={cn(
                                            cell,
                                            'text-center font-semibold',
                                        )}
                                    >
                                        {row.value ?? '—'}
                                    </td>
                                    <td className={cn(cell, 'text-center')}>
                                        {row.target ?? '—'}
                                    </td>
                                    <td className={cn(cell, 'text-center')}>
                                        {row.value === null
                                            ? 'Belum dites'
                                            : verdict(row.met)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </Section>

            <Section letter="E" title="Wawancara tiruan">
                {interview === null ? (
                    <Muted>Belum ada wawancara tiruan bulan ini.</Muted>
                ) : (
                    <div className="text-[10pt]">
                        <p>
                            {interview.date}: rata-rata{' '}
                            <strong>{number(interview.average, 2)}</strong> —{' '}
                            {interview.resultLabel}.
                        </p>
                        <p className="mt-0.5">
                            {interview.scores
                                .map(
                                    (score) =>
                                        `${score.label} ${score.score ?? '—'}`,
                                )
                                .join(' · ')}{' '}
                            (skala 1–5)
                        </p>
                        {interview.feedback && (
                            <p className="mt-0.5 italic">
                                “{interview.feedback}”
                            </p>
                        )}
                    </div>
                )}
            </Section>

            <Section letter="F" title="Sikap dan disiplin">
                <p className="text-[10pt]">
                    Poin disiplin: {discipline.start} di awal bulan menjadi{' '}
                    <strong>{discipline.end}</strong> di akhir periode
                    {discipline.sp1 !== null &&
                        ` (ambang SP1: ${discipline.sp1})`}
                    .
                    {discipline.letters.length > 0 &&
                        ` Surat peringatan: ${discipline.letters.map((letter) => `${letter.level} (${letter.date})`).join(', ')}.`}
                </p>
                {discipline.records.length === 0 ? (
                    <Muted>Tidak ada catatan pelanggaran atau prestasi.</Muted>
                ) : (
                    <table className="mt-1.5 w-full border-collapse text-[10pt]">
                        <thead>
                            <tr>
                                <th className={cn(head, 'w-20')}>Tanggal</th>
                                <th className={cn(head, 'text-left')}>
                                    Catatan
                                </th>
                                <th className={cn(head, 'w-16')}>Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            {discipline.records.map((record, index) => (
                                <tr key={index}>
                                    <td
                                        className={cn(
                                            cell,
                                            'text-center whitespace-nowrap',
                                        )}
                                    >
                                        {record.date}
                                    </td>
                                    <td className={cell}>{record.rule}</td>
                                    <td
                                        className={cn(
                                            cell,
                                            'text-center tabular-nums',
                                        )}
                                    >
                                        {signedPoints(record.points)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </Section>

            <Section letter="G" title="Catatan wali kelas">
                <p className="min-h-10 border border-black/70 px-2 py-1.5 text-[10pt] whitespace-pre-line">
                    {card.teacherNote || (
                        <span className="italic">Belum diisi.</span>
                    )}
                </p>
            </Section>

            <Section letter="H" title="Target bulan depan">
                <p className="min-h-10 border border-black/70 px-2 py-1.5 text-[10pt] whitespace-pre-line">
                    {card.nextTarget || (
                        <span className="italic">Belum diisi.</span>
                    )}
                </p>
            </Section>

            <div className="mt-8 grid break-inside-avoid grid-cols-3 gap-6 text-center text-[10pt]">
                {[
                    ['Wali kelas', report.student.homeroom],
                    ['Pimpinan LPK', card.finalizedBy],
                    ['Orang tua / wali', null],
                ].map(([role, name]) => (
                    <div key={role}>
                        <div>{role}</div>
                        <div className="h-16" />
                        <div className="border-t border-black pt-1 font-medium">
                            {name ?? ' '}
                        </div>
                    </div>
                ))}
            </div>

            <p className="mt-6 text-[8.5pt]">
                {card.status === 'draf'
                    ? `Draf dibuat dari data LMS per ${report.generatedAt}. Isi masih bisa berubah sampai difinalkan.`
                    : `Difinalkan ${card.finalizedAt ?? ''}${card.finalizedBy ? ` oleh ${card.finalizedBy}` : ''}. Isi rapor ini dibekukan dan tidak berubah.`}
            </p>
        </div>
    );
}

export type Share = {
    url: string;
    expires: string;
    whatsapp: string;
    guardian: string | null;
    phone: string | null;
};
