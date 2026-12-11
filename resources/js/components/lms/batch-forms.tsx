import { Input } from '@/components/ui/input';
import type { Option } from '@/types';
import {
    CheckField,
    ChoiceChips,
    Field,
    inputProps,
    NativeSelect,
    Textarea,
} from './form';
import type { FormErrors } from './form';

export type BatchFormValues = {
    program_id: string;
    number: number | string;
    name: string;
    registration_opens_on: string;
    starts_on: string;
    planned_end_on: string;
    status: string;
    notes: string;
};

export type ClassroomFormValues = {
    name: string;
    shift: string;
    homeroom_teacher_id: string;
    schedule_template_id: string;
    capacity: number | null;
    is_active: boolean;
};

export type ProgramFormValues = {
    name: string;
    description: string;
    status: string;
    duration_weeks: number | null;
    target_levels: string[];
};

export function BatchFields({
    values,
    errors,
    programs,
    statuses,
}: {
    values: Partial<BatchFormValues>;
    errors: FormErrors;
    programs: Option[];
    statuses: Option[];
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
                label="Program"
                htmlFor="program_id"
                error={errors.program_id}
                className="sm:col-span-2"
            >
                <NativeSelect
                    {...inputProps('program_id', errors)}
                    options={programs}
                    defaultValue={values.program_id ?? programs[0]?.value}
                    required
                />
            </Field>
            <Field
                label="Nomor angkatan"
                htmlFor="number"
                error={errors.number}
                hint="Dipakai sebagai awalan NIS (mis. 143 → 1430001)."
            >
                <Input
                    {...inputProps('number', errors)}
                    type="number"
                    min={1}
                    defaultValue={values.number}
                    required
                />
            </Field>
            <Field
                label="Nama (opsional)"
                htmlFor="name"
                error={errors.name}
                hint='Kosongkan untuk "Angkatan {nomor}".'
            >
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values.name}
                    maxLength={100}
                />
            </Field>
            <Field
                label="Pendaftaran dibuka"
                htmlFor="registration_opens_on"
                error={errors.registration_opens_on}
            >
                <Input
                    {...inputProps('registration_opens_on', errors)}
                    type="date"
                    defaultValue={values.registration_opens_on}
                />
            </Field>
            <Field label="Status" htmlFor="status" error={errors.status}>
                <NativeSelect
                    {...inputProps('status', errors)}
                    options={statuses}
                    defaultValue={values.status ?? 'direncanakan'}
                />
            </Field>
            <Field
                label="Mulai belajar"
                htmlFor="starts_on"
                error={errors.starts_on}
            >
                <Input
                    {...inputProps('starts_on', errors)}
                    type="date"
                    defaultValue={values.starts_on}
                    required
                />
            </Field>
            <Field
                label="Rencana selesai"
                htmlFor="planned_end_on"
                error={errors.planned_end_on}
                hint="Kosongkan: dihitung dari durasi program."
            >
                <Input
                    {...inputProps('planned_end_on', errors)}
                    type="date"
                    defaultValue={values.planned_end_on}
                />
            </Field>
            <Field
                label="Catatan"
                htmlFor="notes"
                error={errors.notes}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('notes', errors)}
                    defaultValue={values.notes}
                    rows={2}
                />
            </Field>
        </div>
    );
}

export function ClassroomFields({
    values,
    errors,
    shifts,
    teachers,
    templates,
    isNew,
}: {
    values: Partial<ClassroomFormValues>;
    errors: FormErrors;
    shifts: Option[];
    teachers: Option[];
    templates: Option[];
    isNew: boolean;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
                label="Nama kelas"
                htmlFor="name"
                error={errors.name}
                hint="Mis. 143-A."
            >
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values.name}
                    required
                    maxLength={50}
                />
            </Field>
            <Field
                label="Shift"
                htmlFor="shift"
                error={errors.shift}
                hint="Label saja; slot ikut template (K-035)."
            >
                <NativeSelect
                    {...inputProps('shift', errors)}
                    options={shifts}
                    defaultValue={values.shift ?? 'penuh'}
                />
            </Field>
            <Field
                label="Wali kelas"
                htmlFor="homeroom_teacher_id"
                error={errors.homeroom_teacher_id}
                hint="Jadi pengajar bawaan sesi yang dibuat."
            >
                <NativeSelect
                    {...inputProps('homeroom_teacher_id', errors)}
                    options={teachers}
                    placeholder="— Belum ditentukan —"
                    defaultValue={values.homeroom_teacher_id ?? ''}
                />
            </Field>
            <Field label="Kapasitas" htmlFor="capacity" error={errors.capacity}>
                <Input
                    {...inputProps('capacity', errors)}
                    type="number"
                    min={1}
                    defaultValue={values.capacity ?? 25}
                />
            </Field>
            <Field
                label="Template jadwal"
                htmlFor="schedule_template_id"
                error={errors.schedule_template_id}
                className="sm:col-span-2"
            >
                <NativeSelect
                    {...inputProps('schedule_template_id', errors)}
                    options={templates}
                    placeholder="— Tanpa template —"
                    defaultValue={
                        values.schedule_template_id ?? templates[0]?.value
                    }
                />
            </Field>
            <div className="sm:col-span-2">
                {isNew ? (
                    <CheckField
                        name="generate_sessions"
                        label="Buat sesi untuk dua minggu ke depan"
                        description="Sesi dibuat dari template untuk 14 hari, mulai hari ini atau tanggal mulai angkatan bila belum mulai. Bisa ditambah kapan saja lewat Kelas & Jadwal."
                        defaultChecked
                    />
                ) : (
                    <CheckField
                        name="is_active"
                        label="Kelas aktif"
                        description="Kelas nonaktif tidak muncul di pilihan jadwal dan absensi."
                        defaultChecked={values.is_active}
                    />
                )}
            </div>
        </div>
    );
}

export function ProgramFields({
    values,
    errors,
    targetLevels,
}: {
    values: Partial<ProgramFormValues>;
    errors: FormErrors;
    targetLevels: Option[];
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
                label="Nama program"
                htmlFor="name"
                error={errors.name}
                className="sm:col-span-2"
            >
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values.name}
                    required
                />
            </Field>
            <Field label="Status" htmlFor="status" error={errors.status}>
                <NativeSelect
                    {...inputProps('status', errors)}
                    options={[
                        { value: 'aktif', label: 'Aktif' },
                        { value: 'draf', label: 'Draf' },
                    ]}
                    defaultValue={values.status ?? 'draf'}
                />
            </Field>
            <Field
                label="Durasi (minggu)"
                htmlFor="duration_weeks"
                error={errors.duration_weeks}
            >
                <Input
                    {...inputProps('duration_weeks', errors)}
                    type="number"
                    min={1}
                    defaultValue={values.duration_weeks ?? ''}
                />
            </Field>
            <Field
                label="Target level"
                error={errors.target_levels}
                className="sm:col-span-2"
            >
                <ChoiceChips
                    name="target_levels"
                    options={targetLevels}
                    defaultValue={values.target_levels}
                />
            </Field>
            <Field
                label="Deskripsi"
                htmlFor="description"
                error={errors.description}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('description', errors)}
                    defaultValue={values.description}
                    rows={3}
                />
            </Field>
        </div>
    );
}
