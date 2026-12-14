import { Head, Link, usePage } from '@inertiajs/react';
import { Share2 } from 'lucide-react';
import { toast } from 'sonner';
import ReceiptController from '@/actions/App/Http/Controllers/ReceiptController';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';

type HostShowProps = {
    hostToken: string;
    shareUrl: string;
    bill: {
        title: string;
    };
};

/**
 * The host's page. For now: share the link, pick your own items,
 * or go back to the receipt. Totals and payments come in stage 4.
 */
export default function HostShow({ hostToken, shareUrl, bill }: HostShowProps) {
    const { flash } = usePage();
    const [, copy] = useClipboard();

    async function copyWithToast(text: string, message: string) {
        if (await copy(text)) {
            toast.success(message);
        }
    }

    async function shareLink() {
        // Phones open their own share sheet (WhatsApp, Telegram, ...).
        // Browsers without one get the link copied instead.
        if ('share' in navigator) {
            try {
                await navigator.share({
                    title: bill.title,
                    text: `Pilih yang kamu makan di "${bill.title}":`,
                    url: shareUrl,
                });
            } catch {
                // The share sheet was closed: nothing to do.
            }

            return;
        }

        await copyWithToast(shareUrl, 'Link patungan disalin.');
    }

    return (
        <>
            <Head title={`Kelola ${bill.title}`} />

            <header className="mb-6">
                <p className="text-sm text-muted-foreground">Kelola</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            <div className="space-y-4">
                {flash.linkCreated && (
                    <Panel className="border-2 border-warning">
                        <h2 className="font-semibold">
                            Simpan link halaman ini
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Hanya lewat link ini kamu bisa mengelola tagihan.
                            Kalau hilang, tidak ada cara memulihkannya.
                        </p>
                        <Button
                            variant="outline"
                            className="mt-4 w-full"
                            onClick={() =>
                                copyWithToast(
                                    window.location.href,
                                    'Link kelola disalin. Simpan baik-baik.',
                                )
                            }
                        >
                            Salin link kelola
                        </Button>
                    </Panel>
                )}

                <Panel>
                    <h2 className="font-semibold">Link patungan</h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Bagikan ke teman-teman supaya mereka memilih yang mereka
                        makan.
                    </p>
                    <p className="mt-3 truncate rounded-md bg-muted px-3 py-2 text-sm">
                        {shareUrl}
                    </p>
                    <Button
                        className="mt-4 h-12 w-full text-base"
                        onClick={shareLink}
                    >
                        <Share2 />
                        Bagikan link
                    </Button>
                </Panel>

                <div className="grid grid-cols-2 gap-3">
                    <Button variant="secondary" className="h-11" asChild>
                        <Link href={shareUrl}>Pilih itemku</Link>
                    </Button>
                    <Button variant="outline" className="h-11" asChild>
                        <Link href={ReceiptController.edit(hostToken)}>
                            Koreksi struk
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}
