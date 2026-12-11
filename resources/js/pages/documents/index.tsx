import { Head, Link, router } from '@inertiajs/react';
import { Check, Circle, CircleDot, ShieldAlert, X } from 'lucide-react';
import { NativeSelect } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { StatCard } from '@/components/lms/stat-card';
import { Pill } from '@/components/lms/status-badge';
import { medicalTone } from '@/components/lms/student-records';
import { cn } from '@/lib/utils';
import { index as documentsIndex } from '@/routes/documents';
import { show as showStudent } from '@/routes/students';
import type { Option } from '@/types';

type Row = {
    id: number;
    nis: string;
    name: string;
    status: string;
    isStudying: boolean;
    isMinor: boolean;
    hasGuardianConsent: boolean;
    documents: Record<string, string>;
    verified: number;
    medical: {
        type: string;
        result: string;
        resultLabel: string;
        date: string;
    } | null;
};

type Props = {
    filters: { angkatan: string; kurang: boolean };
    batches: Option<string>[];
    types: Option<string>[];
    students: Row[];
    summary: {
        students: number;
        complete: number;
        minorsWithoutConsent: number;
        medicalFollowUp: number;
    };
};

const abbreviations: Record<string, string> = {
    ktp: 'KTP',
    kk: 'KK',
    akta_lahir: 'Akta',
    ijazah: 'Ijazah',
    ak1: 'AK1',
    akun_siapkerja: 'SIAPkerja',
    izin_orang_tua: 'Izin OT',
    surat_pernyataan: 'Pernyataan',
    pas_foto: 'Foto',
    skck: 'SKCK',
    paspor: 'Paspor',
};

function StatusIcon({ status }: { status: string }) {
    switch (status) {
        case 'terverifikasi':
            return (
                <Check
                    className="mx-auto size-4 text-emerald-600 dark:text-emerald-400"
                    aria-label="Terverifikasi"
                />
            );
        case 'ada':
            return (
                <CircleDot
                    className="mx-auto size-4 text-sky-600 dark:text-sky-400"
                    aria-label="Ada, belum dicek"
                />
            );
        case 'ditolak':
            return (
                <X
                    className="mx-auto size-4 text-rose-600 dark:text-rose-400"
                    aria-label="Ditolak"
                />
            );
        default:
            return (
                <Circle
                    className="mx-auto size-3.5 text-muted-foreground/40"
                    aria-label="Belum ada"
                />
            );
    }
}

