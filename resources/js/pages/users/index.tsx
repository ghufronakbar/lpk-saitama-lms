import { Head, Link, router } from '@inertiajs/react';
import {
    KeyRound,
    Pencil,
    Plus,
    Power,
    PowerOff,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    Field,
    FormDialog,
    inputProps,
    NativeSelect,
    Textarea,
} from '@/components/lms/form';
import { Pager } from '@/components/lms/pager';
import { EmptyState, PageHeader } from '@/components/lms/section-card';
import { Pill } from '@/components/lms/status-badge';
import { CredentialsDialog } from '@/components/lms/student-records';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { show as showStudent } from '@/routes/students';
import {
    index as usersIndex,
    resetPassword,
    status as setStatus,
    store as storeUser,
    update as updateUser,
} from '@/routes/users';
import type { Paginated } from '@/types';

type Tab = 'staf' | 'siswa';

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone: string | null;
    role: string;
    roleLabel: string;
    isActive: boolean;
    deactivatedAt: string | null;
    deactivatedReason: string | null;
    waitingConsent: boolean;
    lastLogin: string | null;
    twoFactor: boolean;
    isSelf: boolean;
    canManage: boolean;
    homeroom: string[];
    student: {
        id: number;
        batch: string | null;
        classroom: string | null;
        status: string;
    } | null;
};

type RoleOption = { value: string; label: string; assignable: boolean };

type Filters = {
    cari: string | null;
    peran: string | null;
    status: string | null;
};

type Props = {
    users: Paginated<UserRow>;
    tab: Tab;
    filters: Filters;
    counts: Record<Tab, number>;
    roles: RoleOption[];
};

const ALL = 'semua';

