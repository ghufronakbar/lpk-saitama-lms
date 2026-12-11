import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Lock,
    Printer,
    RotateCcw,
    Save,
} from 'lucide-react';
import { Field, Textarea } from '@/components/lms/form';
import {
    REPORT_STATUS,
    REPORT_TONE,
    ReportDocument,
} from '@/components/lms/report-card';
import type {
    Institution,
    ReportCardInfo,
    ReportData,
    Share,
} from '@/components/lms/report-card';
import { SectionCard } from '@/components/lms/section-card';
import { ShareButtons } from '@/components/lms/share-buttons';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    finalize,
    index as reportIndex,
    print as reportPrint,
    reopen,
    show as reportShow,
    update,
} from '@/routes/report-cards';

type Props = {
    institution: Institution;
    card: ReportCardInfo;
    report: ReportData;
    share: Share | null;
    nav: {
        prev: number | null;
        next: number | null;
        position: number | null;
        total: number;
    } | null;
    can: { write: boolean; finalize: boolean; reopen: boolean };
};

/**
 * Keyed by report so "Simpan & berikutnya" and the arrows start a fresh
 * form for the next student instead of carrying the previous one's text.
 */
export default function ReportShow(props: Props) {
    return <ReportEditor key={props.card.id} {...props} />;
}

