import { Head, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Clock,
    Lock,
    Pencil,
    Plus,
    Shuffle,
    Trash2,
    Volume2,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import {
    Field,
    FormDialog,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    destroy as destroyBlueprint,
    index as blueprintsIndex,
    store as storeBlueprint,
    update as updateBlueprint,
} from '@/routes/blueprints';
import { index as examsIndex } from '@/routes/exams';
import type { Option } from '@/types';

type SectionForm = {
    name: string;
    categories: string[];
    topics: string[];
    question_count: string;
    minutes: string;
};

type BlueprintForm = {
    name: string;
    kind: string;
    description: string;
    duration_minutes: string;
    pass_percent: string;
    scoring_mode: string;
    navigation: string;
    audio_play_limit: string;
    shuffle_questions: boolean;
    shuffle_options: boolean;
    is_active: boolean;
    sections: SectionForm[];
};

type Blueprint = {
    id: number;
    name: string;
    kindLabel: string;
    description: string | null;
    duration: number;
    scoringLabel: string;
    navigationLabel: string;
    audioLimit: number;
    shuffleQuestions: boolean;
    shuffleOptions: boolean;
    isActive: boolean;
    examsCount: number;
    questionCount: number;
    passRule: string | null;
    sections: {
        name: string;
        categories: string;
        topics: string;
        count: number;
        available: number;
        minutes: number | null;
    }[];
    form: BlueprintForm;
};

type Options = {
    kinds: Option<string>[];
    scoring: Option<string>[];
    navigation: Option<string>[];
    categories: Option<string>[];
    topics: Option<string>[];
};

const emptySection: SectionForm = {
    name: '',
    categories: [],
    topics: [],
    question_count: '10',
    minutes: '',
};

const emptyForm: BlueprintForm = {
    name: '',
    kind: 'kuis_bab',
    description: '',
    duration_minutes: '30',
    pass_percent: '',
    scoring_mode: 'persentase',
    navigation: 'bebas',
    audio_play_limit: '0',
    shuffle_questions: true,
    shuffle_options: true,
    is_active: true,
    sections: [{ ...emptySection, name: 'Bagian 1' }],
};

export default function Blueprints({
    blueprints,
    canEdit,
    options,
}: {
    blueprints: Blueprint[];
    canEdit: boolean;
    options: Options;
}) {
    return (
        <>
            <Head title="Format tes" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Format tes"
                    description="Format (blueprint) menentukan bagian, jumlah soal per kategori, durasi, navigasi, batas putar audio, dan cara menilai. Ujian dibuat dari format ini dan soalnya diambil otomatis dari bank soal (K-020)."
                    action={
                        canEdit && (
                            <BlueprintDialog
                                options={options}
                                trigger={
                                    <Button>
                                        <Plus aria-hidden />
                                        Format baru
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {blueprints.map((blueprint) => (
                        <BlueprintCard
                            key={blueprint.id}
                            blueprint={blueprint}
                            canEdit={canEdit}
                            options={options}
                        />
                    ))}
                </div>
            </div>
        </>
    );
}

Blueprints.layout = {
    breadcrumbs: [
        { title: 'Ujian & Tryout', href: examsIndex() },
        { title: 'Format tes', href: blueprintsIndex() },
    ],
};

function BlueprintCard({
    blueprint,
    canEdit,
    options,
}: {
    blueprint: Blueprint;
    canEdit: boolean;
    options: Options;
}) {
    return (
        <SectionCard
            title={blueprint.name}
            description={blueprint.description ?? blueprint.kindLabel}
            className={cn(!blueprint.isActive && 'opacity-60')}
            action={
                canEdit && (
                    <div className="flex shrink-0 gap-1">
                        <BlueprintDialog
                            blueprint={blueprint}
                            options={options}
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8"
                                    aria-label={`Ubah ${blueprint.name}`}
                                >
                                    <Pencil aria-hidden />
                                </Button>
                            }
                        />
                        <FormDialog
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8"
                                    aria-label={`Hapus ${blueprint.name}`}
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            }
                            title={`Hapus ${blueprint.name}?`}
                            description={
                                blueprint.examsCount > 0
                                    ? `Format ini dipakai ${blueprint.examsCount} ujian, jadi hanya dinonaktifkan.`
                                    : 'Format dihapus permanen.'
                            }
                            form={destroyBlueprint.form(blueprint.id)}
                            submitLabel={
                                blueprint.examsCount > 0
                                    ? 'Nonaktifkan'
                                    : 'Hapus'
                            }
                            destructive
                        />
                    </div>
                )
            }
        >
            <div className="flex flex-wrap gap-1.5 text-xs">
                <Pill tone="info">{blueprint.kindLabel}</Pill>
                {!blueprint.isActive && <Pill>Nonaktif</Pill>}
                <Pill>
                    <Clock className="size-3" aria-hidden />
                    {blueprint.duration} menit
                </Pill>
                <Pill>{blueprint.questionCount} soal</Pill>
                {blueprint.navigationLabel.startsWith('Terkunci') && (
                    <Pill>
                        <Lock className="size-3" aria-hidden />
                        Terkunci per bagian
                    </Pill>
                )}
                {blueprint.audioLimit > 0 && (
                    <Pill>
                        <Volume2 className="size-3" aria-hidden />
                        Audio {blueprint.audioLimit}× putar
                    </Pill>
                )}
                {(blueprint.shuffleQuestions || blueprint.shuffleOptions) && (
                    <Pill>
                        <Shuffle className="size-3" aria-hidden />
                        Acak{' '}
                        {[
                            blueprint.shuffleQuestions && 'soal',
                            blueprint.shuffleOptions && 'pilihan',
                        ]
                            .filter(Boolean)
                            .join(' & ')}
                    </Pill>
                )}
            </div>

            <table className="mt-3 w-full text-sm">
                <thead>
                    <tr className="border-b text-left text-xs text-muted-foreground">
                        <th className="py-1.5 font-medium">Bagian</th>
                        <th className="py-1.5 font-medium">Kategori</th>
                        <th className="py-1.5 text-right font-medium">Soal</th>
                        <th className="py-1.5 text-right font-medium">
                            Di bank
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {blueprint.sections.map((section, index) => (
                        <tr key={index} className="border-b last:border-0">
                            <td className="py-1.5 pr-2">
                                {section.name}
                                {section.minutes && (
                                    <span className="text-xs text-muted-foreground">
                                        {' '}
                                        · {section.minutes} mnt
                                    </span>
                                )}
                            </td>
                            <td className="py-1.5 pr-2 text-xs text-muted-foreground">
                                {section.categories}
                                {section.topics && (
                                    <span className="block">
                                        Topik: {section.topics}
                                    </span>
                                )}
                            </td>
                            <td className="py-1.5 text-right tabular-nums">
                                {section.count}
                            </td>
                            <td
                                className={cn(
                                    'py-1.5 text-right tabular-nums',
                                    section.available < section.count
                                        ? 'font-medium text-amber-700 dark:text-amber-400'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {section.available}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <p className="mt-3 text-xs text-muted-foreground">
                {blueprint.scoringLabel}
                {blueprint.passRule && ` · ${blueprint.passRule}`}
                {blueprint.examsCount > 0 &&
                    ` · dipakai ${blueprint.examsCount} ujian`}
            </p>
        </SectionCard>
    );
}

function BlueprintDialog({
    blueprint,
    options,
    trigger,
}: {
    blueprint?: Blueprint;
    options: Options;
    trigger: React.ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm<BlueprintForm>(blueprint?.form ?? emptyForm);
    const { data, setData, processing } = form;
    const errors = form.errors as Record<string, string | undefined>;

    const setSection = (index: number, patch: Partial<SectionForm>) =>
        setData(
            'sections',
            data.sections.map((section, i) =>
                i === index ? { ...section, ...patch } : section,
            ),
        );

    const moveSection = (index: number, step: number) => {
        const next = [...data.sections];
        const [section] = next.splice(index, 1);
        next.splice(index + step, 0, section);
        setData('sections', next);
    };

    const toggle = (list: string[], value: string) =>
        list.includes(value)
            ? list.filter((item) => item !== value)
            : [...list, value];

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const done = {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);

                if (!blueprint) {
                    form.reset();
                }
            },
        };

        if (blueprint) {
            form.put(updateBlueprint.url(blueprint.id), done);
        } else {
            form.post(storeBlueprint.url(), done);
        }
    };

    const totalQuestions = data.sections.reduce(
        (sum, section) => sum + (Number(section.question_count) || 0),
        0,
    );

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>
                        {blueprint
                            ? `Ubah ${blueprint.name}`
                            : 'Format tes baru'}
                    </DialogTitle>
                    <DialogDescription>
                        Mengubah format tidak mengubah soal ujian yang sudah
                        dibuat. Ujian baru memakai format terbaru.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="grid gap-4">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Nama format"
                            htmlFor="bp-name"
                            error={errors.name}
                        >
                            <Input
                                id="bp-name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                placeholder="Tryout IM Japan bab 1–12"
                            />
                        </Field>
                        <Field
                            label="Jenis"
                            htmlFor="bp-kind"
                            error={errors.kind}
                        >
                            <NativeSelect
                                id="bp-kind"
                                options={options.kinds}
                                value={data.kind}
                                onChange={(e) =>
                                    setData('kind', e.target.value)
                                }
                            />
                        </Field>
                    </div>
                    <Field
                        label="Keterangan"
                        htmlFor="bp-description"
                        error={errors.description}
                    >
                        <Textarea
                            id="bp-description"
                            rows={2}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                        />
                    </Field>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        <Field
                            label="Durasi (menit)"
                            htmlFor="bp-duration"
                            error={errors.duration_minutes}
                        >
                            <Input
                                id="bp-duration"
                                type="number"
                                min={1}
                                value={data.duration_minutes}
                                onChange={(e) =>
                                    setData('duration_minutes', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Cara nilai"
                            htmlFor="bp-scoring"
                            error={errors.scoring_mode}
                        >
                            <NativeSelect
                                id="bp-scoring"
                                options={options.scoring}
                                value={data.scoring_mode}
                                onChange={(e) =>
                                    setData('scoring_mode', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Nilai lulus (%)"
                            htmlFor="bp-pass"
                            error={errors.pass_percent}
                            hint="Kosong untuk tryout/matematika: ambang dari rule set."
                        >
                            <Input
                                id="bp-pass"
                                type="number"
                                min={1}
                                max={100}
                                value={data.pass_percent}
                                onChange={(e) =>
                                    setData('pass_percent', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Batas putar audio"
                            htmlFor="bp-audio"
                            error={errors.audio_play_limit}
                            hint="0 = bebas"
                        >
                            <Input
                                id="bp-audio"
                                type="number"
                                min={0}
                                max={5}
                                value={data.audio_play_limit}
                                onChange={(e) =>
                                    setData('audio_play_limit', e.target.value)
                                }
                            />
                        </Field>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Navigasi"
                            htmlFor="bp-navigation"
                            error={errors.navigation}
                        >
                            <NativeSelect
                                id="bp-navigation"
                                options={options.navigation}
                                value={data.navigation}
                                onChange={(e) =>
                                    setData('navigation', e.target.value)
                                }
                            />
                        </Field>
                        <div className="flex flex-wrap items-end gap-x-5 gap-y-2 pb-2 text-sm">
                            <Check
                                label="Acak urutan soal"
                                checked={data.shuffle_questions}
                                onChange={(v) =>
                                    setData('shuffle_questions', v)
                                }
                            />
                            <Check
                                label="Acak pilihan"
                                checked={data.shuffle_options}
                                onChange={(v) => setData('shuffle_options', v)}
                            />
                            <Check
                                label="Aktif"
                                checked={data.is_active}
                                onChange={(v) => setData('is_active', v)}
                            />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center justify-between">
                            <h3 className="text-sm font-semibold">
                                Bagian ({totalQuestions} soal)
                            </h3>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    setData('sections', [
                                        ...data.sections,
                                        {
                                            ...emptySection,
                                            name: `Bagian ${data.sections.length + 1}`,
                                        },
                                    ])
                                }
                                disabled={data.sections.length >= 10}
                            >
                                <Plus aria-hidden />
                                Tambah bagian
                            </Button>
                        </div>
                        <InputError message={errors.sections} />
                        {data.sections.map((section, index) => (
                            <fieldset
                                key={index}
                                className="grid gap-3 rounded-lg border p-3"
                            >
                                <legend className="sr-only">
                                    Bagian {index + 1}
                                </legend>
                                <div className="flex flex-wrap items-end gap-2">
                                    <Field
                                        label="Nama bagian"
                                        htmlFor={`sec-${index}-name`}
                                        error={errors[`sections.${index}.name`]}
                                        className="min-w-48 flex-1"
                                    >
                                        <Input
                                            id={`sec-${index}-name`}
                                            value={section.name}
                                            onChange={(e) =>
                                                setSection(index, {
                                                    name: e.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Jumlah soal"
                                        htmlFor={`sec-${index}-count`}
                                        error={
                                            errors[
                                                `sections.${index}.question_count`
                                            ]
                                        }
                                        className="w-28"
                                    >
                                        <Input
                                            id={`sec-${index}-count`}
                                            type="number"
                                            min={1}
                                            value={section.question_count}
                                            onChange={(e) =>
                                                setSection(index, {
                                                    question_count:
                                                        e.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Menit"
                                        htmlFor={`sec-${index}-minutes`}
                                        error={
                                            errors[`sections.${index}.minutes`]
                                        }
                                        className="w-24"
                                    >
                                        <Input
                                            id={`sec-${index}-minutes`}
                                            type="number"
                                            min={1}
                                            placeholder="—"
                                            value={section.minutes}
                                            onChange={(e) =>
                                                setSection(index, {
                                                    minutes: e.target.value,
                                                })
                                            }
                                        />
                                    </Field>
                                    <div className="flex gap-1 pb-0.5">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-8"
                                            aria-label="Naikkan bagian"
                                            disabled={index === 0}
                                            onClick={() =>
                                                moveSection(index, -1)
                                            }
                                        >
                                            <ArrowUp aria-hidden />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-8"
                                            aria-label="Turunkan bagian"
                                            disabled={
                                                index ===
                                                data.sections.length - 1
                                            }
                                            onClick={() =>
                                                moveSection(index, 1)
                                            }
                                        >
                                            <ArrowDown aria-hidden />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-8"
                                            aria-label="Hapus bagian"
                                            disabled={
                                                data.sections.length === 1
                                            }
                                            onClick={() =>
                                                setData(
                                                    'sections',
                                                    data.sections.filter(
                                                        (_, i) => i !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 aria-hidden />
                                        </Button>
                                    </div>
                                </div>
                                <div className="grid gap-1.5">
                                    <span className="text-xs font-medium">
                                        Kategori soal
                                    </span>
                                    <Chips
                                        options={options.categories}
                                        selected={section.categories}
                                        onToggle={(value) =>
                                            setSection(index, {
                                                categories: toggle(
                                                    section.categories,
                                                    value,
                                                ),
                                            })
                                        }
                                    />
                                    <InputError
                                        message={
                                            errors[
                                                `sections.${index}.categories`
                                            ]
                                        }
                                    />
                                </div>
                                {section.categories.includes('matematika') && (
                                    <div className="grid gap-1.5">
                                        <span className="text-xs font-medium">
                                            Topik matematika{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (kosong = semua; satu paket soal
                                                per ujian)
                                            </span>
                                        </span>
                                        <Chips
                                            options={options.topics}
                                            selected={section.topics}
                                            onToggle={(value) =>
                                                setSection(index, {
                                                    topics: toggle(
                                                        section.topics,
                                                        value,
                                                    ),
                                                })
                                            }
                                        />
                                    </div>
                                )}
                            </fieldset>
                        ))}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function Check({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <label className="flex cursor-pointer items-center gap-2">
            <input
                type="checkbox"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                className="size-4 accent-primary"
            />
            {label}
        </label>
    );
}

function Chips({
    options,
    selected,
    onToggle,
}: {
    options: Option<string>[];
    selected: string[];
    onToggle: (value: string) => void;
}) {
    return (
        <div className="flex flex-wrap gap-1.5">
            {options.map((option) => {
                const active = selected.includes(option.value);

                return (
                    <button
                        key={option.value}
                        type="button"
                        aria-pressed={active}
                        onClick={() => onToggle(option.value)}
                        className={cn(
                            'rounded-md border px-2 py-1 text-xs',
                            active
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )}
                    >
                        {option.label}
                    </button>
                );
            })}
        </div>
    );
}
