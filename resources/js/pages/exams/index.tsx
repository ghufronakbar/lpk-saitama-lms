import { Head, Link, router, useForm } from '@inertiajs/react';
import { LayoutList, Plus } from 'lucide-react';
import { useState } from 'react';
import { examStatusTone } from '@/components/lms/exam';
import type { ExamOptions } from '@/components/lms/exam';
import { Field, NativeSelect } from '@/components/lms/form';
import { percent } from '@/components/lms/format';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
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
import { index as blueprintsIndex } from '@/routes/blueprints';
import {
    index as examsIndex,
    show as showExam,
    store as storeExam,
} from '@/routes/exams';

type ExamRow = {
    id: number;
    title: string;
    blueprint: string;
    kindLabel: string;
    audience: string;
    mode: string;
    modeLabel: string;
    status: string;
    statusLabel: string;
    opensAt: string | null;
    questions: number;
    participants: number;
    average: number | null;
    passed: number;
};

export default function ExamsIndex({
    filters,
    exams,
    options,
    canManageFormats,
}: {
    filters: { status: string; kelas: string };
    exams: ExamRow[];
    options: ExamOptions;
    canManageFormats: boolean;
}) {
    const apply = (next: Partial<typeof filters>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...next }).filter(([, v]) => v !== ''),
        );

        router.get(examsIndex.url({ query }), {}, { preserveState: true });
    };

    return (
        <>
            <Head title="Ujian & Tryout" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Ujian & Tryout"
                    description="Kuis bab, tryout IM Japan, simulasi matematika, dan contoh JFT-Basic/JLPT. Siswa mengerjakan di HP/PC (CBT) atau di kertas; nilai kertas diinput guru."
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <Link href={blueprintsIndex()}>
                                    <LayoutList aria-hidden />
                                    {canManageFormats
                                        ? 'Kelola format tes'
                                        : 'Lihat format tes'}
                                </Link>
                            </Button>
                            <CreateExamDialog options={options} />
                        </div>
                    }
                />
                <SampleNotice>
                    Ujian di data demo memakai soal contoh orisinal (K-013).
                    Ambang lulus tryout dan matematika dibaca dari rule set
                    program, bukan ditulis di kode.
                </SampleNotice>

                <div className="flex flex-wrap gap-2">
                    <NativeSelect
                        aria-label="Status"
                        className="w-auto"
                        options={[
                            { value: 'dibuka', label: 'Dibuka' },
                            { value: 'draf', label: 'Draf' },
                            { value: 'ditutup', label: 'Ditutup' },
                        ]}
                        placeholder="Semua status"
                        value={filters.status}
                        onChange={(e) => apply({ status: e.target.value })}
                    />
                    <NativeSelect
                        aria-label="Kelas"
                        className="w-auto"
                        options={options.classrooms}
                        placeholder="Semua kelas"
                        value={filters.kelas}
                        onChange={(e) => apply({ kelas: e.target.value })}
                    />
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    {exams.length === 0 ? (
                        <EmptyState>Belum ada ujian.</EmptyState>
                    ) : (
                        <table className="w-full min-w-[720px] text-sm">
                            <thead>
                                <tr className="border-b text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2 font-medium">
                                        Ujian
                                    </th>
                                    <th className="px-2 py-2 font-medium">
                                        Kelas
                                    </th>
                                    <th className="px-2 py-2 font-medium">
                                        Waktu buka
                                    </th>
                                    <th className="px-2 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-2 py-2 text-right font-medium">
                                        Peserta
                                    </th>
                                    <th className="px-2 py-2 text-right font-medium">
                                        Rata-rata
                                    </th>
                                    <th className="px-4 py-2 text-right font-medium">
                                        Lulus
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {exams.map((exam) => (
                                    <tr
                                        key={exam.id}
                                        className="border-b last:border-0 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-2.5">
                                            <Link
                                                href={showExam(exam.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {exam.title}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {exam.kindLabel} ·{' '}
                                                {exam.questions} soal ·{' '}
                                                {exam.modeLabel}
                                            </div>
                                        </td>
                                        <td className="px-2 py-2.5">
                                            {exam.audience}
                                        </td>
                                        <td className="px-2 py-2.5 text-xs">
                                            {exam.opensAt ?? '—'}
                                        </td>
                                        <td className="px-2 py-2.5">
                                            <Pill
                                                tone={
                                                    examStatusTone[exam.status]
                                                }
                                            >
                                                {exam.statusLabel}
                                            </Pill>
                                        </td>
                                        <td className="px-2 py-2.5 text-right tabular-nums">
                                            {exam.participants}
                                        </td>
                                        <td className="px-2 py-2.5 text-right tabular-nums">
                                            {percent(exam.average)}
                                        </td>
                                        <td className="px-4 py-2.5 text-right tabular-nums">
                                            {exam.participants > 0
                                                ? `${exam.passed}/${exam.participants}`
                                                : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </>
    );
}

ExamsIndex.layout = {
    breadcrumbs: [{ title: 'Ujian & Tryout', href: examsIndex() }],
};

function CreateExamDialog({ options }: { options: ExamOptions }) {
    const [open, setOpen] = useState(false);
    const [titleTouched, setTitleTouched] = useState(false);
    const form = useForm({
        exam_blueprint_id: '',
        classroom_id: '',
        title: '',
        mode: 'cbt',
        opens_at: options.now,
        closes_at: '',
        max_attempts: '1',
        unit_from: '',
        unit_to: '',
    });
    const { data, setData, errors, processing } = form;
    const blueprint = options.blueprints.find(
        (b) => b.value === data.exam_blueprint_id,
    );

    const autoTitle = (blueprintId: string, classroomId: string) => {
        const b = options.blueprints.find((x) => x.value === blueprintId);
        const c = options.classrooms.find((x) => x.value === classroomId);

        return [b?.label, c?.label].filter(Boolean).join(' — ');
    };

    const pickBlueprint = (value: string) => {
        const picked = options.blueprints.find((b) => b.value === value);
        setData((current) => ({
            ...current,
            exam_blueprint_id: value,
            max_attempts: String(picked?.defaultAttempts ?? 1),
            title: titleTouched
                ? current.title
                : autoTitle(value, current.classroom_id),
        }));
    };

    const pickClassroom = (value: string) =>
        setData((current) => ({
            ...current,
            classroom_id: value,
            title: titleTouched
                ? current.title
                : autoTitle(current.exam_blueprint_id, value),
        }));

    const usesUnits =
        blueprint?.kind === 'kuis_bab' || blueprint?.kind === 'tryout_imjapan';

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
            <DialogTrigger asChild>
                <Button>
                    <Plus aria-hidden />
                    Buat ujian
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Buat ujian</DialogTitle>
                    <DialogDescription>
                        Soal diambil otomatis dari bank soal sesuai format.
                        Ujian dibuat sebagai draf; periksa soalnya, lalu buka
                        untuk siswa.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(storeExam.url(), {
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Format tes"
                            htmlFor="exam-blueprint"
                            error={errors.exam_blueprint_id}
                        >
                            <NativeSelect
                                id="exam-blueprint"
                                options={options.blueprints}
                                placeholder="Pilih format"
                                value={data.exam_blueprint_id}
                                onChange={(e) => pickBlueprint(e.target.value)}
                            />
                        </Field>
                        <Field
                            label="Kelas"
                            htmlFor="exam-classroom"
                            error={errors.classroom_id}
                        >
                            <NativeSelect
                                id="exam-classroom"
                                options={options.classrooms}
                                placeholder="Pilih kelas"
                                value={data.classroom_id}
                                onChange={(e) => pickClassroom(e.target.value)}
                            />
                        </Field>
                    </div>
                    {blueprint && (
                        <p className="-mt-2 text-xs text-muted-foreground">
                            {blueprint.questionCount} soal ·{' '}
                            {blueprint.duration} menit
                        </p>
                    )}
                    <Field
                        label="Judul"
                        htmlFor="exam-title"
                        error={errors.title}
                    >
                        <Input
                            id="exam-title"
                            value={data.title}
                            onChange={(e) => {
                                setTitleTouched(true);
                                setData('title', e.target.value);
                            }}
                        />
                    </Field>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Mode"
                            htmlFor="exam-mode"
                            error={errors.mode}
                            hint="CBT + kertas: sebagian siswa di HP, sisanya di kertas."
                        >
                            <NativeSelect
                                id="exam-mode"
                                options={options.modes}
                                value={data.mode}
                                onChange={(e) =>
                                    setData('mode', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Batas percobaan"
                            htmlFor="exam-attempts"
                            error={errors.max_attempts}
                            hint="Tryout: bawaan dari rule set program."
                        >
                            <Input
                                id="exam-attempts"
                                type="number"
                                min={1}
                                max={5}
                                value={data.max_attempts}
                                onChange={(e) =>
                                    setData('max_attempts', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Dibuka"
                            htmlFor="exam-opens"
                            error={errors.opens_at}
                        >
                            <Input
                                id="exam-opens"
                                type="datetime-local"
                                value={data.opens_at}
                                onChange={(e) =>
                                    setData('opens_at', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Ditutup"
                            htmlFor="exam-closes"
                            error={errors.closes_at}
                            hint="Kosong = sampai ditutup guru."
                        >
                            <Input
                                id="exam-closes"
                                type="datetime-local"
                                value={data.closes_at}
                                onChange={(e) =>
                                    setData('closes_at', e.target.value)
                                }
                            />
                        </Field>
                    </div>
                    {usesUnits && (
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <Field
                                label="Dari bab"
                                htmlFor="exam-unit-from"
                                error={errors.unit_from}
                            >
                                <NativeSelect
                                    id="exam-unit-from"
                                    options={options.units}
                                    placeholder="Awal"
                                    value={data.unit_from}
                                    onChange={(e) =>
                                        setData('unit_from', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Sampai bab"
                                htmlFor="exam-unit-to"
                                error={errors.unit_to}
                            >
                                <NativeSelect
                                    id="exam-unit-to"
                                    options={options.units}
                                    placeholder="Akhir"
                                    value={data.unit_to}
                                    onChange={(e) =>
                                        setData('unit_to', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Buat & susun soal
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
