import { Form, Head, Link } from '@inertiajs/react';
import AttemptController from '@/actions/App/Http/Controllers/AttemptController';
import { AttemptFormFields } from '@/components/attempt-form-fields';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/problems';
import type { Attempt, ConceptOption } from '@/types';

export default function EditAttempt({
    attempt,
    patterns,
}: {
    attempt: Attempt & { problem: { id: number; title: string } };
    patterns: ConceptOption[];
}) {
    return (
        <>
            <Head title="Editar intento" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Editar intento de {attempt.problem.title}
                </h1>

                <Form
                    {...AttemptController.update.form(attempt.id)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <AttemptFormFields
                                attempt={attempt}
                                patterns={patterns}
                                errors={errors}
                            />
                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Guardar</Button>
                                <Button asChild variant="outline">
                                    <Link href={show(attempt.problem.id)}>
                                        Cancelar
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

EditAttempt.layout = (props: {
    attempt: { problem: { id: number; title: string } };
}) => ({
    breadcrumbs: [
        { title: 'Problemas', href: index() },
        {
            title: props.attempt.problem.title,
            href: show(props.attempt.problem.id),
        },
        { title: 'Editar intento', href: '#' },
    ],
});
