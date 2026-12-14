import { Head, router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import ReadingController from '@/actions/App/Http/Controllers/ReadingController';
import { Panel } from '@/components/panel';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/** After this long, offer to type the receipt in instead. */
const PATIENCE_MS = 60_000;

type ReadingProps = {
    hostToken: string;
    bill: { title: string };
    photoUrl: string;
};

/**
 * Shown while the AI reads the receipt photo. The page asks the server
 * every 2 seconds; once the reading is done, the server sends the host
 * on to Koreksi.
 */
export default function Reading({ hostToken, bill, photoUrl }: ReadingProps) {
    const [isSlow, setIsSlow] = useState(false);
    const [stopping, setStopping] = useState(false);

    usePoll(2_000);

    useEffect(() => {
        const timer = setTimeout(() => setIsSlow(true), PATIENCE_MS);

        return () => clearTimeout(timer);
    }, []);

    function typeInByHand() {
        router.visit(ReadingController.destroy(hostToken), {
            onStart: () => setStopping(true),
            onFinish: () => setStopping(false),
        });
    }

    return (
        <>
            <Head title={`Membaca struk ${bill.title}`} />

            <header className="mb-6">
                <p className="text-sm text-muted-foreground">Membaca struk</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            <div className="flex flex-1 flex-col">
                <Panel className="flex flex-col items-center gap-4">
                    <img
                        src={photoUrl}
                        alt="Foto struk"
                        className="max-h-[50vh] rounded-md object-contain opacity-60"
                    />
                    <p
                        className="flex items-center gap-2 font-medium"
                        aria-live="polite"
                    >
                        <Spinner className="size-5 text-primary" />
                        Sedang membaca struk…
                    </p>
                    <p className="text-center text-sm text-muted-foreground">
                        Biasanya selesai dalam beberapa detik. Setelah itu kamu
                        bisa mengecek hasilnya.
                    </p>
                </Panel>

                {isSlow && (
                    <StickyFooter>
                        <p className="mb-3 text-sm text-warning-foreground">
                            Membacanya lebih lama dari biasanya.
                        </p>
                        <Button
                            variant="outline"
                            className="h-12 w-full text-base"
                            disabled={stopping}
                            onClick={typeInByHand}
                        >
                            Isi manual saja
                        </Button>
                    </StickyFooter>
                )}
            </div>
        </>
    );
}
