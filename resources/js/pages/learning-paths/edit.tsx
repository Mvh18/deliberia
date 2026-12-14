import { Form, Head, Link } from '@inertiajs/react';
import LearningPathController from '@/actions/App/Http/Controllers/LearningPathController';
import { PathFormFields } from '@/components/path-form-fields';
import { Button } from '@/components/ui/button';
import { edit, index, show } from '@/routes/learning-paths';
import type { LearningPath } from '@/types';

export default function EditLearningPath({ path }: { path: LearningPath }) {
    return (
        <>
            <Head title={`Editar ${path.name}`} />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Editar ruta
                </h1>

                <Form
                    {...LearningPathController.update.form(path.id)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <PathFormFields path={path} errors={errors} />
                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Guardar</Button>
                                <Button asChild variant="outline">
                                    <Link href={show(path.id)}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

EditLearningPath.layout = (props: { path: LearningPath }) => ({
    breadcrumbs: [
        { title: 'Rutas', href: index() },
        { title: props.path.name, href: show(props.path.id) },
        { title: 'Editar', href: edit(props.path.id) },
    ],
});
