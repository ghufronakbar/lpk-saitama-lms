import { Form, Head, Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import {
    CheckField,
    Field,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import type { FormErrors } from '@/components/lms/form';
import { PageHeader, SectionCard } from '@/components/lms/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    create,
    edit,
    index as studentsIndex,
    show as showStudent,
    store,
    update,
} from '@/routes/students';
import type { Option } from '@/types';

type Defaults = Record<string, string | number | boolean | null>;

type Props = {
    student: { id: number; nis: string; name: string } | null;
    defaults: Defaults;
    options: {
        batches: Option<string>[];
        classrooms: (Option<string> & { batchId: number })[];
        genders: Option<string>[];
        educationLevels: Option<string>[];
        targetLevels: Option<string>[];
        relationships: Option<string>[];
    };
};

const ageOn = (birthDate: string) => {
    if (!birthDate) {
        return null;
    }

    const birth = new Date(`${birthDate}T00:00:00`);
    const now = new Date();
    let age = now.getFullYear() - birth.getFullYear();
    const beforeBirthday =
        now.getMonth() < birth.getMonth() ||
        (now.getMonth() === birth.getMonth() &&
            now.getDate() < birth.getDate());

    if (beforeBirthday) {
        age -= 1;
    }

    return age;
};

export default function StudentForm({ student, defaults, options }: Props) {
    const isNew = student === null;
    const [batchId, setBatchId] = useState(String(defaults.batch_id ?? ''));
    const [birthDate, setBirthDate] = useState(
        String(defaults.birth_date ?? ''),
    );
    const age = ageOn(birthDate);
    const classrooms = options.classrooms.filter(
        (classroom) => String(classroom.batchId) === batchId,
    );
    const value = (key: string) => {
        const raw = defaults[key];

        return raw === null || raw === undefined ? '' : String(raw);
    };

    return (
        <>
            <Head title={isNew ? 'Siswa baru' : `Ubah ${student.name}`} />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title={isNew ? 'Siswa baru' : `Ubah data ${student.name}`}
                    description={
                        isNew
                            ? 'NIS dan akun login dibuat otomatis. Password awal ditampilkan sekali setelah disimpan.'
                            : `NIS ${student.nis}. Angkatan dan status diubah dari halaman profil.`
                    }
                />

                <Form
                    {...(isNew ? store.form() : update.form(student.id))}
                    options={{ preserveScroll: true }}
                    className="grid max-w-4xl gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <SectionCard title="Data diri">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Nama lengkap (sesuai KTP)"
                                        htmlFor="full_name"
                                        error={errors.full_name}
                                        className="sm:col-span-2"
                                    >
                                        <Input
                                            {...inputProps('full_name', errors)}
                                            defaultValue={value('full_name')}
                                            required
                                            autoFocus={isNew}
                                        />
                                    </Field>
                                    <Field
                                        label="Nama panggilan"
                                        htmlFor="nickname"
                                        error={errors.nickname}
                                    >
                                        <Input
                                            {...inputProps('nickname', errors)}
                                            defaultValue={value('nickname')}
                                        />
                                    </Field>
                                    <Field
                                        label="Jenis kelamin"
                                        htmlFor="gender"
                                        error={errors.gender}
                                    >
                                        <NativeSelect
                                            {...inputProps('gender', errors)}
                                            options={options.genders}
                                            defaultValue={value('gender')}
                                        />
                                    </Field>
                                    <Field
                                        label="Tempat lahir"
                                        htmlFor="birth_place"
                                        error={errors.birth_place}
                                    >
                                        <Input
                                            {...inputProps(
                                                'birth_place',
                                                errors,
                                            )}
                                            defaultValue={value('birth_place')}
                                        />
                                    </Field>
                                    <Field
                                        label="Tanggal lahir"
                                        htmlFor="birth_date"
                                        error={errors.birth_date}
                                        hint={
                                            age !== null
                                                ? `Usia ${age} tahun`
                                                : undefined
                                        }
                                    >
                                        <Input
                                            {...inputProps(
                                                'birth_date',
                                                errors,
                                            )}
                                            type="date"
                                            value={birthDate}
                                            onChange={(event) =>
                                                setBirthDate(event.target.value)
                                            }
                                            required
                                        />
                                    </Field>
                                    {age !== null && age < 18 && (
                                        <div className="flex items-start gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 sm:col-span-2 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                            <ShieldAlert
                                                className="mt-0.5 size-4 shrink-0"
                                                aria-hidden
                                            />
                                            Siswa di bawah 18 tahun. Akun login
                                            baru aktif setelah persetujuan wali
                                            dicatat di profil (K-042).
                                        </div>
                                    )}
                                </div>
                            </SectionCard>

                            <SectionCard title="Kontak & domisili">
                                <ContactFields errors={errors} value={value} />
                            </SectionCard>

                            <SectionCard title="Pendidikan & fisik awal">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                    <Field
                                        label="Pendidikan"
                                        htmlFor="education_level"
                                        error={errors.education_level}
                                        className="sm:col-span-2"
                                        hint="Menentukan batas usia minimal seleksi (SMA vs SMK)."
                                    >
                                        <NativeSelect
                                            {...inputProps(
                                                'education_level',
                                                errors,
                                            )}
                                            options={options.educationLevels}
                                            defaultValue={value(
                                                'education_level',
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        label="Jurusan"
                                        htmlFor="education_major"
                                        error={errors.education_major}
                                    >
                                        <Input
                                            {...inputProps(
                                                'education_major',
                                                errors,
                                            )}
                                            defaultValue={value(
                                                'education_major',
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        label="Tahun lulus"
                                        htmlFor="graduation_year"
                                        error={errors.graduation_year}
                                    >
                                        <Input
                                            {...inputProps(
                                                'graduation_year',
                                                errors,
                                            )}
                                            type="number"
                                            defaultValue={value(
                                                'graduation_year',
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        label="Tinggi (cm)"
                                        htmlFor="initial_height_cm"
                                        error={errors.initial_height_cm}
                                    >
                                        <Input
                                            {...inputProps(
                                                'initial_height_cm',
                                                errors,
                                            )}
                                            type="number"
                                            step="0.1"
                                            defaultValue={value(
                                                'initial_height_cm',
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        label="Berat (kg)"
                                        htmlFor="initial_weight_kg"
                                        error={errors.initial_weight_kg}
                                    >
                                        <Input
                                            {...inputProps(
                                                'initial_weight_kg',
                                                errors,
                                            )}
                                            type="number"
                                            step="0.1"
                                            defaultValue={value(
                                                'initial_weight_kg',
                                            )}
                                        />
                                    </Field>
                                </div>
                            </SectionCard>

                            <SectionCard title="Program">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    {isNew && (
                                        <>
                                            <Field
                                                label="Angkatan"
                                                htmlFor="batch_id"
                                                error={errors.batch_id}
                                            >
                                                <NativeSelect
                                                    {...inputProps(
                                                        'batch_id',
                                                        errors,
                                                    )}
                                                    options={options.batches}
                                                    placeholder="— Pilih angkatan —"
                                                    value={batchId}
                                                    onChange={(event) =>
                                                        setBatchId(
                                                            event.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                            </Field>
                                            <Field
                                                label="Kelas"
                                                htmlFor="classroom_id"
                                                error={errors.classroom_id}
                                                hint={
                                                    batchId &&
                                                    classrooms.length === 0
                                                        ? 'Angkatan ini belum punya kelas.'
                                                        : undefined
                                                }
                                            >
                                                <NativeSelect
                                                    key={batchId}
                                                    {...inputProps(
                                                        'classroom_id',
                                                        errors,
                                                    )}
                                                    options={classrooms}
                                                    placeholder="— Belum ditentukan —"
                                                    defaultValue={
                                                        classrooms[0]?.value ??
                                                        ''
                                                    }
                                                />
                                            </Field>
                                        </>
                                    )}
                                    <Field
                                        label="Target level"
                                        htmlFor="target_level"
                                        error={errors.target_level}
                                    >
                                        <NativeSelect
                                            {...inputProps(
                                                'target_level',
                                                errors,
                                            )}
                                            options={options.targetLevels}
                                            placeholder="—"
                                            defaultValue={value('target_level')}
                                        />
                                    </Field>
                                    <Field
                                        label="Tanggal masuk"
                                        htmlFor="joined_on"
                                        error={errors.joined_on}
                                    >
                                        <Input
                                            {...inputProps('joined_on', errors)}
                                            type="date"
                                            defaultValue={value('joined_on')}
                                        />
                                    </Field>
                                    <Field
                                        label="Sumber pendaftar"
                                        htmlFor="lead_source"
                                        error={errors.lead_source}
                                        hint="Mis. sekolah, alumni, media sosial. Nanti diisi otomatis dari CRM."
                                    >
                                        <Input
                                            {...inputProps(
                                                'lead_source',
                                                errors,
                                            )}
                                            defaultValue={value('lead_source')}
                                        />
                                    </Field>
                                    <div className="self-end pb-2">
                                        <CheckField
                                            name="lives_in_dorm"
                                            label="Tinggal di asrama"
                                            description="Ikut sesi jisshujikan dan pengawasan pembimbing asrama."
                                            defaultChecked={Boolean(
                                                defaults.lives_in_dorm,
                                            )}
                                        />
                                    </div>
                                </div>
                            </SectionCard>

                            {isNew && (
                                <SectionCard
                                    title="Wali utama"
                                    description="Wali lain bisa ditambah dari profil."
                                >
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                        <Field
                                            label="Nama wali"
                                            htmlFor="guardian_name"
                                            error={errors.guardian_name}
                                        >
                                            <Input
                                                {...inputProps(
                                                    'guardian_name',
                                                    errors,
                                                )}
                                                required
                                            />
                                        </Field>
                                        <Field
                                            label="Hubungan"
                                            htmlFor="guardian_relationship"
                                            error={errors.guardian_relationship}
                                        >
                                            <NativeSelect
                                                {...inputProps(
                                                    'guardian_relationship',
                                                    errors,
                                                )}
                                                options={options.relationships}
                                                defaultValue={value(
                                                    'guardian_relationship',
                                                )}
                                            />
                                        </Field>
                                        <Field
                                            label="HP/WhatsApp wali"
                                            htmlFor="guardian_phone"
                                            error={errors.guardian_phone}
                                        >
                                            <Input
                                                {...inputProps(
                                                    'guardian_phone',
                                                    errors,
                                                )}
                                                type="tel"
                                            />
                                        </Field>
                                    </div>
                                </SectionCard>
                            )}

                            <div className="flex items-center gap-2">
                                <Button type="submit" disabled={processing}>
                                    {isNew ? 'Simpan & buat akun' : 'Simpan'}
                                </Button>
                                <Button asChild variant="ghost">
                                    <Link
                                        href={
                                            isNew
                                                ? studentsIndex()
                                                : showStudent(student.id)
                                        }
                                    >
                                        Batal
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

StudentForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Data siswa', href: studentsIndex() },
        props.student
            ? {
                  title: `Ubah ${props.student.name}`,
                  href: edit(props.student.id),
              }
            : { title: 'Siswa baru', href: create() },
    ],
});

function ContactFields({
    errors,
    value,
}: {
    errors: FormErrors;
    value: (key: string) => string;
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
                label="Nomor HP/WhatsApp"
                htmlFor="phone"
                error={errors.phone}
            >
                <Input
                    {...inputProps('phone', errors)}
                    type="tel"
                    defaultValue={value('phone')}
                />
            </Field>
            <Field
                label="Email (opsional)"
                htmlFor="email"
                error={errors.email}
            >
                <Input
                    {...inputProps('email', errors)}
                    type="email"
                    defaultValue={value('email')}
                />
            </Field>
            <Field label="Provinsi" htmlFor="province" error={errors.province}>
                <Input
                    {...inputProps('province', errors)}
                    defaultValue={value('province')}
                />
            </Field>
            <Field
                label="Kabupaten/kota"
                htmlFor="regency"
                error={errors.regency}
            >
                <Input
                    {...inputProps('regency', errors)}
                    defaultValue={value('regency')}
                />
            </Field>
            <Field
                label="Alamat"
                htmlFor="address"
                error={errors.address}
                className="sm:col-span-2"
            >
                <Textarea
                    {...inputProps('address', errors)}
                    defaultValue={value('address')}
                    rows={2}
                />
            </Field>
        </div>
    );
}
