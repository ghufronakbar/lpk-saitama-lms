import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarOff,
    CalendarPlus,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    LayoutTemplate,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import { GenerateSessionsDialog } from '@/components/lms/schedule-dialogs';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { edit as takeAttendance } from '@/routes/attendance';
import { index as templatesIndex } from '@/routes/schedule-templates';
import { index as scheduleIndex } from '@/routes/schedule';
import {
    cancelDay,
    destroy as destroySession,
    store as storeSession,
    update as updateSession,
} from '@/routes/sessions';
import type { Option } from '@/types';

type SessionForm = {
    session_date: string;
    starts_at: string;
    ends_at: string;
    session_type: string;
    teacher_id: string;
    curriculum_unit_id: string;
    topic: string;
    notes: string;
    status: string;
};

type Session = {
    id: number;
    time: string;
    type: string;
    typeLabel: string;
    audience: string;
    topic: string | null;
    unit: string | null;
    teacher: string | null;
    status: string;
    notes: string | null;
    isTentative: boolean;
    attendanceCount: number;
    canManage: boolean;
    form: SessionForm | null;
};

type Day = {
    date: string;
    label: string;
    dateLabel: string;
    isToday: boolean;
    sessions: Session[];
};

type Options = {
    sessionTypes: Option<string>[];
    leads: Option<string>[];
    units: Option<string>[];
    classrooms: Option<string>[];
};

type Props = {
    week: {
        start: string;
        label: string;
        previous: string;
        next: string;
        isCurrent: boolean;
    };
    choices: Option<string>[];
    selected: string | null;
    classroom: {
        id: number;
        name: string;
        batch: string;
        batchId: number;
        shift: string;
        teacher: string | null;
        template: string | null;
        period: string;
    } | null;
    days: Day[];
    summary: { sessions: number; hours: number; cancelled: number };
    can: { manage: boolean; addSession: boolean };
    options: Options | null;
};

const sessionTone: Record<string, Tone> = {
    bahasa: 'info',
    kaiwa: 'info',
    fmd_matematika: 'warning',
    fmd_fisik: 'warning',
    fmd_wawancara: 'warning',
    jisshujikan: 'neutral',
    tryout: 'critical',
    lainnya: 'neutral',
};

