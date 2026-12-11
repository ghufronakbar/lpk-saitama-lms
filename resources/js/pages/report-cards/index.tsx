import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, CircleDashed, FilePlus2, Lock } from 'lucide-react';
import { NativeSelect } from '@/components/lms/form';
import { REPORT_STATUS, REPORT_TONE } from '@/components/lms/report-card';
import type { Share } from '@/components/lms/report-card';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { ShareButtons } from '@/components/lms/share-buttons';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    finalizeClass,
    generate,
    index as reportIndex,
    show as reportShow,
} from '@/routes/report-cards';
import type { Option } from '@/types';

type Row = {
    studentId: number;
    nis: string;
    name: string;
    card: {
        id: number;
        status: 'draf' | 'final' | 'terkirim';
        hasNote: boolean;
        finalizedAt: string | null;
        finalizedBy: string | null;
        sentAt: string | null;
        viewedAt: string | null;
        share: Share | null;
    } | null;
};

type Props = {
    classrooms: Option<string>[];
    classroomId: string | null;
    classroomName: string | null;
    periods: Option<string>[];
    period: string | null;
    periodLabel: string | null;
    rows: Row[];
    can: { write: boolean; finalize: boolean };
};

export default function ReportIndex({
    classrooms,
    classroomId,
    classroomName,
    periods,
    period,
    periodLabel,
    rows,
    can,
}: Props) {
    const missing = rows.filter((row) => !row.card).length;
    const drafts = rows.filter((row) => row.card?.status === 'draf');
    const ready = drafts.filter((row) => row.card?.hasNote).length;
    const finals = rows.filter(
        (row) => row.card && row.card.status !== 'draf',
    ).length;
    const viewed = rows.filter((row) => row.card?.viewedAt).length;

    const go = (query: Record<string, string | null>) =>
        router.get(
            reportIndex.url({
                query: { kelas: classroomId, bulan: period, ...query },
            }),
            {},
            { preserveState: false },
        );

    const scope = { classroom_id: classroomId, period };

    return (
        <>
            <Head title="Rapor Bulanan" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Rapor Bulanan"
                    description="Draf disusun otomatis dari kehadiran, nilai bahasa, simulasi matematika, kebugaran, wawancara, dan disiplin. Guru menulis catatan dan target, pimpinan memfinalkan, lalu tautan rapor dikirim ke wali lewat WhatsApp."
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-3">
                    <NativeSelect
                        aria-label="Kelas"
                        className="w-auto"
                        options={classrooms}
                        value={classroomId ?? ''}
                        onChange={(e) =>
                            go({ kelas: e.target.value, bulan: null })
                        }
                    />
                    <NativeSelect
                        aria-label="Bulan"
                        className="w-auto"
                        options={periods}
                        value={period ?? ''}
                        onChange={(e) => go({ bulan: e.target.value })}
                    />
                    <div className="ml-auto flex flex-wrap gap-2">
                        {can.write && missing > 0 && (
                            <Button
                                onClick={() =>
                                    router.post(generate.url(), scope, {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <FilePlus2 aria-hidden />
                                Buat {missing} draf rapor
                            </Button>
                        )}
                        {can.finalize && ready > 0 && (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    window.confirm(
                                        `Finalkan ${ready} rapor ${classroomName} ${periodLabel}? Isinya dibekukan dan tidak berubah lagi.`,
                                    ) &&
                                    router.post(finalizeClass.url(), scope, {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <Lock aria-hidden />
                                Finalkan {ready} rapor lengkap
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Siswa di kelas"
                        value={rows.length}
                        hint={periodLabel ?? undefined}
                    />
                    <StatCard
                        label="Draf"
                        value={drafts.length}
                        hint={`${ready} sudah ada catatan dan target`}
                    />
                    <StatCard
                        label="Final"
                        value={`${finals}/${rows.length}`}
                        hint={`${rows.filter((r) => r.card?.status === 'terkirim').length} sudah dikirim ke wali`}
                    />
                    <StatCard
                        label="Dibuka wali"
                        value={viewed}
                        hint="Dari tautan WhatsApp"
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">
                                    Siswa{' '}
                                    {classroomName && `· ${classroomName}`}
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Status
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Catatan guru
                                </th>
                                <th className="px-3 py-2 font-medium">
                                    Difinalkan
                                </th>
                                <th className="px-3 py-2 font-medium">Wali</th>
                                <th className="px-3 py-2 font-medium">
                                    <span className="sr-only">Aksi</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr
                                    key={row.studentId}
                                    className="border-b last:border-0 hover:bg-muted/40"
                                >
                                    <td className="px-4 py-2">
                                        {row.card ? (
                                            <Link
                                                href={reportShow(row.card.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {row.name}
                                            </Link>
                                        ) : (
                                            <span className="font-medium">
                                                {row.name}
                                            </span>
                                        )}
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {row.nis}
                                        </div>
                                    </td>
                                    <td className="px-3 py-2">
                                        {row.card ? (
                                            <Pill
                                                tone={
                                                    REPORT_TONE[row.card.status]
                                                }
                                            >
                                                {REPORT_STATUS[row.card.status]}
                                            </Pill>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                Belum dibuat
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2">
                                        {row.card &&
                                            (row.card.hasNote ? (
                                                <span className="inline-flex items-center gap-1 text-xs">
                                                    <CheckCircle2
                                                        className="size-3.5 text-emerald-600 dark:text-emerald-400"
                                                        aria-hidden
                                                    />
                                                    Lengkap
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                                    <CircleDashed
                                                        className="size-3.5"
                                                        aria-hidden
                                                    />
                                                    Belum diisi
                                                </span>
                                            ))}
                                    </td>
                                    <td className="px-3 py-2 text-xs">
                                        {row.card?.finalizedAt ? (
                                            <>
                                                {row.card.finalizedAt}
                                                <span className="block text-muted-foreground">
                                                    {row.card.finalizedBy}
                                                </span>
                                            </>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2 text-xs">
                                        {row.card?.sentAt
                                            ? `Dikirim ${row.card.sentAt}`
                                            : ''}
                                        {row.card?.viewedAt && (
                                            <span className="block text-emerald-700 dark:text-emerald-400">
                                                Dibuka {row.card.viewedAt}
                                            </span>
                                        )}
                                        {!row.card?.sentAt &&
                                            !row.card?.viewedAt && (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                    </td>
                                    <td className="px-3 py-2">
                                        <div className="flex justify-end gap-2">
                                            {row.card?.share && can.write && (
                                                <ShareButtons
                                                    cardId={row.card.id}
                                                    share={row.card.share}
                                                    compact
                                                />
                                            )}
                                            {row.card && (
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="ghost"
                                                >
                                                    <Link
                                                        href={reportShow(
                                                            row.card.id,
                                                        )}
                                                    >
                                                        {row.card.status ===
                                                            'draf' && can.write
                                                            ? 'Isi catatan'
                                                            : 'Lihat'}
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {rows.length === 0 && (
                        <EmptyState>
                            Belum ada siswa di kelas ini pada bulan tersebut.
                        </EmptyState>
                    )}
                </div>
            </div>
        </>
    );
}

ReportIndex.layout = {
    breadcrumbs: [{ title: 'Rapor Bulanan', href: reportIndex() }],
};
