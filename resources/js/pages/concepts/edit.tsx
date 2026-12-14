import { Form, Head, Link } from '@inertiajs/react';
import ConceptController from '@/actions/App/Http/Controllers/ConceptController';
import { ConceptFormFields } from '@/components/concept-form-fields';
import { Button } from '@/components/ui/button';
import { edit, index, show } from '@/routes/concepts';
import type { Concept } from '@/types';

export default function EditConcept({ concept }: { concept: Concept }) {
    return (
        <>
            <Head title={`Editar ${concept.name}`} />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Editar concepto
                </h1>

                <Form
                    {...ConceptController.update.form(concept.id)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <ConceptFormFields
                                concept={concept}
                                errors={errors}
                            />
                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Guardar</Button>
                                <Button asChild variant="outline">
                                    <Link href={show(concept.id)}>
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

EditConcept.layout = (props: { concept: Concept }) => ({
    breadcrumbs: [
        { title: 'Conceptos', href: index() },
        { title: props.concept.name, href: show(props.concept.id) },
        { title: 'Editar', href: edit(props.concept.id) },
    ],
});
