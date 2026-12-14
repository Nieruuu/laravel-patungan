import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PaymentInfoController from '@/actions/App/Http/Controllers/PaymentInfoController';
import { Field } from '@/components/field';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';

type PaymentInfoPanelProps = {
    hostToken: string;
    paymentInfo: string | null;
};

/**
 * How friends pay the host back, as free text: a bank account,
 * an e-wallet number, "cash ke Ani", ...
 */
export function PaymentInfoPanel({
    hostToken,
    paymentInfo,
}: PaymentInfoPanelProps) {
    const form = useForm({ payment_info: paymentInfo ?? '' });

    function save(event: FormEvent) {
        event.preventDefault();

        form.submit(PaymentInfoController.update(hostToken), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    }

    return (
        <Panel>
            <form onSubmit={save}>
                <Field
                    label="Info cara bayar"
                    htmlFor="payment_info"
                    error={form.errors.payment_info}
                    hint="Teman-teman melihat ini setelah tagihan dikunci."
                >
                    <Textarea
                        id="payment_info"
                        value={form.data.payment_info}
                        onChange={(event) =>
                            form.setData('payment_info', event.target.value)
                        }
                        rows={3}
                        maxLength={500}
                        placeholder={'BCA 1234567890\na.n. Ani'}
                    />
                </Field>

                <Button
                    type="submit"
                    variant="secondary"
                    className="mt-4 w-full"
                    disabled={!form.isDirty || form.processing}
                >
                    Simpan info bayar
                </Button>
            </form>
        </Panel>
    );
}
