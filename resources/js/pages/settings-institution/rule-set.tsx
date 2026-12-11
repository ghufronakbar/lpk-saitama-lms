import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, TriangleAlert } from 'lucide-react';
import {
    ChoiceChips,
    Field,
    inputProps,
    Textarea,
} from '@/components/lms/form';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { edit as institutionEdit } from '@/routes/institution';
import {
    edit as editRuleSet,
    update as updateRuleSet,
} from '@/routes/rule-sets';
import type { Option } from '@/types';

type RuleField = {
    key: string;
    label: string;
    type: 'int' | 'decimal' | 'duration' | 'documents';
    unit?: string;
    min?: number;
    max?: number;
    step?: number;
    hint?: string;
    value: number | string[] | null;
};

type Props = {
    ruleSet: {
        id: number;
        name: string;
        source: string | null;
        isActive: boolean;
        startsLater: boolean;
        effectiveFrom: string | null;
        effectiveUntil: string | null;
        effectiveFromValue: string | null;
        program: string;
        notes: string | null;
        extraKeys: string[];
    };
    groups: { title: string; fields: RuleField[] }[];
    documents: Option<string>[];
};

/** "rules.math.min_correct" travels as rules[math__min_correct]. */
const param = (key: string) => key.replaceAll('.', '__');

const asDuration = (seconds: number | null) =>
    seconds === null
        ? ''
        : `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

export default function RuleSetEdit({ ruleSet, groups, documents }: Props) {
    return (
        <>
            <Head title={`Rule set ${ruleSet.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div>
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href={institutionEdit()}>
                            <ArrowLeft aria-hidden />
                            Lembaga & Rule Set
                        </Link>
                    </Button>
                </div>
                <PageHeader
                    title={ruleSet.name}
                    description={`${ruleSet.program} · ${
                        ruleSet.effectiveFrom
                            ? `sejak ${ruleSet.effectiveFrom}`
                            : 'tanpa tanggal'
                    }${ruleSet.effectiveUntil ? ` sampai ${ruleSet.effectiveUntil}` : ''}`}
                    action={
                        ruleSet.isActive ? (
                            <Pill tone={ruleSet.startsLater ? 'info' : 'good'}>
                                {ruleSet.startsLater
                                    ? `Aktif mulai ${ruleSet.effectiveFrom}`
                                    : 'Berlaku'}
                            </Pill>
                        ) : (
                            <Pill>Tidak aktif</Pill>
                        )
                    }
                />

                {ruleSet.isActive && (
                    <div
                        role="note"
                        className="flex gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100"
                    >
                        <TriangleAlert
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden
                        />
                        <p>
                            Versi ini sedang berlaku. Perubahan langsung dipakai
                            indikator kesiapan, rapor draf, dasbor, dan ujian
                            berikutnya. Rapor final dan keputusan yang sudah
                            dibuat tidak berubah. Untuk aturan tahun baru, lebih
                            aman <strong>salin jadi versi baru</strong> lalu
                            aktifkan.
                        </p>
                    </div>
                )}

                <Form
                    {...updateRuleSet.form(ruleSet.id)}
                    options={{ preserveScroll: true }}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <SectionCard title="Identitas versi">
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <Field
                                        label="Nama"
                                        htmlFor="name"
                                        error={errors.name}
                                    >
                                        <Input
                                            {...inputProps('name', errors)}
                                            defaultValue={ruleSet.name}
                                            required
                                        />
                                    </Field>
                                    <Field
                                        label="Berlaku mulai"
                                        htmlFor="effective_from"
                                        error={errors.effective_from}
                                    >
                                        <Input
                                            {...inputProps(
                                                'effective_from',
                                                errors,
                                            )}
                                            type="date"
                                            defaultValue={
                                                ruleSet.effectiveFromValue ?? ''
                                            }
                                            required
                                        />
                                    </Field>
                                    <Field
                                        label="Sumber"
                                        htmlFor="source"
                                        error={errors.source}
                                        hint="Mis. syarat resmi IM Japan 2026, keputusan rapat pimpinan."
                                        className="md:col-span-2"
                                    >
                                        <Input
                                            {...inputProps('source', errors)}
                                            defaultValue={ruleSet.source ?? ''}
                                        />
                                    </Field>
                                    <Field
                                        label="Catatan"
                                        htmlFor="notes"
                                        error={errors.notes}
                                        className="md:col-span-2"
                                    >
                                        <Textarea
                                            {...inputProps('notes', errors)}
                                            defaultValue={ruleSet.notes ?? ''}
                                        />
                                    </Field>
                                </div>
                            </SectionCard>

                            <p className="text-sm text-muted-foreground">
                                Kolom yang dikosongkan menghapus ambangnya;
                                butir kesiapan yang memakainya menjadi
                                &ldquo;tidak dinilai&rdquo;.
                            </p>

                            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                {groups.map((group) => (
                                    <SectionCard
                                        key={group.title}
                                        title={group.title}
                                        className={
                                            group.fields.some(
                                                (field) =>
                                                    field.type === 'documents',
                                            )
                                                ? 'lg:col-span-2'
                                                : undefined
                                        }
                                    >
                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            {group.fields.map((field) => (
                                                <RuleInput
                                                    key={field.key}
                                                    field={field}
                                                    error={
                                                        errors[
                                                            `rules.${param(field.key)}`
                                                        ]
                                                    }
                                                    documents={documents}
                                                />
                                            ))}
                                        </div>
                                    </SectionCard>
                                ))}
                            </div>

                            {ruleSet.extraKeys.length > 0 && (
                                <p className="text-xs text-muted-foreground">
                                    Ambang lain yang tersimpan dan tidak
                                    ditampilkan di sini tetap dipertahankan:{' '}
                                    <span className="font-mono">
                                        {ruleSet.extraKeys.join(', ')}
                                    </span>
                                    .
                                </p>
                            )}

                            <div className="flex flex-wrap gap-2">
                                <Button type="submit" disabled={processing}>
                                    Simpan rule set
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={institutionEdit()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

RuleSetEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Lembaga & Rule Set', href: institutionEdit() },
        { title: props.ruleSet.name, href: editRuleSet(props.ruleSet.id) },
    ],
});

