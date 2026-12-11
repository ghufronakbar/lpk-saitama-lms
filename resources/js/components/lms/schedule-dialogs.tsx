import { Input } from '@/components/ui/input';
import { generate } from '@/routes/schedule';
import type { Option } from '@/types';
import { ChoiceChips, Field, FormDialog, inputProps } from './form';

export function isoDate(date: Date): string {
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);

    return local.toISOString().slice(0, 10);
}

export function addDays(iso: string, days: number): string {
    const date = new Date(`${iso}T00:00:00`);
    date.setDate(date.getDate() + days);

    return isoDate(date);
}

/**
 * Generate sessions from each class's schedule template for a date range.
 * Existing sessions are skipped, so running it twice is safe.
 */
export function GenerateSessionsDialog({
    trigger,
    classrooms,
    selected,
    from,
}: {
    trigger: React.ReactNode;
    classrooms: Option<string>[];
    selected: string[];
    from?: string;
}) {
    const start = from ?? isoDate(new Date());

    return (
        <FormDialog
            title="Buat sesi dari template"
            description="Sesi dibuat mengikuti template jadwal tiap kelas, di dalam periode angkatannya. Sesi yang sudah ada (termasuk hari libur yang dibatalkan) tidak diubah."
            form={generate.form()}
            submitLabel="Buat sesi"
            trigger={trigger}
        >
            {({ errors }) => (
                <>
                    {classrooms.length === 1 ? (
                        <input
                            type="hidden"
                            name="classroom_ids[]"
                            value={classrooms[0].value}
                        />
                    ) : (
                        <Field label="Kelas" error={errors.classroom_ids}>
                            <ChoiceChips
                                name="classroom_ids"
                                options={classrooms}
                                defaultValue={selected}
                            />
                        </Field>
                    )}
                    <div className="grid grid-cols-2 gap-4">
                        <Field
                            label="Dari tanggal"
                            htmlFor="from"
                            error={errors.from}
                        >
                            <Input
                                {...inputProps('from', errors)}
                                type="date"
                                defaultValue={start}
                                required
                            />
                        </Field>
                        <Field
                            label="Sampai tanggal"
                            htmlFor="until"
                            error={errors.until}
                            hint="Maksimal 120 hari sekali buat."
                        >
                            <Input
                                {...inputProps('until', errors)}
                                type="date"
                                defaultValue={addDays(start, 13)}
                                required
                            />
                        </Field>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Sesi asrama (jisshujikan) ikut dibuat satu kali per
                        tanggal, untuk semua penghuni asrama.
                    </p>
                </>
            )}
        </FormDialog>
    );
}
