import { Form, Head, Link } from '@inertiajs/react';
import LearningPathController from '@/actions/App/Http/Controllers/LearningPathController';
import { PathFormFields } from '@/components/path-form-fields';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/learning-paths';

export default function CreateLearningPath() {
    return (
        <>
            <Head title="Nueva ruta" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Nueva ruta
                </h1>

                <Form
                    {...LearningPathController.store.form()}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <PathFormFields errors={errors} />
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

CreateLearningPath.layout = {
    breadcrumbs: [
        { title: 'Rutas', href: index() },
        { title: 'Nueva', href: create() },
    ],
};