export default function ScheduleIndex({
    week,
    choices,
    selected,
    classroom,
    days,
    summary,
    can,
    options,
}: Props) {
    const visit = (query: Record<string, string | undefined>) =>
        router.get(
            scheduleIndex.url({
                query: {
                    kelas: selected ?? undefined,
                    minggu: week.start,
                    ...query,
                },
            }),
            {},
            { preserveScroll: true, preserveState: true },
        );

    const target = selected ?? '';

    return (
        <>
            <Head title="Kelas & jadwal" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Kelas & jadwal"
                    description="Jadwal dibuat dari template slot yang bisa diubah (K-030). Hari libur cukup dibatalkan per tanggal; sesi tambahan seperti tryout bisa ditambah manual."
                    action={
                        <div className="flex flex-wrap gap-2">
                            {can.manage && (
                                <Button asChild variant="outline">
                                    <Link href={templatesIndex()}>
                                        <LayoutTemplate aria-hidden />
                                        Template jadwal
                                    </Link>
                                </Button>
                            )}
                            {can.manage && options && (
                                <GenerateSessionsDialog
                                    classrooms={options.classrooms}
                                    selected={
                                        classroom ? [String(classroom.id)] : []
                                    }
                                    from={
                                        week.isCurrent ? undefined : week.start
                                    }
                                    trigger={
                                        <Button variant="outline">
                                            <CalendarPlus aria-hidden />
                                            Buat sesi
                                        </Button>
                                    }
                                />
                            )}
                            {can.addSession && options && target && (
                                <FormDialog
                                    title="Sesi tambahan"
                                    description="Untuk sesi di luar template, mis. tryout, kelas pengganti, atau latihan wawancara."
                                    form={storeSession.form()}
                                    submitLabel="Tambah sesi"
                                    wide
                                    trigger={
                                        <Button>
                                            <Plus aria-hidden />
                                            Sesi
                                        </Button>
                                    }
                                >
                                    {({ errors }) => (
                                        <>
                                            <Field
                                                label="Untuk"
                                                htmlFor="target"
                                                error={errors.target}
                                            >
                                                <NativeSelect
                                                    {...inputProps(
                                                        'target',
                                                        errors,
                                                    )}
                                                    options={choices}
                                                    defaultValue={target}
                                                />
                                            </Field>
                                            <SessionFields
                                                values={{
                                                    session_date:
                                                        days.find(
                                                            (d) => d.isToday,
                                                        )?.date ?? week.start,
                                                    starts_at: '08:00',
                                                    ends_at: '10:00',
                                                    session_type:
                                                        target === 'asrama'
                                                            ? 'jisshujikan'
                                                            : 'tryout',
                                                }}
                                                errors={errors}
                                                options={options}
                                                withStatus={false}
                                            />
                                        </>
                                    )}
                                </FormDialog>
                            )}
                        </div>
                    }
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-2">
                    {choices.length > 1 ? (
                        <NativeSelect
                            aria-label="Pilih kelas"
                            className="w-auto min-w-44"
                            options={choices}
                            value={target}
                            onChange={(event) =>
                                visit({ kelas: event.target.value })
                            }
                        />
                    ) : (
                        choices[0] && (
                            <span className="text-sm font-medium">
                                {choices[0].label}
                            </span>
                        )
                    )}
                    <div className="flex items-center gap-1">
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Minggu sebelumnya"
                            onClick={() => visit({ minggu: week.previous })}
                        >
                            <ChevronLeft aria-hidden />
                        </Button>
                        <span className="min-w-40 text-center text-sm font-medium tabular-nums">
                            {week.label}
                        </span>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Minggu berikutnya"
                            onClick={() => visit({ minggu: week.next })}
                        >
                            <ChevronRight aria-hidden />
                        </Button>
                    </div>
                    {!week.isCurrent && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => visit({ minggu: undefined })}
                        >
                            Minggu ini
                        </Button>
                    )}
                    <span className="ml-auto text-xs text-muted-foreground">
                        {summary.sessions} sesi · {summary.hours} jam
                        {summary.cancelled > 0 &&
                            ` · ${summary.cancelled} dibatalkan`}
                    </span>
                </div>

                {classroom && (
                    <div className="flex flex-wrap gap-x-4 gap-y-1 rounded-lg border bg-muted/30 px-3 py-2 text-xs text-muted-foreground">
                        <span>
                            <span className="font-medium text-foreground">
                                {classroom.batch}
                            </span>{' '}
                            · {classroom.period}
                        </span>
                        <span>Shift: {classroom.shift}</span>
                        <span>Wali kelas: {classroom.teacher ?? '—'}</span>
                        <span>Template: {classroom.template ?? '—'}</span>
                    </div>
                )}

                {choices.length === 0 ? (
                    <EmptyState>Belum terdaftar di kelas mana pun.</EmptyState>
                ) : (
                    <div className="divide-y rounded-xl border bg-card">
                        {days.map((day) => (
                            <DayRow
                                key={day.date}
                                day={day}
                                target={target}
                                canManage={can.manage}
                                options={options}
                            />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ScheduleIndex.layout = {
    breadcrumbs: [{ title: 'Kelas & jadwal', href: scheduleIndex() }],
};

function DayRow({
    day,
    target,
    canManage,
    options,
}: {
    day: Day;
    target: string;
    canManage: boolean;
    options: Options | null;
}) {
    const open = day.sessions.filter((s) => s.status !== 'batal');
    const cancelled = day.sessions.length > 0 && open.length === 0;

    return (
        <div
            className={cn(
                'flex flex-col gap-2 p-3 sm:flex-row sm:gap-4',
                day.isToday && 'bg-sky-50/60 dark:bg-sky-950/30',
            )}
        >
            <div className="flex shrink-0 items-start justify-between gap-2 sm:w-32 sm:flex-col">
                <div>
                    <div className="text-sm font-semibold">{day.label}</div>
                    <div className="text-xs text-muted-foreground">
                        {day.dateLabel}
                        {day.isToday && ' · hari ini'}
                    </div>
                </div>
                {canManage && day.sessions.length > 0 && target && (
                    <FormDialog
                        title={
                            cancelled
                                ? `Jadwalkan lagi ${day.label}, ${day.dateLabel}?`
                                : `Liburkan ${day.label}, ${day.dateLabel}?`
                        }
                        description={
                            cancelled
                                ? 'Sesi yang dibatalkan pada tanggal ini dijadwalkan kembali.'
                                : 'Semua sesi pada tanggal ini dibatalkan. Sesi yang sudah punya absensi tidak diubah.'
                        }
                        form={cancelDay.form()}
                        submitLabel={cancelled ? 'Jadwalkan lagi' : 'Liburkan'}
                        destructive={!cancelled}
                        trigger={
                            <Button
                                variant="ghost"
                                size="sm"
                                className="h-7 px-2 text-xs text-muted-foreground"
                            >
                                <CalendarOff aria-hidden />
                                {cancelled ? 'Batal libur' : 'Libur'}
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="target"
                                    value={target}
                                />
                                <input
                                    type="hidden"
                                    name="date"
                                    value={day.date}
                                />
                                <input
                                    type="hidden"
                                    name="cancel"
                                    value={cancelled ? '0' : '1'}
                                />
                                {!cancelled && (
                                    <Field
                                        label="Keterangan"
                                        htmlFor="reason"
                                        error={errors.reason}
                                    >
                                        <Input
                                            {...inputProps('reason', errors)}
                                            placeholder="Mis. libur nasional"
                                        />
                                    </Field>
                                )}
                            </>
                        )}
                    </FormDialog>
                )}
            </div>
            <div className="grid flex-1 grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                {day.sessions.length === 0 ? (
                    <p className="py-1 text-sm text-muted-foreground">
                        Tidak ada sesi.
                    </p>
                ) : (
                    day.sessions.map((session) => (
                        <SessionCard
                            key={session.id}
                            session={session}
                            options={options}
                        />
                    ))
                )}
            </div>
        </div>
    );
}

function SessionCard({
    session,
    options,
}: {
    session: Session;
    options: Options | null;
}) {
    const isCancelled = session.status === 'batal';

    return (
        <div
            className={cn(
                'flex flex-col gap-1.5 rounded-lg border px-3 py-2',
                isCancelled && 'border-dashed opacity-60',
            )}
        >
            <div className="flex items-center justify-between gap-2">
                <span
                    className={cn(
                        'text-sm font-semibold tabular-nums',
                        isCancelled && 'line-through',
                    )}
                >
                    {session.time}
                </span>
                <div className="flex flex-wrap justify-end gap-1">
                    {session.isTentative && (
                        <Pill tone="warning">belum fix</Pill>
                    )}
                    {isCancelled ? (
                        <Pill>Libur</Pill>
                    ) : (
                        <Pill tone={sessionTone[session.type] ?? 'neutral'}>
                            {session.typeLabel}
                        </Pill>
                    )}
                </div>
            </div>
            <div className="text-sm">
                {session.unit ?? session.topic ?? '—'}
                {session.unit && session.topic && (
                    <span className="text-muted-foreground">
                        {' '}
                        · {session.topic}
                    </span>
                )}
            </div>
            <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                <span>
                    {session.teacher ?? 'Pengajar belum ditentukan'}
                    {isCancelled && session.notes && ` · ${session.notes}`}
                </span>
                {session.attendanceCount > 0 && (
                    <span className="text-emerald-700 dark:text-emerald-400">
                        {session.attendanceCount} absen
                    </span>
                )}
            </div>
            {session.canManage && !isCancelled && options && session.form && (
                <div className="flex gap-1 pt-0.5">
                    <Button asChild size="sm" variant="outline" className="h-7">
                        <Link href={takeAttendance(session.id)}>
                            <ClipboardCheck aria-hidden />
                            {session.attendanceCount > 0
                                ? 'Ubah absen'
                                : 'Absen'}
                        </Link>
                    </Button>
                    <FormDialog
                        title={`Ubah sesi ${session.time}`}
                        form={updateSession.form(session.id)}
                        wide
                        trigger={
                            <Button
                                size="sm"
                                variant="ghost"
                                className="h-7"
                                aria-label="Ubah sesi"
                            >
                                <Pencil aria-hidden />
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <SessionFields
                                values={session.form!}
                                errors={errors}
                                options={options}
                                withStatus
                            />
                        )}
                    </FormDialog>
                    {session.attendanceCount === 0 && (
                        <FormDialog
                            title="Hapus sesi ini?"
                            description={`${session.time} · ${session.typeLabel}. Untuk hari libur, pakai tombol Libur agar sesi tidak dibuat ulang.`}
                            form={destroySession.form(session.id)}
                            submitLabel="Hapus"
                            destructive
                            trigger={
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    className="h-7"
                                    aria-label="Hapus sesi"
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            }
                        />
                    )}
                </div>
            )}
        </div>
    );
}

function SessionFields({
    values,
    errors,
    options,
    withStatus,
}: {
    values: Partial<SessionForm>;
    errors: FormErrors;
    options: Options;
    withStatus: boolean;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Field
                label="Tanggal"
                htmlFor="session_date"
                error={errors.session_date}
            >
                <Input
                    {...inputProps('session_date', errors)}
                    type="date"
                    defaultValue={values.session_date}
                    required
                />
            </Field>
            <Field label="Mulai" htmlFor="starts_at" error={errors.starts_at}>
                <Input
                    {...inputProps('starts_at', errors)}
                    type="time"
                    defaultValue={values.starts_at}
                    required
                />
            </Field>
            <Field label="Selesai" htmlFor="ends_at" error={errors.ends_at}>
                <Input
                    {...inputProps('ends_at', errors)}
                    type="time"
                    defaultValue={values.ends_at}
                    required
                />
            </Field>
            <Field
                label="Jenis sesi"
                htmlFor="session_type"
                error={errors.session_type}
            >
                <NativeSelect
                    {...inputProps('session_type', errors)}
                    options={options.sessionTypes}
                    defaultValue={values.session_type}
                />
            </Field>
            <Field
                label="Pengajar"
                htmlFor="teacher_id"
                error={errors.teacher_id}
                className="sm:col-span-2"
            >
                <NativeSelect
                    {...inputProps('teacher_id', errors)}
                    options={options.leads}
                    placeholder="— Belum ditentukan —"
                    defaultValue={values.teacher_id ?? ''}
                />
            </Field>
            <Field
                label="Bab"
                htmlFor="curriculum_unit_id"
                error={errors.curriculum_unit_id}
                className="sm:col-span-2"
                hint="Bisa juga diisi saat absen."
            >
                <NativeSelect
                    {...inputProps('curriculum_unit_id', errors)}
                    options={options.units}
                    placeholder="— Tanpa bab —"
                    defaultValue={values.curriculum_unit_id ?? ''}
                />
            </Field>
            {withStatus && (
                <Field label="Status" htmlFor="status" error={errors.status}>
                    <NativeSelect
                        {...inputProps('status', errors)}
                        options={[
                            { value: 'terjadwal', label: 'Terjadwal' },
                            { value: 'selesai', label: 'Selesai' },
                            { value: 'batal', label: 'Batal / libur' },
                        ]}
                        defaultValue={values.status}
                    />
                </Field>
            )}
            <Field
                label="Topik"
                htmlFor="topic"
                error={errors.topic}
                className={withStatus ? 'sm:col-span-3' : 'sm:col-span-1'}
            >
                <Input
                    {...inputProps('topic', errors)}
                    defaultValue={values.topic}
                    maxLength={255}
                />
            </Field>
            <Field
                label="Catatan"
                htmlFor="notes"
                error={errors.notes}
                className="sm:col-span-3"
            >
                <Textarea
                    {...inputProps('notes', errors)}
                    defaultValue={values.notes}
                    rows={2}
                    maxLength={255}
                />
            </Field>
        </div>
    );
}
