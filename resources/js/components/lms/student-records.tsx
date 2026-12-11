import { usePage } from '@inertiajs/react';
import {
    Download,
    KeyRound,
    Pencil,
    Plus,
    ShieldCheck,
    ShieldOff,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import StudentRecordController from '@/actions/App/Http/Controllers/StudentRecordController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    download as downloadDocument,
    update as updateDocument,
} from '@/routes/documents';
import type { Option } from '@/types';
import { isoDate } from './schedule-dialogs';
import {
    CheckField,
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from './form';
import { EmptyState, SectionCard } from './section-card';
import { Pill } from './status-badge';
import type { Tone } from './status-badge';

export type RecordOptions = {
    relationships: Option<string>[];
    consentTypes: Option<string>[];
    documentStatuses: Option<string>[];
    medicalTypes: Option<string>[];
    medicalResults: Option<string>[];
    statuses: Option<string>[];
    consentVersion: string;
};

export type Guardian = {
    id: number;
    name: string;
    relationship: string;
    relationshipLabel: string;
    phone: string | null;
    address: string | null;
    is_primary: boolean;
};

export type Consent = {
    id: number;
    type: string;
    typeLabel: string;
    version: string;
    granted: boolean;
    by: string | null;
    relationship: string | null;
    at: string | null;
    revokedAt: string | null;
    recordedBy: string | null;
};

export type DocumentRow = {
    type: string;
    typeLabel: string;
    status: string;
    notes: string | null;
    hasFile: boolean;
    verifiedBy: string | null;
    verifiedAt: string | null;
};

export type MedicalRow = {
    id: number;
    type: string;
    typeLabel: string;
    result: string;
    resultLabel: string;
    summary: string | null;
    date: string;
    recordedBy: string | null;
};

export const documentTone: Record<string, Tone> = {
    terverifikasi: 'good',
    ada: 'info',
    belum: 'warning',
    ditolak: 'critical',
};

export const medicalTone: Record<string, Tone> = {
    lolos: 'good',
    tindak_lanjut: 'warning',
    tidak_lolos: 'critical',
};

const today = () => isoDate(new Date());

export function GuardiansCard({
    studentId,
    guardians,
    options,
}: {
    studentId: number;
    guardians: Guardian[];
    options: RecordOptions | null;
}) {
    return (
        <SectionCard
            title="Wali"
            description="Menerima laporan lewat tautan, tanpa akun (K-055)"
            action={
                options && (
                    <FormDialog
                        title="Tambah wali"
                        form={StudentRecordController.storeGuardian.form(
                            studentId,
                        )}
                        trigger={
                            <Button size="sm" variant="ghost" className="h-7">
                                <Plus aria-hidden />
                                Wali
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <GuardianFields
                                errors={errors}
                                options={options}
                                values={{ is_primary: guardians.length === 0 }}
                            />
                        )}
                    </FormDialog>
                )
            }
        >
            {guardians.length === 0 ? (
                <EmptyState>Belum ada data wali.</EmptyState>
            ) : (
                <ul className="divide-y text-sm">
                    {guardians.map((guardian) => (
                        <li
                            key={guardian.id}
                            className="flex items-start justify-between gap-2 py-2"
                        >
                            <div>
                                <div className="flex items-center gap-2 font-medium">
                                    {guardian.name}
                                    {guardian.is_primary && (
                                        <Pill tone="info">Utama</Pill>
                                    )}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {guardian.relationshipLabel}
                                    {guardian.phone && ` · ${guardian.phone}`}
                                </div>
                            </div>
                            {options && (
                                <div className="flex">
                                    <FormDialog
                                        title={`Ubah wali ${guardian.name}`}
                                        form={StudentRecordController.updateGuardian.form(
                                            guardian.id,
                                        )}
                                        trigger={
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                className="size-7"
                                                aria-label={`Ubah ${guardian.name}`}
                                            >
                                                <Pencil aria-hidden />
                                            </Button>
                                        }
                                    >
                                        {({ errors }) => (
                                            <GuardianFields
                                                errors={errors}
                                                options={options}
                                                values={guardian}
                                            />
                                        )}
                                    </FormDialog>
                                    <FormDialog
                                        title={`Hapus wali ${guardian.name}?`}
                                        form={StudentRecordController.destroyGuardian.form(
                                            guardian.id,
                                        )}
                                        submitLabel="Hapus"
                                        destructive
                                        trigger={
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                className="size-7"
                                                aria-label={`Hapus ${guardian.name}`}
                                            >
                                                <Trash2 aria-hidden />
                                            </Button>
                                        }
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </SectionCard>
    );
}

function GuardianFields({
    errors,
    options,
    values,
}: {
    errors: Record<string, string | undefined>;
    options: RecordOptions;
    values: Partial<Guardian>;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Nama" htmlFor="name" error={errors.name}>
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values.name}
                    required
                />
            </Field>
            <Field
                label="Hubungan"
                htmlFor="relationship"
                error={errors.relationship}
            >
                <NativeSelect
                    {...inputProps('relationship', errors)}
                    options={options.relationships}
                    defaultValue={values.relationship ?? 'ayah'}
                />
            </Field>
            <Field
                label="Nomor HP/WhatsApp"
                htmlFor="phone"
                error={errors.phone}
                className="sm:col-span-2"
            >
                <Input
                    {...inputProps('phone', errors)}
                    type="tel"
                    defaultValue={values.phone ?? ''}
                />
            </Field>
            <Field
                label="Alamat"
                htmlFor="address"
                error={errors.address}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('address', errors)}
                    defaultValue={values.address ?? ''}
                    rows={2}
                />
            </Field>
            <div className="sm:col-span-2">
                <CheckField
                    name="is_primary"
                    label="Wali utama"
                    description="Kontak pertama untuk rapor dan pemberitahuan."
                    defaultChecked={values.is_primary}
                />
            </div>
        </div>
    );
}

export function ConsentsCard({
    studentId,
    consents,
    isMinor,
    needsGuardianConsent,
    guardians,
    options,
}: {
    studentId: number;
    consents: Consent[];
    isMinor: boolean;
    needsGuardianConsent: boolean;
    guardians: Guardian[];
    options: RecordOptions | null;
}) {
    const primary = guardians.find((g) => g.is_primary) ?? guardians[0];

    return (
        <SectionCard
            title="Persetujuan"
            description="Berversi dan bertanggal (K-042). Siswa < 18 tahun aktif setelah wali menyetujui."
            action={
                options && (
                    <FormDialog
                        title="Catat persetujuan"
                        description={`Versi teks persetujuan: ${options.consentVersion}.`}
                        form={StudentRecordController.storeConsent.form(
                            studentId,
                        )}
                        trigger={
                            <Button size="sm" variant="ghost" className="h-7">
                                <Plus aria-hidden />
                                Catat
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <Field
                                    label="Jenis"
                                    htmlFor="type"
                                    error={errors.type}
                                    className="sm:col-span-2"
                                >
                                    <NativeSelect
                                        {...inputProps('type', errors)}
                                        options={options.consentTypes}
                                        defaultValue={
                                            needsGuardianConsent
                                                ? 'persetujuan_wali_minor'
                                                : 'data_pribadi'
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Diberikan oleh"
                                    htmlFor="granted_by_name"
                                    error={errors.granted_by_name}
                                >
                                    <Input
                                        {...inputProps(
                                            'granted_by_name',
                                            errors,
                                        )}
                                        defaultValue={
                                            isMinor ? (primary?.name ?? '') : ''
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Hubungan"
                                    htmlFor="granted_by_relationship"
                                    error={errors.granted_by_relationship}
                                >
                                    <NativeSelect
                                        {...inputProps(
                                            'granted_by_relationship',
                                            errors,
                                        )}
                                        options={[
                                            {
                                                value: 'diri_sendiri',
                                                label: 'Diri sendiri',
                                            },
                                            ...options.relationships,
                                        ]}
                                        defaultValue={
                                            isMinor
                                                ? (primary?.relationship ??
                                                  'ayah')
                                                : 'diri_sendiri'
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Tanggal"
                                    htmlFor="granted_at"
                                    error={errors.granted_at}
                                >
                                    <Input
                                        {...inputProps('granted_at', errors)}
                                        type="date"
                                        defaultValue={today()}
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Catatan"
                                    htmlFor="notes"
                                    error={errors.notes}
                                >
                                    <Input
                                        {...inputProps('notes', errors)}
                                        placeholder="Mis. formulir kertas no. 12"
                                    />
                                </Field>
                                <div className="sm:col-span-2">
                                    <CheckField
                                        name="refused"
                                        label="Tidak setuju (catat penolakan)"
                                    />
                                </div>
                            </div>
                        )}
                    </FormDialog>
                )
            }
        >
            {needsGuardianConsent && (
                <div className="mb-3 flex items-start gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                    <ShieldOff
                        className="mt-0.5 size-3.5 shrink-0"
                        aria-hidden
                    />
                    Siswa di bawah 18 tahun dan belum ada persetujuan wali. Akun
                    login belum aktif.
                </div>
            )}
            {consents.length === 0 ? (
                <EmptyState>Belum ada persetujuan tercatat.</EmptyState>
            ) : (
                <ul className="divide-y text-sm">
                    {consents.map((consent) => (
                        <li
                            key={consent.id}
                            className="flex items-start justify-between gap-2 py-2"
                        >
                            <div className="min-w-0">
                                <div className="flex flex-wrap items-center gap-1.5">
                                    <span className="font-medium">
                                        {consent.typeLabel}
                                    </span>
                                    {consent.revokedAt ? (
                                        <Pill>Dicabut {consent.revokedAt}</Pill>
                                    ) : consent.granted ? (
                                        <Pill tone="good">
                                            <ShieldCheck
                                                className="size-3"
                                                aria-hidden
                                            />
                                            Setuju
                                        </Pill>
                                    ) : (
                                        <Pill tone="critical">
                                            Tidak setuju
                                        </Pill>
                                    )}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {[
                                        consent.by &&
                                            `${consent.by} (${consent.relationship})`,
                                        consent.at,
                                        `versi ${consent.version}`,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </div>
                            </div>
                            {options &&
                                consent.granted &&
                                !consent.revokedAt && (
                                    <FormDialog
                                        title="Cabut persetujuan?"
                                        description={
                                            consent.type ===
                                            'persetujuan_wali_minor'
                                                ? 'Akun siswa di bawah 18 tahun akan dinonaktifkan.'
                                                : 'Persetujuan tetap tersimpan sebagai riwayat.'
                                        }
                                        form={StudentRecordController.revokeConsent.form(
                                            consent.id,
                                        )}
                                        submitLabel="Cabut"
                                        destructive
                                        trigger={
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="h-7 text-xs"
                                            >
                                                Cabut
                                            </Button>
                                        }
                                    />
                                )}
                        </li>
                    ))}
                </ul>
            )}
        </SectionCard>
    );
}

export function DocumentsCard({
    studentId,
    documents,
    medical,
    options,
}: {
    studentId: number;
    documents: DocumentRow[];
    medical: MedicalRow[];
    options: RecordOptions | null;
}) {
    const verified = documents.filter((d) => d.status === 'terverifikasi');

    return (
        <SectionCard
            title="Dokumen & kesehatan"
            description={`${verified.length}/${documents.length} dokumen terverifikasi. Kesehatan hanya status, tanpa hasil lab (K-040).`}
            action={
                options && (
                    <FormDialog
                        title="Catat status kesehatan"
                        description="Simpan status dan ringkasan singkat saja. Jangan memasukkan hasil lab (K-040)."
                        form={StudentRecordController.storeMedical.form(
                            studentId,
                        )}
                        trigger={
                            <Button size="sm" variant="ghost" className="h-7">
                                <Plus aria-hidden />
                                MCU
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <Field
                                    label="Jenis"
                                    htmlFor="type"
                                    error={errors.type}
                                >
                                    <NativeSelect
                                        {...inputProps('type', errors)}
                                        options={options.medicalTypes}
                                    />
                                </Field>
                                <Field
                                    label="Tanggal"
                                    htmlFor="checked_on"
                                    error={errors.checked_on}
                                >
                                    <Input
                                        {...inputProps('checked_on', errors)}
                                        type="date"
                                        defaultValue={today()}
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Hasil"
                                    htmlFor="result"
                                    error={errors.result}
                                    className="sm:col-span-2"
                                >
                                    <NativeSelect
                                        {...inputProps('result', errors)}
                                        options={options.medicalResults}
                                    />
                                </Field>
                                <Field
                                    label="Ringkasan (opsional)"
                                    htmlFor="summary"
                                    error={errors.summary}
                                    className="sm:col-span-2"
                                    hint="Mis. 'perlu periksa gigi ulang'. Maks. 160 karakter."
                                >
                                    <Input
                                        {...inputProps('summary', errors)}
                                        maxLength={160}
                                    />
                                </Field>
                            </div>
                        )}
                    </FormDialog>
                )
            }
        >
            <ul className="space-y-1 text-sm">
                {documents.map((document) => (
                    <li
                        key={document.type}
                        className="flex items-center justify-between gap-2"
                    >
                        <span className="min-w-0 truncate">
                            {document.typeLabel}
                            {document.hasFile && options && (
                                <a
                                    href={downloadDocument.url({
                                        student: studentId,
                                        type: document.type,
                                    })}
                                    className="ml-1.5 inline-flex align-middle text-muted-foreground hover:text-foreground"
                                    aria-label={`Unduh ${document.typeLabel}`}
                                >
                                    <Download
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                </a>
                            )}
                        </span>
                        {options ? (
                            <FormDialog
                                title={document.typeLabel}
                                description={
                                    document.verifiedBy
                                        ? `Diverifikasi ${document.verifiedBy}, ${document.verifiedAt}.`
                                        : 'Berkas opsional, disimpan di penyimpanan privat (K-041).'
                                }
                                form={updateDocument.form({
                                    student: studentId,
                                    type: document.type,
                                })}
                                trigger={
                                    <button
                                        type="button"
                                        className="rounded-full"
                                        aria-label={`Ubah status ${document.typeLabel}`}
                                    >
                                        <Pill
                                            tone={
                                                documentTone[document.status] ??
                                                'neutral'
                                            }
                                        >
                                            {options.documentStatuses.find(
                                                (s) =>
                                                    s.value === document.status,
                                            )?.label ?? document.status}
                                        </Pill>
                                    </button>
                                }
                            >
                                {({ errors }) => (
                                    <>
                                        <Field
                                            label="Status"
                                            htmlFor="status"
                                            error={errors.status}
                                        >
                                            <NativeSelect
                                                {...inputProps(
                                                    'status',
                                                    errors,
                                                )}
                                                options={
                                                    options.documentStatuses
                                                }
                                                defaultValue={document.status}
                                            />
                                        </Field>
                                        <Field
                                            label={
                                                <span className="flex items-center gap-1.5">
                                                    <Upload
                                                        className="size-3.5"
                                                        aria-hidden
                                                    />
                                                    {document.hasFile
                                                        ? 'Ganti berkas'
                                                        : 'Unggah berkas'}
                                                </span>
                                            }
                                            htmlFor="file"
                                            error={errors.file}
                                            hint="PDF/JPG/PNG, maks. 10 MB."
                                        >
                                            <Input
                                                {...inputProps('file', errors)}
                                                type="file"
                                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                            />
                                        </Field>
                                        <Field
                                            label="Catatan"
                                            htmlFor="notes"
                                            error={errors.notes}
                                        >
                                            <Input
                                                {...inputProps('notes', errors)}
                                                defaultValue={
                                                    document.notes ?? ''
                                                }
                                            />
                                        </Field>
                                    </>
                                )}
                            </FormDialog>
                        ) : (
                            <Pill
                                tone={
                                    documentTone[document.status] ?? 'neutral'
                                }
                            >
                                {document.status}
                            </Pill>
                        )}
                    </li>
                ))}
            </ul>
            <div className="mt-3 border-t pt-3">
                <div className="mb-1.5 text-xs text-muted-foreground">
                    Pemeriksaan kesehatan
                </div>
                {medical.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada catatan.
                    </p>
                ) : (
                    <ul className="space-y-1.5 text-sm">
                        {medical.map((check) => (
                            <li
                                key={check.id}
                                className="flex items-start justify-between gap-2"
                            >
                                <span className="min-w-0">
                                    {check.typeLabel}{' '}
                                    <span className="text-xs text-muted-foreground">
                                        {check.date}
                                        {check.summary && ` · ${check.summary}`}
                                    </span>
                                </span>
                                <span className="flex shrink-0 items-center gap-1">
                                    <Pill
                                        tone={
                                            medicalTone[check.result] ??
                                            'neutral'
                                        }
                                    >
                                        {check.resultLabel}
                                    </Pill>
                                    {options && (
                                        <FormDialog
                                            title="Hapus catatan kesehatan?"
                                            form={StudentRecordController.destroyMedical.form(
                                                check.id,
                                            )}
                                            submitLabel="Hapus"
                                            destructive
                                            trigger={
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-6"
                                                    aria-label="Hapus catatan kesehatan"
                                                >
                                                    <Trash2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                </Button>
                                            }
                                        />
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SectionCard>
    );
}

export function StatusDialog({
    studentId,
    current,
    options,
}: {
    studentId: number;
    current: string;
    options: RecordOptions;
}) {
    return (
        <FormDialog
            title="Ubah status siswa"
            description="Perubahan dicatat di riwayat status beserta alasannya (K-004). Status 'Berhenti' juga menutup keikutsertaan di angkatan."
            form={StudentRecordController.changeStatus.form(studentId)}
            trigger={<Button variant="outline">Ubah status</Button>}
        >
            {({ errors }) => (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Field
                        label="Status baru"
                        htmlFor="to_status"
                        error={errors.to_status}
                    >
                        <NativeSelect
                            {...inputProps('to_status', errors)}
                            options={options.statuses.filter(
                                (s) => s.value !== current,
                            )}
                        />
                    </Field>
                    <Field
                        label="Tanggal"
                        htmlFor="changed_at"
                        error={errors.changed_at}
                    >
                        <Input
                            {...inputProps('changed_at', errors)}
                            type="date"
                            defaultValue={today()}
                            required
                        />
                    </Field>
                    <Field
                        label="Alasan"
                        htmlFor="reason"
                        error={errors.reason}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            {...inputProps('reason', errors)}
                            rows={2}
                            required
                        />
                    </Field>
                </div>
            )}
        </FormDialog>
    );
}

type Credentials = {
    name: string;
    username: string;
    password: string;
    inactive: boolean;
    audience?: 'siswa' | 'staf';
};

/**
 * Shows the initial (or reset) password once, right after it was created.
 * The password is never stored in plain text (K-059).
 */
export function CredentialsDialog() {
    const flash = usePage().flash as { credentials?: Credentials } | undefined;
    const [credentials, setCredentials] = useState<Credentials | null>(null);

    useEffect(() => {
        if (flash?.credentials) {
            setCredentials(flash.credentials);
        }
    }, [flash?.credentials]);

    return (
        <Dialog
            open={credentials !== null}
            onOpenChange={(open) => !open && setCredentials(null)}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <KeyRound className="size-4" aria-hidden />
                        Akun login {credentials?.name}
                    </DialogTitle>
                    <DialogDescription>
                        {credentials?.audience === 'staf'
                            ? 'Password hanya ditampilkan sekali. Berikan langsung ke pemilik akun, lalu minta ia menggantinya di Pengaturan akun → Keamanan.'
                            : 'Password hanya ditampilkan sekali. Catat atau cetak sekarang, lalu berikan ke siswa.'}
                    </DialogDescription>
                </DialogHeader>
                <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg border bg-muted/40 p-4 font-mono text-lg">
                    <dt className="font-sans text-sm text-muted-foreground">
                        Username
                    </dt>
                    <dd>{credentials?.username}</dd>
                    <dt className="font-sans text-sm text-muted-foreground">
                        Password
                    </dt>
                    <dd className="tracking-wider">{credentials?.password}</dd>
                </dl>
                {credentials?.inactive && credentials.audience !== 'staf' && (
                    <p className="text-sm text-amber-800 dark:text-amber-300">
                        Akun belum aktif: siswa di bawah 18 tahun. Catat
                        persetujuan wali agar bisa login (K-042).
                    </p>
                )}
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => window.print()}
                    >
                        Cetak
                    </Button>
                    <Button type="button" onClick={() => setCredentials(null)}>
                        Sudah dicatat
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
