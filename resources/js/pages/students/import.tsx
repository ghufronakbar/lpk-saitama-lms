import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    Printer,
    ShieldAlert,
} from 'lucide-react';
import { useState } from 'react';
import { Field, inputProps, NativeSelect } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    importMethod as importPage,
    index as studentsIndex,
} from '@/routes/students';
import { preview, store, template } from '@/routes/students/import';
import type { Option } from '@/types';

type Preview = {
    token: string;
    fileName: string;
    batch: string;
    classroom: string | null;
    rows: {
        line: number;
        name: string;
        gender: string;
        birthDate: string;
        education: string;
        dorm: boolean;
        guardian: string;
        isMinor: boolean;
    }[];
    errors: { line: number; name: string; messages: string[] }[];
};

type Imported = {
    batch: string;
    classroom: string | null;
    credentials: {
        nis: string;
        name: string;
        password: string;
        inactive: boolean;
    }[];
};

type Props = {
    defaults: { batch_id: string };
    options: {
        batches: Option<string>[];
        classrooms: (Option<string> & { batchId: number })[];
    };
    columns: { label: string; required: boolean }[];
    preview: Preview | null;
    maxRows: number;
};

export default function StudentImport({
    defaults,
    options,
    columns,
    preview: result,
    maxRows,
}: Props) {
    const flash = usePage().flash as { imported?: Imported } | undefined;
    const imported = flash?.imported;

    return (
        <>
            <Head title="Impor siswa" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Impor siswa"
                    description={`Dari Excel (.xlsx) atau CSV, maksimal ${maxRows} siswa sekali impor. NIS, akun login, checklist dokumen, dan wali utama dibuat otomatis.`}
                    action={
                        <Button asChild variant="outline">
                            <a href={template.url()}>
                                <Download aria-hidden />
                                Unduh templat
                            </a>
                        </Button>
                    }
                />

                {imported ? (
                    <ImportedSheet imported={imported} />
                ) : result ? (
                    <PreviewTable result={result} />
                ) : (
                    <UploadForm
                        defaults={defaults}
                        options={options}
                        columns={columns}
                    />
                )}
            </div>
        </>
    );
}

StudentImport.layout = {
    breadcrumbs: [
        { title: 'Data siswa', href: studentsIndex() },
        { title: 'Impor siswa', href: importPage() },
    ],
};

function UploadForm({
    defaults,
    options,
    columns,
}: Pick<Props, 'defaults' | 'options' | 'columns'>) {
    const [batchId, setBatchId] = useState(defaults.batch_id);
    const classrooms = options.classrooms.filter(
        (classroom) => String(classroom.batchId) === batchId,
    );

    return (
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <SectionCard title="1. Unggah berkas">
                <Form
                    {...preview.form()}
                    className="grid gap-4"
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Angkatan"
                                htmlFor="batch_id"
                                error={errors.batch_id}
                            >
                                <NativeSelect
                                    {...inputProps('batch_id', errors)}
                                    options={options.batches}
                                    placeholder="— Pilih angkatan —"
                                    value={batchId}
                                    onChange={(event) =>
                                        setBatchId(event.target.value)
                                    }
                                    required
                                />
                            </Field>
                            <Field
                                label="Kelas"
                                htmlFor="classroom_id"
                                error={errors.classroom_id}
                                hint="Semua siswa di berkas masuk ke kelas ini."
                            >
                                <NativeSelect
                                    key={batchId}
                                    {...inputProps('classroom_id', errors)}
                                    options={classrooms}
                                    placeholder="— Belum ditentukan —"
                                    defaultValue={classrooms[0]?.value ?? ''}
                                />
                            </Field>
                            <Field
                                label="Berkas (.xlsx atau .csv)"
                                htmlFor="file"
                                error={errors.file}
                            >
                                <Input
                                    {...inputProps('file', errors)}
                                    type="file"
                                    accept=".xlsx,.csv"
                                    required
                                />
                            </Field>
                            <Button
                                type="submit"
                                disabled={processing}
                                className="justify-self-start"
                            >
                                <FileSpreadsheet aria-hidden />
                                Periksa berkas
                            </Button>
                        </>
                    )}
                </Form>
            </SectionCard>
            <SectionCard
                title="Kolom yang dibaca"
                description="Judul kolom boleh beda huruf besar/kecil. Kolom bertanda * wajib."
            >
                <div className="flex flex-wrap gap-1.5">
                    {columns.map((column) => (
                        <Pill
                            key={column.label}
                            tone={column.required ? 'info' : 'neutral'}
                        >
                            {column.label}
                            {column.required && '*'}
                        </Pill>
                    ))}
                </div>
                <ul className="mt-3 list-disc space-y-1 pl-4 text-xs text-muted-foreground">
                    <li>
                        Tanggal lahir: <code>2007-12-31</code> atau{' '}
                        <code>31/12/2007</code>. Format tanggal Excel juga
                        dikenali.
                    </li>
                    <li>
                        Pendidikan: SMA, SMK teknik, SMK non-teknik, D3, S1.
                        Tulis jenis SMK karena batas usia seleksinya berbeda.
                    </li>
                    <li>
                        Siswa di bawah 18 tahun diimpor dengan akun nonaktif
                        sampai persetujuan wali dicatat (K-042).
                    </li>
                    <li>
                        Nama + tanggal lahir yang sudah terdaftar dilewati agar
                        tidak dobel.
                    </li>
                </ul>
            </SectionCard>
        </div>
    );
}