function RuleInput({
    field,
    error,
    documents,
}: {
    field: RuleField;
    error?: string;
    documents: Option<string>[];
}) {
    const name = `rules[${param(field.key)}]`;
    const id = `rule-${param(field.key)}`;

    if (field.type === 'documents') {
        return (
            <Field
                label={field.label}
                error={error}
                hint="Dokumen yang harus terverifikasi agar butir kesiapan dokumen terpenuhi."
                className="sm:col-span-2"
            >
                <ChoiceChips
                    name={name}
                    options={documents}
                    defaultValue={Array.isArray(field.value) ? field.value : []}
                />
            </Field>
        );
    }

    const value = typeof field.value === 'number' ? field.value : null;

    return (
        <Field label={field.label} htmlFor={id} error={error} hint={field.hint}>
            <div className="flex items-center gap-2">
                <Input
                    id={id}
                    name={name}
                    aria-invalid={error ? true : undefined}
                    className="w-28"
                    {...(field.type === 'duration'
                        ? {
                              inputMode: 'numeric' as const,
                              placeholder: 'mm:dd',
                              pattern: '\\d{1,3}:[0-5]\\d',
                              defaultValue: asDuration(value),
                          }
                        : {
                              type: 'number',
                              min: field.min,
                              max: field.max,
                              step: field.step ?? 1,
                              defaultValue: value ?? '',
                          })}
                />
                {field.unit && (
                    <span className="text-sm text-muted-foreground">
                        {field.unit}
                    </span>
                )}
            </div>
        </Field>
    );
}
