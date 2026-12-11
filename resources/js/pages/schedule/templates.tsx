import { Head } from '@inertiajs/react';
import { Copy, Pencil, Plus, Star, Trash2 } from 'lucide-react';
import ScheduleTemplateController from '@/actions/App/Http/Controllers/ScheduleTemplateController';
import {
    CheckField,
    ChoiceChips,
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index as scheduleIndex } from '@/routes/schedule';
import { index as templatesIndex } from '@/routes/schedule-templates';
import type { Option } from '@/types';

type SlotForm = {
    day_of_week: string[];
    starts_at: string;
    ends_at: string;
    session_type: string;
    label: string;
    audience: string;
    is_tentative: boolean;
    notes: string;
};

type Slot = {
    id: number;
    day: number;
    time: string;
    type: string;
    typeLabel: string;
    label: string | null;
    audience: string;
    isTentative: boolean;
    notes: string | null;
    form: SlotForm;
};

type Template = {
    id: number;
    name: string;
    description: string | null;
    isDefault: boolean;
    program: string | null;
    classrooms: string[];
    weeklyMinutes: number;
    form: {
        name: string;
        description: string;
        program_id: string;
        is_default: boolean;
    };
    slots: Slot[];
};

type Options = {
    days: Option<string>[];
    sessionTypes: Option<string>[];
    programs: Option<string>[];
    audiences: Option<string>[];
};

export default function ScheduleTemplates({
    templates,
    options,
}: {
    templates: Template[];
    options: Options;
}) {
    return (
        <>
            <Head title="Template jadwal" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Template jadwal"
                    description="Slot mingguan yang dipakai untuk membuat sesi kelas. Jadwal LPK belum final (K-030, K-031), jadi slot bisa diubah dan ditandai 'belum fix'. Perubahan berlaku untuk sesi yang dibuat berikutnya."
                    action={
                        <FormDialog
                            title="Template baru"
                            form={ScheduleTemplateController.store.form()}
                            trigger={
                                <Button>
                                    <Plus aria-hidden />
                                    Template
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <TemplateFields
                                    values={{}}
                                    errors={errors}
                                    programs={options.programs}
                                />
                            )}
                        </FormDialog>
                    }
                />

                {templates.length === 0 && (
                    <EmptyState>Belum ada template jadwal.</EmptyState>
                )}

                {templates.map((template) => (
                    <TemplateCard
                        key={template.id}
                        template={template}
                        options={options}
                    />
                ))}
            </div>
        </>
    );
}

ScheduleTemplates.layout = {
    breadcrumbs: [
        { title: 'Kelas & jadwal', href: scheduleIndex() },
        { title: 'Template jadwal', href: templatesIndex() },
    ],
};

