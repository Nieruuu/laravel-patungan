import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import HostParticipantController from '@/actions/App/Http/Controllers/HostParticipantController';
import { Field } from '@/components/field';
import { ParticipantRow } from '@/components/host/participant-row';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { BillParticipant } from '@/types';

type ParticipantsPanelProps = {
    hostToken: string;
    participants: BillParticipant[];
    isLocked: boolean;
};

/**
 * Everyone on the bill with their total. While the bill is open, the host
 * can also add a friend who has no phone with them.
 */
export function ParticipantsPanel({
    hostToken,
    participants,
    isLocked,
}: ParticipantsPanelProps) {
    return (
        <Panel>
            <h2 className="font-semibold">Peserta</h2>

            <ul className="mt-1 divide-y">
                {participants.map((participant) => (
                    <ParticipantRow
                        key={participant.id}
                        hostToken={hostToken}
                        participant={participant}
                        isLocked={isLocked}
                    />
                ))}
            </ul>

            {!isLocked && (
                <Form
                    {...HostParticipantController.store.form(hostToken)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="mt-3 border-t pt-4"
                >
                    {({ processing, errors }) => (
                        <Field
                            label="Tambah teman"
                            htmlFor="new_participant"
                            error={errors.name}
                            hint="Untuk teman yang tidak membuka link sendiri. Kamu yang memilihkan itemnya."
                        >
                            <div className="flex gap-2">
                                <Input
                                    id="new_participant"
                                    name="name"
                                    placeholder="Nama teman"
                                    maxLength={30}
                                    required
                                />
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    disabled={processing}
                                >
                                    <Plus />
                                    Tambah
                                </Button>
                            </div>
                        </Field>
                    )}
                </Form>
            )}
        </Panel>
    );
}
