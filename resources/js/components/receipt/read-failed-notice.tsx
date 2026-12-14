import { Panel } from '@/components/panel';

/**
 * Shown on Koreksi when the AI could not read the photo.
 */
export function ReadFailedNotice() {
    return (
        <Panel className="border-2 border-warning">
            <h2 className="font-semibold">Struk tidak terbaca otomatis</h2>
            <p className="mt-1 text-sm text-muted-foreground">
                Isi itemnya manual, ya. Fotonya tetap bisa kamu lihat untuk
                mencocokkan angkanya.
            </p>
        </Panel>
    );
}
