import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus, Repeat } from 'lucide-react';
import ProgramController from '@/actions/App/Http/Controllers/ProgramController';
import { BatchFields, ProgramFields } from '@/components/lms/batch-forms';
import type { BatchFormValues } from '@/components/lms/batch-forms';
import { FormDialog } from '@/components/lms/form';
import { formatSeconds } from '@/components/lms/format';
import { Meter } from '@/components/lms/meter';
import {
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    index as batchesIndex,
    show as batchesShow,
    store as batchesStore,
} from '@/routes/batches';
import type { Option } from '@/types';

type Rules = {
    math?: {
        questions?: number;
        minutes?: number;
        min_correct?: number;
        internal_target?: number;
    };
    fitness?: {
        run_distance_m?: number;
        run_max_seconds?: number;
        push_up_min?: number;
        sit_up_min?: number;
    };
    body?: { height_min_cm?: number; weight_min_kg?: number };
    age?: {
        min_sma_months?: number;
        min_smk_months?: number;
        max_years?: number;
    };
    language_test?: { max_attempts?: number; pass_percent?: number };
    discipline?: { start_points?: number; sp1_at?: number; sp2_at?: number };
    attendance?: { min_percent?: number };
};

type Program = {
    id: number;
    code: string;
    rawStatus: string;
    name: string;
    description: string | null;
    status: string;
    targetLevels: string[];
    durationWeeks: number | null;
    batchesCount: number;
    ruleSet: { name: string; source: string | null; rules: Rules } | null;
};

type Batch = {
    id: number;
    name: string;
    program: string;
    form: BatchFormValues;
    status: string;
    startsOn: string;
    plannedEndOn: string | null;
    enrollmentsCount: number;
    activeCount: number;
    repeatCount: number;
    week: number;
    totalWeeks: number;
    classrooms: {
        id: number;
        name: string;
        shift: string | null;
        teacher: string | null;
    }[];
};

const batchTone: Record<string, Tone> = {
    berjalan: 'info',
    direncanakan: 'neutral',
    selesai: 'good',
};

const levelLabel = (level: string) =>
    level.replace('_', ' ').replace('JFT', 'JFT-Basic');

const months = (value?: number) => {
    if (value === undefined) {
        return '—';
    }

    const rest = value % 12;

    return `${Math.floor(value / 12)} th${rest > 0 ? ` ${rest} bln` : ''}`;
};

type Options = {
    programs: Option<string>[];
    statuses: Option<string>[];
    targetLevels: Option<string>[];
    nextNumber: number;
};

