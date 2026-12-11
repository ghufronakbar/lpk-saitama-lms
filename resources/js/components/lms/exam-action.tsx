import { Link } from '@inertiajs/react';
import { Clock, FileText, Play, RotateCcw } from 'lucide-react';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { show as showAttempt } from '@/routes/attempts';
import { prepare as prepareExam } from '@/routes/exams';

export type StudentExamState =
    | 'mulai'
    | 'ulang'
    | 'lanjutkan'
    | 'belum_dibuka'
    | 'kertas'
    | 'selesai';

/** What a student can do next with an exam (shared by the exam page and the dashboard). */
export function ExamAction({
    exam,
    size = 'default',
    done = null,
}: {
    exam: {
        id: number;
        state: StudentExamState;
        runningAttemptId: number | null;
        attemptsLeft: number;
        opensAt: string | null;
    };
    size?: 'default' | 'sm';
    /** Shown for finished exams. */
    done?: React.ReactNode;
}) {
    switch (exam.state) {
        case 'lanjutkan':
            return (
                <Button asChild size={size}>
                    <Link href={showAttempt(exam.runningAttemptId!)}>
                        <Play aria-hidden />
                        Lanjutkan
                    </Link>
                </Button>
            );
        case 'mulai':
            return (
                <Button asChild size={size}>
                    <Link href={prepareExam(exam.id)}>
                        <Play aria-hidden />
                        Mulai
                    </Link>
                </Button>
            );
        case 'ulang':
            return (
                <Button asChild variant="outline" size={size}>
                    <Link href={prepareExam(exam.id)}>
                        <RotateCcw aria-hidden />
                        Coba lagi (sisa {exam.attemptsLeft})
                    </Link>
                </Button>
            );
        case 'belum_dibuka':
            return (
                <Pill>
                    <Clock className="size-3" aria-hidden />
                    Dibuka {exam.opensAt}
                </Pill>
            );
        case 'kertas':
            return (
                <Pill>
                    <FileText className="size-3" aria-hidden />
                    Dikerjakan di kertas
                </Pill>
            );
        default:
            return done;
    }
}
