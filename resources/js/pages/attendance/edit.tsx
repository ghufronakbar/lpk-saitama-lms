import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, BedDouble, CheckCheck } from 'lucide-react';
import { useMemo } from 'react';
import {
    attendanceShort,
    attendanceTone,
    AttendanceToggle,
} from '@/components/lms/attendance';
import { Field, NativeSelect } from '@/components/lms/form';
import { EmptyState } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { edit, index as attendanceIndex, update } from '@/routes/attendance';
import type { Option } from '@/types';

type Props = {
    session: {
        id: number;
        date: string;
        dateValue: string;
        time: string;
        type: string;
        typeLabel: string;
        classroom: string;
        classroomId: number | null;
        batch: string | null;
        teacher: string | null;
        status: string;
        unitId: string;
        lastUnitId: string | null;
        topic: string;
        isLanguage: boolean;
        recordedBy: string | null;
        recordedAt: string | null;
    };
    students: {
        id: number;
        nis: string;
        name: string;
        nickname: string | null;
        livesInDorm: boolean;
        status: string | null;
        note: string;
    }[];
    statuses: Option<string>[];
    units: Option<string>[];
};

export default function AttendanceEdit({
    session,
    students,
    statuses,
    units,
}: Props) {
    const suggestedUnit = useMemo(() => {
        if (session.unitId || !session.isLanguage) {
            return session.unitId;
        }

        // A class that has not marked any chapter yet starts at the first one.
        if (!session.lastUnitId) {
            return units[0]?.value ?? '';
        }

        const index = units.findIndex((u) => u.value === session.lastUnitId);

        return units[index + 1]?.value ?? session.lastUnitId;
    }, [session, units]);

    const isNew = students.every((student) => student.status === null);

    const form = useForm({
        attendance: Object.fromEntries(
            students.map((s) => [String(s.id), s.status ?? 'hadir']),
        ) as Record<string, string>,
        notes: Object.fromEntries(
            students.map((s) => [String(s.id), s.note]),
        ) as Record<string, string>,
        curriculum_unit_id: suggestedUnit,
        topic: session.topic,
    });

    const counts = useMemo(() => {
        const result: Record<string, number> = {};

        for (const status of Object.values(form.data.attendance)) {
            result[status] = (result[status] ?? 0) + 1;
        }

        return result;
    }, [form.data.attendance]);

    const setStatus = (id: number, status: string) =>
        form.setData('attendance', {
            ...form.data.attendance,
            [String(id)]: status,
        });

    const markAll = () =>
        form.setData(
            'attendance',
            Object.fromEntries(
                students.map((s) => [String(s.id), 'hadir']),
            ) as Record<string, string>,
        );

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.put(update.url(session.id), { preserveScroll: true });
    };

    return (
        <>
            <Head title={`Absen ${session.classroom}`} />
            <form
                onSubmit={submit}
                className="flex flex-1 flex-col gap-4 p-4 pb-0 md:p-6 md:pb-0"
            >
                <div className="space-y-1">
                    <Link
                        href={attendanceIndex({
                            query: { tanggal: session.dateValue },
                        })}
                        className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-3" aria-hidden />
                        Sesi {session.date}
                    </Link>
                    <h1 className="text-xl font-semibold tracking-tight">
                        Absen {session.classroom} · {session.time}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {session.typeLabel}
                        {session.batch && ` · ${session.batch}`}
                        {session.teacher && ` · ${session.teacher}`}
                    </p>
                    {session.recordedAt && (
                        <p className="text-xs text-muted-foreground">
                            Terakhir disimpan {session.recordedAt}
                            {session.recordedBy &&
                                ` oleh ${session.recordedBy}`}
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 rounded-xl border bg-card p-4 sm:grid-cols-2">
                    {session.isLanguage && (
                        <Field
                            label="Bab yang diajarkan"
                            htmlFor="curriculum_unit_id"
                            error={form.errors.curriculum_unit_id}
                            hint="Dipakai untuk progres bab kelas."
                        >
                            <NativeSelect
                                id="curriculum_unit_id"
                                options={units}
                                placeholder="— Tanpa bab —"
                                value={form.data.curriculum_unit_id}
                                onChange={(event) =>
                                    form.setData(
                                        'curriculum_unit_id',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                    )}
                    <Field
                        label="Topik / catatan sesi"
                        htmlFor="topic"
                        error={form.errors.topic}
                        className={session.isLanguage ? '' : 'sm:col-span-2'}
                    >
                        <Input
                            id="topic"
                            value={form.data.topic}
                            maxLength={255}
                            onChange={(event) =>
                                form.setData('topic', event.target.value)
                            }
                        />
                    </Field>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex flex-wrap gap-1.5">
                        {statuses.map((status) => (
                            <Pill
                                key={status.value}
                                tone={
                                    counts[status.value]
                                        ? attendanceTone[status.value]
                                        : 'neutral'
                                }
                            >
                                {attendanceShort[status.value]} · {status.label}{' '}
                                {counts[status.value] ?? 0}
                            </Pill>
                        ))}
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={markAll}
                    >
                        <CheckCheck aria-hidden />
                        Semua hadir
                    </Button>
                </div>

                {isNew && students.length > 0 && (
                    <p className="rounded-lg border border-dashed px-3 py-2 text-xs text-muted-foreground">
                        Belum diabsen. Semua siswa sudah diisi <b>Hadir</b>;
                        cukup ubah yang terlambat, izin, sakit, atau alpa, lalu
                        simpan.
                    </p>
                )}
                <InputError message={form.errors.attendance} />

                {students.length === 0 ? (
                    <EmptyState>
                        Tidak ada siswa aktif untuk sesi ini.
                    </EmptyState>
                ) : (
                    <ol className="divide-y rounded-xl border bg-card">
                        {students.map((student, index) => {
                            const status =
                                form.data.attendance[String(student.id)];

                            return (
                                <li
                                    key={student.id}
                                    className="grid grid-cols-1 gap-2 px-3 py-2.5 sm:grid-cols-[1fr_auto] sm:items-center"
                                >
                                    <div className="flex min-w-0 items-baseline gap-2">
                                        <span className="w-6 shrink-0 text-right text-xs text-muted-foreground tabular-nums">
                                            {index + 1}
                                        </span>
                                        <div className="min-w-0">
                                            <div className="truncate font-medium">
                                                {student.name}
                                                {student.livesInDorm &&
                                                    session.classroomId && (
                                                        <BedDouble
                                                            className="ml-1.5 inline size-3.5 text-muted-foreground"
                                                            aria-label="Penghuni asrama"
                                                        />
                                                    )}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {student.nis}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="grid gap-1.5 pl-8 sm:w-96 sm:pl-0">
                                        <AttendanceToggle
                                            name={student.name}
                                            value={status}
                                            statuses={statuses}
                                            onChange={(value) =>
                                                setStatus(student.id, value)
                                            }
                                        />
                                        {status !== 'hadir' && (
                                            <Input
                                                aria-label={`Keterangan ${student.name}`}
                                                placeholder="Keterangan (opsional)"
                                                className="h-8"
                                                maxLength={255}
                                                value={
                                                    form.data.notes[
                                                        String(student.id)
                                                    ] ?? ''
                                                }
                                                onChange={(event) =>
                                                    form.setData('notes', {
                                                        ...form.data.notes,
                                                        [String(student.id)]:
                                                            event.target.value,
                                                    })
                                                }
                                            />
                                        )}
                                    </div>
                                </li>
                            );
                        })}
                    </ol>
                )}

                <div className="sticky bottom-0 z-20 -mx-4 mt-auto border-t bg-background/95 px-4 py-3 backdrop-blur md:-mx-6 md:px-6">
                    <div className="flex items-center justify-between gap-3">
                        <span className="text-sm text-muted-foreground">
                            {(counts.hadir ?? 0) + (counts.terlambat ?? 0)} dari{' '}
                            {students.length} hadir
                        </span>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing || students.length === 0}
                        >
                            Simpan absensi
                        </Button>
                    </div>
                </div>
            </form>
        </>
    );
}

AttendanceEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Absensi', href: attendanceIndex() },
        {
            title: `${props.session.classroom} · ${props.session.time}`,
            href: edit(props.session.id),
        },
    ],
});