function PreviewTable({ result }: { result: Preview }) {
    const minors = result.rows.filter((row) => row.isMinor).length;

    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-4">
                <div className="space-y-1 text-sm">
                    <div className="font-medium">
                        {result.fileName} → {result.batch}
                        {result.classroom && ` · Kelas ${result.classroom}`}
                    </div>
                    <div className="flex flex-wrap gap-1.5">
                        <Pill tone="good">
                            <CheckCircle2 className="size-3" aria-hidden />
                            {result.rows.length} siap diimpor
                        </Pill>
                        {result.errors.length > 0 && (
                            <Pill tone="critical">
                                <AlertTriangle className="size-3" aria-hidden />
                                {result.errors.length} baris bermasalah
                                (dilewati)
                            </Pill>
                        )}
                        {minors > 0 && (
                            <Pill tone="warning">
                                <ShieldAlert className="size-3" aria-hidden />
                                {minors} di bawah 18 tahun
                            </Pill>
                        )}
                    </div>
                </div>
                <div className="flex gap-2">
                    <Button asChild variant="ghost">
                        <Link href={importPage()}>Unggah ulang</Link>
                    </Button>
                    {result.rows.length > 0 && (
                        <Form {...store.form(result.token)}>
                            {({ processing }) => (
                                <Button type="submit" disabled={processing}>
                                    Impor {result.rows.length} siswa
                                </Button>
                            )}
                        </Form>
                    )}
                </div>
            </div>

            {result.errors.length > 0 && (
                <SectionCard
                    title="Baris bermasalah"
                    description="Perbaiki di Excel lalu unggah ulang, atau impor dulu yang sudah benar."
                    contentClassName="p-0"
                >
                    <ul className="divide-y text-sm">
                        {result.errors.map((error) => (
                            <li key={error.line} className="px-4 py-2">
                                <span className="font-medium">
                                    Baris {error.line}
                                    {error.name && ` · ${error.name}`}
                                </span>
                                <ul className="mt-0.5 list-disc pl-5 text-xs text-rose-700 dark:text-rose-400">
                                    {error.messages.map((message) => (
                                        <li key={message}>{message}</li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>
                </SectionCard>
            )}

            <SectionCard title="Siap diimpor" contentClassName="p-0">
                {result.rows.length === 0 ? (
                    <EmptyState>Tidak ada baris yang valid.</EmptyState>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Baris
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Nama
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        L/P
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Tanggal lahir
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Pendidikan
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Wali
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {result.rows.map((row) => (
                                    <tr key={row.line}>
                                        <td className="px-4 py-2 text-muted-foreground tabular-nums">
                                            {row.line}
                                        </td>
                                        <td className="px-4 py-2 font-medium">
                                            {row.name}
                                            <span className="ml-1.5 inline-flex gap-1 align-middle">
                                                {row.isMinor && (
                                                    <Pill tone="warning">
                                                        &lt; 18
                                                    </Pill>
                                                )}
                                                {row.dorm && (
                                                    <Pill>Asrama</Pill>
                                                )}
                                            </span>
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.gender}
                                        </td>
                                        <td className="px-4 py-2 tabular-nums">
                                            {row.birthDate}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.education}
                                        </td>
                                        <td className="px-4 py-2">
                                            {row.guardian}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </SectionCard>
        </>
    );
}

function ImportedSheet({ imported }: { imported: Imported }) {
    return (
        <SectionCard
            title={`Akun login ${imported.batch}${imported.classroom ? ` · Kelas ${imported.classroom}` : ''}`}
            description="Password hanya ditampilkan sekali. Cetak lembar ini lalu bagikan per siswa. Siswa bisa mengganti password di menu Pengaturan."
            action={
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => window.print()}
                >
                    <Printer aria-hidden />
                    Cetak
                </Button>
            }
            contentClassName="p-0"
        >
            <table className="w-full text-sm">
                <thead className="border-b text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="px-4 py-2 font-medium">Nama</th>
                        <th className="px-4 py-2 font-medium">
                            Username (NIS)
                        </th>
                        <th className="px-4 py-2 font-medium">Password</th>
                        <th className="px-4 py-2 font-medium">Akun</th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {imported.credentials.map((row) => (
                        <tr key={row.nis}>
                            <td className="px-4 py-2 font-medium">
                                {row.name}
                            </td>
                            <td className="px-4 py-2 font-mono">{row.nis}</td>
                            <td className="px-4 py-2 font-mono tracking-wider">
                                {row.password}
                            </td>
                            <td className="px-4 py-2">
                                {row.inactive ? (
                                    <Pill tone="warning">
                                        Menunggu persetujuan wali
                                    </Pill>
                                ) : (
                                    <Pill tone="good">Aktif</Pill>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </SectionCard>
    );
}
