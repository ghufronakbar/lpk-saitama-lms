import { Head, Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { number } from '@/components/lms/report-card';
import {
    EmptyState,
    PageHeader,
    SectionCard,
} from '@/components/lms/section-card';
import {
    index as reportIndex,
    show as reportShow,
} from '@/routes/report-cards';

type Props = {
    reports: {
        id: number;
        period: string;
        classroom: string | null;
        attendance: number | null;
        finalizedAt: string | null;
    }[];
};

/** A student's own finalized report cards. */
export default function StudentReports({ reports }: Props) {
    return (
        <>
            <Head title="Rapor saya" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    title="Rapor saya"
                    description="Rapor bulanan yang sudah difinalkan pimpinan. Orang tua atau wali menerima tautan yang sama lewat WhatsApp."
                />
                <SectionCard title="Daftar rapor" contentClassName="p-0">
                    <ul className="divide-y">
                        {reports.map((report) => (
                            <li key={report.id}>
                                <Link
                                    href={reportShow(report.id)}
                                    className="flex items-center gap-3 px-4 py-3 hover:bg-muted/40"
                                >
                                    <FileText
                                        className="size-5 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <div className="mr-auto">
                                        <div className="font-medium">
                                            {report.period}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {report.classroom &&
                                                `Kelas ${report.classroom} · `}
                                            Difinalkan {report.finalizedAt}
                                        </div>
                                    </div>
                                    <div className="text-right text-sm tabular-nums">
                                        {number(report.attendance)}%
                                        <div className="text-xs text-muted-foreground">
                                            kehadiran
                                        </div>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    {reports.length === 0 && (
                        <EmptyState>
                            Belum ada rapor yang difinalkan.
                        </EmptyState>
                    )}
                </SectionCard>
            </div>
        </>
    );
}

StudentReports.layout = {
    breadcrumbs: [{ title: 'Rapor saya', href: reportIndex() }],
};
