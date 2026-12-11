import { Head, Link } from '@inertiajs/react';
import {
    CalendarCheck,
    ChevronRight,
    FileText,
    GraduationCap,
    Layers,
    NotebookPen,
    Plane,
    ShieldAlert,
    Sparkles,
    Timer,
    Users,
} from 'lucide-react';
import { ExamAction } from '@/components/lms/exam-action';
import type { StudentExamState } from '@/components/lms/exam-action';
import { percent, ScorePill } from '@/components/lms/format';
import { Meter } from '@/components/lms/meter';
import { IndicatorPill, ITEM_TEXT, ItemIcon } from '@/components/lms/readiness';
import type { Indicator, ItemStatus } from '@/components/lms/readiness';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { TaskList } from '@/components/lms/task-list';
import type { Task } from '@/components/lms/task-list';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { result as attemptResult } from '@/routes/attempts';
import {
    edit as takeAttendance,
    index as attendanceIndex,
} from '@/routes/attendance';
import { show as showBatch } from '@/routes/batches';
import {
    index as disciplineIndex,
    show as disciplineShow,
} from '@/routes/discipline';
import { index as examsIndex } from '@/routes/exams';
import { index as journeyIndex } from '@/routes/journey';
import {
    index as readinessIndex,
    show as readinessShow,
} from '@/routes/readiness';
import { show as showReport } from '@/routes/report-cards';
import { index as scheduleIndex } from '@/routes/schedule';
import { index as selectionIndex } from '@/routes/selection';
import { index as studentsIndex, show as showStudent } from '@/routes/students';

type BatchSummary = {
    id: number;
    name: string;
    status: string;
    startsOn: string;
    activeCount: number;
    classroomsCount: number;
    week: number;
    totalWeeks: number;
};

type AttentionRow = {
    id: number;
    name: string;
    nis: string;
    batch: string | null;
    classroom: string | null;
    points: number;
    attendanceRate: number | null;
    lowPoints: boolean;
    lowAttendance: boolean;
    reasons: string[];
};

type SessionRow = {
    id: number;
    time: string;
    type: string;
    isFmd: boolean;
    fitnessHref: string | null;
    classroom: string;
    batch: string | null;
    unit: string | null;
    teacher: string | null;
    attendanceCount: number;
    status: string;
};

type ManagementProps = {
    view: 'management';
    today: string;
    stats: {
        activeStudents: number;
        runningBatches: number;
        attendanceRate: number | null;
        ready: number;
        recommended: number;
        inSelection: number;
        inJapan: number;
        alumni: number;
    };
    tasks: Task[];
    lifecycle: { status: string; label: string; total: number }[];
    batches: BatchSummary[];
    funnel: {
        batch: string;
        batchId: number;
        steps: { key: string; label: string; total: number; pending: number }[];
    } | null;
    attention: AttentionRow[];
};

type ClassroomSummary = {
    id: number;
    name: string;
    batch: string;
    week: number;
    totalWeeks: number;
    students: number;
    attendanceRate: number | null;
    links: { recap: string; readiness: string; fitness: string };
};

type TeacherProps = {
    view: 'teacher';
    today: string;
    sessionsToday: SessionRow[];
    tasks: Task[];
    classrooms: ClassroomSummary[];
    attention: AttentionRow[];
    homeroom: string[];
};

type DormProps = {
    view: 'dorm';
    today: string;
    stats: { residents: number; pendingWarnings: number };
    sessionsToday: SessionRow[];
    recentRecords: {
        id: number;
        studentId: number;
        student: string;
        nis: string;
        rule: string;
        points: number;
        date: string;
    }[];
    attention: AttentionRow[];
};

