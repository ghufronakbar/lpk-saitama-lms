import type { Tone } from '@/components/lms/status-badge';
import type { Option } from '@/types';

/** Option lists for creating and editing an exam (ExamController::formOptions). */
export type ExamOptions = {
    blueprints: (Option<string> & {
        kind: string;
        duration: number;
        questionCount: number;
        defaultAttempts: number;
    })[];
    classrooms: (Option<string> & { batchId: number })[];
    units: Option<string>[];
    modes: Option<string>[];
    now: string;
};

export const examStatusTone: Record<string, Tone> = {
    draf: 'neutral',
    dibuka: 'good',
    ditutup: 'info',
};

export const attemptModeLabel: Record<string, string> = {
    cbt: 'CBT',
    kertas: 'Kertas',
};