export default function UsersIndex({
    users,
    tab,
    filters,
    counts,
    roles,
}: Props) {
    const [search, setSearch] = useState(filters.cari ?? '');
    const firstRender = useRef(true);

    const apply = (next: Partial<Filters & { tab: Tab }>) => {
        const query = { tab, ...filters, ...next };

        router.get(
            usersIndex.url({
                query: Object.fromEntries(
                    Object.entries(query).filter(
                        ([, value]) =>
                            value !== null && value !== '' && value !== ALL,
                    ),
                ),
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => apply({ cari: search }), 350);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const assignable = roles.filter((role) => role.assignable);

    return (
        <>
            <Head title="Pengguna" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Pengguna"
                    description="Akun login staf dan siswa. Akun tidak pernah dihapus, hanya dinonaktifkan (K-058). Akun siswa dibuat dari Data Siswa."
                    action={
                        <UserDialog
                            roles={assignable}
                            trigger={
                                <Button>
                                    <Plus aria-hidden />
                                    Akun staf baru
                                </Button>
                            }
                        />
                    }
                />

                <div
                    className="flex flex-wrap gap-1.5"
                    role="tablist"
                    aria-label="Jenis akun"
                >
                    {(['staf', 'siswa'] as Tab[]).map((value) => (
                        <button
                            key={value}
                            type="button"
                            role="tab"
                            aria-selected={tab === value}
                            onClick={() => {
                                setSearch('');
                                router.get(
                                    usersIndex.url({ query: { tab: value } }),
                                );
                            }}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-sm font-medium transition-colors',
                                tab === value
                                    ? 'border-foreground bg-foreground text-background'
                                    : 'hover:bg-accent',
                            )}
                        >
                            {value === 'staf' ? 'Staf' : 'Siswa'}
                            <span className="rounded bg-muted px-1.5 text-xs text-muted-foreground tabular-nums">
                                {counts[value]}
                            </span>
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={
                                tab === 'staf'
                                    ? 'Cari nama, username, email'
                                    : 'Cari nama atau NIS'
                            }
                            className="pl-8"
                            aria-label="Cari akun"
                        />
                    </div>
                    {tab === 'staf' && (
                        <Select
                            value={filters.peran ?? ALL}
                            onValueChange={(value) => apply({ peran: value })}
                        >
                            <SelectTrigger
                                className="w-full sm:w-48"
                                aria-label="Peran"
                            >
                                <SelectValue placeholder="Semua peran" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Semua peran</SelectItem>
                                {roles.map((role) => (
                                    <SelectItem
                                        key={role.value}
                                        value={role.value}
                                    >
                                        {role.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    <Select
                        value={filters.status ?? ALL}
                        onValueChange={(value) => apply({ status: value })}
                    >
                        <SelectTrigger
                            className="w-full sm:w-40"
                            aria-label="Status akun"
                        >
                            <SelectValue placeholder="Semua status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Semua status</SelectItem>
                            <SelectItem value="aktif">Aktif</SelectItem>
                            <SelectItem value="nonaktif">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <span className="ml-auto text-sm text-muted-foreground">
                        {users.total} akun
                    </span>
                </div>

                <div className="rounded-xl border bg-card">
                    {users.data.length === 0 ? (
                        <EmptyState>Tidak ada akun yang cocok.</EmptyState>
                    ) : (
                        <ul className="divide-y">
                            {users.data.map((user) => (
                                <UserItem
                                    key={user.id}
                                    user={user}
                                    roles={assignable}
                                />
                            ))}
                        </ul>
                    )}
                </div>

                <Pager page={users} />
            </div>
            <CredentialsDialog />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Pengguna', href: usersIndex() }],
};

function UserItem({ user, roles }: { user: UserRow; roles: RoleOption[] }) {
    return (
        <li className="grid gap-x-4 gap-y-2 px-4 py-3 text-sm md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center">
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-1.5">
                    {user.student ? (
                        <Link
                            href={showStudent(user.student.id)}
                            className="font-medium hover:underline"
                        >
                            {user.name}
                        </Link>
                    ) : (
                        <span className="font-medium">{user.name}</span>
                    )}
                    {user.isSelf && <Pill tone="info">Anda</Pill>}
                    {user.twoFactor && (
                        <Pill>
                            <ShieldCheck className="size-3" aria-hidden />
                            2FA
                        </Pill>
                    )}
                </div>
                <div className="truncate font-mono text-xs text-muted-foreground">
                    {user.username}
                    {user.email && (
                        <span className="font-sans"> · {user.email}</span>
                    )}
                </div>
            </div>

            <div className="min-w-0 text-xs text-muted-foreground">
                {user.student ? (
                    <>
                        <div className="text-sm text-foreground">
                            {user.student.status}
                        </div>
                        {[user.student.batch, user.student.classroom]
                            .filter(Boolean)
                            .join(' · ') || '—'}
                    </>
                ) : (
                    <>
                        <div className="text-sm text-foreground">
                            {user.roleLabel}
                        </div>
                        {user.homeroom.length > 0 &&
                            `Wali kelas ${user.homeroom.join(', ')}`}
                    </>
                )}
            </div>

            <div className="min-w-0 text-xs text-muted-foreground">
                <AccountStatus user={user} />
                <div>
                    {user.lastLogin
                        ? `Login terakhir ${user.lastLogin}`
                        : 'Belum pernah login'}
                </div>
            </div>

            <div className="flex flex-wrap gap-1.5 md:justify-end">
                {user.canManage && !user.student && (
                    <UserDialog
                        user={user}
                        roles={roles}
                        trigger={
                            <Button variant="outline" size="sm">
                                <Pencil aria-hidden />
                                Ubah
                            </Button>
                        }
                    />
                )}
                {user.canManage && !user.isSelf && (
                    <FormDialog
                        title={`Reset password ${user.name}?`}
                        description="Password lama langsung tidak berlaku dan akun dikeluarkan dari semua perangkat. Password baru ditampilkan sekali."
                        form={resetPassword.form(user.id)}
                        submitLabel="Buat password baru"
                        trigger={
                            <Button variant="outline" size="sm">
                                <KeyRound aria-hidden />
                                Reset password
                            </Button>
                        }
                    />
                )}
                {user.canManage && !user.isSelf && <StatusDialog user={user} />}
            </div>
        </li>
    );
}

function AccountStatus({ user }: { user: UserRow }) {
    if (user.isActive) {
        return <div className="text-sm text-foreground">Aktif</div>;
    }

    if (user.waitingConsent) {
        return (
            <div className="text-sm text-foreground">
                Menunggu persetujuan wali
            </div>
        );
    }

    return (
        <div className="text-sm text-foreground">
            <Pill tone="critical">
                <PowerOff className="size-3" aria-hidden />
                Nonaktif
            </Pill>
            {user.deactivatedAt && (
                <span className="ml-1.5 text-xs text-muted-foreground">
                    sejak {user.deactivatedAt}
                    {user.deactivatedReason && ` · ${user.deactivatedReason}`}
                </span>
            )}
        </div>
    );
}

function StatusDialog({ user }: { user: UserRow }) {
    const blocked = !user.isActive && !user.waitingConsent;

    if (blocked) {
        return (
            <FormDialog
                title={`Aktifkan kembali akun ${user.name}?`}
                description={
                    user.student
                        ? 'Siswa di bawah 18 tahun tetap perlu persetujuan wali sebelum bisa login (K-042).'
                        : 'Pemilik akun bisa login lagi dengan password yang sama.'
                }
                form={setStatus.form(user.id)}
                submitLabel="Aktifkan"
                trigger={
                    <Button variant="outline" size="sm">
                        <Power aria-hidden />
                        Aktifkan
                    </Button>
                }
            >
                {() => <input type="hidden" name="active" value="1" />}
            </FormDialog>
        );
    }

    return (
        <FormDialog
            title={`Nonaktifkan akun ${user.name}?`}
            description="Akun tidak bisa login dan langsung dikeluarkan dari semua perangkat. Data yang pernah dicatat tetap tersimpan."
            form={setStatus.form(user.id)}
            submitLabel="Nonaktifkan"
            destructive
            trigger={
                <Button variant="outline" size="sm">
                    <PowerOff aria-hidden />
                    Nonaktifkan
                </Button>
            }
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="active" value="0" />
                    <Field
                        label="Alasan"
                        htmlFor="reason"
                        error={errors.reason ?? errors.role}
                        hint="Mis. tidak lagi bekerja di LPK, siswa mengundurkan diri."
                    >
                        <Textarea
                            {...inputProps('reason', errors)}
                            maxLength={255}
                            required
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}

function UserDialog({
    user,
    roles,
    trigger,
}: {
    user?: UserRow;
    roles: RoleOption[];
    trigger: React.ReactNode;
}) {
    const options = roles.some((role) => role.value === user?.role)
        ? roles
        : user
          ? [{ value: user.role, label: user.roleLabel, assignable: false }]
          : roles;

    return (
        <FormDialog
            title={user ? `Ubah akun ${user.name}` : 'Akun staf baru'}
            description={
                user
                    ? 'Password tidak diubah di sini. Pakai tombol Reset password.'
                    : 'Password sementara dibuat otomatis dan ditampilkan sekali setelah disimpan.'
            }
            form={user ? updateUser.form(user.id) : storeUser.form()}
            submitLabel={user ? 'Simpan' : 'Buat akun'}
            trigger={trigger}
        >
            {({ errors }) => (
                <>
                    <Field label="Nama" htmlFor="name" error={errors.name}>
                        <Input
                            {...inputProps('name', errors)}
                            defaultValue={user?.name}
                            required
                            maxLength={120}
                        />
                    </Field>
                    <Field
                        label="Username"
                        htmlFor="username"
                        error={errors.username}
                        hint="Dipakai untuk login. Huruf kecil, angka, titik, garis bawah, atau strip; diawali huruf."
                    >
                        <Input
                            {...inputProps('username', errors)}
                            defaultValue={user?.username}
                            required
                            autoCapitalize="none"
                            autoComplete="off"
                            maxLength={30}
                        />
                    </Field>
                    <Field
                        label="Peran"
                        htmlFor="role"
                        error={errors.role}
                        hint={
                            user?.isSelf
                                ? 'Peran akun sendiri tidak bisa diubah.'
                                : undefined
                        }
                    >
                        <NativeSelect
                            {...inputProps('role', errors)}
                            options={options}
                            defaultValue={user?.role ?? 'guru'}
                            disabled={user?.isSelf}
                        />
                        {user?.isSelf && (
                            <input
                                type="hidden"
                                name="role"
                                value={user.role}
                            />
                        )}
                    </Field>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field
                            label="Email (opsional)"
                            htmlFor="email"
                            error={errors.email}
                            hint="Untuk lupa password."
                        >
                            <Input
                                {...inputProps('email', errors)}
                                type="email"
                                defaultValue={user?.email ?? ''}
                            />
                        </Field>
                        <Field
                            label="Nomor HP (opsional)"
                            htmlFor="phone"
                            error={errors.phone}
                        >
                            <Input
                                {...inputProps('phone', errors)}
                                inputMode="tel"
                                defaultValue={user?.phone ?? ''}
                            />
                        </Field>
                    </div>
                </>
            )}
        </FormDialog>
    );
}
