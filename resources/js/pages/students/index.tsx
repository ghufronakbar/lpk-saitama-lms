import { Head, Link, router } from '@inertiajs/react';
import { BedDouble, FileSpreadsheet, Plus, Repeat, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { LifecycleBadge, Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    create as createStudent,
    importMethod as importStudents,
    index as studentsIndex,
    show as showStudent,
} from '@/routes/students';
import type { Option, Paginated } from '@/types';

type StudentRow = {
    id: number;
    nis: string;
    name: string;
    gender: 'L' | 'P';
    age: number | null;
    education: string | null;
    batch: string | null;
    classroom: string | null;
    isRepeat: boolean;
    livesInDorm: boolean;
    status: string;
    statusLabel: string;
};

type Filters = {
    search?: string | null;
    batch?: number | string | null;
    status?: string | null;
};

type Props = {
    students: Paginated<StudentRow>;
    filters: Filters;
    batches: Option<number>[];
    statuses: Option<string>[];
    canManage: boolean;
};

const ALL = 'semua';

export default function StudentsIndex({
    students,
    filters,
    batches,
    statuses,
    canManage,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const firstRender = useRef(true);

    const apply = (next: Filters) => {
        const query = { ...filters, ...next };

        router.get(
            studentsIndex.url({
                query: Object.fromEntries(
                    Object.entries(query).filter(
                        ([, value]) =>
                            value !== null && value !== '' && value !== ALL,
                    ),
                ),
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => apply({ search }), 350);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Data siswa" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Data siswa"
                    description="Satu profil per siswa dari pendaftaran sampai alumni. Siswa mengulang tetap memakai NIS lama."
                    action={
                        canManage && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <Link href={importStudents()}>
                                        <FileSpreadsheet aria-hidden />
                                        Impor Excel/CSV
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link href={createStudent()}>
                                        <Plus aria-hidden />
                                        Siswa baru
                                    </Link>
                                </Button>
                            </div>
                        )
                    }
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nama atau NIS"
                            className="pl-8"
                            aria-label="Cari nama atau NIS"
                        />
                    </div>
                    <Select
                        value={filters.batch ? String(filters.batch) : ALL}
                        onValueChange={(value) => apply({ batch: value })}
                    >
                        <SelectTrigger className="w-44" aria-label="Angkatan">
                            <SelectValue placeholder="Semua angkatan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Semua angkatan</SelectItem>
                            {batches.map((batch) => (
                                <SelectItem
                                    key={batch.value}
                                    value={String(batch.value)}
                                >
                                    {batch.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={filters.status ?? ALL}
                        onValueChange={(value) => apply({ status: value })}
                    >
                        <SelectTrigger className="w-52" aria-label="Status">
                            <SelectValue placeholder="Semua status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Semua status</SelectItem>
                            {statuses.map((status) => (
                                <SelectItem
                                    key={status.value}
                                    value={status.value}
                                >
                                    {status.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <span className="ml-auto text-sm text-muted-foreground">
                        {students.total} siswa
                    </span>
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    {students.data.length === 0 ? (
                        <EmptyState>Tidak ada siswa yang cocok.</EmptyState>
                    ) : (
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
                                        Angkatan / kelas
                                    </th>
                                    <th className="px-4 py-2.5 text-right font-medium">
                                        Usia
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Pendidikan
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {students.data.map((student) => (
                                    <tr
                                        key={student.id}
                                        className="hover:bg-muted/50"
                                    >
                                        <td className="px-4 py-2.5 font-mono text-xs tabular-nums">
                                            {student.nis}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            <Link
                                                href={showStudent(student.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {student.name}
                                            </Link>
                                            <div className="mt-0.5 flex gap-1">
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
                                            </div>
                                        </td>
                                        <td className="px-4 py-2.5 whitespace-nowrap">
                                            {student.batch ?? '—'}
                                            {student.classroom && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · {student.classroom}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 text-right tabular-nums">
                                            {student.age ?? '—'}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            {student.education ?? '—'}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            <LifecycleBadge
                                                status={student.status}
                                                label={student.statusLabel}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {students.last_page > 1 && (
                    <nav
                        className="flex items-center justify-between gap-2 text-sm"
                        aria-label="Halaman"
                    >
                        <span className="text-muted-foreground">
                            {students.from}–{students.to} dari {students.total}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!students.prev_page_url}
                                asChild={!!students.prev_page_url}
                            >
                                {students.prev_page_url ? (
                                    <Link
                                        href={students.prev_page_url}
                                        preserveScroll
                                    >
                                        Sebelumnya
                                    </Link>
                                ) : (
                                    <span>Sebelumnya</span>
                                )}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!students.next_page_url}
                                asChild={!!students.next_page_url}
                            >
                                {students.next_page_url ? (
                                    <Link
                                        href={students.next_page_url}
                                        preserveScroll
                                    >
                                        Berikutnya
                                    </Link>
                                ) : (
                                    <span>Berikutnya</span>
                                )}
                            </Button>
                        </div>
                    </nav>
                )}
            </div>
        </>
    );
}

StudentsIndex.layout = {
    breadcrumbs: [{ title: 'Data siswa', href: studentsIndex() }],
};
