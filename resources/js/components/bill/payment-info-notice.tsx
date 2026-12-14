import { Panel } from '@/components/panel';

/**
 * How to pay the host, exactly as they typed it (line breaks included).
 */
export function PaymentInfoNotice({ paymentInfo }: { paymentInfo: string }) {
    return (
        <Panel className="border-2 border-primary">
            <h2 className="font-semibold">Cara bayar</h2>
            <p className="mt-2 whitespace-pre-line">{paymentInfo}</p>
        </Panel>
    );
}
