import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useMemo } from 'react';
import { Field, NativeSelect, Textarea } from '@/components/lms/form';
import { ListeningAudio } from '@/components/lms/listening-audio';
import type { QuestionAudio } from '@/components/lms/listening-audio';
import type { PaperQuestion } from '@/components/lms/question-view';
import {
    ChoiceOptions,
    QuestionBody,
    ShortAnswer,
} from '@/components/lms/question-view';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    create as createQuestion,
    index as questionsIndex,
    store as storeQuestion,
    update as updateQuestion,
} from '@/routes/questions';
import type { Option } from '@/types';

const KEYS = ['A', 'B', 'C', 'D', 'E', 'F'];

type Values = {
    category: string;
    curriculum_unit_id: string;
    type: 'pilihan_ganda' | 'isian';
    prompt: string;
    options: string[];
    answer_key: string;
    accepted_answers: string;
    numeric_tolerance: string;
    answer_unit: string;
    explanation: string;
    difficulty: string;
    audio_source: '' | 'tts' | 'berkas';
    audio_script: string;
    is_sample: boolean;
};

type Props = {
    question: {
        id: number;
        usedIn: number;
        imageUrl: string | null;
        audioUrl: string | null;
    } | null;
    values: Values;
    options: {
        categories: Option<string>[];
        units: Option<string>[];
        types: Option<string>[];
        audioSources: Option<string>[];
        difficulties: Option<string>[];
    };
};

type FormData = Values & {
    image: File | null;
    audio: File | null;
    remove_image: boolean;
    add_another: boolean;
    _method?: 'put';
};

