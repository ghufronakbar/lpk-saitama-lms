import { Head, Link, router } from '@inertiajs/react';
import {
    BarChart3,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    User,
} from 'lucide-react';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { edit, index as attendanceIndex, recap } from '@/routes/attendance';
import type { Option } from '@/types';

type Row = {
    id: number;
    time: string;
    type: string;
    typeLabel: string;
    classroom: string;
    batch: string | null;
    unit: string | null;
    topic: string | null;
    teacher: string | null;
    isMine: boolean;
    status: string;
    recorded: number;
    expected: number;
};

type Props = {
    date: {
        value: string;
        label: string;
        previous: string;
        next: string;
        isToday: boolean;
    };
    sessions: Row[];
    classrooms: Option<string>[];
    canRecapDorm: boolean;
};

export default function AttendanceIndex({
    date,
    sessions,
    classrooms,
    canRecapDorm,
}: Props) {
    const go = (tanggal?: string) =>
        router.get(
            attendanceIndex.url({ query: { tanggal } }),
            {},
            { preserveScroll: true },
        );
    const open = sessions.filter((s) => s.status !== 'batal');
    const done = open.filter((s) => s.recorded > 0).length;

    return (
        <>
            <Head title="Absensi" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Absensi"
                    description="Guru mengabsen per sesi (K-033). Jam belajar dihitung otomatis dari absensi (K-006)."
                    action={
                        <Button asChild variant="outline">
                            <Link href={recap()}>
                                <BarChart3 aria-hidden />
                                Rekap kehadiran
                            </Link>
                        </Button>
                    }
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Hari sebelumnya"
                        onClick={() => go(date.previous)}
                    >
                        <ChevronLeft aria-hidden />
                    </Button>
                    <Input
                        type="date"
                        aria-label="Tanggal"
                        className="w-auto"
                        value={date.value}
                        onChange={(event) => go(event.target.value)}
                    />
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Hari berikutnya"
                        onClick={() => go(date.next)}
                    >
                        <ChevronRight aria-hidden />
                    </Button>
                    {!date.isToday && (
                        <Button variant="ghost" size="sm" onClick={() => go()}>
                            Hari ini
                        </Button>
                    )}
                    <span className="text-sm font-medium">{date.label}</span>
                    {open.length > 0 && (
                        <span className="ml-auto text-xs text-muted-foreground">
                            {done} dari {open.length} sesi sudah diabsen
                        </span>
                    )}
                </div>

                {sessions.length === 0 ? (
                    <EmptyState>Tidak ada sesi pada tanggal ini.</EmptyState>
                ) : (
                    <ul className="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                        {sessions.map((session) => (
                            <SessionItem key={session.id} session={session} />
                        ))}
                    </ul>
                )}

                {(classrooms.length > 0 || canRecapDorm) && (
                    <div className="flex flex-wrap items-center gap-1.5 text-sm">
                        <span className="text-muted-foreground">Rekap:</span>
                        {classrooms.map((classroom) => (
                            <Button
                                key={classroom.value}
                                asChild
                                variant="ghost"
                                size="sm"
                            >
                                <Link
                                    href={recap({
                                        query: { kelas: classroom.value },
                                    })}
                                >
                                    {classroom.label}
                                </Link>
                            </Button>
                        ))}
                        {canRecapDorm && (
                            <Button asChild variant="ghost" size="sm">
                                <Link
                                    href={recap({ query: { kelas: 'asrama' } })}
                                >
                                    Asrama
                                </Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

AttendanceIndex.layout = {
    breadcrumbs: [{ title: 'Absensi', href: attendanceIndex() }],
};

function SessionItem({ session }: { session: Row }) {
    const cancelled = session.status === 'batal';
    const complete =
        session.recorded > 0 && session.recorded >= session.expected;

    return (
        <li
            className={cn(
                'flex flex-col gap-2 rounded-xl border bg-card p-3',
                session.isMine && 'ring-1 ring-sky-300 dark:ring-sky-800',
                cancelled && 'border-dashed opacity-60',
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <div>
                    <div className="font-semibold">
                        {session.classroom}{' '}
                        <span className="font-normal text-muted-foreground tabular-nums">
                            · {session.time}
                        </span>
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {session.typeLabel}
                        {session.batch && ` · ${session.batch}`}
                    </div>
                </div>
                {cancelled ? (
                    <Pill>Libur</Pill>
                ) : complete ? (
                    <Pill tone="good">Sudah diabsen</Pill>
                ) : session.recorded > 0 ? (
                    <Pill tone="warning">
                        {session.recorded}/{session.expected}
                    </Pill>
                ) : (
                    <Pill tone="neutral">Belum</Pill>
                )}
            </div>
            <div className="text-sm">
                {session.unit ?? session.topic ?? '—'}
            </div>
            <div className="mt-auto flex items-center justify-between gap-2">
                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                    <User className="size-3" aria-hidden />
                    {session.teacher ?? 'Belum ditentukan'}
                    {session.isMine && ' (Anda)'}
                </span>
                {!cancelled && (
                    <Button
                        asChild
                        size="sm"
                        variant={session.recorded > 0 ? 'outline' : 'default'}
                    >
                        <Link href={edit(session.id)}>
                            <ClipboardCheck aria-hidden />
                            {session.recorded > 0 ? 'Ubah' : 'Absen'}{' '}
                            <span className="text-xs opacity-80">
                                ({session.expected} siswa)
                            </span>
                        </Link>
                    </Button>
                )}
            </div>
        </li>
    );
}
