import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { signed } from '@/components/lms/discipline';
import { Button } from '@/components/ui/button';
import { index as disciplineIndex } from '@/routes/discipline';

type Props = {
    institution: {
        name: string;
        legalName: string | null;
        address: string | null;
        license: string | null;
    };
    letter: {
        number: string;
        level: string;
        points: number;
        start: number;
        threshold: number | null;
        nextLevel: string | null;
        nextThreshold: number | null;
        reason: string;
        issuedOn: string;
        approver: string | null;
    };
    student: {
        name: string;
        nis: string;
        birth: string;
        batch: string | null;
        classroom: string | null;
        livesInDorm: boolean;
    };
    violations: {
        date: string;
        rule: string;
        points: number;
        note: string | null;
    }[];
};

const ORDINAL: Record<string, string> = {
    SP1: 'Pertama',
    SP2: 'Kedua',
    SP3: 'Ketiga',
};

/**
 * An approved warning letter on A4, printed from the browser (K-085), so
 * cPanel needs no PDF library.
 */
export default function WarningPrint({
    institution,
    letter,
    student,
    violations,
}: Props) {
    const rows: [string, string][] = [
        ['Nama', student.name],
        ['NIS', student.nis],
        ['Tempat, tanggal lahir', student.birth || '—'],
        ['Angkatan', student.batch ?? '—'],
        ['Kelas', student.classroom ?? '—'],
        ['Tinggal di asrama', student.livesInDorm ? 'Ya' : 'Tidak'],
    ];

    return (
        <>
            <Head title={`${letter.level} ${student.name}`} />
            <style>{'@page { size: A4; margin: 18mm 20mm; }'}</style>

            <div className="sticky top-0 z-10 flex items-center gap-3 border-b bg-background px-4 py-3 text-sm print:hidden">
                <Button asChild variant="ghost" size="sm">
                    <Link href={disciplineIndex({ query: { tab: 'sp' } })}>
                        <ArrowLeft aria-hidden />
                        Kembali
                    </Link>
                </Button>
                <span className="text-muted-foreground">
                    Pratinjau A4. Tanda tangan dan stempel dibubuhkan setelah
                    dicetak.
                </span>
                <Button className="ml-auto" onClick={() => window.print()}>
                    <Printer aria-hidden />
                    Cetak / simpan PDF
                </Button>
            </div>

            <main className="mx-auto my-6 max-w-[210mm] bg-white px-[20mm] py-[18mm] text-[11pt] leading-relaxed text-black shadow-sm ring-1 ring-black/10 print:m-0 print:max-w-none print:p-0 print:shadow-none print:ring-0">
                <header className="border-b-[3px] border-double border-black pb-3 text-center">
                    <div className="text-[15pt] font-bold tracking-wide uppercase">
                        {institution.name}
                    </div>
                    {institution.legalName && (
                        <div className="text-[10pt]">
                            {institution.legalName}
                        </div>
                    )}
                    {institution.license && (
                        <div className="text-[9pt]">{institution.license}</div>
                    )}
                    {institution.address && (
                        <div className="text-[9pt]">{institution.address}</div>
                    )}
                </header>

                <div className="mt-6 text-center">
                    <div className="text-[13pt] font-bold underline underline-offset-4">
                        SURAT PERINGATAN {ORDINAL[letter.level]?.toUpperCase()}{' '}
                        ({letter.level})
                    </div>
                    <div className="text-[10pt]">Nomor: {letter.number}</div>
                </div>

                <p className="mt-6">
                    Yang bertanda tangan di bawah ini, Pimpinan{' '}
                    {institution.name}, memberikan Surat Peringatan{' '}
                    {ORDINAL[letter.level]} ({letter.level}) kepada:
                </p>

                <table className="mt-2 ml-6">
                    <tbody>
                        {rows.map(([label, value]) => (
                            <tr key={label}>
                                <td className="w-48 py-0.5 pr-2 align-top">
                                    {label}
                                </td>
                                <td className="py-0.5 pr-2 align-top">:</td>
                                <td className="py-0.5 align-top font-medium">
                                    {value}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <p className="mt-4 text-justify">
                    Berdasarkan catatan disiplin LPK, saldo poin siswa tersebut
                    turun dari {letter.start} menjadi{' '}
                    <strong>{letter.points} poin</strong>
                    {letter.threshold !== null &&
                        `, sehingga mencapai ambang ${letter.level} (${letter.threshold} poin)`}
                    . Rincian pelanggaran yang tercatat:
                </p>

                <table className="mt-2 w-full border-collapse text-[10pt]">
                    <thead>
                        <tr>
                            <th className="w-8 border border-black px-2 py-1">
                                No
                            </th>
                            <th className="w-28 border border-black px-2 py-1">
                                Tanggal
                            </th>
                            <th className="border border-black px-2 py-1 text-left">
                                Pelanggaran
                            </th>
                            <th className="w-14 border border-black px-2 py-1">
                                Poin
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {violations.map((violation, index) => (
                            <tr key={index} className="break-inside-avoid">
                                <td className="border border-black px-2 py-1 text-center">
                                    {index + 1}
                                </td>
                                <td className="border border-black px-2 py-1 text-center whitespace-nowrap">
                                    {violation.date}
                                </td>
                                <td className="border border-black px-2 py-1">
                                    {violation.rule}
                                    {violation.note && (
                                        <span className="block text-[9pt] italic">
                                            {violation.note}
                                        </span>
                                    )}
                                </td>
                                <td className="border border-black px-2 py-1 text-center tabular-nums">
                                    {signed(violation.points)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <p className="mt-4 text-justify">
                    Siswa diminta memperbaiki sikap dan menaati tata tertib LPK
                    serta asrama.{' '}
                    {letter.nextLevel && letter.nextThreshold !== null
                        ? `Apabila saldo poin turun hingga ${letter.nextThreshold} poin, LPK akan menerbitkan ${letter.nextLevel}.`
                        : 'Surat ini adalah peringatan tingkat terakhir; pelanggaran berikutnya akan ditindaklanjuti sesuai tata tertib LPK.'}{' '}
                    Prestasi yang tercatat akan menambah poin kembali.
                </p>
                <p className="mt-2">
                    Demikian surat peringatan ini dibuat untuk diperhatikan.
                </p>

                <div className="mt-10 grid break-inside-avoid grid-cols-3 gap-6 text-center">
                    <div>
                        <div>Siswa yang bersangkutan,</div>
                        <div className="h-20" />
                        <div className="font-medium underline underline-offset-2">
                            {student.name}
                        </div>
                    </div>
                    <div>
                        <div>Orang tua / wali,</div>
                        <div className="h-20" />
                        <div>(.................................)</div>
                    </div>
                    <div>
                        <div>{letter.issuedOn}</div>
                        <div>Pimpinan,</div>
                        <div className="h-14" />
                        <div className="font-medium underline underline-offset-2">
                            {letter.approver ??
                                '(.................................)'}
                        </div>
                    </div>
                </div>
            </main>
        </>
    );
}
