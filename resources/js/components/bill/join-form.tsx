import { Form } from '@inertiajs/react';
import ParticipantController from '@/actions/App/Http/Controllers/ParticipantController';
import { Field } from '@/components/field';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type JoinFormProps = {
    slug: string;
    suggestedName: string;
};

/**
 * Asks a new visitor for their name. It starts as "Tamu 1" so people
 * in a hurry can just tap "Gabung".
 */
export function JoinForm({ slug, suggestedName }: JoinFormProps) {
    return (
        <Panel>
            <Form {...ParticipantController.store.form(slug)}>
                {({ processing, errors }) => (
                    <div className="space-y-4">
                        <Field
                            label="Namamu"
                            htmlFor="name"
                            error={errors.name}
                            hint="Semua orang di patungan ini bisa melihatnya."
                        >
                            <Input
                                id="name"
                                name="name"
                                defaultValue={suggestedName}
                                maxLength={30}
                                autoComplete="given-name"
                                // Select "Tamu 1" on tap, so typing replaces it.
                                onFocus={(event) => event.target.select()}
                                required
                            />
                        </Field>

                        <Button
                            type="submit"
                            className="h-12 w-full text-base"
                            disabled={processing}
                        >
                            Gabung
                        </Button>
                    </div>
                )}
            </Form>
        </Panel>
    );
}