type StudentProps = {
    view: 'student';
    today: string;
    profile: {
        id: number;
        name: string;
        nis: string;
        status: string;
        batch: string | null;
        classroom: string | null;
        points: number;
        startPoints: number;
        sp1: number | null;
        attendanceRate: number | null;
    } | null;
    exams?: {
        id: number;
        title: string;
        kindLabel: string;
        state: StudentExamState;
        runningAttemptId: number | null;
        closesAt: string | null;
        opensAt: string | null;
        attemptsLeft: number;
    }[];
    readiness?: {
        overall: Indicator;
        items: {
            key: string;
            label: string;
            status: ItemStatus;
            value: string;
            target: string;
        }[];
    };
    report?: { id: number; label: string } | null;
    attempts?: {
        id: number;
        title: string;
        score: number | null;
        passed: boolean | null;
        date: string | null;
    }[];
    sessionsToday?: SessionRow[];
};

type Props = ManagementProps | TeacherProps | DormProps | StudentProps;

export default function Dashboard(props: Props) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                {props.view === 'management' && <Management {...props} />}
                {props.view === 'teacher' && <Teacher {...props} />}
                {props.view === 'dorm' && <Dorm {...props} />}
                {props.view === 'student' && <StudentHome {...props} />}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};

function Management({
    today,
    stats,
    tasks,
    lifecycle,
    batches,
    funnel,
    attention,
}: ManagementProps) {
    const maxLifecycle = Math.max(1, ...lifecycle.map((row) => row.total));

    return (
        <>
            <PageHeader
                title="Ringkasan LPK"
                description={`${today}. Yang menunggu tindakan, kondisi angkatan, dan hasil seleksi.`}
            />
            <SampleNotice />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Siswa dalam pelatihan"
                    value={stats.activeStudents}
                    hint={`${stats.runningBatches} angkatan berjalan`}
                    icon={Users}
                    href={studentsIndex().url}
                />
                <StatCard
                    label="Kehadiran 7 hari terakhir"
                    value={percent(stats.attendanceRate)}
                    hint="Hadir + terlambat dari semua sesi"
                    icon={CalendarCheck}
                    href={attendanceIndex().url}
                />
                <StatCard
                    label="Siap seleksi (indikator hijau)"
                    value={stats.ready}
                    hint={`${stats.recommended} direkomendasikan · ${stats.inSelection} sedang seleksi`}
                    icon={Sparkles}
                    href={readinessIndex().url}
                />
                <StatCard
                    label="Di Jepang / alumni"
                    value={`${stats.inJapan} / ${stats.alumni}`}
                    hint="Dilacak sampai alumni"
                    icon={Plane}
                    href={journeyIndex().url}
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <SectionCard
                    title="Perlu tindakan"
                    description="Diurutkan dari yang menunggu keputusan pimpinan"
                    className="lg:col-span-2"
                >
                    <TaskList tasks={tasks} />
                </SectionCard>

                <SectionCard
                    title="Hasil seleksi"
                    description={
                        funnel
                            ? `${funnel.batch}, dari masuk kelas sampai berangkat`
                            : 'Belum ada angkatan yang selesai'
                    }
                >
                    {funnel ? (
                        <>
                            <Funnel steps={funnel.steps} />
                            <Link
                                href={selectionIndex({
                                    query: { angkatan: funnel.batchId },
                                })}
                                className="mt-4 inline-flex items-center gap-1 text-sm font-medium hover:underline"
                            >
                                Corong lengkap 8 tahap
                                <ChevronRight className="size-4" aria-hidden />
                            </Link>
                        </>
                    ) : (
                        <EmptyState>Belum ada data.</EmptyState>
                    )}
                </SectionCard>
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <SectionCard
                    title="Angkatan berjalan"
                    description="Minggu ke berapa dari program"
                    className="lg:col-span-2"
                >
                    <BatchList batches={batches} />
                </SectionCard>

                <SectionCard
                    title="Status siswa"
                    description="Seluruh siswa di sistem, per tahap"
                >
                    <div className="space-y-3">
                        {lifecycle.map((row) => (
                            <Meter
                                key={row.status}
                                label={row.label}
                                value={row.total}
                                max={maxLifecycle}
                            />
                        ))}
                    </div>
                </SectionCard>
            </div>

            <SectionCard
                title="Perlu perhatian"
                description="Poin disiplin di ambang SP atau kehadiran 14 hari di bawah batas"
            >
                <AttentionTable rows={attention} />
            </SectionCard>
        </>
    );
}

