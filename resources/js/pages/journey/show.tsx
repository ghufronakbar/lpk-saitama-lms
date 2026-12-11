import { Head, Link, router } from '@inertiajs/react';
import { Award, Flag, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import { EmptyState, SectionCard } from '@/components/lms/section-card';
import { PARTICIPATION_TONE } from '@/components/lms/selection';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as journeyIndex, show as journeyShow } from '@/routes/journey';
import {
    destroy as destroyCertificate,
    store as storeCertificate,
} from '@/routes/journey/certificates';
import {
    destroy as destroyMilestone,
    store as storeMilestone,
} from '@/routes/journey/milestones';
import { show as selectionShow } from '@/routes/selection';
import type { Option } from '@/types';

type Detail = { label: string; value: string };

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        batch: string | null;
        status: string;
        statusLabel: string;
        phone: string | null;
        next: string | null;
    };
    milestones: {
        id: number;
        type: string;
        label: string;
        date: string | null;
        details: Detail[];
        notes: string | null;
        by: string | null;
    }[];
    selections: {
        id: number;
        roundId: number;
        round: string;
        status: string;
        statusLabel: string;
        finishedOn: string | null;
    }[];
    certificates: {
        id: number;
        test: string;
        level: string;
        score: number | null;
        date: string | null;
        verifiedBy: string | null;
    }[];
    options: {
        types: Option<string>[];
        tests: Option<string>[];
        next: { value: string; label: string } | null;
        today: string;
    } | null;
};

/** Detail fields that make sense for each kind of milestone. */
const DETAIL_FIELDS: Record<string, string[]> = {
    pendalaman_materi: ['lokasi'],
    tahap_1: ['lokasi'],
    tahap_2: ['lokasi'],
    tiba_di_jepang: ['perusahaan', 'prefektur', 'sektor'],
    pindah_perusahaan: ['perusahaan', 'prefektur', 'sektor'],
    wirausaha: ['usaha'],
};

const DETAIL_LABEL: Record<string, string> = {
    lokasi: 'Lokasi pelatihan',
    perusahaan: 'Perusahaan',
    prefektur: 'Prefektur',
    sektor: 'Sektor / pekerjaan',
    usaha: 'Jenis usaha',
};

