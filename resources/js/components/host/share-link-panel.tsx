import { Share2 } from 'lucide-react';
import { toast } from 'sonner';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';

type ShareLinkPanelProps = {
    shareUrl: string;
    title: string;
};

/**
 * The link friends open to pick what they ate.
 */
export function ShareLinkPanel({ shareUrl, title }: ShareLinkPanelProps) {
    const [, copy] = useClipboard();

    async function shareLink() {
        // Phones open their own share sheet (WhatsApp, Telegram, ...).
        // Browsers without one get the link copied instead.
        if ('share' in navigator) {
            try {
                await navigator.share({
                    title,
                    text: `Pilih yang kamu makan di "${title}":`,
                    url: shareUrl,
                });
            } catch {
                // The share sheet was closed: nothing to do.
            }

            return;
        }

        if (await copy(shareUrl)) {
            toast.success('Link patungan disalin.');
        }
    }

    return (
        <Panel>
            <h2 className="font-semibold">Link patungan</h2>
            <p className="mt-1 text-sm text-muted-foreground">
                Bagikan ke teman-teman supaya mereka memilih yang mereka makan.
            </p>
            <p className="mt-3 truncate rounded-md bg-muted px-3 py-2 text-sm">
                {shareUrl}
            </p>
            <Button className="mt-4 h-12 w-full text-base" onClick={shareLink}>
                <Share2 />
                Bagikan link
            </Button>
        </Panel>
    );
}