function Teacher({
    today,
    sessionsToday,
    tasks,
    classrooms,
    attention,
    homeroom,
}: TeacherProps) {
    return (
        <>
            <PageHeader
                title="Kelas hari ini"
                description={`${today}${homeroom.length > 0 ? ` · Wali kelas ${homeroom.join(', ')}` : ''}`}
            />
            <SampleNotice />

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <SectionCard
                    title="Jadwal hari ini"
                    description="Absen dan tandai bab yang diajarkan per sesi"
                >
                    <SessionList sessions={sessionsToday} canTakeAttendance />
                </SectionCard>
                <SectionCard
                    title="Perlu tindakan"
                    description="Absensi, nilai, dan rapor kelas Anda"
                >
                    <TaskList tasks={tasks} />
                </SectionCard>
            </div>

            <SectionCard
                title="Kelas yang diampu"
                description="Wali kelas atau mengajar dalam 4 minggu terakhir"
            >
                <ClassroomList classrooms={classrooms} />
            </SectionCard>

            <SectionCard
                title="Siswa yang perlu perhatian"
                description="Di kelas yang Anda ampu. Untuk dibahas dengan wali kelas dan pembimbing asrama."
            >
                <AttentionTable rows={attention} />
            </SectionCard>
        </>
    );
}

