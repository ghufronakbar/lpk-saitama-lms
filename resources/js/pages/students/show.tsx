import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    BedDouble,
    KeyRound,
    Pencil,
    Repeat,
    ScrollText,
    ShieldCheck,
} from 'lucide-react';
import { FormDialog } from '@/components/lms/form';
import { formatSeconds, percent, ScorePill } from '@/components/lms/format';
import {
    EmptyState,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { Sparkline } from '@/components/lms/sparkline';
import {
    ConsentsCard,
    CredentialsDialog,
    DocumentsCard,
    GuardiansCard,
    StatusDialog,
} from '@/components/lms/student-records';
import type {
    Consent,
    DocumentRow,
    Guardian,
    MedicalRow,
    RecordOptions,
} from '@/components/lms/student-records';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import type { Tone } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { show as disciplineShow } from '@/routes/discipline';
import { show as fitnessShow } from '@/routes/fitness';
import {
    edit as editStudent,
    index as studentsIndex,
    resetPassword,
    show as showStudent,
} from '@/routes/students';

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        nickname: string | null;
        gender: string;
        birth: string;
        age: number | null;
        isMinor: boolean;
        phone: string | null;
        address: string;
        education: string;
        livesInDorm: boolean;
        status: string;
        statusLabel: string;
        targetLevel: string | null;
        joinedOn: string | null;
        height: number | null;
        weight: number | null;
        points: number;
        account: { isActive: boolean; lastLogin: string | null } | null;
        needsGuardianConsent: boolean;
    };
    attendance: {
        rate30: number | null;
        rateAll: number | null;
        hours: number;
        counts: Record<string, number>;
    };
    consents: Consent[];
    guardians: Guardian[];
    enrollments: {
        id: number;
        batch: string;
        classroom: string | null;
        status: string;
        isRepeat: boolean;
        enrolledOn: string;
        endReason: string | null;
    }[];
    statusLogs: {
        id: number;
        from: string | null;
        to: string;
        reason: string | null;
        by: string | null;
        at: string;
    }[];
    documents: DocumentRow[];
    medical: MedicalRow[];
    fitness: Record<string, { date: string; value: number }[]>;
    targets: {
        run: number | null;
        pushUp: number | null;
        sitUp: number | null;
        sp1: number | null;
        start: number;
    };
    discipline: { id: number; rule: string; points: number; date: string }[];
    attempts: {
        id: number;
        title: string;
        score: number | null;
        passed: boolean | null;
        date: string | null;
    }[];
    selections: {
        id: number;
        round: string;
        status: string;
        failedStage: string | null;
        stages: { stage: string; result: string; date: string | null }[];
    }[];
    milestones: {
        id: number;
        type: string;
        date: string | null;
        details: Record<string, string> | null;
    }[];
    certificates: {
        id: number;
        test: string;
        level: string;
        score: number | null;
    }[];
    canManage: boolean;
    auditHref: string | null;
    options: RecordOptions | null;
};

const resultTone: Record<string, Tone> = {
    lolos: 'good',
    gugur: 'critical',
    menunggu: 'neutral',
    berjalan: 'info',
    tindak_lanjut: 'warning',
};

const humanize = (value: string) =>
    value.replaceAll('_', ' ').replace(/^\w/, (char) => char.toUpperCase());

const levelLabel = (level: string) =>
    level.replace('JFT_', 'JFT-Basic ').replace('JLPT_', 'JLPT ');

const testLabel: Record<string, string> = {
    jft_basic: 'JFT-Basic',
    jlpt: 'JLPT',
};

