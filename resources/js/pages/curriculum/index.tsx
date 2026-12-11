import { Head, router } from '@inertiajs/react';
import { Check, ChevronRight, Pencil, Plus, Star, Trash2 } from 'lucide-react';
import CurriculumController from '@/actions/App/Http/Controllers/CurriculumController';
import {
    CheckField,
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import { Meter } from '@/components/lms/meter';
import { PageHeader, SampleNotice } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { index as curriculumIndex } from '@/routes/curriculum';

type Item = {
    id: number;
    type: string;
    term_ja: string;
    reading: string | null;
    romaji: string | null;
    meaning_id: string;
    example_ja: string | null;
    example_id: string | null;
};

type Unit = {
    id: number;
    code: string;
    level: number;
    title: string;
    titleJa: string | null;
    summary: string | null;
    canDo: string | null;
    targetCefr: string | null;
    isSelectionCritical: boolean;
    isSample: boolean;
    estimatedSessions: number;
    itemsCount: number;
    taughtOn: string | null;
    form: {
        title: string;
        title_ja: string;
        summary: string;
        can_do: string;
        target_cefr: string;
        estimated_sessions: number;
        is_selection_critical: boolean;
    };
    items: Item[];
};

type Progress = {
    id: number;
    name: string;
    batch: string;
    teacher: string | null;
    taughtCount: number;
    totalUnits: number;
    criticalTaught: number;
    criticalTotal: number;
    lastUnit: string | null;
    nextUnit: string | null;
};

type Props = {
    program: string | null;
    units: Unit[];
    levels: Record<string, string>;
    progress: Progress[];
    selectedClassroom: number | null;
    canEdit: boolean;
    itemTypes: Option<string>[];
};

export default function CurriculumIndex({
    program,
    units,
    levels,
    progress,
    selectedClassroom,
    canEdit,
    itemTypes,
}: Props) {
    const select = (id: number | null) =>
        router.get(
            curriculumIndex.url({
                query: {
                    kelas:
                        id === selectedClassroom
                            ? undefined
                            : (id ?? undefined),
                },
            }),
            {},
            { preserveScroll: true, preserveState: true },
        );
    const selected = progress.find((p) => p.id === selectedClassroom);
    const byLevel = Object.entries(levels).map(([level, label]) => ({
        level: Number(level),
        label,
        units: units.filter((unit) => unit.level === Number(level)),
    }));

    return (
        <>
            <Head title="Kurikulum" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={`Kurikulum ${program ?? ''}`}
                    description="Kana + 35 bab mengikuti urutan tata bahasa pemula yang umum. Bintang = bab yang diujikan di seleksi IM Japan (bab 1–12)."
                />
                <SampleNotice>
                    Judul bab, kosakata, dan contoh kalimat adalah konten
                    orisinal untuk demo (K-010). Daftar isi Tekisuto asli
                    dimasukkan setelah LPK mengirimkannya.
                </SampleNotice>

                {progress.length > 0 && (
                    <section className="space-y-2">
                        <h2 className="text-sm font-semibold text-muted-foreground">
                            Progres bab per kelas
                            <span className="ml-2 font-normal">
                                (dari bab yang ditandai guru saat absen; klik
                                kelas untuk melihat bab yang sudah diajarkan)
                            </span>
                        </h2>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {progress.map((row) => (
                                <button
                                    key={row.id}
                                    type="button"
                                    onClick={() => select(row.id)}
                                    aria-pressed={row.id === selectedClassroom}
                                    className={cn(
                                        'flex flex-col gap-2 rounded-xl border bg-card p-3 text-left transition-colors hover:bg-muted/40',
                                        row.id === selectedClassroom &&
                                            'ring-2 ring-sky-400 dark:ring-sky-700',
                                    )}
                                >
                                    <div className="flex items-baseline justify-between gap-2">
                                        <span className="font-semibold">
                                            Kelas {row.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {row.teacher}
                                        </span>
                                    </div>
                                    <Meter
                                        value={row.criticalTaught}
                                        max={row.criticalTotal}
                                        label="Bab kritis seleksi"
                                        valueLabel={`${row.criticalTaught}/${row.criticalTotal}`}
                                    />
                                    <div className="text-xs text-muted-foreground">
                                        {row.taughtCount}/{row.totalUnits} bab ·
                                        terakhir: {row.lastUnit ?? '—'}
                                    </div>
                                    {row.nextUnit && (
                                        <div className="text-xs">
                                            Berikutnya:{' '}
                                            <span className="font-medium">
                                                {row.nextUnit}
                                            </span>
                                        </div>
                                    )}
                                </button>
                            ))}
                        </div>
                        {selected && (
                            <p className="text-xs text-muted-foreground">
                                Menampilkan progres Kelas {selected.name}.{' '}
                                <button
                                    type="button"
                                    className="underline"
                                    onClick={() => select(null)}
                                >
                                    Sembunyikan
                                </button>
                            </p>
                        )}
                    </section>
                )}

                {byLevel.map((group) => (
                    <section key={group.level} className="space-y-2">
                        <h2 className="text-sm font-semibold text-muted-foreground">
                            {group.label}
                        </h2>
                        <div className="divide-y rounded-xl border bg-card">
                            {group.units.map((unit) => (
                                <UnitRow
                                    key={unit.id}
                                    unit={unit}
                                    canEdit={canEdit}
                                    itemTypes={itemTypes}
                                    showProgress={selected !== undefined}
                                />
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

CurriculumIndex.layout = {
    breadcrumbs: [{ title: 'Kurikulum', href: curriculumIndex() }],
};

function UnitRow({
    unit,
    canEdit,
    itemTypes,
    showProgress,
}: {
    unit: Unit;
    canEdit: boolean;
    itemTypes: Option<string>[];
    showProgress: boolean;
}) {
    const header = (
        <div className="flex flex-1 flex-wrap items-center gap-x-3 gap-y-1 text-left">
            <span className="w-16 shrink-0 font-mono text-xs text-muted-foreground">
                {unit.code}
            </span>
            <span className="font-medium">{unit.title}</span>
            {unit.isSelectionCritical && (
                <Star
                    className="size-3.5 fill-amber-400 text-amber-500"
                    aria-label="Diujikan di seleksi"
                />
            )}
            {unit.titleJa && (
                <span lang="ja" className="text-sm text-muted-foreground">
                    {unit.titleJa}
                </span>
            )}
            <span className="ml-auto flex items-center gap-1.5">
                {showProgress &&
                    (unit.taughtOn ? (
                        <Pill tone="good">
                            <Check className="size-3" aria-hidden />
                            {unit.taughtOn}
                        </Pill>
                    ) : (
                        <Pill>Belum</Pill>
                    ))}
                {unit.targetCefr && <Pill>{unit.targetCefr}</Pill>}
                {unit.itemsCount > 0 && (
                    <Pill tone="info">{unit.itemsCount} materi</Pill>
                )}
            </span>
        </div>
    );

    return (
        <Collapsible>
            <CollapsibleTrigger className="group flex w-full items-center gap-2 px-4 py-2.5 hover:bg-muted/50">
                <ChevronRight className="size-4 shrink-0 text-muted-foreground transition-transform group-data-[state=open]:rotate-90" />
                {header}
            </CollapsibleTrigger>
            <CollapsibleContent className="space-y-3 border-t bg-muted/30 px-4 py-3 pl-10 text-sm">
                {canEdit && (
                    <div className="flex flex-wrap gap-2">
                        <FormDialog
                            title={`Ubah ${unit.code}`}
                            form={CurriculumController.update.form(unit.id)}
                            wide
                            trigger={
                                <Button size="sm" variant="outline">
                                    <Pencil aria-hidden />
                                    Ubah bab
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <UnitFields
                                    values={unit.form}
                                    errors={errors}
                                />
                            )}
                        </FormDialog>
                        <FormDialog
                            title={`Tambah materi ${unit.code}`}
                            form={CurriculumController.storeItem.form(unit.id)}
                            wide
                            trigger={
                                <Button size="sm" variant="outline">
                                    <Plus aria-hidden />
                                    Materi
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <ItemFields
                                    values={{ type: 'kosakata' }}
                                    errors={errors}
                                    itemTypes={itemTypes}
                                />
                            )}
                        </FormDialog>
                    </div>
                )}
                {unit.summary && <p>{unit.summary}</p>}
                {unit.canDo && (
                    <p>
                        <span className="font-medium">Target bisa: </span>
                        {unit.canDo}
                    </p>
                )}
                {unit.items.length === 0 ? (
                    <p className="text-muted-foreground">
                        Materi bab ini belum diisi.
                        {canEdit && ' Tambahkan lewat tombol Materi.'}
                    </p>
                ) : (
                    <ItemTable
                        items={unit.items}
                        canEdit={canEdit}
                        itemTypes={itemTypes}
                    />
                )}
            </CollapsibleContent>
        </Collapsible>
    );
}

function Term({ term, reading }: { term: string; reading: string | null }) {
    // Furigana only when the reading differs from what is written (kanji).
    if (!reading || reading === term) {
        return <span lang="ja">{term}</span>;
    }

    return (
        <ruby lang="ja">
            {term}
            <rt className="text-[0.6em]">{reading}</rt>
        </ruby>
    );
}

function ItemActions({
    item,
    itemTypes,
}: {
    item: Item;
    itemTypes: Option<string>[];
}) {
    return (
        <span className="ml-2 inline-flex shrink-0 align-middle">
            <FormDialog
                title="Ubah materi"
                form={CurriculumController.updateItem.form(item.id)}
                wide
                trigger={
                    <button
                        type="button"
                        className="rounded p-0.5 text-muted-foreground hover:bg-accent hover:text-foreground"
                        aria-label={`Ubah ${item.term_ja}`}
                    >
                        <Pencil className="size-3" aria-hidden />
                    </button>
                }
            >
                {({ errors }) => (
                    <ItemFields
                        values={item}
                        errors={errors}
                        itemTypes={itemTypes}
                    />
                )}
            </FormDialog>
            <FormDialog
                title="Hapus materi ini?"
                description={item.term_ja}
                form={CurriculumController.destroyItem.form(item.id)}
                submitLabel="Hapus"
                destructive
                trigger={
                    <button
                        type="button"
                        className="rounded p-0.5 text-muted-foreground hover:bg-accent hover:text-foreground"
                        aria-label={`Hapus ${item.term_ja}`}
                    >
                        <Trash2 className="size-3" aria-hidden />
                    </button>
                }
            />
        </span>
    );
}

function UnitFields({
    values,
    errors,
}: {
    values: Unit['form'];
    errors: FormErrors;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Judul" htmlFor="title" error={errors.title}>
                <Input
                    {...inputProps('title', errors)}
                    defaultValue={values.title}
                    required
                />
            </Field>
            <Field
                label="Judul Jepang"
                htmlFor="title_ja"
                error={errors.title_ja}
            >
                <Input
                    {...inputProps('title_ja', errors)}
                    lang="ja"
                    defaultValue={values.title_ja}
                />
            </Field>
            <Field
                label="Ringkasan"
                htmlFor="summary"
                error={errors.summary}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('summary', errors)}
                    defaultValue={values.summary}
                    rows={2}
                />
            </Field>
            <Field
                label="Target bisa (can-do)"
                htmlFor="can_do"
                error={errors.can_do}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('can_do', errors)}
                    defaultValue={values.can_do}
                    rows={2}
                />
            </Field>
            <Field
                label="Target CEFR"
                htmlFor="target_cefr"
                error={errors.target_cefr}
            >
                <NativeSelect
                    {...inputProps('target_cefr', errors)}
                    options={[
                        { value: 'A1', label: 'A1' },
                        { value: 'A2', label: 'A2' },
                        { value: 'B1', label: 'B1' },
                    ]}
                    placeholder="—"
                    defaultValue={values.target_cefr}
                />
            </Field>
            <Field
                label="Perkiraan sesi"
                htmlFor="estimated_sessions"
                error={errors.estimated_sessions}
            >
                <Input
                    {...inputProps('estimated_sessions', errors)}
                    type="number"
                    min={1}
                    defaultValue={values.estimated_sessions}
                />
            </Field>
            <div className="sm:col-span-2">
                <CheckField
                    name="is_selection_critical"
                    label="Kritis seleksi"
                    description="Diujikan di tes bahasa seleksi IM Japan."
                    defaultChecked={values.is_selection_critical}
                />
            </div>
        </div>
    );
}

function ItemFields({
    values,
    errors,
    itemTypes,
}: {
    values: Partial<Item>;
    errors: FormErrors;
    itemTypes: Option<string>[];
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Jenis" htmlFor="type" error={errors.type}>
                <NativeSelect
                    {...inputProps('type', errors)}
                    options={itemTypes}
                    defaultValue={values.type}
                />
            </Field>
            <Field label="Teks Jepang" htmlFor="term_ja" error={errors.term_ja}>
                <Input
                    {...inputProps('term_ja', errors)}
                    lang="ja"
                    defaultValue={values.term_ja}
                    required
                />
            </Field>
            <Field
                label="Cara baca (furigana)"
                htmlFor="reading"
                error={errors.reading}
                hint="Isi bila ada kanji."
            >
                <Input
                    {...inputProps('reading', errors)}
                    lang="ja"
                    defaultValue={values.reading ?? ''}
                />
            </Field>
            <Field label="Romaji" htmlFor="romaji" error={errors.romaji}>
                <Input
                    {...inputProps('romaji', errors)}
                    defaultValue={values.romaji ?? ''}
                />
            </Field>
            <Field
                label="Arti"
                htmlFor="meaning_id"
                error={errors.meaning_id}
                className="sm:col-span-2"
            >
                <Input
                    {...inputProps('meaning_id', errors)}
                    defaultValue={values.meaning_id}
                    required
                />
            </Field>
            <Field
                label="Contoh kalimat"
                htmlFor="example_ja"
                error={errors.example_ja}
            >
                <Input
                    {...inputProps('example_ja', errors)}
                    lang="ja"
                    defaultValue={values.example_ja ?? ''}
                />
            </Field>
            <Field
                label="Arti contoh"
                htmlFor="example_id"
                error={errors.example_id}
            >
                <Input
                    {...inputProps('example_id', errors)}
                    defaultValue={values.example_id ?? ''}
                />
            </Field>
        </div>
    );
}

function ItemTable({
    items,
    canEdit,
    itemTypes,
}: {
    items: Item[];
    canEdit: boolean;
    itemTypes: Option<string>[];
}) {
    const vocabulary = items.filter((item) => item.type === 'kosakata');
    const patterns = items.filter((item) => item.type !== 'kosakata');

    return (
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
            {vocabulary.length > 0 && (
                <div>
                    <h3 className="mb-1 text-xs font-medium text-muted-foreground">
                        Kosakata
                    </h3>
                    <ul className="divide-y rounded-lg border bg-card">
                        {vocabulary.map((item) => (
                            <li
                                key={item.id}
                                className="flex items-baseline justify-between gap-3 px-3 py-1.5"
                            >
                                <span className="text-base">
                                    <Term
                                        term={item.term_ja}
                                        reading={item.reading}
                                    />
                                    {item.romaji && (
                                        <span className="ml-2 text-xs text-muted-foreground">
                                            {item.romaji}
                                        </span>
                                    )}
                                </span>
                                <span className="text-right">
                                    {item.meaning_id}
                                    {canEdit && (
                                        <ItemActions
                                            item={item}
                                            itemTypes={itemTypes}
                                        />
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {patterns.length > 0 && (
                <div>
                    <h3 className="mb-1 text-xs font-medium text-muted-foreground">
                        Pola kalimat
                    </h3>
                    <ul className="divide-y rounded-lg border bg-card">
                        {patterns.map((item) => (
                            <li key={item.id} className="space-y-0.5 px-3 py-2">
                                <div className="flex items-baseline justify-between gap-3">
                                    <span lang="ja" className="text-base">
                                        {item.term_ja}
                                    </span>
                                    <span className="text-right text-muted-foreground">
                                        {item.meaning_id}
                                        {canEdit && (
                                            <ItemActions
                                                item={item}
                                                itemTypes={itemTypes}
                                            />
                                        )}
                                    </span>
                                </div>
                                {item.example_ja && (
                                    <div className="text-xs">
                                        <span lang="ja">{item.example_ja}</span>
                                        <span className="text-muted-foreground">
                                            {' '}
                                            — {item.example_id}
                                        </span>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}
