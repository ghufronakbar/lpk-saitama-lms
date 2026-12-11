import { Head, Link } from '@inertiajs/react';
import {
    BedDouble,
    CalendarDays,
    CalendarPlus,
    Pencil,
    Plus,
    Repeat,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import ClassroomController from '@/actions/App/Http/Controllers/ClassroomController';
import { BatchFields, ClassroomFields } from '@/components/lms/batch-forms';
import type {
    BatchFormValues,
    ClassroomFormValues,
} from '@/components/lms/batch-forms';
import { FormDialog } from '@/components/lms/form';
import { GenerateSessionsDialog } from '@/components/lms/schedule-dialogs';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    destroy as destroyBatch,
    index as batchesIndex,
    show as batchesShow,
    update as updateBatch,
} from '@/routes/batches';
import { index as scheduleIndex } from '@/routes/schedule';
import { show as showStudent } from '@/routes/students';
import type { Option } from '@/types';

type Classroom = {
    id: number;
    name: string;
    shift: string;
    teacher: string | null;
    template: string | null;
    capacity: number | null;
    isActive: boolean;
    studentsCount: number;
    sessionsTotal: number;
    sessionsUpcoming: number;
    lastSessionOn: string | null;
    form: ClassroomFormValues;
};

type Props = {
    batch: {
        id: number;
        name: string;
        number: number;
        program: string;
        status: string;
        statusLabel: string;
        registrationOpensOn: string | null;
        startsOn: string;
        plannedEndOn: string | null;
        notes: string | null;
        form: BatchFormValues;
    };
    classrooms: Classroom[];
    students: {
        id: number;
        nis: string;
        name: string;
        gender: string;
        isMinor: boolean;
        livesInDorm: boolean;
        classroom: string | null;
        enrollmentStatus: string;
        isRepeat: boolean;
        statusLabel: string;
    }[];
    canManage: boolean;
    options: {
        programs: Option<string>[];
        statuses: Option<string>[];
        shifts: Option<string>[];
        teachers: Option<string>[];
        templates: Option<string>[];
    };
};

const statusTone: Record<string, Tone> = {
    berjalan: 'info',
    direncanakan: 'neutral',
    selesai: 'good',
};

