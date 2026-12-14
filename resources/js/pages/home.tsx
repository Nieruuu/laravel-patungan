import { Form, Head } from '@inertiajs/react';
import BillController from '@/actions/App/Http/Controllers/BillController';
import { Field } from '@/components/field';
import { Panel } from '@/components/panel';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export default function Home() {
    return (
        <>
            <Head title="Bagi tagihan makan bareng" />

            <header className="mb-8">
                <h1 className="text-2xl font-bold">Patungan</h1>
                <p className="mt-1 text-muted-foreground">
                    Masukkan isi struk, bagikan linknya, dan semua orang tahu
                    harus bayar berapa.
                </p>
            </header>

            <Form
                {...BillController.store.form()}
                className="flex flex-1 flex-col"
            >
                {({ processing, errors }) => (
                    <>
                        <Panel className="space-y-5">
                            <Field
                                label="Judul acara"
                                htmlFor="title"
                                error={errors.title}
                            >
                                <Input
                                    id="title"
                                    name="title"
                                    placeholder="Makan Bakso Jumat"
                                    maxLength={80}
                                    required
                                />
                            </Field>

                            <Field
                                label="Namamu"
                                htmlFor="host_name"
                                error={errors.host_name}
                                hint="Kamu yang menalangi bayar."
                            >
                                <Input
                                    id="host_name"
                                    name="host_name"
                                    placeholder="Ani"
                                    maxLength={40}
                                    autoComplete="given-name"
                                    required
                                />
                            </Field>
                        </Panel>

                        <StickyFooter>
                            <Button
                                type="submit"
                                className="h-12 w-full text-base"
                                disabled={processing}
                            >
                                Isi struk manual
                            </Button>
                        </StickyFooter>
                    </>
                )}
            </Form>
        </>
    );
}
