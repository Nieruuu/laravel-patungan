import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

/**
 * Temporary home page: only here to check the font and colours.
 * The real upload form is built in stage 3.
 */
export default function Home() {
    return (
        <>
            <Head title="Beranda" />

            <header className="mb-8">
                <h1 className="text-2xl font-bold">Patungan</h1>
                <p className="mt-1 text-muted-foreground">
                    Foto struknya, bagikan linknya, beres.
                </p>
            </header>

            <section className="rounded-lg bg-card p-5">
                <p className="text-sm text-muted-foreground">Contoh tagihan</p>
                <p className="mt-1 text-3xl font-bold text-primary tabular-nums">
                    Rp46.000
                </p>
                <p className="mt-3 inline-block rounded-full bg-success px-3 py-1 text-xs font-medium text-success-foreground">
                    Lunas
                </p>
            </section>

            <Button className="mt-auto h-12 w-full" disabled>
                Segera hadir
            </Button>
        </>
    );
}
