import { useState } from 'react';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';

/**
 * A small picture of the receipt to check the numbers against.
 * Tapping it shows the whole photo.
 */
export function ReceiptPhoto({ url }: { url: string }) {
    const [open, setOpen] = useState(false);

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="block w-full overflow-hidden rounded-lg border bg-card"
            >
                <img
                    src={url}
                    alt="Foto struk, ketuk untuk memperbesar"
                    className="h-28 w-full object-cover object-top"
                />
            </button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto p-2">
                    <DialogTitle className="sr-only">Foto struk</DialogTitle>
                    <img src={url} alt="Foto struk" className="w-full" />
                </DialogContent>
            </Dialog>
        </>
    );
}
