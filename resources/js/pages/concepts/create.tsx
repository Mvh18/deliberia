import { Form, Head, Link } from '@inertiajs/react';
import ConceptController from '@/actions/App/Http/Controllers/ConceptController';
import { ConceptFormFields } from '@/components/concept-form-fields';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/concepts';

export default function CreateConcept() {
    return (
        <>
            <Head title="Nuevo concepto" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Nuevo concepto
                </h1>

                <Form {...ConceptController.store.form()} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <ConceptFormFields errors={errors} />
                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Crear</Button>
                                <Button asChild variant="outline">
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateConcept.layout = {
    breadcrumbs: [
        { title: 'Conceptos', href: index() },
        { title: 'Nuevo', href: create() },
    ],
};