export default function QuestionForm({ question, values, options }: Props) {
    const form = useForm<FormData>({
        ...values,
        image: null,
        audio: null,
        remove_image: false,
        add_another: false,
        ...(question ? { _method: 'put' as const } : {}),
    });
    const { data, setData, errors, processing } = form;
    const isChoice = data.type === 'pilihan_ganda';

    const imagePreview = useMemo(
        () =>
            data.image
                ? URL.createObjectURL(data.image)
                : data.remove_image
                  ? null
                  : (question?.imageUrl ?? null),
        [data.image, data.remove_image, question?.imageUrl],
    );

    const audioFileUrl = useMemo(
        () =>
            data.audio
                ? URL.createObjectURL(data.audio)
                : (question?.audioUrl ?? null),
        [data.audio, question?.audioUrl],
    );

    const audioPreview: QuestionAudio | null =
        data.audio_source === 'tts' && data.audio_script.trim() !== ''
            ? { source: 'tts', script: data.audio_script }
            : data.audio_source === 'berkas' && audioFileUrl
              ? { source: 'berkas', url: audioFileUrl }
              : null;

    const preview: PaperQuestion = {
        id: question?.id ?? 0,
        number: null,
        type: data.type,
        category: data.category,
        categoryLabel: '',
        prompt: data.prompt || 'Teks soal akan tampil di sini.',
        unit: data.answer_unit || null,
        image: imagePreview,
        audio: audioPreview,
        options: data.options
            .map((text, index) => ({ key: KEYS[index], text }))
            .filter((option) => option.text.trim() !== ''),
    };

    const submit = (addAnother: boolean) => {
        form.transform((current) => ({ ...current, add_another: addAnother }));
        const url = question
            ? updateQuestion.url(question.id)
            : storeQuestion.url();

        form.post(url, { forceFormData: true, preserveScroll: true });
    };

    const setOption = (index: number, text: string) =>
        setData(
            'options',
            data.options.map((value, i) => (i === index ? text : value)),
        );

    const removeOption = (index: number) => {
        const removedKey = KEYS[index];
        const next = data.options.filter((_, i) => i !== index);
        setData((current) => ({
            ...current,
            options: next,
            answer_key:
                current.answer_key === removedKey
                    ? ''
                    : KEYS.indexOf(current.answer_key) > index
                      ? KEYS[KEYS.indexOf(current.answer_key) - 1]
                      : current.answer_key,
        }));
    };

    const title = question ? `Ubah soal #${question.id}` : 'Soal baru';

    return (
        <>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description={
                        question && question.usedIn > 0
                            ? `Soal ini dipakai di ${question.usedIn} ujian. Perubahan ikut terlihat di ujian tersebut, dan nilai yang sudah keluar tidak dihitung ulang.`
                            : 'Isi soal, lalu cek pratinjaunya di kanan sebelum menyimpan.'
                    }
                />

                <form
                    className="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit(false);
                    }}
                >
                    <div className="grid content-start gap-4">
                        <SectionCard title="Soal">
                            <div className="grid gap-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <Field
                                        label="Kategori"
                                        htmlFor="category"
                                        error={errors.category}
                                    >
                                        <NativeSelect
                                            id="category"
                                            options={options.categories}
                                            value={data.category}
                                            onChange={(e) =>
                                                setData(
                                                    'category',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Bab"
                                        htmlFor="curriculum_unit_id"
                                        error={errors.curriculum_unit_id}
                                        hint="Dipakai untuk memilih soal per cakupan bab."
                                    >
                                        <NativeSelect
                                            id="curriculum_unit_id"
                                            options={options.units}
                                            placeholder="— Tanpa bab —"
                                            value={data.curriculum_unit_id}
                                            onChange={(e) =>
                                                setData(
                                                    'curriculum_unit_id',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Tingkat kesulitan"
                                        htmlFor="difficulty"
                                    >
                                        <NativeSelect
                                            id="difficulty"
                                            options={options.difficulties}
                                            value={data.difficulty}
                                            onChange={(e) =>
                                                setData(
                                                    'difficulty',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </div>

                                <div
                                    className="flex gap-1.5"
                                    role="radiogroup"
                                    aria-label="Tipe soal"
                                >
                                    {options.types.map((type) => (
                                        <button
                                            key={type.value}
                                            type="button"
                                            role="radio"
                                            aria-checked={
                                                data.type === type.value
                                            }
                                            onClick={() =>
                                                setData(
                                                    'type',
                                                    type.value as Values['type'],
                                                )
                                            }
                                            className={cn(
                                                'rounded-md border px-3 py-1.5 text-sm',
                                                data.type === type.value
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'hover:bg-accent',
                                            )}
                                        >
                                            {type.label}
                                        </button>
                                    ))}
                                </div>

                                <Field
                                    label="Teks soal"
                                    htmlFor="prompt"
                                    error={errors.prompt}
                                    hint={
                                        <>
                                            Furigana: tulis{' '}
                                            <code>{'{時計|とけい}'}</code> →
                                            kanji dengan cara baca di atasnya.
                                        </>
                                    }
                                >
                                    <Textarea
                                        id="prompt"
                                        value={data.prompt}
                                        onChange={(e) =>
                                            setData('prompt', e.target.value)
                                        }
                                        rows={4}
                                        required
                                    />
                                </Field>

                                {isChoice ? (
                                    <fieldset className="grid gap-2">
                                        <legend className="mb-1 text-sm font-medium">
                                            Pilihan jawaban{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (klik huruf untuk menandai
                                                kunci)
                                            </span>
                                        </legend>
                                        {data.options.map((text, index) => (
                                            <div
                                                key={index}
                                                className="flex items-center gap-2"
                                            >
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setData(
                                                            'answer_key',
                                                            KEYS[index],
                                                        )
                                                    }
                                                    className={cn(
                                                        'flex size-9 shrink-0 items-center justify-center rounded-full border text-sm font-semibold',
                                                        data.answer_key ===
                                                            KEYS[index]
                                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                                            : 'hover:bg-accent',
                                                    )}
                                                    aria-label={`Jadikan ${KEYS[index]} kunci jawaban`}
                                                    aria-pressed={
                                                        data.answer_key ===
                                                        KEYS[index]
                                                    }
                                                >
                                                    {KEYS[index]}
                                                </button>
                                                <Input
                                                    value={text}
                                                    onChange={(e) =>
                                                        setOption(
                                                            index,
                                                            e.target.value,
                                                        )
                                                    }
                                                    aria-label={`Pilihan ${KEYS[index]}`}
                                                />
                                                {data.options.length > 2 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            removeOption(index)
                                                        }
                                                        aria-label={`Hapus pilihan ${KEYS[index]}`}
                                                    >
                                                        <Trash2 aria-hidden />
                                                    </Button>
                                                )}
                                            </div>
                                        ))}
                                        {data.options.length < KEYS.length && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="justify-self-start"
                                                onClick={() =>
                                                    setData('options', [
                                                        ...data.options,
                                                        '',
                                                    ])
                                                }
                                            >
                                                <Plus aria-hidden />
                                                Tambah pilihan
                                            </Button>
                                        )}
                                        <ErrorText
                                            message={
                                                errors.options ??
                                                errors.answer_key
                                            }
                                        />
                                    </fieldset>
                                ) : (
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <Field
                                            label="Kunci jawaban"
                                            htmlFor="answer_key"
                                            error={errors.answer_key}
                                            hint="Seperti di lembar kunci, mis. 6.016,2"
                                        >
                                            <Input
                                                id="answer_key"
                                                value={data.answer_key}
                                                onChange={(e) =>
                                                    setData(
                                                        'answer_key',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Satuan (opsional)"
                                            htmlFor="answer_unit"
                                            error={errors.answer_unit}
                                            hint="Tampil di samping kotak jawaban, mis. cm²"
                                        >
                                            <Input
                                                id="answer_unit"
                                                value={data.answer_unit}
                                                onChange={(e) =>
                                                    setData(
                                                        'answer_unit',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Jawaban lain yang diterima"
                                            htmlFor="accepted_answers"
                                            error={errors.accepted_answers}
                                            hint="Satu per baris, mis. 21/50"
                                        >
                                            <Textarea
                                                id="accepted_answers"
                                                value={data.accepted_answers}
                                                onChange={(e) =>
                                                    setData(
                                                        'accepted_answers',
                                                        e.target.value,
                                                    )
                                                }
                                                rows={2}
                                            />
                                        </Field>
                                        <Field
                                            label="Bandingkan sebagai angka"
                                            htmlFor="numeric_tolerance"
                                            error={errors.numeric_tolerance}
                                            hint="Isi toleransi (0 = harus persis). 6016,2 dan 6.016,2 dianggap sama. Kosongkan untuk jawaban teks."
                                        >
                                            <Input
                                                id="numeric_tolerance"
                                                inputMode="decimal"
                                                value={data.numeric_tolerance}
                                                onChange={(e) =>
                                                    setData(
                                                        'numeric_tolerance',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                    </div>
                                )}

                                <Field
                                    label="Pembahasan (opsional)"
                                    htmlFor="explanation"
                                    error={errors.explanation}
                                    hint="Tampil ke siswa setelah ujian ditutup."
                                >
                                    <Textarea
                                        id="explanation"
                                        value={data.explanation}
                                        onChange={(e) =>
                                            setData(
                                                'explanation',
                                                e.target.value,
                                            )
                                        }
                                        rows={2}
                                    />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard title="Gambar dan audio">
                            <div className="grid gap-4">
                                <Field
                                    label="Gambar (opsional)"
                                    htmlFor="image"
                                    error={errors.image}
                                    hint="JPG, PNG, atau WEBP, maks. 4 MB."
                                >
                                    <Input
                                        id="image"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(e) =>
                                            setData(
                                                'image',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                                {question?.imageUrl && !data.image && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-primary"
                                            checked={data.remove_image}
                                            onChange={(e) =>
                                                setData(
                                                    'remove_image',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        Hapus gambar yang ada
                                    </label>
                                )}

                                <Field
                                    label="Audio"
                                    htmlFor="audio_source"
                                    error={errors.audio_source}
                                >
                                    <NativeSelect
                                        id="audio_source"
                                        options={options.audioSources}
                                        placeholder="Tanpa audio"
                                        value={data.audio_source}
                                        onChange={(e) =>
                                            setData(
                                                'audio_source',
                                                e.target
                                                    .value as Values['audio_source'],
                                            )
                                        }
                                    />
                                </Field>
                                {data.audio_source === 'tts' && (
                                    <Field
                                        label="Naskah Jepang yang dibacakan"
                                        htmlFor="audio_script"
                                        error={errors.audio_script}
                                        hint="Tulis tanpa furigana. Naskah ini juga menjadi transkrip."
                                    >
                                        <Textarea
                                            id="audio_script"
                                            lang="ja"
                                            value={data.audio_script}
                                            onChange={(e) =>
                                                setData(
                                                    'audio_script',
                                                    e.target.value,
                                                )
                                            }
                                            rows={4}
                                        />
                                    </Field>
                                )}
                                {data.audio_source === 'berkas' && (
                                    <Field
                                        label={
                                            question?.audioUrl
                                                ? 'Ganti berkas audio (opsional)'
                                                : 'Berkas audio'
                                        }
                                        htmlFor="audio"
                                        error={errors.audio}
                                        hint="MP3, M4A, OGG, WAV, atau WEBM, maks. 10 MB. Disimpan privat."
                                    >
                                        <Input
                                            id="audio"
                                            type="file"
                                            accept=".mp3,.m4a,.ogg,.wav,.webm"
                                            onChange={(e) =>
                                                setData(
                                                    'audio',
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                    </Field>
                                )}
                            </div>
                        </SectionCard>

                        <label className="flex items-start gap-2.5 text-sm">
                            <input
                                type="checkbox"
                                className="mt-0.5 size-4 accent-primary"
                                checked={data.is_sample}
                                onChange={(e) =>
                                    setData('is_sample', e.target.checked)
                                }
                            />
                            <span>
                                <span className="font-medium">
                                    Konten contoh
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    Tandai bila soal ini hanya untuk demo.
                                    Konten contoh akan diarsipkan saat konten
                                    asli LPK masuk (Fase 2).
                                </span>
                            </span>
                        </label>

                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={processing}>
                                Simpan
                            </Button>
                            {!question && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={processing}
                                    onClick={() => submit(true)}
                                >
                                    Simpan & tambah lagi
                                </Button>
                            )}
                            <Button asChild variant="ghost">
                                <Link
                                    href={questionsIndex({
                                        query: { kategori: data.category },
                                    })}
                                >
                                    Batal
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <div className="lg:sticky lg:top-4 lg:self-start">
                        <SectionCard
                            title="Pratinjau"
                            description="Seperti yang dilihat siswa di HP."
                        >
                            <div className="space-y-4">
                                <QuestionBody
                                    question={preview}
                                    audio={
                                        audioPreview ? (
                                            <ListeningAudio
                                                audio={audioPreview}
                                            />
                                        ) : undefined
                                    }
                                />
                                {isChoice ? (
                                    <ChoiceOptions
                                        question={preview}
                                        value={null}
                                        disabled
                                        reviewKey={data.answer_key || undefined}
                                    />
                                ) : (
                                    <ShortAnswer
                                        question={preview}
                                        value={data.answer_key}
                                        disabled
                                    />
                                )}
                            </div>
                        </SectionCard>
                    </div>
                </form>
            </div>
        </>
    );
}

QuestionForm.layout = {
    breadcrumbs: [
        { title: 'Bank soal', href: questionsIndex() },
        { title: 'Soal', href: createQuestion() },
    ],
};

function ErrorText({ message }: { message?: string }) {
    return message ? (
        <p className="text-xs text-red-600 dark:text-red-400">{message}</p>
    ) : null;
}
