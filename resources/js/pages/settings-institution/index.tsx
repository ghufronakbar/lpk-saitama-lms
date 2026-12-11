import { Form, Head, Link } from '@inertiajs/react';
import { CircleCheck, Copy, Pencil, Trash2 } from 'lucide-react';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
} from '@/components/lms/form';
import {
    PageHeader,
    SampleNotice,
    SectionCard,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    edit as institutionEdit,
    privacy as savePrivacy,
    update as saveProfile,
} from '@/routes/institution';
import {
    activate as activateRuleSet,
    copy as copyRuleSet,
    destroy as destroyRuleSet,
    edit as editRuleSet,
} from '@/routes/rule-sets';
import type { Option } from '@/types';

type ProfileField = {
    key: string;
    field: string;
    label: string;
    hint: string | null;
    value: string | null;
};

type RuleSetSummary = {
    id: number;
    name: string;
    source: string | null;
    isActive: boolean;
    startsLater: boolean;
    effectiveFrom: string | null;
    effectiveUntil: string | null;
    highlights: string[];
    canDelete: boolean;
};

type Props = {
    profile: ProfileField[];
    privacy: {
        picId: string | null;
        picName: string | null;
        consentVersion: string;
        canEdit: boolean;
        candidates: Option<string>[];
    };
    programs: {
        id: number;
        name: string;
        status: string;
        ruleSets: RuleSetSummary[];
    }[];
};

export default function InstitutionSettings({
    profile,
    privacy,
    programs,
}: Props) {
    return (
        <>
            <Head title="Lembaga & Rule Set" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Lembaga & Rule Set"
                    description="Profil lembaga untuk kop rapor dan surat SP, penanggung jawab data, dan ambang seleksi yang dipakai seluruh LMS."
                />
                <SampleNotice />

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <SectionCard
                        title="Profil lembaga"
                        description="Perubahan langsung dipakai di kop rapor dan surat SP."
                    >
                        <Form
                            {...saveProfile.form()}
                            options={{ preserveScroll: true }}
                            className="grid gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    {profile.map((item) => (
                                        <Field
                                            key={item.key}
                                            label={item.label}
                                            htmlFor={item.field}
                                            error={errors[item.field]}
                                            hint={item.hint}
                                        >
                                            <Input
                                                {...inputProps(
                                                    item.field,
                                                    errors,
                                                )}
                                                defaultValue={item.value ?? ''}
                                                required={item.field === 'name'}
                                            />
                                        </Field>
                                    ))}
                                    <div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Simpan profil
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </SectionCard>

                    <SectionCard
                        title="Perlindungan data"
                        description="Penanggung jawab data ikut bisa membuka log audit (K-043, K-100)."
                    >
                        {privacy.canEdit ? (
                            <Form
                                {...savePrivacy.form()}
                                options={{ preserveScroll: true }}
                                className="grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field
                                            label="Penanggung jawab perlindungan data"
                                            htmlFor="pic_user_id"
                                            error={errors.pic_user_id}
                                            hint="Kosong = pimpinan. Hanya akun pimpinan atau admin yang aktif."
                                        >
                                            <NativeSelect
                                                {...inputProps(
                                                    'pic_user_id',
                                                    errors,
                                                )}
                                                options={privacy.candidates}
                                                placeholder="Pimpinan (bawaan)"
                                                defaultValue={
                                                    privacy.picId ?? ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Versi teks persetujuan"
                                            htmlFor="consent_version"
                                            error={errors.consent_version}
                                            hint="Ganti bila teks persetujuan berubah. Persetujuan baru mencatat versi ini."
                                        >
                                            <Input
                                                {...inputProps(
                                                    'consent_version',
                                                    errors,
                                                )}
                                                defaultValue={
                                                    privacy.consentVersion
                                                }
                                                required
                                            />
                                        </Field>
                                        <div>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Simpan
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <dl className="grid gap-3 text-sm">
                                <div>
                                    <dt className="text-xs text-muted-foreground">
                                        Penanggung jawab
                                    </dt>
                                    <dd className="font-medium">
                                        {privacy.picName ?? 'Pimpinan (bawaan)'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-muted-foreground">
                                        Versi teks persetujuan
                                    </dt>
                                    <dd className="font-mono">
                                        {privacy.consentVersion}
                                    </dd>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Hanya pimpinan yang bisa mengubah bagian
                                    ini.
                                </p>
                            </dl>
                        )}
                    </SectionCard>
                </div>

                <SectionCard
                    title="Rule set per program"
                    description="Ambang seleksi bertanggal (K-023). Satu versi berlaku per program. Untuk aturan tahun baru, salin jadi versi baru lalu aktifkan."
                >
                    <div className="space-y-6">
                        {programs.map((program) => (
                            <div key={program.id} className="space-y-2">
                                <div className="flex flex-wrap items-baseline gap-2">
                                    <h3 className="font-medium">
                                        {program.name}
                                    </h3>
                                    {program.status !== 'aktif' && (
                                        <Pill>{program.status}</Pill>
                                    )}
                                </div>
                                {program.ruleSets.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Belum ada rule set.
                                    </p>
                                ) : (
                                    <ul className="divide-y rounded-lg border">
                                        {program.ruleSets.map((ruleSet) => (
                                            <RuleSetItem
                                                key={ruleSet.id}
                                                ruleSet={ruleSet}
                                            />
                                        ))}
                                    </ul>
                                )}
                            </div>
                        ))}
                    </div>
                </SectionCard>
            </div>
        </>
    );
}

