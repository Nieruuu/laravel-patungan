import { router } from '@inertiajs/react';
import { useState } from 'react';
import PaidController from '@/actions/App/Http/Controllers/PaidController';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { BillParticipant } from '@/types';

type PaidCheckboxProps = {
    hostToken: string;
    participant: BillParticipant;
};

/**
 * The "Lunas" tick once the bill is locked. It saves as soon as it is
 * tapped. The host is always paid, so their tick cannot be changed.
 */
export function PaidCheckbox({ hostToken, participant }: PaidCheckboxProps) {
    const [saving, setSaving] = useState(false);
    const checkboxId = `paid-${participant.id}`;

    function setPaid(paid: boolean) {
        router.visit(PaidController.update([hostToken, participant.id]), {
            data: { paid },
            preserveScroll: true,
            onStart: () => setSaving(true),
            onFinish: () => setSaving(false),
        });
    }

    return (
        <div className="flex items-center gap-2 pl-1">
            <Checkbox
                id={checkboxId}
                checked={participant.isPaid}
                disabled={participant.isHost || saving}
                onCheckedChange={(checked) => setPaid(checked === true)}
                className="size-5"
            />
            <Label
                htmlFor={checkboxId}
                className={cn(participant.isPaid && 'text-success')}
            >
                Lunas
            </Label>
        </div>
    );
}