function TemplateCard({
    template,
    options,
}: {
    template: Template;
    options: Options;
}) {
    const hours = Math.round((template.weeklyMinutes / 60) * 10) / 10;

    return (
        <SectionCard
            title={template.name}
            description={
                <>
                    {template.description}
                    <span className="mt-1 block">
                        {hours} jam kelas per minggu ·{' '}
                        {template.classrooms.length > 0
                            ? `dipakai kelas ${template.classrooms.join(', ')}`
                            : 'belum dipakai kelas'}
                        {template.program && ` · ${template.program}`}
                    </span>
                </>
            }
            action={
                <div className="flex flex-wrap items-center justify-end gap-1">
                    {template.isDefault && (
                        <Pill tone="info">
                            <Star className="size-3" aria-hidden />
                            Bawaan
                        </Pill>
                    )}
                    <FormDialog
                        title="Tambah slot"
                        description="Pilih beberapa hari sekaligus untuk slot yang sama (mis. Selasa–Kamis dan Sabtu)."
                        form={ScheduleTemplateController.storeSlot.form(
                            template.id,
                        )}
                        submitLabel="Tambah slot"
                        wide
                        trigger={
                            <Button size="sm">
                                <Plus aria-hidden />
                                Slot
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <SlotFields
                                values={{
                                    day_of_week: [],
                                    audience: 'kelas',
                                    session_type: 'bahasa',
                                }}
                                errors={errors}
                                options={options}
                                multiDay
                            />
                        )}
                    </FormDialog>
                    <FormDialog
                        title={`Ubah ${template.name}`}
                        form={ScheduleTemplateController.update.form(
                            template.id,
                        )}
                        trigger={
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label="Ubah template"
                            >
                                <Pencil aria-hidden />
                            </Button>
                        }
                    >
                        {({ errors }) => (
                            <TemplateFields
                                values={template.form}
                                errors={errors}
                                programs={options.programs}
                            />
                        )}
                    </FormDialog>
                    <FormDialog
                        title={`Salin ${template.name}?`}
                        description="Template baru dibuat dengan slot yang sama. Cocok untuk membuat jadwal kelas siang atau jadwal masa tryout."
                        form={ScheduleTemplateController.duplicate.form(
                            template.id,
                        )}
                        submitLabel="Salin"
                        trigger={
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label="Salin template"
                            >
                                <Copy aria-hidden />
                            </Button>
                        }
                    />
                    {template.classrooms.length === 0 && (
                        <FormDialog
                            title={`Hapus ${template.name}?`}
                            description="Semua slotnya ikut terhapus. Sesi yang sudah dibuat tetap ada."
                            form={ScheduleTemplateController.destroy.form(
                                template.id,
                            )}
                            submitLabel="Hapus"
                            destructive
                            trigger={
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    aria-label="Hapus template"
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            }
                        />
                    )}
                </div>
            }
            contentClassName="p-0"
        >
            <div className="grid grid-cols-1 divide-y md:grid-cols-7 md:divide-x md:divide-y-0">
                {options.days.map((day) => {
                    const slots = template.slots.filter(
                        (slot) => String(slot.day) === day.value,
                    );

                    return (
                        <div
                            key={day.value}
                            className="flex flex-col gap-1.5 p-2"
                        >
                            <div className="px-1 text-xs font-semibold text-muted-foreground">
                                {day.label}
                            </div>
                            {slots.length === 0 ? (
                                <div className="px-1 pb-1 text-xs text-muted-foreground/70">
                                    Libur
                                </div>
                            ) : (
                                slots.map((slot) => (
                                    <SlotChip
                                        key={slot.id}
                                        slot={slot}
                                        options={options}
                                    />
                                ))
                            )}
                        </div>
                    );
                })}
            </div>
        </SectionCard>
    );
}

function SlotChip({ slot, options }: { slot: Slot; options: Options }) {
    return (
        <div
            className={cn(
                'group rounded-md border px-2 py-1.5 text-xs',
                slot.audience === 'asrama' && 'border-dashed bg-muted/40',
                slot.type.startsWith('fmd') &&
                    'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/30',
            )}
        >
            <div className="flex items-center justify-between gap-1">
                <span className="font-semibold tabular-nums">{slot.time}</span>
                <span className="flex opacity-70 group-hover:opacity-100">
                    <FormDialog
                        title={`Ubah slot ${slot.time}`}
                        form={ScheduleTemplateController.updateSlot.form(
                            slot.id,
                        )}
                        wide
                        trigger={
                            <button
                                type="button"
                                className="rounded p-0.5 hover:bg-accent"
                                aria-label={`Ubah slot ${slot.time}`}
                            >
                                <Pencil className="size-3" aria-hidden />
                            </button>
                        }
                    >
                        {({ errors }) => (
                            <SlotFields
                                values={slot.form}
                                errors={errors}
                                options={options}
                                multiDay={false}
                            />
                        )}
                    </FormDialog>
                    <FormDialog
                        title={`Hapus slot ${slot.time}?`}
                        description="Sesi yang sudah dibuat dari slot ini tetap ada."
                        form={ScheduleTemplateController.destroySlot.form(
                            slot.id,
                        )}
                        submitLabel="Hapus"
                        destructive
                        trigger={
                            <button
                                type="button"
                                className="rounded p-0.5 hover:bg-accent"
                                aria-label={`Hapus slot ${slot.time}`}
                            >
                                <Trash2 className="size-3" aria-hidden />
                            </button>
                        }
                    />
                </span>
            </div>
            <div className="leading-snug">{slot.label ?? slot.typeLabel}</div>
            <div className="mt-0.5 flex flex-wrap gap-1">
                {slot.audience === 'asrama' && <Pill>Asrama</Pill>}
                {slot.isTentative && <Pill tone="warning">belum fix</Pill>}
            </div>
        </div>
    );
}

