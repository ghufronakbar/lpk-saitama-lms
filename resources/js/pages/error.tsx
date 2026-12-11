import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

const copy: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Tidak punya akses',
        description: 'Halaman ini tidak tersedia untuk peran akun Anda.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description: 'Alamat yang dibuka tidak ada atau sudah dipindahkan.',
    },
    500: {
        title: 'Terjadi kesalahan',
        description: 'Ada masalah di server. Coba lagi beberapa saat lagi.',
    },
    503: {
        title: 'Sedang pemeliharaan',
        description: 'Sistem sedang diperbarui. Silakan kembali sebentar lagi.',
    },
};

export default function ErrorPage({
    status,
    message,
}: {
    status: number;
    message: string | null;
}) {
    const { auth } = usePage().props;
    const text = copy[status] ?? copy[500];

    return (
        <>
            <Head title={text.title} />
            <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
                <div className="flex size-12 items-center justify-center rounded-lg bg-red-700 text-white">
                    <AppLogoIcon className="size-7 fill-current" />
                </div>
                <div className="space-y-2">
                    <p className="font-mono text-sm text-muted-foreground">
                        {status}
                    </p>
                    <h1 className="text-xl font-semibold">{text.title}</h1>
                    <p className="max-w-sm text-sm text-muted-foreground">
                        {message ?? text.description}
                    </p>
                </div>
                <Button asChild>
                    {auth.user ? (
                        <Link href={dashboard()}>Kembali ke dashboard</Link>
                    ) : (
                        <Link href={login()}>Ke halaman masuk</Link>
                    )}
                </Button>
            </main>
        </>
    );
}
