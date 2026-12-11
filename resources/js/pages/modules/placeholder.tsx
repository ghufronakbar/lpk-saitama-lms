import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Clock, Hourglass } from 'lucide-react';
import { PageHeader } from '@/components/lms/section-card';
import { ModuleStatusBadge } from '@/components/lms/status-badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { ModuleStatus } from '@/types';

type Props = {
    module: {
        key: string;
        title: string;
        description: string;
        status: ModuleStatus;
        phase: string;
        features: string[];
        decisions: string[];
    };
};

export default function ModulePlaceholder({ module }: Props) {
    const comingSoon = module.status === 'segera';

    return (
        <>
            <Head title={module.title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={module.title}
                    description={module.description}
                    action={
                        <ModuleStatusBadge
                            status={module.status}
                            phase={module.phase}
                        />
                    }
                />

                <div className="flex items-start gap-3 rounded-xl border border-dashed bg-muted/40 p-4 text-sm">
                    {comingSoon ? (
                        <Hourglass className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                    ) : (
                        <Clock className="mt-0.5 size-5 shrink-0 text-sky-600" />
                    )}
                    <div className="space-y-1">
                        <p className="font-medium">
                            {comingSoon
                                ? 'Segera hadir'
                                : `Dibangun di Fase ${module.phase}`}
                        </p>
                        <p className="text-muted-foreground">
                            {comingSoon
                                ? 'Modul ini ditampilkan agar arah pengembangan terlihat. Fokus MVP tetap pada LMS; integrasi dikerjakan setelah alur LMS disepakati.'
                                : 'Menu ini sudah disiapkan di navigasi dan hak aksesnya sudah diatur. Fitur di bawah adalah rencana yang akan dikerjakan pada fase tersebut.'}
                        </p>
                    </div>
                </div>

                {module.features.length > 0 && (
                    <section className="space-y-2">
                        <h2 className="text-sm font-semibold">Rencana fitur</h2>
                        <ul className="space-y-2">
                            {module.features.map((feature) => (
                                <li
                                    key={feature}
                                    className="flex gap-2 text-sm"
                                >
                                    <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                    <span>{feature}</span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {module.decisions.length > 0 && (
                    <p className="text-xs text-muted-foreground">
                        Dasar keputusan: {module.decisions.join(', ')} (lihat
                        docs/01-keputusan.md).
                    </p>
                )}

                <div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={dashboard()}>Kembali ke dashboard</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

ModulePlaceholder.layout = (props: Props) => ({
    breadcrumbs: [{ title: props.module.title, href: '#' }],
});
