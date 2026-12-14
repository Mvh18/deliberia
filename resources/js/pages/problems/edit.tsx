import { Form, Head, Link } from '@inertiajs/react';
import ProblemController from '@/actions/App/Http/Controllers/ProblemController';
import { ConceptSelector } from '@/components/concept-selector';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { difficultyLabels } from '@/lib/problems';
import { metadataLabels } from '@/lib/resources';
import { edit, index, show } from '@/routes/problems';
import type { ConceptOption, Problem } from '@/types';

const NONE = 'none';

export default function EditProblem({
    problem,
    concepts,
}: {
    problem: Problem;
    concepts: ConceptOption[];
}) {
    const note = metadataLabels[problem.metadata_status];

    return (
        <>
            <Head title={`Editar ${problem.title}`} />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Editar problema
                </h1>
                {note && (
                    <p className="text-sm text-muted-foreground" role="status">
                        {note}
                    </p>
                )}

                <Form
                    {...ProblemController.update.form(problem.id)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="title">Título</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    defaultValue={problem.title}
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="difficulty">Dificultad</Label>
                                <Select
                                    name="difficulty"
                                    defaultValue={problem.difficulty ?? NONE}
                                >
                                    <SelectTrigger
                                        id="difficulty"
                                        className="w-48"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={NONE}>
                                            Sin definir
                                        </SelectItem>
                                        {Object.entries(difficultyLabels).map(
                                            ([key, text]) => (
                                                <SelectItem
                                                    key={key}
                                                    value={key}
                                                >
                                                    {text}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.difficulty} />
                            </div>

                            <div className="flex items-center gap-2">
                                <input
                                    type="hidden"
                                    name="is_paid_only"
                                    value="0"
                                />
                                <Checkbox
                                    id="is_paid_only"
                                    name="is_paid_only"
                                    value="1"
                                    defaultChecked={problem.is_paid_only}
                                />
                                <Label
                                    htmlFor="is_paid_only"
                                    className="font-normal"
                                >
                                    Requiere suscripción de pago
                                </Label>
                            </div>

                            <ConceptSelector
                                concepts={concepts}
                                selected={problem.concepts?.map((c) => c.id)}
                                error={errors['concept_ids.0']}
                            />

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Guardar</Button>
                                <Button asChild variant="outline">
                                    <Link href={show(problem.id)}>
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

EditProblem.layout = (props: { problem: Problem }) => ({
    breadcrumbs: [
        { title: 'Problemas', href: index() },
        { title: props.problem.title, href: show(props.problem.id) },
        { title: 'Editar', href: edit(props.problem.id) },
    ],
});