function Dorm({
    today,
    stats,
    sessionsToday,
    recentRecords,
    attention,
}: DormProps) {
    return (
        <>
            <PageHeader
                title="Asrama"
                description={`${today}. Penghuni, kegiatan malam, dan catatan disiplin.`}
                action={
                    <Button asChild>
                        <Link href={disciplineIndex()}>
                            <NotebookPen aria-hidden />
                            Catat poin
                        </Link>
                    </Button>
                }
            />
            <SampleNotice />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <StatCard
                    label="Penghuni asrama aktif"
                    value={stats.residents}
                    icon={Users}
                />
                <StatCard
                    label="SP menunggu persetujuan"
                    value={stats.pendingWarnings}
                    hint="Lihat daftar SP"
                    icon={ShieldAlert}
                    href={disciplineIndex({ query: { tab: 'sp' } }).url}
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <SectionCard
                    title="Kegiatan asrama hari ini"
                    description="Jam jisshūjikan masih sementara (K-030)"
                >
                    <SessionList sessions={sessionsToday} canTakeAttendance />
                </SectionCard>
                <SectionCard title="Catatan disiplin terbaru">
                    {recentRecords.length === 0 ? (
                        <EmptyState>Belum ada catatan.</EmptyState>
                    ) : (
                        <ul className="divide-y text-sm">
                            {recentRecords.map((record) => (
                                <li
                                    key={record.id}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <div className="min-w-0">
                                        <Link
                                            href={disciplineShow(
                                                record.studentId,
                                            )}
                                            className="block truncate font-medium hover:underline"
                                        >
                                            {record.student}
                                        </Link>
                                        <div className="truncate text-xs text-muted-foreground">
                                            {record.date} · {record.rule}
                                        </div>
                                    </div>
                                    <PointsDelta points={record.points} />
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>
            </div>

            <SectionCard title="Penghuni yang perlu perhatian">
                <AttentionTable rows={attention} />
            </SectionCard>
        </>
    );
}

function StudentHome({
    today,
    profile,
    exams = [],
    readiness,
    report,
    attempts = [],
    sessionsToday = [],
}: StudentProps) {
    if (!profile) {
        return (
            <EmptyState>
                Akun ini belum terhubung ke data siswa. Hubungi admin.
            </EmptyState>
        );
    }

    return (
        <>
            <PageHeader
                title={`Halo, ${profile.name.split(' ')[0]}`}
                description={`${today} · NIS ${profile.nis}${profile.batch ? ` · ${profile.batch}` : ''}${profile.classroom ? `, kelas ${profile.classroom}` : ''}`}
            />

            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                <StatCard
                    label="Status"
                    value={profile.status}
                    icon={GraduationCap}
                    className="col-span-2 sm:col-span-1"
                />
                <StatCard
                    label="Kehadiran 30 hari"
                    value={percent(profile.attendanceRate)}
                    icon={CalendarCheck}
                    href={scheduleIndex().url}
                />
                <StatCard
                    label="Poin disiplin"
                    value={profile.points}
                    hint={
                        profile.sp1 === null
                            ? `Mulai dari ${profile.startPoints}`
                            : `Mulai ${profile.startPoints}, jaga di atas ${profile.sp1}`
                    }
                    icon={ShieldAlert}
                    href={disciplineIndex().url}
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <SectionCard
                    title="Ujian untuk dikerjakan"
                    description="Ujian kelas Anda yang sedang atau akan dibuka"
                >
                    {exams.length === 0 ? (
                        <EmptyState>
                            Tidak ada ujian yang menunggu.{' '}
                            <Link
                                href={examsIndex()}
                                className="underline underline-offset-2"
                            >
                                Lihat semua ujian
                            </Link>
                        </EmptyState>
                    ) : (
                        <ul className="divide-y">
                            {exams.map((exam) => (
                                <li
                                    key={exam.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-2.5"
                                >
                                    <div className="min-w-0">
                                        <div className="text-sm font-medium">
                                            {exam.title}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {exam.kindLabel}
                                            {exam.closesAt &&
                                                ` · tutup ${exam.closesAt}`}
                                        </div>
                                    </div>
                                    <ExamAction exam={exam} size="sm" />
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <SectionCard title="Jadwal hari ini">
                    <SessionList sessions={sessionsToday} />
                </SectionCard>
            </div>

            {readiness && (
                <SectionCard
                    title="Progres menuju syarat seleksi"
                    description="Dihitung dari ambang rule set. Keputusan rekomendasi tetap dari guru."
                    action={<IndicatorPill indicator={readiness.overall} />}
                >
                    <ul className="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                        {readiness.items.map((item) => (
                            <li
                                key={item.key}
                                className="flex items-start gap-2.5 border-b py-2 text-sm last:border-b-0 sm:[&:nth-last-child(2)]:border-b-0"
                            >
                                <ItemIcon item={item} className="mt-0.5" />
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-baseline justify-between gap-2">
                                        <span className="font-medium">
                                            {item.label}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {ITEM_TEXT[item.status]}
                                        </span>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {item.value} · {item.target}
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                    <Link
                        href={readinessShow(profile.id)}
                        className="mt-3 inline-flex items-center gap-1 text-sm font-medium hover:underline"
                    >
                        Rincian kesiapan
                        <ChevronRight className="size-4" aria-hidden />
                    </Link>
                </SectionCard>
            )}

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <SectionCard title="Nilai ujian terakhir">
                    {attempts.length === 0 ? (
                        <EmptyState>Belum ada ujian.</EmptyState>
                    ) : (
                        <ul className="divide-y text-sm">
                            {attempts.map((attempt) => (
                                <li key={attempt.id}>
                                    <Link
                                        href={attemptResult(attempt.id)}
                                        className="flex items-center justify-between gap-3 py-2 hover:underline"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate">
                                                {attempt.title}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {attempt.date}
                                            </div>
                                        </div>
                                        <ScorePill
                                            score={attempt.score}
                                            passed={attempt.passed}
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <SectionCard title="Rapor bulanan">
                    {report ? (
                        <Link
                            href={showReport(report.id)}
                            className="flex items-center gap-3 rounded-md py-1 hover:underline"
                        >
                            <FileText
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                            <span className="flex-1 text-sm font-medium">
                                Rapor {report.label}
                            </span>
                            <ChevronRight
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                        </Link>
                    ) : (
                        <EmptyState>
                            Belum ada rapor yang difinalkan.
                        </EmptyState>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

function PointsDelta({ points }: { points: number }) {
    return (
        <Pill tone={points < 0 ? 'critical' : 'good'}>
            {points > 0 ? `+${points}` : points.toString().replace('-', '−')}{' '}
            poin
        </Pill>
    );
}

function BatchList({ batches }: { batches: BatchSummary[] }) {
    if (batches.length === 0) {
        return <EmptyState>Tidak ada angkatan berjalan.</EmptyState>;
    }

    return (
        <ul className="space-y-4">
            {batches.map((batch) => (
                <li key={batch.id}>
                    <Meter
                        value={batch.week}
                        max={batch.totalWeeks}
                        label={
                            <span className="flex items-center gap-2">
                                <Link
                                    href={showBatch(batch.id)}
                                    className="font-medium hover:underline"
                                >
                                    {batch.name}
                                </Link>
                                <span className="text-xs text-muted-foreground">
                                    {batch.activeCount} siswa ·{' '}
                                    {batch.classroomsCount} kelas
                                </span>
                            </span>
                        }
                        valueLabel={
                            batch.status === 'direncanakan'
                                ? `Mulai ${batch.startsOn}`
                                : `Minggu ${batch.week} dari ${batch.totalWeeks}`
                        }
                    />
                </li>
            ))}
        </ul>
    );
}

function ClassroomList({ classrooms }: { classrooms: ClassroomSummary[] }) {
    if (classrooms.length === 0) {
        return <EmptyState>Belum ada kelas yang Anda ampu.</EmptyState>;
    }

    return (
        <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {classrooms.map((classroom) => (
                <li
                    key={classroom.id}
                    className="flex flex-col gap-2 rounded-lg border p-3"
                >
                    <div className="flex items-baseline justify-between gap-2">
                        <span className="font-medium">
                            Kelas {classroom.name}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {classroom.week > 0
                                ? `Minggu ${classroom.week}/${classroom.totalWeeks}`
                                : 'Belum mulai'}
                        </span>
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {classroom.batch} · {classroom.students} siswa · hadir
                        14 hari {percent(classroom.attendanceRate)}
                    </div>
                    <div className="flex flex-wrap gap-1.5 text-xs">
                        <ClassLink href={classroom.links.recap}>
                            Rekap absen
                        </ClassLink>
                        <ClassLink href={classroom.links.fitness}>
                            Kebugaran
                        </ClassLink>
                        <ClassLink href={classroom.links.readiness}>
                            Kesiapan
                        </ClassLink>
                    </div>
                </li>
            ))}
        </ul>
    );
}

function ClassLink({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className="rounded-md border px-2 py-1 font-medium hover:bg-accent"
        >
            {children}
        </Link>
    );
}

function Funnel({
    steps,
}: {
    steps: { key: string; label: string; total: number; pending: number }[];
}) {
    const first = Math.max(1, steps[0]?.total ?? 1);

    return (
        <ol className="space-y-3">
            {steps.map((step) => (
                <li key={step.key}>
                    <Meter
                        value={step.total}
                        max={first}
                        label={step.label}
                        valueLabel={`${step.total} (${Math.round((step.total / first) * 100)}%)`}
                    />
                    {step.key === 'berangkat' && step.pending > 0 && (
                        <div className="mt-1 text-xs text-muted-foreground">
                            {step.pending} sudah lolos, dalam persiapan
                            berangkat
                        </div>
                    )}
                </li>
            ))}
        </ol>
    );
}

function AttentionTable({ rows }: { rows: AttentionRow[] }) {
    if (rows.length === 0) {
        return <EmptyState>Semua siswa dalam batas aman.</EmptyState>;
    }

    return (
        <div className="-mx-4 overflow-x-auto">
            <table className="w-full text-sm">
                <thead className="text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="px-4 py-2 font-medium">Siswa</th>
                        <th className="px-4 py-2 font-medium">Kelas</th>
                        <th className="px-4 py-2 text-right font-medium">
                            Poin disiplin
                        </th>
                        <th className="px-4 py-2 text-right font-medium">
                            Hadir 14 hari
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row) => (
                        <tr
                            key={row.id}
                            className="hover:bg-muted/50"
                            title={row.reasons.join(', ')}
                        >
                            <td className="px-4 py-2">
                                <Link
                                    href={showStudent(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.name}
                                </Link>
                                <div className="text-xs text-muted-foreground">
                                    {row.nis}
                                </div>
                            </td>
                            <td className="px-4 py-2 whitespace-nowrap">
                                {row.classroom ?? '—'}
                                <div className="text-xs text-muted-foreground">
                                    {row.batch}
                                </div>
                            </td>
                            <td className="px-4 py-2 text-right tabular-nums">
                                {row.lowPoints ? (
                                    <Pill tone="critical">
                                        {row.points} · ambang SP
                                    </Pill>
                                ) : (
                                    row.points
                                )}
                            </td>
                            <td className="px-4 py-2 text-right tabular-nums">
                                {row.lowAttendance ? (
                                    <Pill tone="warning">
                                        {percent(row.attendanceRate)} · di bawah
                                        batas
                                    </Pill>
                                ) : (
                                    percent(row.attendanceRate)
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function SessionList({
    sessions,
    canTakeAttendance = false,
}: {
    sessions: SessionRow[];
    canTakeAttendance?: boolean;
}) {
    if (sessions.length === 0) {
        return <EmptyState>Tidak ada sesi terjadwal hari ini.</EmptyState>;
    }

    return (
        <ul className="divide-y text-sm">
            {sessions.map((session) => (
                <li
                    key={session.id}
                    className="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-x-3 gap-y-1.5 py-2.5 sm:flex sm:items-center sm:gap-4"
                >
                    <div className="pt-0.5 text-muted-foreground tabular-nums sm:w-24 sm:shrink-0 sm:pt-0">
                        {session.time}
                    </div>
                    <div className="min-w-0 sm:flex-1">
                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span className="font-medium">{session.type}</span>
                            {session.isFmd && <Pill tone="info">FMD</Pill>}
                            <Pill>
                                <Layers className="size-3" aria-hidden />
                                {session.classroom}
                            </Pill>
                        </div>
                        <div className="truncate text-xs text-muted-foreground">
                            {[session.unit, session.teacher]
                                .filter(Boolean)
                                .join(' · ') || session.batch}
                        </div>
                    </div>
                    <div className="col-span-2 flex items-center justify-end gap-2 text-xs text-muted-foreground sm:col-span-1 sm:shrink-0">
                        {session.status === 'selesai'
                            ? `${session.attendanceCount} absen`
                            : session.status === 'batal'
                              ? 'Libur'
                              : 'Terjadwal'}
                        {canTakeAttendance && session.fitnessHref && (
                            <Link
                                href={session.fitnessHref}
                                className="inline-flex items-center gap-1 rounded-md border px-2 py-1 font-medium text-foreground hover:bg-accent"
                            >
                                <Timer className="size-3" aria-hidden />
                                Input tes
                            </Link>
                        )}
                        {canTakeAttendance && session.status !== 'batal' && (
                            <Link
                                href={takeAttendance(session.id)}
                                className="rounded-md border px-2 py-1 font-medium text-foreground hover:bg-accent"
                            >
                                {session.attendanceCount > 0 ? 'Ubah' : 'Absen'}
                            </Link>
                        )}
                    </div>
                </li>
            ))}
        </ul>
    );
}
