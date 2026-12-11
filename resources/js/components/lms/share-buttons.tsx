import { router } from '@inertiajs/react';
import { Link2, MessageCircle } from 'lucide-react';
import { toast } from 'sonner';
import type { Share } from '@/components/lms/report-card';
import { Button } from '@/components/ui/button';
import { sent } from '@/routes/report-cards';

/**
 * "Kirim via WhatsApp" opens wa.me with the message and the signed link;
 * staff press send in WhatsApp themselves (K-034). Opening it marks the
 * report as sent.
 */
export function ShareButtons({
    cardId,
    share,
    size = 'sm',
    compact = false,
}: {
    cardId: number;
    share: Share;
    size?: 'sm' | 'default';
    compact?: boolean;
}) {
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(share.url);
            toast.success('Tautan rapor disalin.');
        } catch {
            toast.error('Gagal menyalin. Salin tautan dari kolom teks.');
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button asChild size={size}>
                <a
                    href={share.whatsapp}
                    target="_blank"
                    rel="noreferrer"
                    onClick={() =>
                        router.post(
                            sent.url(cardId),
                            {},
                            { preserveScroll: true, preserveState: true },
                        )
                    }
                    title={
                        share.phone
                            ? `Ke ${share.guardian ?? 'wali'} (${share.phone})`
                            : 'Nomor wali belum ada: pilih kontak di WhatsApp'
                    }
                >
                    <MessageCircle aria-hidden />
                    {compact ? 'WhatsApp' : 'Kirim via WhatsApp'}
                </a>
            </Button>
            <Button
                type="button"
                variant="outline"
                size={size}
                onClick={copy}
                aria-label="Salin tautan rapor untuk wali"
            >
                <Link2 aria-hidden />
                {!compact && 'Salin tautan'}
            </Button>
        </div>
    );
}