export default function StudentShow(props: Props) {
    const { auth } = usePage().props;
    const {
        student,
        guardians,
        enrollments,
        statusLogs,
        documents,
        medical,
        fitness,
        targets,
        discipline,
        attempts,
        selections,
        milestones,
        certificates,
        consents,
        attendance,
        options,
    } = props;

    const pointsTone: Tone =
        targets.sp1 !== null && student.points <= targets.sp1
            ? 'critical'
            : 'good';

    return (
        <>
            <Head title={student.name} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div>
                    <Button variant="ghost" size="sm" asChild className="-ml-2">
                        <Link href={studentsIndex()}>
                            <ArrowLeft /> Data siswa
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {student.name}
                            {student.nickname && (
                                <span className="ml-2 text-base font-normal text-muted-foreground">
                                    ({student.nickname})
                                </span>
                            )}
                        </h1>
                        <div className="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground">
                            <span className="font-mono">NIS {student.nis}</span>
                            <LifecycleBadge
                                status={student.status}
                                label={student.statusLabel}
                            />
                            {student.livesInDorm && (
                                <Pill>
                                    <BedDouble className="size-3" aria-hidden />
                                    Asrama
                                </Pill>
                            )}
                            {student.isMinor && (
                                <Pill
                                    tone={
                                        student.needsGuardianConsent
                                            ? 'warning'
                                            : 'neutral'
                                    }
                                >
                                    <ShieldCheck
                                        className="size-3"
                                        aria-hidden
                                    />
                                    {student.needsGuardianConsent
                                        ? 'Di bawah 18 — perlu persetujuan wali'
                                        : 'Di bawah 18 — wali sudah setuju'}
                                </Pill>
                            )}
                            {student.account && !student.account.isActive && (
                                <Pill tone="critical">Akun nonaktif</Pill>
                            )}
                            {student.targetLevel && (
                                <Pill tone="info">
                                    Target {levelLabel(student.targetLevel)}
                                </Pill>
                            )}
                        </div>
                    </div>
                    <div className="flex flex-wrap items-start gap-3">
                        {props.auditHref && (
                            <Button asChild variant="ghost">
                                <Link href={props.auditHref}>
                                    <ScrollText aria-hidden />
                                    Log akses
                                </Link>
                            </Button>
                        )}
                        {options && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <Link href={editStudent(student.id)}>
                                        <Pencil aria-hidden />
                                        Ubah data
                                    </Link>
                                </Button>
                                <StatusDialog
                                    studentId={student.id}
                                    current={student.status}
                                    options={options}
                                />
                                <FormDialog
                                    title="Buat password baru?"
                                    description="Password lama tidak bisa dipakai lagi. Password baru ditampilkan sekali."
                                    form={resetPassword.form(student.id)}
                                    submitLabel="Buat password baru"
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Reset password"
                                            title="Reset password"
                                        >
                                            <KeyRound aria-hidden />
                                        </Button>
                                    }
                                />
                            </div>
                        )}
                        <div className="text-right">
                            <div className="text-xs text-muted-foreground">
                                Poin disiplin
                            </div>
                            <Pill tone={pointsTone} className="text-base">
                                {student.points}
                            </Pill>
                        </div>
                    </div>
                </div>
                <CredentialsDialog />

                <SampleNotice />

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <SectionCard title="Profil">
                        <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                            <Field
                                label="Jenis kelamin"
                                value={student.gender}
                            />
                            <Field
                                label="Lahir"
                                value={`${student.birth}${student.age !== null ? ` (${student.age} th)` : ''}`}
                            />
                            <Field
                                label="Pendidikan"
                                value={student.education}
                            />
                            <Field label="Domisili" value={student.address} />
                            <Field label="No. HP" value={student.phone} />
                            <Field
                                label="Tinggi / berat"
                                value={
                                    student.height
                                        ? `${student.height} cm / ${student.weight} kg`
                                        : null
                                }
                            />
                            <Field label="Masuk LPK" value={student.joinedOn} />
                            <Field
                                label="Login terakhir"
                                value={
                                    student.account
                                        ? (student.account.lastLogin ??
                                          'Belum pernah')
                                        : 'Tanpa akun'
                                }
                            />
                        </dl>
                        <div className="mt-3 grid grid-cols-3 gap-2 border-t pt-3 text-center">
                            <div>
                                <div className="text-lg font-semibold tabular-nums">
                                    {percent(attendance.rate30)}
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Hadir 30 hari
                                </div>
                            </div>
                            <div>
                                <div className="text-lg font-semibold tabular-nums">
                                    {attendance.counts.alpa ?? 0}
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Alpa
                                </div>
                            </div>
                            <div>
                                <div className="text-lg font-semibold tabular-nums">
                                    {attendance.hours}
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Jam belajar (K-006)
                                </div>
                            </div>
                        </div>
                    </SectionCard>

                    <GuardiansCard
                        studentId={student.id}
                        guardians={guardians}
                        options={options}
                    />

                    <DocumentsCard
                        studentId={student.id}
                        documents={documents}
                        medical={medical}
                        options={options}
                    />
                </div>

                <ConsentsCard
                    studentId={student.id}
                    consents={consents}
                    isMinor={student.isMinor}
                    needsGuardianConsent={student.needsGuardianConsent}
                    guardians={guardians}
                    options={options}
                />

                <SectionCard
                    title="Kebugaran"
                    description="Tes Jumat (FMD). Garis putus-putus = syarat seleksi dari rule set aktif."
                    action={
                        auth.user?.role !== 'pembimbing_asrama' && (
                            <Link
                                href={fitnessShow(student.id)}
                                className="text-sm whitespace-nowrap text-primary hover:underline"
                            >
                                Grafik lengkap
                            </Link>
                        )
                    }
                >
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <Sparkline
                            label="Lari 2,4 km"
                            points={fitness.lari_2400m ?? []}
                            target={targets.run}
                            lowerIsBetter
                            format={formatSeconds}
                        />
                        <Sparkline
                            label="Push-up"
                            points={fitness.push_up ?? []}
                            target={targets.pushUp}
                            format={(value) => `${value}×`}
                        />
                        <Sparkline
                            label="Sit-up"
                            points={fitness.sit_up ?? []}
                            target={targets.sitUp}
                            format={(value) => `${value}×`}
                        />
                    </div>
                </SectionCard>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <SectionCard title="Ujian & tryout">
                        {attempts.length === 0 ? (
                            <EmptyState>Belum ada ujian.</EmptyState>
                        ) : (
                            <ul className="divide-y text-sm">
                                {attempts.map((attempt) => (
                                    <li
                                        key={attempt.id}
                                        className="flex items-center justify-between gap-3 py-2"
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
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>

                    <SectionCard
                        title="Disiplin"
                        description={`Mulai ${targets.start} poin.${targets.sp1 !== null ? ` SP1 di ${targets.sp1} poin.` : ''}`}
                        action={
                            <Link
                                href={disciplineShow(student.id)}
                                className="text-sm whitespace-nowrap text-primary hover:underline"
                            >
                                Riwayat poin
                            </Link>
                        }
                    >
                        {discipline.length === 0 ? (
                            <EmptyState>Belum ada catatan.</EmptyState>
                        ) : (
                            <ul className="divide-y text-sm">
                                {discipline.map((record) => (
                                    <li
                                        key={record.id}
                                        className="flex items-center justify-between gap-3 py-2"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate">
                                                {record.rule}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {record.date}
                                            </div>
                                        </div>
                                        <Pill
                                            tone={
                                                record.points < 0
                                                    ? 'critical'
                                                    : 'good'
                                            }
                                        >
                                            {record.points > 0
                                                ? `+${record.points}`
                                                : record.points}
                                        </Pill>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>
                </div>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <SectionCard title="Seleksi IM Japan">
                        {selections.length === 0 ? (
                            <EmptyState>Belum ikut seleksi resmi.</EmptyState>
                        ) : (
                            <div className="space-y-4">
                                {selections.map((selection) => (
                                    <div
                                        key={selection.id}
                                        className="space-y-2"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                            <span className="font-medium">
                                                {selection.round}
                                            </span>
                                            <Pill
                                                tone={
                                                    resultTone[
                                                        selection.status
                                                    ] ?? 'neutral'
                                                }
                                            >
                                                {humanize(selection.status)}
                                                {selection.failedStage &&
                                                    ` di ${selection.failedStage}`}
                                            </Pill>
                                        </div>
                                        <ol className="flex flex-wrap gap-1.5">
                                            {selection.stages.map((stage) => (
                                                <li key={stage.stage}>
                                                    <Pill
                                                        tone={
                                                            resultTone[
                                                                stage.result
                                                            ] ?? 'neutral'
                                                        }
                                                    >
                                                        {stage.stage}
                                                        {stage.date &&
                                                            ` · ${stage.date}`}
                                                    </Pill>
                                                </li>
                                            ))}
                                        </ol>
                                    </div>
                                ))}
                            </div>
                        )}
                        {certificates.length > 0 && (
                            <div className="mt-4 border-t pt-3">
                                <div className="mb-1.5 text-xs text-muted-foreground">
                                    Sertifikat bahasa
                                </div>
                                <div className="flex flex-wrap gap-1.5">
                                    {certificates.map((certificate) => (
                                        <Pill key={certificate.id} tone="good">
                                            {testLabel[certificate.test] ??
                                                certificate.test}{' '}
                                            {certificate.level}
                                            {certificate.score !== null &&
                                                ` · ${certificate.score}`}
                                        </Pill>
                                    ))}
                                </div>
                            </div>
                        )}
                    </SectionCard>

                    <SectionCard
                        title="Perjalanan"
                        description="Dari pelatihan pemerintah sampai alumni (K-004)"
                    >
                        {milestones.length === 0 ? (
                            <EmptyState>
                                Belum ada tahapan setelah lolos.
                            </EmptyState>
                        ) : (
                            <ol className="relative space-y-3 border-l pl-4 text-sm">
                                {milestones.map((milestone) => (
                                    <li key={milestone.id} className="relative">
                                        <span className="absolute top-1.5 -left-[21.5px] size-2.5 rounded-full border-2 border-card bg-sky-600 dark:bg-sky-400" />
                                        <div className="font-medium">
                                            {milestone.type}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {[
                                                milestone.date,
                                                ...Object.values(
                                                    milestone.details ?? {},
                                                ),
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </SectionCard>
                </div>

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <SectionCard title="Riwayat angkatan">
                        <ul className="divide-y text-sm">
                            {enrollments.map((enrollment) => (
                                <li
                                    key={enrollment.id}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <div>
                                        <div className="flex items-center gap-2 font-medium">
                                            {enrollment.batch}
                                            {enrollment.classroom &&
                                                ` · ${enrollment.classroom}`}
                                            {enrollment.isRepeat && (
                                                <Pill tone="warning">
                                                    <Repeat
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    Mengulang
                                                </Pill>
                                            )}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            Masuk {enrollment.enrolledOn}
                                            {enrollment.endReason &&
                                                ` · ${enrollment.endReason}`}
                                        </div>
                                    </div>
                                    <Pill>{humanize(enrollment.status)}</Pill>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>

                    <SectionCard
                        title="Riwayat status"
                        description="Setiap perubahan status tercatat beserta alasannya"
                    >
                        <ul className="divide-y text-sm">
                            {statusLogs.map((log) => (
                                <li key={log.id} className="py-2">
                                    <div>
                                        {log.from ? `${log.from} → ` : ''}
                                        <span className="font-medium">
                                            {log.to}
                                        </span>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {[log.at, log.reason, log.by]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </SectionCard>
                </div>
            </div>
        </>
    );
}

StudentShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Data siswa', href: studentsIndex() },
        { title: props.student.name, href: showStudent(props.student.id) },
    ],
});

function Field({
    label,
    value,
}: {
    label: string;
    value: React.ReactNode | null | undefined;
}) {
    return (
        <>
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{value || '—'}</dd>
        </>
    );
}
