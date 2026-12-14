import { Form, Head } from '@inertiajs/react';
import ProblemController from '@/actions/App/Http/Controllers/ProblemController';
import { ConceptSelector } from '@/components/concept-selector';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/problems';
import type { ConceptOption } from '@/types';

export default function CreateProblem({
    concepts,
}: {
    concepts: ConceptOption[];
}) {
    return (
        <>
            <Head title="Nuevo problema" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Nuevo problema
                </h1>

                <Form {...ProblemController.store.form()} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="url">
                                    URL del problema de LeetCode
                                </Label>
                                <Input
                                    id="url"
                                    name="url"
                                    type="url"
                                    required
                                    autoFocus
                                    placeholder="https://leetcode.com/problems/two-sum/"
                                />
                                <p className="text-sm text-muted-foreground">
                                    Solo se guardan la URL, el título, la
                                    dificultad y si requiere suscripción. Nunca
                                    el enunciado ni soluciones.
                                </p>
                                <InputError message={errors.url} />
                            </div>
                            <ConceptSelector
                                concepts={concepts}
                                error={errors['concept_ids.0']}
                            />
                            <Button disabled={processing}>
                                Registrar problema
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateProblem.layout = {
    breadcrumbs: [
        { title: 'Problemas', href: index() },
        { title: 'Nuevo', href: create() },
    ],
};
