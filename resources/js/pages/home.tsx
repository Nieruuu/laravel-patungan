import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import BillController from '@/actions/App/Http/Controllers/BillController';
import ReceiptPhotoController from '@/actions/App/Http/Controllers/ReceiptPhotoController';
import { Field } from '@/components/field';
import { Panel } from '@/components/panel';
import { PhotoPicker } from '@/components/receipt/photo-picker';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/**
 * Start a bill: from a receipt photo the AI reads, or typed in by hand.
 * Both ways need the same title and host name.
 */
export default function Home() {
    const form = useForm<{
        title: string;
        host_name: string;
        photo: File | null;
    }>({
        title: '',
        host_name: '',
        photo: null,
    });

    function readPhoto(event: FormEvent) {
        event.preventDefault();

        form.transform((data) => data);
        form.submit(ReceiptPhotoController.store());
    }

    function typeInByHand() {
        // The photo is not needed, so it is not uploaded.
        form.transform(({ title, host_name }) => ({ title, host_name }));
        form.submit(BillController.store());
    }

    return (
        <>
            <Head title="Bagi tagihan makan bareng" />

            <header className="mb-8">
                <h1 className="text-2xl font-bold">Patungan</h1>
                <p className="mt-1 text-muted-foreground">
                    Foto strukmu, bagikan linknya, dan semua orang tahu harus
                    bayar berapa.
                </p>
            </header>

            <form onSubmit={readPhoto} className="flex flex-1 flex-col">
                <div className="space-y-4">
                    <Panel className="space-y-5">
                        <Field
                            label="Judul acara"
                            htmlFor="title"
                            error={form.errors.title}
                        >
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                                placeholder="Makan Bakso Jumat"
                                maxLength={80}
                                required
                            />
                        </Field>

                        <Field
                            label="Namamu"
                            htmlFor="host_name"
                            error={form.errors.host_name}
                            hint="Kamu yang menalangi bayar."
                        >
                            <Input
                                id="host_name"
                                value={form.data.host_name}
                                onChange={(event) =>
                                    form.setData(
                                        'host_name',
                                        event.target.value,
                                    )
                                }
                                placeholder="Ani"
                                maxLength={40}
                                autoComplete="given-name"
                                required
                            />
                        </Field>
                    </Panel>

                    <PhotoPicker
                        photo={form.data.photo}
                        onChange={(photo) => form.setData('photo', photo)}
                        error={form.errors.photo}
                    />

                    <p className="text-center text-xs text-muted-foreground">
                        Foto struk dikirim ke Gemini (Google) untuk dibaca.
                    </p>
                </div>

                <StickyFooter>
                    <Button
                        type="submit"
                        className="h-12 w-full text-base"
                        disabled={form.data.photo === null || form.processing}
                    >
                        Baca struk
                    </Button>
                    <Button
                        type="button"
                        variant="link"
                        className="mt-1 w-full"
                        disabled={form.processing}
                        onClick={typeInByHand}
                    >
                        atau isi manual
                    </Button>
                </StickyFooter>
            </form>
        </>
    );
}
