import { Head, Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import HostController from '@/actions/App/Http/Controllers/HostController';
import ReceiptController from '@/actions/App/Http/Controllers/ReceiptController';
import { Field } from '@/components/field';
import { Panel } from '@/components/panel';
import { BalanceSummary } from '@/components/receipt/balance-summary';
import { ReadFailedNotice } from '@/components/receipt/read-failed-notice';
import { ReceiptLineRow } from '@/components/receipt/receipt-line-row';
import type { ReceiptLine } from '@/components/receipt/receipt-line-row';
import { ReceiptPhoto } from '@/components/receipt/receipt-photo';
import { RupiahInput } from '@/components/rupiah-input';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { sum } from '@/lib/rupiah';
import type { BillStatus, Item } from '@/types';

type EditReceiptProps = {
    hostToken: string;
    bill: {
        title: string;
        status: BillStatus;
        /** The AI could not read the photo, so the host types it in. */
        readFailed: boolean;
        /** Only while the photo is kept: until the bill opens for friends. */
        photoUrl: string | null;
        items: Item[];
        service: number;
        tax: number;
        discount: number;
        rounding: number;
        total: number;
    };
};

let lastKey = 0;

function newLine(): ReceiptLine {
    return {
        key: `new-${++lastKey}`,
        id: null,
        name: '',
        quantity: 1,
        price: 0,
    };
}

function savedLine(item: Item): ReceiptLine {
    return {
        key: `item-${item.id}`,
        id: item.id,
        name: item.name,
        quantity: 1,
        price: item.price,
    };
}

export default function EditReceipt({ hostToken, bill }: EditReceiptProps) {
    const form = useForm({
        items: bill.items.length > 0 ? bill.items.map(savedLine) : [newLine()],
        service: bill.service,
        tax: bill.tax,
        discount: bill.discount,
        rounding: bill.rounding,
        total: bill.total,
    });

    const { items, service, tax, discount, rounding, total } = form.data;
    const itemsTotal = sum(items.map((line) => line.price));
    const extra = service + tax - discount + rounding;
    const addsUp = itemsTotal + extra === total;
    const isFirstSave = bill.status === 'review';

    // Validation errors for a list come back as "items.0.name".
    const errors = form.errors as Record<string, string | undefined>;

    function updateLine(index: number, changes: Partial<ReceiptLine>) {
        form.setData(
            'items',
            items.map((line, i) =>
                i === index ? { ...line, ...changes } : line,
            ),
        );
    }

    function removeLine(index: number) {
        form.setData(
            'items',
            items.filter((_, i) => i !== index),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        // The server does not need the React-only "key".
        form.transform((data) => ({
            ...data,
            items: data.items.map(({ id, name, quantity, price }) => ({
                id,
                name,
                quantity,
                price,
            })),
        }));

        form.submit(ReceiptController.update(hostToken), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={`Koreksi ${bill.title}`} />

            <header className="mb-6">
                <p className="text-sm text-muted-foreground">Koreksi struk</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            {(bill.readFailed || bill.photoUrl) && (
                <div className="mb-6 space-y-3">
                    {bill.readFailed && <ReadFailedNotice />}
                    {bill.photoUrl && <ReceiptPhoto url={bill.photoUrl} />}
                    {bill.photoUrl && !bill.readFailed && (
                        <p className="text-sm text-muted-foreground">
                            Dibaca otomatis. Cocokkan dengan foto sebelum
                            lanjut.
                        </p>
                    )}
                </div>
            )}

            <form onSubmit={submit} className="flex flex-1 flex-col gap-6">
                <section aria-labelledby="items-heading">
                    <h2 id="items-heading" className="mb-3 font-semibold">
                        Item
                    </h2>

                    <ul className="space-y-3">
                        {items.map((line, index) => (
                            <ReceiptLineRow
                                key={line.key}
                                line={line}
                                errors={{
                                    name: errors[`items.${index}.name`],
                                    quantity: errors[`items.${index}.quantity`],
                                    price: errors[`items.${index}.price`],
                                }}
                                canRemove={items.length > 1}
                                onChange={(changes) =>
                                    updateLine(index, changes)
                                }
                                onRemove={() => removeLine(index)}
                            />
                        ))}
                    </ul>

                    <Button
                        type="button"
                        variant="ghost"
                        className="mt-2 w-full text-primary"
                        onClick={() =>
                            form.setData('items', [...items, newLine()])
                        }
                    >
                        <Plus />
                        Tambah item
                    </Button>
                </section>

                <Panel className="space-y-4" aria-labelledby="charges-heading">
                    <h2 id="charges-heading" className="font-semibold">
                        Biaya lain
                    </h2>

                    <div className="grid grid-cols-2 gap-4">
                        <Field
                            label="Service"
                            htmlFor="service"
                            error={form.errors.service}
                        >
                            <RupiahInput
                                id="service"
                                value={service}
                                onChange={(value) =>
                                    form.setData('service', value)
                                }
                            />
                        </Field>
                        <Field
                            label="Pajak"
                            htmlFor="tax"
                            error={form.errors.tax}
                        >
                            <RupiahInput
                                id="tax"
                                value={tax}
                                onChange={(value) => form.setData('tax', value)}
                            />
                        </Field>
                        <Field
                            label="Diskon"
                            htmlFor="discount"
                            error={form.errors.discount}
                        >
                            <RupiahInput
                                id="discount"
                                value={discount}
                                onChange={(value) =>
                                    form.setData('discount', value)
                                }
                            />
                        </Field>
                        <Field
                            label="Pembulatan"
                            htmlFor="rounding"
                            error={form.errors.rounding}
                        >
                            <RupiahInput
                                id="rounding"
                                allowNegative
                                value={rounding}
                                onChange={(value) =>
                                    form.setData('rounding', value)
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label="Total struk"
                        htmlFor="total"
                        error={form.errors.total}
                    >
                        <RupiahInput
                            id="total"
                            value={total}
                            className="font-semibold"
                            onChange={(value) => form.setData('total', value)}
                        />
                    </Field>
                </Panel>

                <BalanceSummary
                    itemsTotal={itemsTotal}
                    extra={extra}
                    receiptTotal={total}
                />

                <StickyFooter>
                    <Button
                        type="submit"
                        className="h-12 w-full text-base"
                        disabled={!addsUp || form.processing}
                    >
                        {isFirstSave
                            ? 'Buat link patungan'
                            : 'Simpan perubahan'}
                    </Button>

                    {!isFirstSave && (
                        <Button variant="ghost" className="mt-2 w-full" asChild>
                            <Link href={HostController.show(hostToken)}>
                                Batal
                            </Link>
                        </Button>
                    )}
                </StickyFooter>
            </form>
        </>
    );
}
