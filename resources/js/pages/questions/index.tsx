import { Head, Link, router } from '@inertiajs/react';
import { Image, Pencil, Plus, Search, Trash2, Volume2 } from 'lucide-react';
import { useState } from 'react';
import { FormDialog, NativeSelect } from '@/components/lms/form';
import { JapaneseText } from '@/components/lms/japanese-text';
import { Pager } from '@/components/lms/pager';
import {
    EmptyState,
    PageHeader,
    SampleNotice,
} from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    create as createQuestion,
    destroy as destroyQuestion,
    edit as editQuestion,
    index as questionsIndex,
} from '@/routes/questions';
import type { Option, Paginated } from '@/types';

type Row = {
    id: number;
    category: string;
    categoryLabel: string;
    type: 'pilihan_ganda' | 'isian';
    prompt: string;
    chapter: string | null;
    answerKey: string;
    answerUnit: string | null;
    options: { key: string; text: string }[];
    hasImage: boolean;
    audio: 'tts' | 'berkas' | null;
    packet: string | null;
    isSample: boolean;
    usedIn: number;
};

type Filters = {
    kategori: string;
    bab: string;
    tipe: string;
    sumber: string;
    cari: string;
};

type Props = {
    questions: Paginated<Row>;
    filters: Filters;
    categories: (Option<string> & { count: number })[];
    units: Option<string>[];
    types: Option<string>[];
};

export default function QuestionsIndex({
    questions,
    filters,
    categories,
    units,
    types,
}: Props) {
    const [search, setSearch] = useState(filters.cari);
    const total = categories.reduce((sum, c) => sum + c.count, 0);

    const apply = (next: Partial<Filters>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...next }).filter(([, v]) => v !== ''),
        );

        router.get(questionsIndex.url({ query }), {}, { preserveState: true });
    };

    return (
        <>
            <Head title="Bank soal" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Bank soal"
                    description="Soal pilihan ganda dan isian untuk semua ujian. Furigana ditulis {漢字|かんじ}; soal menyimak memakai naskah Jepang yang dibacakan TTS (K-013) atau berkas rekaman."
                    action={
                        <Button asChild>
                            <Link
                                href={createQuestion({
                                    query: filters.kategori
                                        ? { kategori: filters.kategori }
                                        : {},
                                })}
                            >
                                <Plus aria-hidden />
                                Soal baru
                            </Link>
                        </Button>
                    }
                />
                <SampleNotice>
                    Soal bertanda <strong>Contoh</strong> adalah konten orisinal
                    untuk demo, bukan dari buku berhak cipta (K-013). Soal
                    matematika dibuat generator mengikuti lembar contoh LPK
                    (K-014).
                </SampleNotice>

                <div className="flex flex-wrap gap-1.5">
                    <CategoryChip
                        active={filters.kategori === ''}
                        onClick={() => apply({ kategori: '' })}
                    >
                        Semua <span className="opacity-70">{total}</span>
                    </CategoryChip>
                    {categories.map((category) => (
                        <CategoryChip
                            key={category.value}
                            active={filters.kategori === category.value}
                            onClick={() => apply({ kategori: category.value })}
                        >
                            {category.label}{' '}
                            <span className="opacity-70">{category.count}</span>
                        </CategoryChip>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <NativeSelect
                        aria-label="Bab"
                        className="w-auto min-w-44"
                        options={units}
                        placeholder="Semua bab"
                        value={filters.bab}
                        onChange={(e) => apply({ bab: e.target.value })}
                    />
                    <NativeSelect
                        aria-label="Tipe soal"
                        className="w-auto"
                        options={types}
                        placeholder="Semua tipe"
                        value={filters.tipe}
                        onChange={(e) => apply({ tipe: e.target.value })}
                    />
                    <NativeSelect
                        aria-label="Sumber"
                        className="w-auto"
                        options={[
                            { value: 'contoh', label: 'Konten contoh' },
                            { value: 'asli', label: 'Konten asli LPK' },
                        ]}
                        placeholder="Contoh & asli"
                        value={filters.sumber}
                        onChange={(e) => apply({ sumber: e.target.value })}
                    />
                    <form
                        className="flex min-w-56 flex-1 items-center gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply({ cari: search });
                        }}
                    >
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari teks soal…"
                            aria-label="Cari soal"
                        />
                        <Button type="submit" variant="outline" size="icon">
                            <Search aria-hidden />
                            <span className="sr-only">Cari</span>
                        </Button>
                    </form>
                </div>

                {questions.data.length === 0 ? (
                    <div className="rounded-xl border bg-card">
                        <EmptyState>
                            Tidak ada soal dengan filter ini.
                        </EmptyState>
                    </div>
                ) : (
                    <ul className="grid gap-3">
                        {questions.data.map((question) => (
                            <QuestionRow
                                key={question.id}
                                question={question}
                            />
                        ))}
                    </ul>
                )}

                <Pager page={questions} />
            </div>
        </>
    );
}

