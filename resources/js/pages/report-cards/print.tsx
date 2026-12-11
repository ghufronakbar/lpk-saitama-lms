import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { ReportDocument } from '@/components/lms/report-card';
import type {
    Institution,
    ReportCardInfo,
    ReportData,
} from '@/components/lms/report-card';
import { Button } from '@/components/ui/button';
import { show as reportShow } from '@/routes/report-cards';

type Props = {
    institution: Institution;
    card: ReportCardInfo;
    report: ReportData | null;
    guardian: boolean;
};

/**
 * A4 report card printed from the browser (K-087). The same page serves
 * the guardian's signed link, without the app's menu (K-088).
 */
export default function ReportPrint({
    institution,
    card,
    report,
    guardian,
}: Props) {
    return (
        <>
            <Head title={`Rapor ${card.periodLabel} — ${card.studentName}`} />
            <style>{'@page { size: A4; margin: 14mm 16mm; }'}</style>

            <div className="sticky top-0 z-10 flex flex-wrap items-center gap-3 border-b bg-background px-4 py-3 text-sm print:hidden">
                {guardian ? (
                    <span className="text-muted-foreground">
                        Rapor bulanan dari {institution.name}. Tautan ini khusus
                        untuk wali siswa; mohon tidak dibagikan.
                    </span>
                ) : (
                    <>
                        <Button asChild variant="ghost" size="sm">
                            <Link href={reportShow(card.id)}>
                                <ArrowLeft aria-hidden />
                                Kembali
                            </Link>
                        </Button>
                        <span className="text-muted-foreground">
                            Pratinjau A4. Pilih “Simpan sebagai PDF” di dialog
                            cetak untuk membuat berkas PDF.
                        </span>
                    </>
                )}
                {report && (
                    <Button className="ml-auto" onClick={() => window.print()}>
                        <Printer aria-hidden />
                        Cetak / simpan PDF
                    </Button>
                )}
            </div>

            <main className="mx-auto my-6 max-w-[210mm] bg-white px-[16mm] py-[14mm] text-black shadow-sm ring-1 ring-black/10 print:m-0 print:max-w-none print:p-0 print:shadow-none print:ring-0">
                {report ? (
                    <ReportDocument
                        report={report}
                        card={card}
                        institution={institution}
                    />
                ) : (
                    <div className="py-16 text-center">
                        <div className="text-lg font-semibold">
                            Rapor sedang diperbarui
                        </div>
                        <p className="mt-2 text-sm">
                            Rapor {card.periodLabel} untuk {card.studentName}{' '}
                            sedang direvisi oleh {institution.name}. Silakan
                            buka tautan ini lagi nanti.
                        </p>
                    </div>
                )}
            </main>
        </>
    );
}