InstitutionSettings.layout = {
    breadcrumbs: [{ title: 'Lembaga & Rule Set', href: institutionEdit() }],
};

function RuleSetItem({ ruleSet }: { ruleSet: RuleSetSummary }) {
    return (
        <li className="flex flex-col gap-2 p-3 text-sm md:flex-row md:items-start md:justify-between">
            <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-medium">{ruleSet.name}</span>
                    {ruleSet.isActive ? (
                        <Pill tone={ruleSet.startsLater ? 'info' : 'good'}>
                            <CircleCheck className="size-3" aria-hidden />
                            {ruleSet.startsLater
                                ? `Aktif mulai ${ruleSet.effectiveFrom}`
                                : 'Berlaku'}
                        </Pill>
                    ) : (
                        <Pill>Tidak aktif</Pill>
                    )}
                </div>
                <div className="text-xs text-muted-foreground">
                    {ruleSet.effectiveFrom
                        ? `Sejak ${ruleSet.effectiveFrom}`
                        : 'Tanpa tanggal'}
                    {ruleSet.effectiveUntil &&
                        ` sampai ${ruleSet.effectiveUntil}`}
                    {ruleSet.source && ` · Sumber: ${ruleSet.source}`}
                </div>
                {ruleSet.highlights.length > 0 && (
                    <div className="text-xs text-muted-foreground">
                        {ruleSet.highlights.join(' · ')}
                    </div>
                )}
            </div>
            <div className="flex shrink-0 flex-wrap gap-1.5">
                <Button asChild variant="outline" size="sm">
                    <Link href={editRuleSet(ruleSet.id)}>
                        <Pencil aria-hidden />
                        Ubah
                    </Link>
                </Button>
                <FormDialog
                    title={`Salin "${ruleSet.name}"?`}
                    description="Salinan dibuat sebagai versi baru yang belum aktif. Ubah ambangnya, lalu aktifkan."
                    form={copyRuleSet.form(ruleSet.id)}
                    submitLabel="Buat versi baru"
                    trigger={
                        <Button variant="outline" size="sm">
                            <Copy aria-hidden />
                            Salin
                        </Button>
                    }
                />
                {!ruleSet.isActive && (
                    <FormDialog
                        title={`Aktifkan "${ruleSet.name}"?`}
                        description="Versi ini berlaku mulai hari ini untuk indikator kesiapan, rapor draf, dasbor, dan ujian berikutnya. Versi yang sekarang berlaku diberi tanggal akhir kemarin. Rapor final dan keputusan yang sudah dibuat tidak berubah."
                        form={activateRuleSet.form(ruleSet.id)}
                        submitLabel="Aktifkan"
                        trigger={
                            <Button variant="outline" size="sm">
                                <CircleCheck aria-hidden />
                                Aktifkan
                            </Button>
                        }
                    />
                )}
                {ruleSet.canDelete && (
                    <FormDialog
                        title={`Hapus "${ruleSet.name}"?`}
                        description="Versi yang belum pernah berlaku dan belum dipakai jadwal rekrutmen bisa dihapus."
                        form={destroyRuleSet.form(ruleSet.id)}
                        submitLabel="Hapus"
                        destructive
                        trigger={
                            <Button
                                variant="ghost"
                                size="sm"
                                aria-label={`Hapus ${ruleSet.name}`}
                            >
                                <Trash2 aria-hidden />
                            </Button>
                        }
                    />
                )}
            </div>
        </li>
    );
}
