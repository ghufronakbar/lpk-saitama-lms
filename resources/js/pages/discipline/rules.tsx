import { Head } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { signed } from '@/components/lms/discipline';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index as disciplineIndex } from '@/routes/discipline';
import {
    destroy as destroyRule,
    index as rulesIndex,
    store as storeRule,
    update as updateRule,
} from '@/routes/discipline-rules';
import type { Option } from '@/types';

type Rule = {
    id: number;
    code: string;
    name: string;
    type: 'pelanggaran' | 'prestasi';
    points: number;
    severity: string | null;
    appliesTo: string;
    isActive: boolean;
    used: number;
};

type Options = {
    types: Option<string>[];
    severities: Option<string>[];
    scopes: Option<string>[];
};

/** The catalog of violations and achievements with their points (K-082). */
export default function DisciplineRules({
    rules,
    options,
}: {
    rules: Rule[];
    options: Options;
}) {
    const label = (list: Option<string>[], value: string | null) =>
        list.find((option) => option.value === value)?.label ?? '—';

    const groups = options.types.map((type) => ({
        ...type,
        rules: rules.filter((rule) => rule.type === type.value),
    }));

    return (
        <>
            <Head title="Katalog poin disiplin" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Katalog poin disiplin"
                    description="Daftar pelanggaran dan prestasi beserta poinnya. Poin disalin ke setiap catatan, jadi mengubah katalog tidak mengubah catatan lama. Entri yang sudah dipakai dinonaktifkan, bukan dihapus."
                    action={
                        <FormDialog
                            title="Tambah entri katalog"
                            form={storeRule.form()}
                            trigger={
                                <Button>
                                    <Plus aria-hidden />
                                    Tambah entri
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <RuleFields errors={errors} options={options} />
                            )}
                        </FormDialog>
                    }
                />

                {groups.map((group) => (
                    <SectionCard
                        key={group.value}
                        title={group.label}
                        description={
                            group.value === 'pelanggaran'
                                ? 'Mengurangi poin. Guru mencatat entri "Kelas" dan "Umum"; pembimbing asrama mencatat "Asrama" dan "Umum".'
                                : 'Menambah poin.'
                        }
                        contentClassName="p-0"
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="px-4 py-2 font-medium">
                                            Nama
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Poin
                                        </th>
                                        {group.value === 'pelanggaran' && (
                                            <th className="px-3 py-2 font-medium">
                                                Tingkat
                                            </th>
                                        )}
                                        <th className="px-3 py-2 font-medium">
                                            Berlaku di
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Dipakai
                                        </th>
                                        <th className="px-3 py-2" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {group.rules.map((rule) => (
                                        <tr
                                            key={rule.id}
                                            className={cn(
                                                'border-b last:border-0',
                                                !rule.isActive &&
                                                    'text-muted-foreground',
                                            )}
                                        >
                                            <td className="px-4 py-2">
                                                <span className="font-medium">
                                                    {rule.name}
                                                </span>
                                                {!rule.isActive && (
                                                    <Pill className="ml-2">
                                                        Nonaktif
                                                    </Pill>
                                                )}
                                                <span className="block font-mono text-xs text-muted-foreground">
                                                    {rule.code}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2 text-right font-semibold tabular-nums">
                                                {signed(rule.points)}
                                            </td>
                                            {group.value === 'pelanggaran' && (
                                                <td className="px-3 py-2">
                                                    {label(
                                                        options.severities,
                                                        rule.severity,
                                                    )}
                                                </td>
                                            )}
                                            <td className="px-3 py-2">
                                                {label(
                                                    options.scopes,
                                                    rule.appliesTo,
                                                )}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {rule.used}×
                                            </td>
                                            <td className="px-3 py-2">
                                                <div className="flex justify-end gap-1">
                                                    <FormDialog
                                                        title={`Ubah "${rule.name}"`}
                                                        form={updateRule.form(
                                                            rule.id,
                                                        )}
                                                        trigger={
                                                            <Button
                                                                size="icon"
                                                                variant="ghost"
                                                                className="size-7"
                                                                aria-label={`Ubah ${rule.name}`}
                                                            >
                                                                <Pencil
                                                                    aria-hidden
                                                                />
                                                            </Button>
                                                        }
                                                    >
                                                        {({ errors }) => (
                                                            <RuleFields
                                                                errors={errors}
                                                                options={
                                                                    options
                                                                }
                                                                rule={rule}
                                                            />
                                                        )}
                                                    </FormDialog>
                                                    {rule.isActive && (
                                                        <FormDialog
                                                            title={
                                                                rule.used > 0
                                                                    ? `Nonaktifkan "${rule.name}"?`
                                                                    : `Hapus "${rule.name}"?`
                                                            }
                                                            description={
                                                                rule.used > 0
                                                                    ? `Sudah dipakai ${rule.used} kali, jadi entri dinonaktifkan dan tidak muncul lagi saat mencatat. Catatan lama tetap ada.`
                                                                    : 'Belum pernah dipakai, jadi entri dihapus.'
                                                            }
                                                            form={destroyRule.form(
                                                                rule.id,
                                                            )}
                                                            submitLabel={
                                                                rule.used > 0
                                                                    ? 'Nonaktifkan'
                                                                    : 'Hapus'
                                                            }
                                                            destructive
                                                            trigger={
                                                                <Button
                                                                    size="icon"
                                                                    variant="ghost"
                                                                    className="size-7"
                                                                    aria-label={`Hapus ${rule.name}`}
                                                                >
                                                                    <Trash2
                                                                        aria-hidden
                                                                    />
                                                                </Button>
                                                            }
                                                        />
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </SectionCard>
                ))}
            </div>
        </>
    );
}

DisciplineRules.layout = {
    breadcrumbs: [
        { title: 'Disiplin & Poin', href: disciplineIndex() },
        { title: 'Katalog poin', href: rulesIndex() },
    ],
};

function RuleFields({
    errors,
    options,
    rule,
}: {
    errors: FormErrors;
    options: Options;
    rule?: Rule;
}) {
    return (
        <>
            <Field label="Nama" htmlFor="name" error={errors.name}>
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={rule?.name}
                    required
                />
            </Field>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field label="Jenis" htmlFor="type" error={errors.type}>
                    <NativeSelect
                        {...inputProps('type', errors)}
                        options={options.types}
                        defaultValue={rule?.type ?? 'pelanggaran'}
                    />
                </Field>
                <Field
                    label="Poin"
                    htmlFor="points"
                    error={errors.points}
                    hint="Tulis angka positif; pelanggaran otomatis mengurangi."
                >
                    <Input
                        {...inputProps('points', errors)}
                        type="number"
                        min={1}
                        max={30}
                        defaultValue={rule ? Math.abs(rule.points) : 2}
                        required
                    />
                </Field>
                <Field
                    label="Tingkat"
                    htmlFor="severity"
                    error={errors.severity}
                    hint="Hanya untuk pelanggaran."
                >
                    <NativeSelect
                        {...inputProps('severity', errors)}
                        options={options.severities}
                        defaultValue={rule?.severity ?? 'ringan'}
                    />
                </Field>
                <Field
                    label="Berlaku di"
                    htmlFor="applies_to"
                    error={errors.applies_to}
                >
                    <NativeSelect
                        {...inputProps('applies_to', errors)}
                        options={options.scopes}
                        defaultValue={rule?.appliesTo ?? 'kelas'}
                    />
                </Field>
            </div>
            {rule && (
                <Field label="Status" htmlFor="is_active">
                    <NativeSelect
                        {...inputProps('is_active', errors)}
                        options={[
                            { value: '1', label: 'Aktif' },
                            { value: '0', label: 'Nonaktif' },
                        ]}
                        defaultValue={rule.isActive ? '1' : '0'}
                    />
                </Field>
            )}
        </>
    );
}
