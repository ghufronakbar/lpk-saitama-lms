import { Head, useForm } from '@inertiajs/react';
import { CircleAlert, Save } from 'lucide-react';
import { Field, Textarea } from '@/components/lms/form';
import { IndicatorPill, ItemIcon, ITEM_TEXT } from '@/components/lms/readiness';
import type {
    Indicator,
    ItemStatus,
    ReadinessItem,
} from '@/components/lms/readiness';
import { EmptyState, SectionCard } from '@/components/lms/section-card';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    index as readinessIndex,
    show as readinessShow,
    store,
} from '@/routes/readiness';
import type { Option } from '@/types';

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        classroom: string | null;
        classroomId: number | null;
        batch: string | null;
        week: number | null;
        status: string;
        statusLabel: string;
    };
    readiness: { overall: Indicator; items: ReadinessItem[] };
    reviews: {
        id: number;
        decision: string;
        decisionLabel: string;
        indicator: Indicator;
        reason: string | null;
        by: string | null;
        at: string;
        snapshot: {
            key: string;
            label: string;
            status: ItemStatus;
            value: string;
        }[];
    }[];
    decisions: Option<string>[];
    can: { decide: boolean; blocked: string | null };
};

export default function ReadinessShow({
    student,
    readiness,
    reviews,
    decisions,
    can,
}: Props) {
    const form = useForm({ decision: '', reason: '' });
    const risky =
        form.data.decision === 'direkomendasikan' &&
        readiness.overall !== 'hijau';

    return (
        <>
            <Head title={`Kesiapan — ${student.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {student.name}
                        </h1>
                        <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <span className="font-mono">{student.nis}</span>
                            {student.classroom &&
                                `· Kelas ${student.classroom}`}
                            {student.week && `· minggu ke-${student.week}`}
                            <LifecycleBadge
                                status={student.status}
                                label={student.statusLabel}
                            />
                        </p>
                    </div>
                    <div className="flex items-center gap-2 text-sm">
                        Indikator saat ini
                        <IndicatorPill
                            indicator={readiness.overall}
                            className="px-2 py-1 text-sm"
                        />
                    </div>
                </div>

                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_24rem]">
                    <SectionCard
                        title="Butir indikator"
                        description="Dihitung dari data terbaru dan ambang rule set aktif."
                        contentClassName="p-0"
                    >
                        <ul className="divide-y">
                            {readiness.items.map((item) => (
                                <li
                                    key={item.key}
                                    className="flex items-start gap-3 px-4 py-3"
                                >
                                    <ItemIcon item={item} className="mt-0.5" />
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-baseline justify-between gap-x-3">
                                            <span className="font-medium">
                                                {item.label}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {ITEM_TEXT[item.status]}
                                            </span>
                                        </div>
                                        <div className="text-sm tabular-nums">
                                            {item.value}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            Ambang: {item.target}
                                        </div>
                                        {item.details &&
                                            item.details.length > 0 && (
                                                <ul className="mt-1 flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                                    {item.details.map(
                                                        (detail) => (
                                                            <li key={detail}>
                                                                {detail}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>

                    <div className="grid gap-4">
                        {can.decide ? (
                            <SectionCard
                                title="Keputusan rekomendasi"
                                description="Yang memutuskan guru atau pimpinan. Indikator saat ini ikut disimpan bersama keputusan."
                            >
                                <form
                                    className="grid gap-4"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        form.post(store.url(student.id), {
                                            preserveScroll: true,
                                            onSuccess: () => form.reset(),
                                        });
                                    }}
                                >
                                    <fieldset className="grid gap-2">
                                        <legend className="mb-1 text-sm font-medium">
                                            Keputusan
                                        </legend>
                                        <div className="grid grid-cols-2 gap-2">
                                            {decisions.map((option) => (
                                                <label
                                                    key={option.value}
                                                    className={cn(
                                                        'cursor-pointer rounded-md border px-3 py-2 text-center text-sm has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50',
                                                    )}
                                                >
                                                    <input
                                                        type="radio"
                                                        name="decision"
                                                        value={option.value}
                                                        checked={
                                                            form.data
                                                                .decision ===
                                                            option.value
                                                        }
                                                        onChange={() =>
                                                            form.setData(
                                                                'decision',
                                                                option.value,
                                                            )
                                                        }
                                                        className="sr-only"
                                                    />
                                                    {option.label}
                                                </label>
                                            ))}
                                        </div>
                                        {form.errors.decision && (
                                            <p className="text-xs text-destructive">
                                                {form.errors.decision}
                                            </p>
                                        )}
                                    </fieldset>
                                    {risky && (
                                        <p className="flex gap-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                            <CircleAlert
                                                className="mt-0.5 size-3.5 shrink-0"
                                                aria-hidden
                                            />
                                            Indikator belum hijau. Tetap boleh
                                            direkomendasikan; jelaskan alasannya
                                            di bawah.
                                        </p>
                                    )}
                                    <Field
                                        label="Alasan"
                                        htmlFor="reason"
                                        error={form.errors.reason}
                                        hint="Wajib. Tercatat bersama nama Anda dan waktu keputusan."
                                    >
                                        <Textarea
                                            id="reason"
                                            rows={3}
                                            value={form.data.reason}
                                            onChange={(e) =>
                                                form.setData(
                                                    'reason',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Button
                                        type="submit"
                                        disabled={
                                            form.processing ||
                                            !form.data.decision
                                        }
                                    >
                                        <Save aria-hidden />
                                        Simpan keputusan
                                    </Button>
                                </form>
                            </SectionCard>
                        ) : (
                            can.blocked && (
                                <p className="rounded-xl border px-4 py-3 text-sm text-muted-foreground">
                                    {can.blocked}
                                </p>
                            )
                        )}

                        <SectionCard
                            title="Riwayat keputusan"
                            contentClassName="p-0"
                        >
                            <ol className="divide-y">
                                {reviews.map((review) => (
                                    <li
                                        key={review.id}
                                        className="grid gap-1.5 px-4 py-3"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Pill
                                                tone={
                                                    review.decision ===
                                                    'direkomendasikan'
                                                        ? 'good'
                                                        : 'warning'
                                                }
                                            >
                                                {review.decisionLabel}
                                            </Pill>
                                            <span className="text-xs text-muted-foreground">
                                                saat indikator
                                            </span>
                                            <IndicatorPill
                                                indicator={review.indicator}
                                            />
                                        </div>
                                        {review.reason && (
                                            <p className="text-sm">
                                                {review.reason}
                                            </p>
                                        )}
                                        <div className="flex flex-wrap items-center gap-1">
                                            {review.snapshot.map((item) => (
                                                <ItemIcon
                                                    key={item.key}
                                                    item={item}
                                                    className="size-3.5"
                                                />
                                            ))}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {review.by} · {review.at}
                                        </div>
                                    </li>
                                ))}
                            </ol>
                            {reviews.length === 0 && (
                                <EmptyState>
                                    Belum ada keputusan untuk siswa ini.
                                </EmptyState>
                            )}
                        </SectionCard>
                    </div>
                </div>
            </div>
        </>
    );
}

ReadinessShow.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Kesiapan Seleksi',
            href: readinessIndex({
                query: props.student.classroomId
                    ? { kelas: props.student.classroomId }
                    : {},
            }),
        },
        { title: props.student.name, href: readinessShow(props.student.id) },
    ],
});
