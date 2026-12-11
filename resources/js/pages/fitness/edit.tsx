import { Head, router, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Field, NativeSelect } from '@/components/lms/form';
import {
    formatMeasure,
    meets,
    parseMeasure,
    targetText,
    withUnit,
} from '@/components/lms/fitness';
import type { Measure } from '@/components/lms/fitness';
import { MetIcon } from '@/components/lms/met-status';
import { EmptyState, PageHeader } from '@/components/lms/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    edit as fitnessEdit,
    index as fitnessIndex,
    update as fitnessUpdate,
} from '@/routes/fitness';
import type { Option } from '@/types';

type Props = {
    classrooms: Option<string>[];
    classroomId: string | null;
    classroomName: string | null;
    date: string;
    dateLabel: string;
    measures: Measure[];
    students: {
        id: number;
        nis: string;
        name: string;
        values: Record<string, string>;
        previous: Record<string, { value: number; date: string } | null>;
    }[];
    bodyRecorded: boolean;
};

type FormData = {
    classroom_id: string;
    tested_on: string;
    types: string[];
    values: Record<number, Record<string, string>>;
};

/**
 * Friday FMD results for a whole class at once (K-080). A run time can be
 * typed 12:30 or 1230; the cell shows the parsed value and whether it
 * meets the rule-set target before saving.
 */