QuestionsIndex.layout = {
    breadcrumbs: [{ title: 'Bank soal', href: questionsIndex() }],
};

function CategoryChip({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'rounded-md border px-2.5 py-1 text-sm',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'hover:bg-accent',
            )}
        >
            {children}
        </button>
    );
}

function QuestionRow({ question }: { question: Row }) {
    return (
        <li className="rounded-xl border bg-card p-4">
            <div className="flex flex-wrap items-center gap-1.5 text-xs">
                <span className="font-mono text-muted-foreground">
                    #{question.id}
                </span>
                <Pill tone="info">{question.categoryLabel}</Pill>
                {question.chapter && <Pill>{question.chapter}</Pill>}
                {question.packet && <Pill>{question.packet}</Pill>}
                {question.type === 'isian' && <Pill>Isian</Pill>}
                {question.isSample && <Pill tone="warning">Contoh</Pill>}
                {question.audio && (
                    <span className="flex items-center gap-0.5 text-muted-foreground">
                        <Volume2 className="size-3.5" aria-hidden />
                        {question.audio === 'tts' ? 'TTS' : 'Rekaman'}
                    </span>
                )}
                {question.hasImage && (
                    <Image
                        className="size-3.5 text-muted-foreground"
                        aria-label="Ada gambar"
                    />
                )}
                <span className="ml-auto flex items-center gap-1">
                    {question.usedIn > 0 && (
                        <span className="mr-1 text-muted-foreground">
                            dipakai di {question.usedIn} ujian
                        </span>
                    )}
                    <Button
                        asChild
                        variant="ghost"
                        size="icon"
                        className="size-8"
                    >
                        <Link
                            href={editQuestion(question.id)}
                            aria-label={`Ubah soal #${question.id}`}
                        >
                            <Pencil aria-hidden />
                        </Link>
                    </Button>
                    {question.usedIn === 0 && (
                        <FormDialog
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8"
                                    aria-label={`Hapus soal #${question.id}`}
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            }
                            title={`Hapus soal #${question.id}?`}
                            description="Soal dan berkas gambar/audionya dihapus permanen."
                            form={destroyQuestion.form(question.id)}
                            submitLabel="Hapus"
                            destructive
                        />
                    )}
                </span>
            </div>
            <p className="mt-2 line-clamp-3 text-sm leading-relaxed">
                <JapaneseText text={question.prompt} />
            </p>
            {question.type === 'pilihan_ganda' ? (
                <ul className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    {question.options.map((option) => (
                        <li
                            key={option.key}
                            className={cn(
                                option.key === question.answerKey
                                    ? 'font-medium text-emerald-700 dark:text-emerald-400'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {option.key}.{' '}
                            <JapaneseText text={option.text} hideFurigana />
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="mt-2 text-sm">
                    <span className="text-muted-foreground">Kunci: </span>
                    <span className="font-medium text-emerald-700 dark:text-emerald-400">
                        {question.answerKey}
                        {question.answerUnit && ` ${question.answerUnit}`}
                    </span>
                </p>
            )}
        </li>
    );
}