export default function BatchShow({
    batch,
    classrooms,
    students,
    canManage,
    options,
}: Props) {
    const active = students.filter((s) => s.enrollmentStatus === 'aktif');
    const minors = students.filter((s) => s.isMinor).length;
    const nextClassName = `${batch.number}-${String.fromCharCode(65 + classrooms.length)}`;

    return (
        <>
            <Head title={batch.name} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={batch.name}
                    description={
                        <>
                            {batch.program} · {batch.startsOn} –{' '}
                            {batch.plannedEndOn ?? '?'}
                            {batch.registrationOpensOn &&
                                ` · pendaftaran dibuka ${batch.registrationOpensOn}`}
                        </>
                    }
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <Pill tone={statusTone[batch.status] ?? 'neutral'}>
                                {batch.statusLabel}
                            </Pill>
                            {canManage && (
                                <>
                                    <FormDialog
                                        title={`Ubah ${batch.name}`}
                                        form={updateBatch.form(batch.id)}
                                        wide
                                        trigger={
                                            <Button variant="outline">
                                                <Pencil aria-hidden />
                                                Ubah
                                            </Button>
                                        }
                                    >
                                        {({ errors }) => (
                                            <BatchFields
                                                values={batch.form}
                                                errors={errors}
                                                programs={options.programs}
                                                statuses={options.statuses}
                                            />
                                        )}
                                    </FormDialog>
                                    {students.length === 0 && (
                                        <FormDialog
                                            title={`Hapus ${batch.name}?`}
                                            description="Angkatan, kelas, dan sesinya ikut terhapus. Hanya bisa selama belum ada siswa."
                                            form={destroyBatch.form(batch.id)}
                                            submitLabel="Hapus"
                                            destructive
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Hapus angkatan"
                                                >
                                                    <Trash2 aria-hidden />
                                                </Button>
                                            }
                                        />
                                    )}
                                </>
                            )}
                        </div>
                    }
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Siswa aktif"
                        value={active.length}
                        hint={`${students.length} terdaftar di angkatan ini`}
                    />
                    <StatCard
                        label="Kelas"
                        value={classrooms.length}
                        hint={classrooms.map((c) => c.name).join(', ') || '—'}
                    />
                    <StatCard
                        label="Mengulang"
                        value={students.filter((s) => s.isRepeat).length}
                        hint="Siswa dari angkatan sebelumnya"
                    />
                    <StatCard
                        label="Di bawah 18 tahun"
                        value={minors}
                        hint="Wajib persetujuan wali (K-042)"
                    />
                </div>

                {batch.notes && (
                    <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm">
                        {batch.notes}
                    </p>
                )}

                <SectionCard
                    title="Kelas"
                    description="Template jadwal kelas menentukan slot sesinya. Untuk kelas pagi/siang, salin template lalu ubah slotnya."
                    action={
                        canManage && (
                            <FormDialog
                                title="Tambah kelas"
                                form={ClassroomController.store.form(batch.id)}
                                submitLabel="Tambah kelas"
                                wide
                                trigger={
                                    <Button size="sm">
                                        <Plus aria-hidden />
                                        Kelas
                                    </Button>
                                }
                            >
                                {({ errors }) => (
                                    <ClassroomFields
                                        values={{ name: nextClassName }}
                                        errors={errors}
                                        shifts={options.shifts}
                                        teachers={options.teachers}
                                        templates={options.templates}
                                        isNew
                                    />
                                )}
                            </FormDialog>
                        )
                    }
                >
                    {classrooms.length === 0 ? (
                        <EmptyState>
                            Belum ada kelas.{' '}
                            {canManage &&
                                'Tambah kelas untuk mulai menjadwalkan sesi.'}
                        </EmptyState>
                    ) : (
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                            {classrooms.map((classroom) => (
                                <ClassroomCard
                                    key={classroom.id}
                                    classroom={classroom}
                                    canManage={canManage}
                                    options={options}
                                />
                            ))}
                        </div>
                    )}
                </SectionCard>

                <SectionCard
                    title="Siswa"
                    description="Urut NIS. Klik nama untuk profil lengkap."
                    contentClassName="p-0"
                >
                    {students.length === 0 ? (
                        <EmptyState>
                            Belum ada siswa di angkatan ini.
                        </EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2.5 font-medium">
                                            NIS
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Nama
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Kelas
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {students.map((student) => (
                                        <tr key={student.id}>
                                            <td className="px-4 py-2 font-mono text-xs tabular-nums">
                                                {student.nis}
                                            </td>
                                            <td className="px-4 py-2">
                                                <Link
                                                    href={showStudent(
                                                        student.id,
                                                    )}
                                                    className="font-medium hover:underline"
                                                >
                                                    {student.name}
                                                </Link>
                                                <span className="ml-2 inline-flex gap-1 align-middle">
                                                    {student.isMinor && (
                                                        <Pill tone="warning">
                                                            <ShieldAlert
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                            &lt; 18
                                                        </Pill>
                                                    )}
                                                    {student.livesInDorm && (
                                                        <Pill>
                                                            <BedDouble
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                            Asrama
                                                        </Pill>
                                                    )}
                                                    {student.isRepeat && (
                                                        <Pill tone="warning">
                                                            <Repeat
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                            Mengulang
                                                        </Pill>
                                                    )}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2">
                                                {student.classroom ?? '—'}
                                            </td>
                                            <td className="px-4 py-2 text-muted-foreground">
                                                {student.enrollmentStatus ===
                                                'aktif'
                                                    ? student.statusLabel
                                                    : `${student.statusLabel} (${student.enrollmentStatus})`}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

BatchShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Program & angkatan', href: batchesIndex() },
        { title: props.batch.name, href: batchesShow(props.batch.id) },
    ],
});

function ClassroomCard({
    classroom,
    canManage,
    options,
}: {
    classroom: Classroom;
    canManage: boolean;
    options: Props['options'];
}) {
    return (
        <div className="flex flex-col gap-3 rounded-lg border p-3">
            <div className="flex items-start justify-between gap-2">
                <div>
                    <div className="font-semibold">Kelas {classroom.name}</div>
                    <div className="text-xs text-muted-foreground">
                        {classroom.shift} ·{' '}
                        {classroom.teacher ?? 'wali kelas belum ada'}
                    </div>
                </div>
                {!classroom.isActive && <Pill>Nonaktif</Pill>}
            </div>
            <dl className="grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                <dt className="text-muted-foreground">Siswa aktif</dt>
                <dd className="text-right tabular-nums">
                    {classroom.studentsCount}
                    {classroom.capacity ? ` / ${classroom.capacity}` : ''}
                </dd>
                <dt className="text-muted-foreground">Template</dt>
                <dd className="truncate text-right">
                    {classroom.template ?? '—'}
                </dd>
                <dt className="text-muted-foreground">Sesi mendatang</dt>
                <dd className="text-right tabular-nums">
                    {classroom.sessionsUpcoming}
                </dd>
                <dt className="text-muted-foreground">Terjadwal sampai</dt>
                <dd className="text-right">{classroom.lastSessionOn ?? '—'}</dd>
            </dl>
            <div className="mt-auto flex flex-wrap gap-1.5">
                <Button asChild variant="outline" size="sm">
                    <Link
                        href={scheduleIndex({
                            query: { kelas: classroom.id },
                        })}
                    >
                        <CalendarDays aria-hidden />
                        Jadwal
                    </Link>
                </Button>
                {canManage && (
                    <>
                        <GenerateSessionsDialog
                            classrooms={[
                                {
                                    value: String(classroom.id),
                                    label: classroom.name,
                                },
                            ]}
                            selected={[String(classroom.id)]}
                            trigger={
                                <Button variant="outline" size="sm">
                                    <CalendarPlus aria-hidden />
                                    Buat sesi
                                </Button>
                            }
                        />
                        <FormDialog
                            title={`Ubah kelas ${classroom.name}`}
                            form={ClassroomController.update.form(classroom.id)}
                            wide
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    aria-label={`Ubah kelas ${classroom.name}`}
                                >
                                    <Pencil aria-hidden />
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <ClassroomFields
                                    values={classroom.form}
                                    errors={errors}
                                    shifts={options.shifts}
                                    teachers={options.teachers}
                                    templates={options.templates}
                                    isNew={false}
                                />
                            )}
                        </FormDialog>
                        {classroom.studentsCount === 0 && (
                            <FormDialog
                                title={`Hapus kelas ${classroom.name}?`}
                                description="Sesi kelas yang belum punya absensi ikut terhapus."
                                form={ClassroomController.destroy.form(
                                    classroom.id,
                                )}
                                submitLabel="Hapus"
                                destructive
                                trigger={
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Hapus kelas ${classroom.name}`}
                                    >
                                        <Trash2 aria-hidden />
                                    </Button>
                                }
                            />
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