export default function FitnessEdit({
    classrooms,
    classroomId,
    classroomName,
    date,
    dateLabel,
    measures,
    students,
    bodyRecorded,
}: Props) {
    const form = useForm<FormData>({
        classroom_id: classroomId ?? '',
        tested_on: date,
        types: measures
            .filter((m, index) => index < 3 || bodyRecorded)
            .map((m) => m.type),
        values: Object.fromEntries(students.map((s) => [s.id, s.values])),
    });
    const errors = form.errors as Record<string, string | undefined>;
    const columns = measures.filter((m) => form.data.types.includes(m.type));

    const reload = (query: { kelas?: string; tanggal?: string }) =>
        router.get(
            fitnessEdit.url({
                query: {
                    kelas: query.kelas ?? form.data.classroom_id,
                    tanggal: query.tanggal ?? form.data.tested_on,
                },
            }),
        );

    const toggleType = (type: string) =>
        form.setData(
            'types',
            form.data.types.includes(type)
                ? form.data.types.filter((t) => t !== type)
                : measures
                      .map((m) => m.type)
                      .filter((t) => t === type || form.data.types.includes(t)),
        );

    const setValue = (studentId: number, type: string, value: string) =>
        form.setData('values', {
            ...form.data.values,
            [studentId]: { ...form.data.values[studentId], [type]: value },
        });

    // Enter moves down the column, like a spreadsheet.
    const onKeyDown = (
        event: React.KeyboardEvent<HTMLInputElement>,
        row: number,
        column: number,
    ) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            document
                .querySelector<HTMLInputElement>(
                    `[data-cell="${row + 1}-${column}"]`,
                )
                ?.focus();
        }
    };

    const filled = students.filter((s) =>
        columns.some((m) => (form.data.values[s.id]?.[m.type] ?? '') !== ''),
    ).length;

    return (
        <>
            <Head title={`Input kebugaran ${classroomName ?? ''}`} />
            <form
                className="flex flex-1 flex-col gap-4 p-4 md:p-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(fitnessUpdate.url(), { preserveScroll: true });
                }}
            >
                <PageHeader
                    title="Input hasil tes fisik"
                    description={`${classroomName ? `Kelas ${classroomName} · ` : ''}${dateLabel}. Lari ditulis menit:detik (12:30 atau 1230). Kosongkan sel untuk menghapus hasil tes tanggal ini.`}
                />

                <div className="grid grid-cols-1 gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_1fr_2fr]">
                    <Field label="Kelas" htmlFor="kelas">
                        <NativeSelect
                            id="kelas"
                            options={classrooms}
                            value={form.data.classroom_id}
                            onChange={(e) => reload({ kelas: e.target.value })}
                        />
                    </Field>
                    <Field
                        label="Tanggal tes"
                        htmlFor="tanggal"
                        error={errors.tested_on}
                    >
                        <Input
                            id="tanggal"
                            type="date"
                            value={form.data.tested_on}
                            max={new Date().toISOString().slice(0, 10)}
                            onChange={(e) =>
                                e.target.value &&
                                reload({ tanggal: e.target.value })
                            }
                        />
                    </Field>
                    <Field label="Tes yang diinput" error={errors.types}>
                        <div className="flex flex-wrap gap-1.5">
                            {measures.map((measure) => {
                                const on = form.data.types.includes(
                                    measure.type,
                                );

                                return (
                                    <button
                                        key={measure.type}
                                        type="button"
                                        aria-pressed={on}
                                        onClick={() => toggleType(measure.type)}
                                        className={cn(
                                            'rounded-md border px-2.5 py-1 text-sm',
                                            on &&
                                                'border-primary bg-primary text-primary-foreground',
                                        )}
                                    >
                                        {measure.short}
                                    </button>
                                );
                            })}
                        </div>
                    </Field>
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-xs text-muted-foreground">
                                <th className="px-4 py-2 font-medium">Siswa</th>
                                {columns.map((measure) => (
                                    <th
                                        key={measure.type}
                                        className="px-2 py-2 font-medium"
                                    >
                                        {measure.label}
                                        <span className="block font-normal">
                                            target {targetText(measure) ?? '—'}
                                        </span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {students.map((student, row) => (
                                <tr
                                    key={student.id}
                                    className="border-b align-top last:border-0"
                                >
                                    <td className="px-4 py-2">
                                        <div className="font-medium">
                                            {student.name}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {student.nis}
                                        </div>
                                    </td>
                                    {columns.map((measure, column) => {
                                        const raw =
                                            form.data.values[student.id]?.[
                                                measure.type
                                            ] ?? '';
                                        const parsed = parseMeasure(
                                            measure,
                                            raw,
                                        );
                                        const key = `values.${student.id}.${measure.type}`;
                                        const previous =
                                            student.previous[measure.type];

                                        return (
                                            <td
                                                key={measure.type}
                                                className="px-2 py-2"
                                            >
                                                <Input
                                                    value={raw}
                                                    onChange={(e) =>
                                                        setValue(
                                                            student.id,
                                                            measure.type,
                                                            e.target.value,
                                                        )
                                                    }
                                                    onKeyDown={(e) =>
                                                        onKeyDown(
                                                            e,
                                                            row,
                                                            column,
                                                        )
                                                    }
                                                    data-cell={`${row}-${column}`}
                                                    inputMode={
                                                        measure.kind ===
                                                        'decimal'
                                                            ? 'decimal'
                                                            : 'numeric'
                                                    }
                                                    autoComplete="off"
                                                    aria-label={`${student.name}, ${measure.label}`}
                                                    aria-invalid={
                                                        parsed === undefined ||
                                                        errors[key]
                                                            ? true
                                                            : undefined
                                                    }
                                                    title={errors[key]}
                                                    placeholder={
                                                        measure.kind === 'time'
                                                            ? 'mm:dd'
                                                            : measure.unit
                                                    }
                                                    className="h-9 w-24 tabular-nums"
                                                />
                                                <div className="mt-1 flex min-h-4 items-center gap-1 text-xs text-muted-foreground">
                                                    {parsed === undefined ? (
                                                        <span className="text-destructive">
                                                            {errors[key] ??
                                                                'Format salah'}
                                                        </span>
                                                    ) : parsed !== null ? (
                                                        <>
                                                            <span className="tabular-nums">
                                                                {withUnit(
                                                                    measure,
                                                                    parsed,
                                                                )}
                                                            </span>
                                                            <MetIcon
                                                                met={meets(
                                                                    measure,
                                                                    parsed,
                                                                )}
                                                            />
                                                        </>
                                                    ) : (
                                                        previous && (
                                                            <span>
                                                                lalu{' '}
                                                                {formatMeasure(
                                                                    measure,
                                                                    previous.value,
                                                                )}{' '}
                                                                ({previous.date}
                                                                )
                                                            </span>
                                                        )
                                                    )}
                                                </div>
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {students.length === 0 && (
                        <EmptyState>
                            Belum ada siswa aktif di kelas ini.
                        </EmptyState>
                    )}
                </div>

                <div className="sticky bottom-0 z-20 -mx-4 mt-auto border-t bg-background/95 px-4 py-3 backdrop-blur md:-mx-6 md:px-6">
                    <div className="flex items-center justify-between gap-3">
                        <p className="text-sm text-muted-foreground">
                            {filled}/{students.length} siswa terisi
                            {Object.keys(errors).length > 0 && (
                                <span className="ml-2 text-destructive">
                                    · periksa sel bertanda merah
                                </span>
                            )}
                        </p>
                        <Button
                            type="submit"
                            disabled={form.processing || students.length === 0}
                        >
                            <Save aria-hidden />
                            Simpan hasil
                        </Button>
                    </div>
                </div>
            </form>
        </>
    );
}

FitnessEdit.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Kebugaran (FMD)',
            href: fitnessIndex({
                query: props.classroomId ? { kelas: props.classroomId } : {},
            }),
        },
        { title: 'Input hasil tes', href: fitnessEdit() },
    ],
});
