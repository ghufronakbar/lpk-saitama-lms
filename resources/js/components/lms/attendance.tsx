import { cn } from '@/lib/utils';
import type { Tone } from './status-badge';

export const attendanceTone: Record<string, Tone> = {
    hadir: 'good',
    terlambat: 'warning',
    izin: 'info',
    sakit: 'info',
    alpa: 'critical',
};

export const attendanceShort: Record<string, string> = {
    hadir: 'H',
    terlambat: 'T',
    izin: 'I',
    sakit: 'S',
    alpa: 'A',
};

const activeClass: Record<string, string> = {
    hadir: 'bg-emerald-600 text-white border-emerald-600',
    terlambat: 'bg-amber-500 text-white border-amber-500',
    izin: 'bg-sky-600 text-white border-sky-600',
    sakit: 'bg-sky-600 text-white border-sky-600',
    alpa: 'bg-rose-600 text-white border-rose-600',
};

/**
 * Five big tap targets (H/T/I/S/A) so a teacher can mark a class quickly on
 * a phone.
 */
export function AttendanceToggle({
    name,
    value,
    statuses,
    onChange,
}: {
    name: string;
    value: string;
    statuses: { value: string; label: string }[];
    onChange: (value: string) => void;
}) {
    return (
        <div
            role="radiogroup"
            aria-label={`Status ${name}`}
            className="grid grid-cols-5 gap-1"
        >
            {statuses.map((status) => {
                const checked = value === status.value;

                return (
                    <button
                        key={status.value}
                        type="button"
                        role="radio"
                        aria-checked={checked}
                        title={status.label}
                        onClick={() => onChange(status.value)}
                        className={cn(
                            'h-9 min-w-9 rounded-md border text-sm font-semibold transition-colors sm:px-2',
                            checked
                                ? activeClass[status.value]
                                : 'bg-background text-muted-foreground hover:bg-accent',
                        )}
                    >
                        <span className="sm:hidden">
                            {attendanceShort[status.value]}
                        </span>
                        <span className="hidden text-xs sm:inline">
                            {status.label}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}