export default function JourneyShow({
    student,
    milestones,
    selections,
    certificates,
    options,
}: Props) {
    return (
        <>
            <Head title={`Perjalanan — ${student.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {student.name}
                        </h1>
                        <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <span className="font-mono">{student.nis}</span>
                            {student.batch && `· ${student.batch}`}
                            <LifecycleBadge
                                status={student.status}
                                label={student.statusLabel}
                            />
                        </p>
                    </div>
                    {options && (
                        <MilestoneDialog
                            studentId={student.id}
                            options={options}
                        />
                    )}
                </div>

                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <SectionCard
                        title="Perjalanan"
                        description={
                            student.next &&
                            `Langkah berikutnya yang biasa: ${student.next}.`
                        }
                    >
                        {milestones.length === 0 ? (
                            <EmptyState>Belum ada tonggak tercatat.</EmptyState>
                        ) : (
                            <ol className="relative ml-2 border-l pl-5">
                                {milestones.map((milestone) => (
                                    <li
                                        key={milestone.id}
                                        className="relative pb-5 last:pb-0"
                                    >
                                        <span
                                            className="absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full bg-sky-600 ring-4 ring-card dark:bg-sky-500"
                                            aria-hidden
                                        />
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <div className="font-medium">
                                                    {milestone.label}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {milestone.date ?? '—'}
                                                    {milestone.by &&
                                                        ` · dicatat ${milestone.by}`}
                                                </div>
                                            </div>
                                            {options && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-7"
                                                    aria-label={`Hapus tonggak ${milestone.label}`}
                                                    onClick={() =>
                                                        window.confirm(
                                                            `Hapus tonggak "${milestone.label}"?`,
                                                        ) &&
                                                        router.delete(
                                                            destroyMilestone.url(
                                                                milestone.id,
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <Trash2 aria-hidden />
                                                </Button>
                                            )}
                                        </div>
                                        {milestone.details.length > 0 && (
                                            <dl className="mt-1 grid grid-cols-[auto_1fr] gap-x-3 text-sm">
                                                {milestone.details.map(
                                                    (detail) => (
                                                        <div
                                                            key={detail.label}
                                                            className="contents"
                                                        >
                                                            <dt className="text-muted-foreground">
                                                                {detail.label}
                                                            </dt>
                                                            <dd>
                                                                {detail.value}
                                                            </dd>
                                                        </div>
                                                    ),
                                                )}
                                            </dl>
                                        )}
                                        {milestone.notes && (
                                            <p className="mt-1 text-sm">
                                                {milestone.notes}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        )}
                    </SectionCard>

                    <div className="grid gap-4">
                        <SectionCard
                            title="Sertifikat bahasa"
                            description="Target program: JFT-Basic A1/A2 atau JLPT N5/N4."
                            action={
                                options && (
                                    <CertificateDialog
                                        studentId={student.id}
                                        tests={options.tests}
                                        today={options.today}
                                    />
                                )
                            }
                            contentClassName="p-0"
                        >
                            <ul className="divide-y">
                                {certificates.map((certificate) => (
                                    <li
                                        key={certificate.id}
                                        className="flex items-center gap-3 px-4 py-2.5"
                                    >
                                        <Award
                                            className="size-4 text-muted-foreground"
                                            aria-hidden
                                        />
                                        <div className="mr-auto">
                                            <div className="font-medium">
                                                {certificate.test}{' '}
                                                {certificate.level}
                                                {certificate.score !== null &&
                                                    ` · skor ${certificate.score}`}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {certificate.date ?? '—'}
                                                {certificate.verifiedBy &&
                                                    ` · dicek ${certificate.verifiedBy}`}
                                            </div>
                                        </div>
                                        {options && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="size-7"
                                                aria-label={`Hapus sertifikat ${certificate.test} ${certificate.level}`}
                                                onClick={() =>
                                                    window.confirm(
                                                        'Hapus sertifikat ini?',
                                                    ) &&
                                                    router.delete(
                                                        destroyCertificate.url(
                                                            certificate.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 aria-hidden />
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                            {certificates.length === 0 && (
                                <EmptyState>Belum ada sertifikat.</EmptyState>
                            )}
                        </SectionCard>

                        <SectionCard
                            title="Seleksi resmi"
                            contentClassName="p-0"
                        >
                            <ul className="divide-y">
                                {selections.map((selection) => (
                                    <li
                                        key={selection.id}
                                        className="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
                                    >
                                        <Link
                                            href={selectionShow(
                                                selection.roundId,
                                            )}
                                            className="hover:underline"
                                        >
                                            {selection.round}
                                        </Link>
                                        <span className="text-right">
                                            <Pill
                                                tone={
                                                    PARTICIPATION_TONE[
                                                        selection.status
                                                    ]
                                                }
                                            >
                                                {selection.statusLabel}
                                            </Pill>
                                            {selection.finishedOn && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {selection.finishedOn}
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            {selections.length === 0 && (
                                <EmptyState>
                                    Belum ikut seleksi resmi.
                                </EmptyState>
                            )}
                        </SectionCard>
                    </div>
                </div>
            </div>
        </>
    );
}

function MilestoneDialog({
    studentId,
    options,
}: {
    studentId: number;
    options: NonNullable<Props['options']>;
}) {
    const [type, setType] = useState(
        options.next?.value ?? options.types[0].value,
    );

    return (
        <FormDialog
            trigger={
                <Button>
                    <Flag aria-hidden />
                    Catat tonggak
                </Button>
            }
            title="Catat tonggak perjalanan"
            description="Status siswa ikut maju bila tonggak ini menandai tahap baru (misalnya berangkat atau tiba di Jepang)."
            form={storeMilestone.form(studentId)}
        >
            {({ errors }) => (
                <>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field
                            label="Tonggak"
                            htmlFor="type"
                            error={errors.type}
                        >
                            <NativeSelect
                                {...inputProps('type', errors)}
                                options={options.types}
                                value={type}
                                onChange={(e) => setType(e.target.value)}
                            />
                        </Field>
                        <Field
                            label="Tanggal"
                            htmlFor="occurred_on"
                            error={errors.occurred_on}
                        >
                            <Input
                                type="date"
                                {...inputProps('occurred_on', errors)}
                                defaultValue={options.today}
                                max={options.today}
                                required
                            />
                        </Field>
                    </div>
                    <DetailFields type={type} errors={errors} />
                    <Field label="Catatan" htmlFor="notes" error={errors.notes}>
                        <Textarea {...inputProps('notes', errors)} rows={2} />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}

function DetailFields({ type, errors }: { type: string; errors: FormErrors }) {
    const fields = DETAIL_FIELDS[type] ?? [];

    if (fields.length === 0) {
        return null;
    }

    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {fields.map((field) => (
                <Field
                    key={field}
                    label={DETAIL_LABEL[field]}
                    htmlFor={field}
                    error={errors[field]}
                >
                    <Input {...inputProps(field, errors)} />
                </Field>
            ))}
        </div>
    );
}

function CertificateDialog({
    studentId,
    tests,
    today,
}: {
    studentId: number;
    tests: Option<string>[];
    today: string;
}) {
    return (
        <FormDialog
            trigger={
                <Button size="sm" variant="outline">
                    Tambah
                </Button>
            }
            title="Tambah sertifikat bahasa"
            description="Catat setelah sertifikat asli dilihat; nama Anda tercatat sebagai pemeriksa."
            form={storeCertificate.form(studentId)}
        >
            {({ errors }) => (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Field label="Tes" htmlFor="test" error={errors.test}>
                        <NativeSelect
                            {...inputProps('test', errors)}
                            options={tests}
                        />
                    </Field>
                    <Field
                        label="Level"
                        htmlFor="level"
                        error={errors.level}
                        hint="Mis. A2, N4"
                    >
                        <Input {...inputProps('level', errors)} required />
                    </Field>
                    <Field label="Skor" htmlFor="score" error={errors.score}>
                        <Input
                            type="number"
                            min={0}
                            {...inputProps('score', errors)}
                        />
                    </Field>
                    <Field
                        label="Tanggal tes"
                        htmlFor="test_date"
                        error={errors.test_date}
                    >
                        <Input
                            type="date"
                            {...inputProps('test_date', errors)}
                            max={today}
                        />
                    </Field>
                </div>
            )}
        </FormDialog>
    );
}

JourneyShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Perjalanan & Alumni', href: journeyIndex() },
        { title: props.student.name, href: journeyShow(props.student.id) },
    ],
});