export default function DocumentsIndex({
    filters,
    batches,
    types,
    students,
    summary,
}: Props) {
    const apply = (next: Partial<Props['filters']>) =>
        router.get(
            documentsIndex.url({
                query: {
                    angkatan: next.angkatan ?? filters.angkatan,
                    kurang: (next.kurang ?? filters.kurang) ? 1 : undefined,
                },
            }),
            {},
            { preserveScroll: true, preserveState: true },
        );

    return (
        <>
            <Head title="Dokumen & MCU" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Dokumen & MCU"
                    description="Checklist dokumen seleksi (K-041) dan status kesehatan tanpa hasil lab (K-040). Klik nama siswa untuk mengubah status atau mengunggah berkas."
                />
                <SampleNotice />

                <div className="flex flex-wrap items-center gap-3">
                    <NativeSelect
                        aria-label="Angkatan"
                        className="w-auto min-w-44"
                        options={batches}
                        value={filters.angkatan}
                        onChange={(event) =>
                            apply({ angkatan: event.target.value })
                        }
                    />
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="size-4 accent-primary"
                            checked={filters.kurang}
                            onChange={(event) =>
                                apply({ kurang: event.target.checked })
                            }
                        />
                        Hanya yang belum lengkap
                    </label>
                    <span className="ml-auto flex flex-wrap gap-3 text-xs text-muted-foreground">
                        <span className="flex items-center gap-1">
                            <Check className="size-3.5 text-emerald-600" />
                            Terverifikasi
                        </span>
                        <span className="flex items-center gap-1">
                            <CircleDot className="size-3.5 text-sky-600" />
                            Ada
                        </span>
                        <span className="flex items-center gap-1">
                            <X className="size-3.5 text-rose-600" />
                            Ditolak
                        </span>
                        <span className="flex items-center gap-1">
                            <Circle className="size-3 text-muted-foreground/40" />
                            Belum
                        </span>
                    </span>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Siswa" value={summary.students} />
                    <StatCard
                        label="Dokumen lengkap"
                        value={summary.complete}
                        hint={`Semua ${types.length} dokumen terverifikasi`}
                    />
                    <StatCard
                        label="< 18 tahun tanpa persetujuan"
                        value={summary.minorsWithoutConsent}
                        hint="Akun login belum aktif (K-042)"
                    />
                    <StatCard
                        label="Kesehatan perlu tindak lanjut"
                        value={summary.medicalFollowUp}
                        hint="Hasil pemeriksaan terakhir"
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    {students.length === 0 ? (
                        <EmptyState>Tidak ada siswa.</EmptyState>
                    ) : (
                        <table className="w-full text-sm">
                            <thead className="border-b text-xs text-muted-foreground">
                                <tr>
                                    <th className="sticky left-0 z-10 bg-card px-4 py-2.5 text-left font-medium">
                                        Siswa
                                    </th>
                                    {types.map((type) => (
                                        <th
                                            key={type.value}
                                            className="px-1.5 py-2.5 text-center font-medium whitespace-nowrap"
                                            title={type.label}
                                        >
                                            {abbreviations[type.value] ??
                                                type.label}
                                        </th>
                                    ))}
                                    <th className="px-3 py-2.5 text-right font-medium">
                                        Lengkap
                                    </th>
                                    <th className="px-4 py-2.5 text-left font-medium">
                                        Kesehatan
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {students.map((student) => (
                                    <tr
                                        key={student.id}
                                        className={cn(
                                            !student.isStudying &&
                                                'text-muted-foreground',
                                        )}
                                    >
                                        <td className="sticky left-0 z-10 bg-card px-4 py-2">
                                            <Link
                                                href={showStudent(student.id)}
                                                className="font-medium whitespace-nowrap hover:underline"
                                            >
                                                {student.name}
                                            </Link>
                                            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                <span className="font-mono">
                                                    {student.nis}
                                                </span>
                                                {student.isMinor &&
                                                    !student.hasGuardianConsent && (
                                                        <span className="flex items-center gap-0.5 text-amber-700 dark:text-amber-400">
                                                            <ShieldAlert
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                            wali belum setuju
                                                        </span>
                                                    )}
                                                {!student.isStudying && (
                                                    <span>
                                                        · {student.status}
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        {types.map((type) => (
                                            <td
                                                key={type.value}
                                                className="px-1.5 py-2 text-center"
                                            >
                                                <StatusIcon
                                                    status={
                                                        student.documents[
                                                            type.value
                                                        ]
                                                    }
                                                />
                                            </td>
                                        ))}
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {student.verified}/{types.length}
                                        </td>
                                        <td className="px-4 py-2 whitespace-nowrap">
                                            {student.medical ? (
                                                <span className="flex items-center gap-1.5">
                                                    <Pill
                                                        tone={
                                                            medicalTone[
                                                                student.medical
                                                                    .result
                                                            ] ?? 'neutral'
                                                        }
                                                    >
                                                        {
                                                            student.medical
                                                                .resultLabel
                                                        }
                                                    </Pill>
                                                    <span className="text-xs text-muted-foreground">
                                                        {student.medical.type},{' '}
                                                        {student.medical.date}
                                                    </span>
                                                </span>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">
                                                    Belum diperiksa
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </>
    );
}

DocumentsIndex.layout = {
    breadcrumbs: [{ title: 'Dokumen & MCU', href: documentsIndex() }],
};