export default function BatchesIndex({
    programs,
    batches,
    canManage,
    options,
}: {
    programs: Program[];
    batches: Batch[];
    canManage: boolean;
    options: Options;
}) {
    return (
        <>
            <Head title="Program & angkatan" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Program & angkatan"
                    description="Program disiapkan sejak awal agar Caregiver dan Tokutei Ginou bisa ditambah tanpa ubah sistem (K-003). Syarat seleksi disimpan sebagai rule set, bukan kode."
                    action={
                        canManage && (
                            <div className="flex flex-wrap gap-2">
                                <FormDialog
                                    title="Program baru"
                                    description="Program baru dibuat sebagai draf. Rule set seleksinya diatur terpisah."
                                    form={ProgramController.store.form()}
                                    trigger={
                                        <Button variant="outline">
                                            <Plus aria-hidden />
                                            Program
                                        </Button>
                                    }
                                >
                                    {({ errors }) => (
                                        <ProgramFields
                                            values={{}}
                                            errors={errors}
                                            targetLevels={options.targetLevels}
                                        />
                                    )}
                                </FormDialog>
                                <FormDialog
                                    title="Angkatan baru"
                                    description="Setelah disimpan, tambahkan kelas dan pilih template jadwalnya."
                                    form={batchesStore.form()}
                                    submitLabel="Buat angkatan"
                                    wide
                                    trigger={
                                        <Button>
                                            <Plus aria-hidden />
                                            Angkatan baru
                                        </Button>
                                    }
                                >
                                    {({ errors }) => (
                                        <BatchFields
                                            values={{
                                                number: options.nextNumber,
                                            }}
                                            errors={errors}
                                            programs={options.programs}
                                            statuses={options.statuses}
                                        />
                                    )}
                                </FormDialog>
                            </div>
                        )
                    }
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    {programs.map((program) => (
                        <SectionCard
                            key={program.id}
                            title={program.name}
                            description={program.description}
                            action={
                                <div className="flex items-center gap-1">
                                    <Pill
                                        tone={
                                            program.status === 'aktif'
                                                ? 'good'
                                                : 'neutral'
                                        }
                                    >
                                        {program.status === 'aktif'
                                            ? 'Aktif'
                                            : 'Draf'}
                                    </Pill>
                                    {canManage && (
                                        <FormDialog
                                            title={`Ubah ${program.name}`}
                                            form={ProgramController.update.form(
                                                program.id,
                                            )}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-7"
                                                    aria-label={`Ubah ${program.name}`}
                                                >
                                                    <Pencil aria-hidden />
                                                </Button>
                                            }
                                        >
                                            {({ errors }) => (
                                                <ProgramFields
                                                    values={{
                                                        name: program.name,
                                                        description:
                                                            program.description ??
                                                            '',
                                                        status: program.rawStatus,
                                                        duration_weeks:
                                                            program.durationWeeks,
                                                        target_levels:
                                                            program.targetLevels,
                                                    }}
                                                    errors={errors}
                                                    targetLevels={
                                                        options.targetLevels
                                                    }
                                                />
                                            )}
                                        </FormDialog>
                                    )}
                                </div>
                            }
                        >
                            <div className="space-y-3 text-sm">
                                <div className="flex flex-wrap gap-1.5">
                                    {program.targetLevels.map((level) => (
                                        <Pill key={level} tone="info">
                                            {levelLabel(level)}
                                        </Pill>
                                    ))}
                                </div>
                                <div className="text-muted-foreground">
                                    {program.durationWeeks
                                        ? `${program.durationWeeks} minggu · `
                                        : ''}
                                    {program.batchesCount} angkatan
                                </div>
                                {program.ruleSet &&
                                    program.status === 'aktif' && (
                                        <RuleSummary
                                            name={program.ruleSet.name}
                                            source={program.ruleSet.source}
                                            rules={program.ruleSet.rules}
                                        />
                                    )}
                            </div>
                        </SectionCard>
                    ))}
                </div>

                <SectionCard
                    title="Angkatan"
                    description="Satu angkatan bisa punya lebih dari satu kelas (pagi/siang). Siswa mengulang masuk angkatan berikutnya dengan NIS yang sama."
                    contentClassName="p-0"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">
                                        Angkatan
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Periode
                                    </th>
                                    <th className="w-56 px-4 py-2.5 font-medium">
                                        Progres
                                    </th>
                                    <th className="px-4 py-2.5 text-right font-medium">
                                        Siswa
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Kelas & wali kelas
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {batches.map((batch) => (
                                    <tr key={batch.id} className="align-top">
                                        <td className="px-4 py-3">
                                            <Link
                                                href={batchesShow(batch.id)}
                                                className="block font-medium hover:underline"
                                            >
                                                {batch.name}
                                            </Link>
                                            <Pill
                                                tone={
                                                    batchTone[batch.status] ??
                                                    'neutral'
                                                }
                                            >
                                                {batch.status.replace(
                                                    /^\w/,
                                                    (char) =>
                                                        char.toUpperCase(),
                                                )}
                                            </Pill>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {batch.startsOn} –{' '}
                                            {batch.plannedEndOn}
                                        </td>
                                        <td className="px-4 py-3">
                                            {batch.status === 'berjalan' ? (
                                                <Meter
                                                    value={batch.week}
                                                    max={batch.totalWeeks}
                                                    valueLabel={`Minggu ${batch.week}/${batch.totalWeeks}`}
                                                    label=" "
                                                />
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    {batch.status === 'selesai'
                                                        ? 'Selesai'
                                                        : 'Belum mulai'}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {batch.enrollmentsCount}
                                            {batch.repeatCount > 0 && (
                                                <div className="mt-1 flex justify-end">
                                                    <Pill tone="warning">
                                                        <Repeat
                                                            className="size-3"
                                                            aria-hidden
                                                        />
                                                        {batch.repeatCount}{' '}
                                                        mengulang
                                                    </Pill>
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {batch.classrooms.length === 0 ? (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            ) : (
                                                <ul className="space-y-0.5">
                                                    {batch.classrooms.map(
                                                        (classroom) => (
                                                            <li
                                                                key={
                                                                    classroom.id
                                                                }
                                                            >
                                                                <span className="font-medium">
                                                                    {
                                                                        classroom.name
                                                                    }
                                                                </span>
                                                                <span className="text-muted-foreground">
                                                                    {classroom.shift &&
                                                                        ` · ${classroom.shift}`}
                                                                    {classroom.teacher &&
                                                                        ` · ${classroom.teacher}`}
                                                                </span>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </SectionCard>
            </div>
        </>
    );
}

BatchesIndex.layout = {
    breadcrumbs: [{ title: 'Program & angkatan', href: batchesIndex() }],
};

function RuleSummary({
    name,
    source,
    rules,
}: {
    name: string;
    source: string | null;
    rules: Rules;
}) {
    const rows: [string, string][] = [
        [
            'Matematika',
            `${rules.math?.min_correct ?? '—'}/${rules.math?.questions ?? '—'} benar dalam ${rules.math?.minutes ?? '—'} menit (target internal ${rules.math?.internal_target ?? '—'})`,
        ],
        [
            'Lari 2,4 km',
            rules.fitness?.run_max_seconds
                ? `≤ ${formatSeconds(rules.fitness.run_max_seconds)}`
                : '—',
        ],
        [
            'Push-up / sit-up',
            `≥ ${rules.fitness?.push_up_min ?? '—'} / ≥ ${rules.fitness?.sit_up_min ?? '—'}`,
        ],
        [
            'Tinggi / berat',
            `≥ ${rules.body?.height_min_cm ?? '—'} cm / ≥ ${rules.body?.weight_min_kg ?? '—'} kg`,
        ],
        [
            'Usia',
            `SMA ${months(rules.age?.min_sma_months)}, SMK ${months(rules.age?.min_smk_months)}, maks ${rules.age?.max_years ?? '—'} th`,
        ],
        [
            'Tes bahasa',
            `Lulus ${rules.language_test?.pass_percent ?? '—'}%, maks ${rules.language_test?.max_attempts ?? '—'}× percobaan`,
        ],
        [
            'Disiplin',
            `Mulai ${rules.discipline?.start_points ?? '—'}, SP1 ${rules.discipline?.sp1_at ?? '—'}, SP2 ${rules.discipline?.sp2_at ?? '—'}`,
        ],
        ['Kehadiran minimal', `${rules.attendance?.min_percent ?? '—'}%`],
    ];

    return (
        <div className="rounded-lg border">
            <div className="border-b px-3 py-2">
                <div className="text-xs font-medium">{name}</div>
                {source && (
                    <div className="text-[11px] text-muted-foreground">
                        {source}
                    </div>
                )}
            </div>
            <dl className="divide-y text-xs">
                {rows.map(([label, value]) => (
                    <div
                        key={label}
                        className="flex justify-between gap-3 px-3 py-1.5"
                    >
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="text-right">{value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