function TemplateFields({
    values,
    errors,
    programs,
}: {
    values: Partial<Template['form']>;
    errors: FormErrors;
    programs: Option<string>[];
}) {
    return (
        <>
            <Field label="Nama template" htmlFor="name" error={errors.name}>
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values.name}
                    placeholder="Mis. Jadwal kelas siang"
                    required
                />
            </Field>
            <Field
                label="Program"
                htmlFor="program_id"
                error={errors.program_id}
            >
                <NativeSelect
                    {...inputProps('program_id', errors)}
                    options={programs}
                    placeholder="— Semua program —"
                    defaultValue={values.program_id ?? ''}
                />
            </Field>
            <Field
                label="Keterangan"
                htmlFor="description"
                error={errors.description}
            >
                <Textarea
                    {...inputProps('description', errors)}
                    defaultValue={values.description}
                    rows={2}
                />
            </Field>
            <CheckField
                name="is_default"
                label="Jadikan template bawaan"
                description="Dipilih otomatis saat membuat kelas baru."
                defaultChecked={values.is_default}
            />
        </>
    );
}

function SlotFields({
    values,
    errors,
    options,
    multiDay,
}: {
    values: Partial<SlotForm>;
    errors: FormErrors;
    options: Options;
    multiDay: boolean;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
                label={multiDay ? 'Hari' : 'Hari'}
                error={errors.day_of_week ?? errors['day_of_week.0']}
                className="sm:col-span-2"
            >
                {multiDay ? (
                    <ChoiceChips
                        name="day_of_week"
                        options={options.days}
                        defaultValue={values.day_of_week}
                    />
                ) : (
                    <NativeSelect
                        name="day_of_week[]"
                        options={options.days}
                        defaultValue={values.day_of_week?.[0]}
                    />
                )}
            </Field>
            <Field label="Mulai" htmlFor="starts_at" error={errors.starts_at}>
                <Input
                    {...inputProps('starts_at', errors)}
                    type="time"
                    defaultValue={values.starts_at}
                    required
                />
            </Field>
            <Field label="Selesai" htmlFor="ends_at" error={errors.ends_at}>
                <Input
                    {...inputProps('ends_at', errors)}
                    type="time"
                    defaultValue={values.ends_at}
                    required
                />
            </Field>
            <Field
                label="Jenis sesi"
                htmlFor="session_type"
                error={errors.session_type}
            >
                <NativeSelect
                    {...inputProps('session_type', errors)}
                    options={options.sessionTypes}
                    defaultValue={values.session_type}
                />
            </Field>
            <Field label="Untuk" htmlFor="audience" error={errors.audience}>
                <NativeSelect
                    {...inputProps('audience', errors)}
                    options={options.audiences}
                    defaultValue={values.audience}
                />
            </Field>
            <Field
                label="Label"
                htmlFor="label"
                error={errors.label}
                className="sm:col-span-2"
                hint="Tampil di jadwal, mis. 'Sesi 1 — Bab baru'."
            >
                <Input
                    {...inputProps('label', errors)}
                    defaultValue={values.label}
                    maxLength={120}
                />
            </Field>
            <Field
                label="Catatan"
                htmlFor="notes"
                error={errors.notes}
                className="sm:col-span-2"
            >
                <Input
                    {...inputProps('notes', errors)}
                    defaultValue={values.notes}
                    maxLength={255}
                />
            </Field>
            <div className="sm:col-span-2">
                <CheckField
                    name="is_tentative"
                    label="Jam belum fix"
                    description="Ditandai di jadwal sampai LPK memastikan jamnya."
                    defaultChecked={values.is_tentative}
                />
            </div>
        </div>
    );
}