function ReportEditor({ institution, card, report, share, nav, can }: Props) {
    const form = useForm({
        teacher_note: card.teacherNote ?? '',
        next_target: card.nextTarget ?? '',
        next: null as number | null,
    });

    const save = (next: number | null) => {
        form.transform((data) => ({ ...data, next }));
        form.put(update.url(card.id), {
            preserveScroll: next === null,
            // What was just saved is the new baseline for "unsaved changes".
            onSuccess: () => form.setDefaults(),
        });
    };

    const complete = Boolean(card.teacherNote && card.nextTarget);

    return (
        <>
            <Head title={`Rapor ${card.periodLabel} — ${card.studentName}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center gap-3">
                    <div className="mr-auto space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {card.studentName}
                        </h1>
                        <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            Rapor {card.periodLabel}
                            {card.classroom && ` · Kelas ${card.classroom}`}
                            <Pill tone={REPORT_TONE[card.status]}>
                                {REPORT_STATUS[card.status]}
                            </Pill>
                        </p>
                    </div>
                    {nav && (
                        <div className="flex items-center gap-1 text-sm text-muted-foreground">
                            <Button
                                asChild={nav.prev !== null}
                                variant="outline"
                                size="icon"
                                disabled={nav.prev === null}
                                aria-label="Siswa sebelumnya"
                            >
                                {nav.prev !== null ? (
                                    <Link href={reportShow(nav.prev)}>
                                        <ChevronLeft aria-hidden />
                                    </Link>
                                ) : (
                                    <ChevronLeft aria-hidden />
                                )}
                            </Button>
                            <span className="px-2 tabular-nums">
                                {nav.position} dari {nav.total}
                            </span>
                            <Button
                                asChild={nav.next !== null}
                                variant="outline"
                                size="icon"
                                disabled={nav.next === null}
                                aria-label="Siswa berikutnya"
                            >
                                {nav.next !== null ? (
                                    <Link href={reportShow(nav.next)}>
                                        <ChevronRight aria-hidden />
                                    </Link>
                                ) : (
                                    <ChevronRight aria-hidden />
                                )}
                            </Button>
                        </div>
                    )}
                    <Button asChild variant="outline">
                        <a href={reportPrint.url(card.id)}>
                            <Printer aria-hidden />
                            Cetak / PDF
                        </a>
                    </Button>
                </div>

                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="overflow-x-auto rounded-xl border bg-white p-5 shadow-xs md:p-8 dark:border-transparent">
                        <ReportDocument
                            report={report}
                            card={{
                                ...card,
                                teacherNote: can.write
                                    ? form.data.teacher_note
                                    : card.teacherNote,
                                nextTarget: can.write
                                    ? form.data.next_target
                                    : card.nextTarget,
                            }}
                            institution={institution}
                        />
                    </div>

                    <div className="grid gap-4 lg:sticky lg:top-4">
                        {can.write && (
                            <SectionCard
                                title="Catatan wali kelas"
                                description="Tampil di bagian G dan H rapor. Pratinjau di kiri ikut berubah saat Anda mengetik."
                            >
                                <form
                                    className="grid gap-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        save(null);
                                    }}
                                >
                                    <Field
                                        label="Catatan guru"
                                        htmlFor="teacher_note"
                                        error={form.errors.teacher_note}
                                        hint="2–4 kalimat: kemajuan bulan ini dan hal yang perlu diperbaiki."
                                    >
                                        <Textarea
                                            id="teacher_note"
                                            rows={5}
                                            value={form.data.teacher_note}
                                            onChange={(e) =>
                                                form.setData(
                                                    'teacher_note',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Target bulan depan"
                                        htmlFor="next_target"
                                        error={form.errors.next_target}
                                    >
                                        <Textarea
                                            id="next_target"
                                            rows={3}
                                            value={form.data.next_target}
                                            onChange={(e) =>
                                                form.setData(
                                                    'next_target',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                        >
                                            <Save aria-hidden />
                                            Simpan
                                        </Button>
                                        {nav?.next && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                disabled={form.processing}
                                                onClick={() => save(nav.next)}
                                            >
                                                Simpan & berikutnya
                                                <ChevronRight aria-hidden />
                                            </Button>
                                        )}
                                    </div>
                                </form>
                            </SectionCard>
                        )}

                        {can.finalize && (
                            <SectionCard
                                title="Finalisasi"
                                description="Setelah difinalkan, isi rapor dibekukan seperti hari ini dan tautan untuk wali bisa dikirim."
                            >
                                <Button
                                    className="w-full"
                                    disabled={!complete || form.isDirty}
                                    onClick={() =>
                                        router.post(
                                            finalize.url(card.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Lock aria-hidden />
                                    Finalkan rapor
                                </Button>
                                {(!complete || form.isDirty) && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        {form.isDirty
                                            ? 'Simpan catatan dulu sebelum memfinalkan.'
                                            : 'Isi catatan guru dan target bulan depan dulu.'}
                                    </p>
                                )}
                            </SectionCard>
                        )}

                        {card.status !== 'draf' && (
                            <SectionCard
                                title="Kirim ke wali"
                                description={
                                    card.finalizedAt &&
                                    `Difinalkan ${card.finalizedAt}${card.finalizedBy ? ` oleh ${card.finalizedBy}` : ''}.`
                                }
                            >
                                <div className="grid gap-3 text-sm">
                                    {share && (
                                        <>
                                            <div>
                                                <div className="font-medium">
                                                    {share.guardian ??
                                                        'Wali belum dicatat'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {share.phone ??
                                                        'Nomor WhatsApp wali belum ada; pilih kontak saat WhatsApp terbuka.'}
                                                </div>
                                            </div>
                                            <ShareButtons
                                                cardId={card.id}
                                                share={share}
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Wali membuka rapor tanpa login.
                                                Tautan berlaku sampai{' '}
                                                {share.expires}.
                                            </p>
                                        </>
                                    )}
                                    <dl className="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-xs">
                                        <dt className="text-muted-foreground">
                                            Dikirim
                                        </dt>
                                        <dd>{card.sentAt ?? '—'}</dd>
                                        <dt className="text-muted-foreground">
                                            Dibuka wali
                                        </dt>
                                        <dd>{card.viewedAt ?? '—'}</dd>
                                    </dl>
                                    {can.reopen && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            className="justify-self-start"
                                            onClick={() =>
                                                window.confirm(
                                                    'Buka lagi rapor ini sebagai draf? Tautan wali menampilkan "sedang diperbarui" sampai difinalkan ulang.',
                                                ) &&
                                                router.post(
                                                    reopen.url(card.id),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <RotateCcw aria-hidden />
                                            Buka lagi untuk revisi
                                        </Button>
                                    )}
                                </div>
                            </SectionCard>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

ReportShow.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: props.nav ? 'Rapor Bulanan' : 'Rapor saya',
            href: props.nav
                ? reportIndex({
                      query: {
                          kelas: props.card.classroomId,
                          bulan: props.card.period,
                      },
                  })
                : reportIndex(),
        },
        { title: props.card.studentName, href: reportShow(props.card.id) },
    ],
});
