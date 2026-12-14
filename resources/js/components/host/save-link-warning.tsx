import { toast } from 'sonner';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';

/**
 * Shown once, right after the bill opens: the host link is the only
 * way back in, so the host should keep it somewhere safe.
 */
export function SaveLinkWarning() {
    const [, copy] = useClipboard();

    async function copyHostLink() {
        if (await copy(window.location.href)) {
            toast.success('Link kelola disalin. Simpan baik-baik.');
        }
    }

    return (
        <Panel className="border-2 border-warning">
            <h2 className="font-semibold">Simpan link halaman ini</h2>
            <p className="mt-1 text-sm text-muted-foreground">
                Hanya lewat link ini kamu bisa mengelola tagihan. Kalau hilang,
                tidak ada cara memulihkannya.
            </p>
            <Button
                variant="outline"
                className="mt-4 w-full"
                onClick={copyHostLink}
            >
                Salin link kelola
            </Button>
        </Panel>
    );
}
