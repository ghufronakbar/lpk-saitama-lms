import { CheckCircle2, CircleX, Clock } from 'lucide-react';
import {
    Field,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import type { Tone } from '@/components/lms/status-badge';
import { Input } from '@/components/ui/input';
import type { Option } from '@/types';

export type RoundForm = {
    name: string;
    location: string;
    organizer: string;
    registration_deadline: string;
    test_starts_on: string;
    rule_set_id: string;
    status: string;
    notes: string;
};

export type Round = {
    id: number;
    name: string;
    location: string | null;
    organizer: string | null;
    registrationDeadline: string | null;
    testStartsOn: string | null;
    ruleSet: string | null;
    status: string;
    statusLabel: string;
    notes: string | null;
    counts: { total: number; open: number; passed: number; failed: number };
    form: RoundForm;
};

export type RoundOptions = {
    ruleSets: Option<string>[];
    statuses: Option<string>[];
};

export const ROUND_TONE: Record<string, Tone> = {
    dibuka: 'info',
    berjalan: 'warning',
    selesai: 'neutral',
};

export const PARTICIPATION_TONE: Record<string, Tone> = {
    terdaftar: 'neutral',
    berjalan: 'info',
    lolos: 'good',
    gugur: 'critical',
    mundur: 'neutral',
};

export const STAGE_SHORT: Record<string, string> = {
    administrasi: 'Adm.',
    matematika: 'Mat.',
    pemeriksaan_fisik: 'Fisik',
    ketahanan_fisik: 'Ketahanan',
    wawancara: 'Wawancara',
    mcu: 'MCU',
    bahasa_jepang: 'Bahasa',
    paspor: 'Paspor',
};

export function RoundFields({
    values,
    options,
    errors,
}: {
    values?: RoundForm;
    options: RoundOptions;
    errors: FormErrors;
}) {
    return (
        <>
            <Field label="Nama jadwal" htmlFor="name" error={errors.name}>
                <Input
                    {...inputProps('name', errors)}
                    defaultValue={values?.name}
                    placeholder="Seleksi IM Japan — Kab. …"
                    required
                />
            </Field>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field
                    label="Lokasi"
                    htmlFor="location"
                    error={errors.location}
                >
                    <Input
                        {...inputProps('location', errors)}
                        defaultValue={values?.location}
                    />
                </Field>
                <Field
                    label="Penyelenggara"
                    htmlFor="organizer"
                    error={errors.organizer}
                >
                    <Input
                        {...inputProps('organizer', errors)}
                        defaultValue={values?.organizer}
                        placeholder="Disnaker …"
                    />
                </Field>
                <Field
                    label="Batas pendaftaran"
                    htmlFor="registration_deadline"
                    error={errors.registration_deadline}
                >
                    <Input
                        type="date"
                        {...inputProps('registration_deadline', errors)}
                        defaultValue={values?.registration_deadline}
                    />
                </Field>
                <Field
                    label="Tes dimulai"
                    htmlFor="test_starts_on"
                    error={errors.test_starts_on}
                >
                    <Input
                        type="date"
                        {...inputProps('test_starts_on', errors)}
                        defaultValue={values?.test_starts_on}
                    />
                </Field>
                <Field
                    label="Rule set yang berlaku"
                    htmlFor="rule_set_id"
                    error={errors.rule_set_id}
                >
                    <NativeSelect
                        {...inputProps('rule_set_id', errors)}
                        options={options.ruleSets}
                        placeholder="—"
                        defaultValue={
                            values?.rule_set_id ?? options.ruleSets[0]?.value
                        }
                    />
                </Field>
                <Field label="Status" htmlFor="status" error={errors.status}>
                    <NativeSelect
                        {...inputProps('status', errors)}
                        options={options.statuses}
                        defaultValue={values?.status ?? 'dibuka'}
                    />
                </Field>
            </div>
            <Field label="Catatan" htmlFor="notes" error={errors.notes}>
                <Textarea
                    {...inputProps('notes', errors)}
                    rows={2}
                    defaultValue={values?.notes}
                />
            </Field>
        </>
    );
}

const RESULT_TEXT: Record<string, string> = {
    lolos: 'lolos',
    gugur: 'gugur',
    menunggu: 'menunggu hasil',
};

/** One stage of one participant: icon + optional score, never colour alone. */
export function StageCell({
    stage,
    result,
}: {
    stage: string;
    result?: { result: string; score: number | null; heldOn: string | null };
}) {
    if (!result) {
        return (
            <span
                className="text-muted-foreground"
                aria-label={`${stage}: belum`}
            >
                ·
            </span>
        );
    }

    const label = `${stage}: ${RESULT_TEXT[result.result] ?? result.result}${result.heldOn ? ` (${result.heldOn})` : ''}`;
    const Icon =
        result.result === 'lolos'
            ? CheckCircle2
            : result.result === 'gugur'
              ? CircleX
              : Clock;
    const color =
        result.result === 'lolos'
            ? 'text-emerald-600 dark:text-emerald-400'
            : result.result === 'gugur'
              ? 'text-rose-600 dark:text-rose-400'
              : 'text-amber-600 dark:text-amber-400';

    return (
        <span className="inline-flex flex-col items-center" title={label}>
            <Icon className={`size-4 ${color}`} role="img" aria-label={label} />
            {result.score !== null && (
                <span className="text-[11px] tabular-nums">{result.score}</span>
            )}
        </span>
    );
}
