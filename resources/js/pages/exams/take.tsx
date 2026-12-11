import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    ChevronLeft,
    ChevronRight,
    CloudOff,
    LayoutGrid,
    Loader2,
    Lock,
    Send,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import { ListeningAudio } from '@/components/lms/listening-audio';
import {
    ChoiceOptions,
    QuestionBody,
    ShortAnswer,
} from '@/components/lms/question-view';
import type {
    PaperQuestion,
    PaperSection,
} from '@/components/lms/question-view';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { postJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import {
    answer as answerRoute,
    nextSection as nextSectionRoute,
    play as playRoute,
    result as resultRoute,
    submit as submitRoute,
    tabSwitch as tabSwitchRoute,
} from '@/routes/attempts';

type Props = {
    attempt: {
        id: number;
        no: number;
        deadline: string;
        serverNow: string;
        currentSection: number;
        sectionDeadline: string | null;
        tabSwitches: number;
    };
    exam: { title: string; locked: boolean; audioLimit: number };
    sections: PaperSection[];
    answers: Record<number, string>;
    plays: Record<number, number>;
};

type SaveState = 'saved' | 'saving' | 'offline';

type AnswerReply = {
    expired?: boolean;
    sectionClosed?: boolean;
    currentSection?: number;
    sectionDeadline?: string | null;
};

function clock(ms: number) {
    const total = Math.max(0, Math.ceil(ms / 1000));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const seconds = total % 60;
    const mm = String(minutes).padStart(hours > 0 ? 2 : 1, '0');

    return `${hours > 0 ? `${hours}:` : ''}${mm}:${String(seconds).padStart(2, '0')}`;
}

/**
 * The CBT screen (K-021): one question per page, big tap targets for
 * phones, answers saved one by one, the clock from the server.
 */
export default function TakeExam({
    attempt,
    exam,
    sections,
    answers: savedAnswers,
    plays: savedPlays,
}: Props) {
    // Server time minus device time, so a wrong phone clock does not matter.
    const [offset] = useState(() => Date.parse(attempt.serverNow) - Date.now());
    const deadline = Date.parse(attempt.deadline);
    const [now, setNow] = useState(() => Date.now() + offset);
    const [answers, setAnswers] =
        useState<Record<number, string>>(savedAnswers);
    const [plays, setPlays] = useState<Record<number, number>>(savedPlays);
    const [section, setSection] = useState(attempt.currentSection);
    const [sectionDeadline, setSectionDeadline] = useState<number | null>(
        attempt.sectionDeadline ? Date.parse(attempt.sectionDeadline) : null,
    );
    const [position, setPosition] = useState(0);
    const [showGrid, setShowGrid] = useState(false);
    const [confirm, setConfirm] = useState<'submit' | 'section' | null>(null);
    const [saveState, setSaveState] = useState<SaveState>('saved');
    const [timeUp, setTimeUp] = useState(false);
    const [tabSwitches, setTabSwitches] = useState(attempt.tabSwitches);

    const pending = useRef(new Map<number, string | null>());
    const flushing = useRef<Promise<boolean> | null>(null);
    const finishing = useRef(false);
    const advancing = useRef(false);
    const typingTimer = useRef<number | undefined>(undefined);
    const sectionRef = useRef(section);

    const lastSection = sections.length
        ? sections[sections.length - 1].index
        : 0;
    const sectionOf = useMemo(() => {
        const map = new Map<number, PaperSection>();
        sections.forEach((s) => s.questions.forEach((q) => map.set(q.id, s)));

        return map;
    }, [sections]);

    const visible: PaperQuestion[] = useMemo(
        () =>
            exam.locked
                ? (sections.find((s) => s.index === section)?.questions ?? [])
                : sections.flatMap((s) => s.questions),
        [exam.locked, sections, section],
    );
    const question = visible[Math.min(position, visible.length - 1)] as
        | PaperQuestion
        | undefined;
    const allQuestions = sections.flatMap((s) => s.questions);
    const answeredCount = allQuestions.filter(
        (q) => (answers[q.id] ?? '') !== '',
    ).length;
    const unansweredHere = visible.filter(
        (q) => (answers[q.id] ?? '') === '',
    ).length;

    const goToResult = useCallback(() => {
        finishing.current = true;
        router.visit(resultRoute.url(attempt.id));
    }, [attempt.id]);

    const applySection = useCallback(
        (index: number | undefined, ends: string | null | undefined) => {
            if (index === undefined) {
                return;
            }

            if (index !== sectionRef.current) {
                sectionRef.current = index;
                setSection(index);
                setPosition(0);
            }

            setSectionDeadline(ends ? Date.parse(ends) : null);
        },
        [],
    );

    /** Sends every unsaved answer; false when something is still unsent. */
    const send = useCallback(async (): Promise<boolean> => {
        try {
            while (pending.current.size > 0) {
                const [questionId, value] = pending.current.entries().next()
                    .value as [number, string | null];
                setSaveState('saving');
                const reply = await postJson<AnswerReply>(
                    answerRoute.url(attempt.id),
                    { question_id: questionId, answer: value },
                );

                if (reply.status === 409 && reply.data.expired) {
                    pending.current.clear();
                    goToResult();

                    return false;
                }

                if (reply.status === 409 && reply.data.sectionClosed) {
                    toast.error('Waktu bagian ini sudah habis.');
                    applySection(
                        reply.data.currentSection,
                        reply.data.sectionDeadline,
                    );
                } else if (reply.status === 419 || reply.status === 401) {
                    setSaveState('offline');
                    toast.error(
                        'Sesi login berakhir. Muat ulang halaman, jawaban yang tersimpan tidak hilang.',
                    );

                    return false;
                } else if (!reply.ok && reply.status >= 500) {
                    setSaveState('offline');

                    return false;
                }

                // Saved (or rejected for good): forget it unless it changed meanwhile.
                if (pending.current.get(questionId) === value) {
                    pending.current.delete(questionId);
                }
            }

            setSaveState('saved');

            return true;
        } catch {
            setSaveState('offline');

            return false;
        }
    }, [attempt.id, applySection, goToResult]);

    /** One sender at a time; callers wait for a send already running. */
    const flush = useCallback(async (): Promise<boolean> => {
        while (flushing.current) {
            await flushing.current;
        }

        flushing.current = send();

        try {
            return await flushing.current;
        } finally {
            flushing.current = null;
        }
    }, [send]);

    const submit = useCallback(async () => {
        if (finishing.current) {
            return;
        }

        finishing.current = true;
        const sent = await flush();

        if (!sent && pending.current.size > 0) {
            finishing.current = false;
            toast.error(
                'Belum tersambung. Jawaban terakhir belum terkirim; coba lagi.',
            );

            return;
        }

        router.post(
            submitRoute.url(attempt.id),
            {},
            {
                onError: () => {
                    finishing.current = false;
                },
                onNetworkError: () => {
                    finishing.current = false;
                    toast.error('Belum tersambung. Coba kirim lagi.');

                    return false;
                },
            },
        );
    }, [attempt.id, flush]);

    const advance = useCallback(
        async (from: number) => {
            if (advancing.current || finishing.current) {
                return;
            }

            advancing.current = true;
            await flush();

            try {
                const reply = await postJson<AnswerReply>(
                    nextSectionRoute.url(attempt.id),
                    { from },
                );

                if (reply.status === 409) {
                    goToResult();
                } else if (reply.ok) {
                    applySection(
                        reply.data.currentSection,
                        reply.data.sectionDeadline,
                    );
                }
            } catch {
                toast.error('Belum tersambung. Coba lagi sebentar.');
            } finally {
                advancing.current = false;
            }
        },
        [attempt.id, applySection, flush, goToResult],
    );

    // The clock: one tick per second, checks overall and section time.
    const latest = useRef({ submit, advance, sectionDeadline, section });

    useEffect(() => {
        latest.current = { submit, advance, sectionDeadline, section };
    });

    useEffect(() => {
        const tick = window.setInterval(() => {
            const t = Date.now() + offset;
            setNow(t);
            const current = latest.current;

            if (t >= deadline) {
                setTimeUp(true);
                void current.submit();
            } else if (
                exam.locked &&
                current.sectionDeadline !== null &&
                t >= current.sectionDeadline
            ) {
                void current.advance(current.section);
            }
        }, 1000);

        return () => window.clearInterval(tick);
    }, [deadline, exam.locked, offset]);

    // Retry unsent answers: every few seconds and when the signal is back.
    useEffect(() => {
        const retry = () => {
            if (pending.current.size > 0) {
                void flush();
            }
        };
        const timer = window.setInterval(retry, 4000);
        window.addEventListener('online', retry);

        return () => {
            window.clearInterval(timer);
            window.removeEventListener('online', retry);
        };
    }, [flush]);

    // Leaving the page (other app, other tab) is noted for the teacher. It
    // is counted when the student comes back, so reloading the page (which
    // also hides it) does not count, and the request goes out while online.
    useEffect(() => {
        let wasHidden = false;
        const onVisibility = () => {
            if (document.visibilityState === 'hidden') {
                wasHidden = true;

                return;
            }

            if (wasHidden && !finishing.current) {
                wasHidden = false;
                postJson<{ count: number }>(tabSwitchRoute.url(attempt.id))
                    .then((reply) => {
                        if (reply.ok) {
                            setTabSwitches(reply.data.count);
                        }
                    })
                    .catch(() => undefined);
            }
        };
        const beforeUnload = (event: BeforeUnloadEvent) => {
            if (pending.current.size > 0 && !finishing.current) {
                event.preventDefault();
            }
        };

        document.addEventListener('visibilitychange', onVisibility);
        window.addEventListener('beforeunload', beforeUnload);

        return () => {
            document.removeEventListener('visibilitychange', onVisibility);
            window.removeEventListener('beforeunload', beforeUnload);
        };
    }, [attempt.id]);

    // Locked mode: a section without questions (short question bank) is skipped.
    useEffect(() => {
        if (exam.locked && visible.length === 0 && section < lastSection) {
            void advance(section);
        }
    }, [advance, exam.locked, lastSection, section, visible.length]);

    const answer = (questionId: number, value: string, typing = false) => {
        setAnswers((current) => ({ ...current, [questionId]: value }));
        pending.current.set(questionId, value === '' ? null : value);
        setSaveState('saving');
        window.clearTimeout(typingTimer.current);

        if (typing) {
            typingTimer.current = window.setTimeout(() => void flush(), 800);
        } else {
            void flush();
        }
    };

    const onPlay = async (questionId: number) => {
        try {
            const reply = await postJson<{ allowed: boolean; plays: number }>(
                playRoute.url(attempt.id),
                { question_id: questionId },
            );

            if (reply.ok || reply.status === 409) {
                setPlays((current) => ({
                    ...current,
                    [questionId]: reply.data.plays ?? exam.audioLimit,
                }));
            }

            return reply.ok && reply.data.allowed;
        } catch {
            toast.error('Belum tersambung. Audio belum bisa diputar.');

            return false;
        }
    };

    const remaining = deadline - now;
    const sectionRemaining =
        sectionDeadline !== null ? sectionDeadline - now : null;
    const shownRemaining =
        sectionRemaining !== null
            ? Math.min(sectionRemaining, remaining)
            : remaining;
    const currentSection = question ? sectionOf.get(question.id) : undefined;
    const isLastInView = position >= visible.length - 1;
    const canLeaveSection = exam.locked && section < lastSection;

    return (
        <>
            <Head title={exam.title} />
            <div className="flex min-h-svh flex-col bg-muted/30">
                <header className="sticky top-0 z-20 border-b bg-background/95 backdrop-blur">
                    <div className="mx-auto flex max-w-3xl items-center gap-3 px-4 py-2">
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold">
                                {exam.title}
                            </p>
                            <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                <SaveBadge state={saveState} />
                                <span>
                                    · {answeredCount}/{allQuestions.length}{' '}
                                    dijawab
                                </span>
                            </p>
                        </div>
                        <div
                            className={cn(
                                'rounded-md px-2.5 py-1 font-mono text-lg font-semibold tabular-nums',
                                shownRemaining < 5 * 60 * 1000
                                    ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200'
                                    : 'bg-muted',
                            )}
                            role="timer"
                            aria-label="Sisa waktu"
                        >
                            {clock(shownRemaining)}
                        </div>
                        <Button
                            size="sm"
                            onClick={() => setConfirm('submit')}
                            disabled={timeUp}
                            aria-label="Selesai"
                        >
                            <Send aria-hidden />
                            <span className="hidden sm:inline">Selesai</span>
                        </Button>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-3 p-4">
                    {tabSwitches > 0 && (
                        <p className="flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                            <AlertTriangle className="size-3.5" aria-hidden />
                            Kamu sudah {tabSwitches}× meninggalkan halaman
                            ujian. Ini terlihat oleh guru.
                        </p>
                    )}

                    <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                        <span className="flex items-center gap-1.5">
                            {exam.locked && (
                                <Lock className="size-3.5" aria-hidden />
                            )}
                            {currentSection?.name}
                            {sectionRemaining !== null &&
                                ` · sisa bagian ${clock(sectionRemaining)}`}
                        </span>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setShowGrid((v) => !v)}
                            aria-expanded={showGrid}
                        >
                            <LayoutGrid aria-hidden />
                            Daftar soal
                        </Button>
                    </div>

                    {showGrid && (
                        <nav
                            aria-label="Daftar soal"
                            className="grid grid-cols-8 gap-1.5 rounded-xl border bg-card p-3 sm:grid-cols-10"
                        >
                            {visible.map((q, index) => {
                                const done = (answers[q.id] ?? '') !== '';

                                return (
                                    <button
                                        key={q.id}
                                        type="button"
                                        onClick={() => {
                                            setPosition(index);
                                            setShowGrid(false);
                                        }}
                                        aria-current={index === position}
                                        aria-label={`Soal ${q.number}${done ? ', sudah dijawab' : ''}`}
                                        className={cn(
                                            'h-9 rounded-md border text-sm tabular-nums',
                                            done &&
                                                'border-primary bg-primary/15 font-medium',
                                            index === position &&
                                                'ring-2 ring-primary',
                                        )}
                                    >
                                        {q.number}
                                    </button>
                                );
                            })}
                        </nav>
                    )}

                    {question ? (
                        <article
                            key={question.id}
                            className="rounded-xl border bg-card p-4 sm:p-6"
                        >
                            <p className="mb-3 text-xs font-medium text-muted-foreground">
                                Soal {question.number} dari{' '}
                                {allQuestions.length} · {question.categoryLabel}
                            </p>
                            <QuestionBody
                                question={question}
                                audio={
                                    question.audio && (
                                        <ListeningAudio
                                            audio={question.audio}
                                            limit={exam.audioLimit}
                                            plays={plays[question.id] ?? 0}
                                            onPlay={() => onPlay(question.id)}
                                        />
                                    )
                                }
                            />
                            <div className="mt-4">
                                {question.type === 'pilihan_ganda' ? (
                                    <ChoiceOptions
                                        question={question}
                                        value={answers[question.id] ?? null}
                                        onChange={(key) =>
                                            answer(question.id, key)
                                        }
                                        disabled={timeUp}
                                    />
                                ) : (
                                    <ShortAnswer
                                        question={question}
                                        value={answers[question.id] ?? ''}
                                        onChange={(value) =>
                                            answer(question.id, value, true)
                                        }
                                        disabled={timeUp}
                                    />
                                )}
                            </div>
                        </article>
                    ) : (
                        <div className="flex items-center justify-center rounded-xl border bg-card p-8 text-sm text-muted-foreground">
                            <Loader2 className="mr-2 size-4 animate-spin" />
                            Menyiapkan bagian berikutnya…
                        </div>
                    )}

                    <div className="sticky bottom-0 -mx-4 mt-auto flex items-center justify-between gap-2 border-t bg-background/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:px-0">
                        <Button
                            variant="outline"
                            size="lg"
                            onClick={() =>
                                setPosition((p) => Math.max(0, p - 1))
                            }
                            disabled={position === 0}
                        >
                            <ChevronLeft aria-hidden />
                            Sebelumnya
                        </Button>
                        {!isLastInView ? (
                            <Button
                                size="lg"
                                onClick={() =>
                                    setPosition((p) =>
                                        Math.min(visible.length - 1, p + 1),
                                    )
                                }
                            >
                                Berikutnya
                                <ChevronRight aria-hidden />
                            </Button>
                        ) : canLeaveSection ? (
                            <Button
                                size="lg"
                                onClick={() => setConfirm('section')}
                            >
                                Bagian berikutnya
                                <ChevronRight aria-hidden />
                            </Button>
                        ) : (
                            <Button
                                size="lg"
                                onClick={() => setConfirm('submit')}
                            >
                                <Send aria-hidden />
                                Selesai
                            </Button>
                        )}
                    </div>
                </main>
            </div>

            <Dialog
                open={confirm !== null}
                onOpenChange={(open) => !open && setConfirm(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {confirm === 'section'
                                ? 'Pindah ke bagian berikutnya?'
                                : 'Kumpulkan jawaban?'}
                        </DialogTitle>
                        <DialogDescription>
                            {confirm === 'section'
                                ? `Bagian ini ditutup dan tidak bisa dibuka lagi.${unansweredHere > 0 ? ` Masih ada ${unansweredHere} soal kosong di bagian ini.` : ''}`
                                : allQuestions.length - answeredCount > 0
                                  ? `Masih ada ${allQuestions.length - answeredCount} soal yang belum dijawab. Setelah dikumpulkan, jawaban tidak bisa diubah.`
                                  : 'Semua soal sudah dijawab. Setelah dikumpulkan, jawaban tidak bisa diubah.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setConfirm(null)}
                        >
                            Kembali
                        </Button>
                        <Button
                            onClick={() => {
                                const action = confirm;
                                setConfirm(null);

                                if (action === 'section') {
                                    void advance(section);
                                } else {
                                    void submit();
                                }
                            }}
                        >
                            {confirm === 'section'
                                ? 'Ya, lanjut'
                                : 'Ya, kumpulkan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {timeUp && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-background/90 p-6">
                    <div className="max-w-sm space-y-3 text-center">
                        <Loader2 className="mx-auto size-6 animate-spin" />
                        <p className="font-semibold">Waktu habis</p>
                        <p className="text-sm text-muted-foreground">
                            Jawaban sedang dikirim. Kalau tidak ada sinyal,
                            jawaban yang sudah tersimpan tetap dinilai.
                        </p>
                        <Button variant="outline" onClick={() => void submit()}>
                            Kirim lagi
                        </Button>
                    </div>
                </div>
            )}
        </>
    );
}

function SaveBadge({ state }: { state: SaveState }) {
    if (state === 'offline') {
        return (
            <span className="inline-flex items-center gap-1 text-rose-700 dark:text-rose-400">
                <CloudOff className="size-3.5" aria-hidden />
                Belum tersimpan (offline)
            </span>
        );
    }

    if (state === 'saving') {
        return (
            <span className="inline-flex items-center gap-1">
                <Loader2 className="size-3.5 animate-spin" aria-hidden />
                Menyimpan…
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400">
            <Check className="size-3.5" aria-hidden />
            Tersimpan
        </span>
    );
}
