import { Form, Head, Link, router } from '@inertiajs/react';
import { Pencil, Trash2, X } from 'lucide-react';
import ConceptController from '@/actions/App/Http/Controllers/ConceptController';
import ConceptPrerequisiteController from '@/actions/App/Http/Controllers/ConceptPrerequisiteController';
import NoteController from '@/actions/App/Http/Controllers/NoteController';
import InputError from '@/components/input-error';
import { NotesPanel } from '@/components/notes-panel';
import { ResourceBadges } from '@/components/resource-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { kindLabels, levelLabel } from '@/lib/concepts';
import { edit, index, show } from '@/routes/concepts';
import { ProblemBadges } from '@/components/problem-badges';
import { show as showProblem } from '@/routes/problems';
import { show as showResource } from '@/routes/resources';
import type { Concept, ConceptOption, Note, Problem, Resource } from '@/types';

type ConceptDetail = Concept & {
    prerequisites: ConceptOption[];
    dependents: ConceptOption[];
    resources: Pick<Resource, 'id' | 'title' | 'type' | 'status'>[];
    problems: Pick<Problem, 'id' | 'title' | 'difficulty' | 'is_paid_only'>[];
};

export default function ShowConcept({
    concept,
    available,
    notes,
}: {
    concept: ConceptDetail;
    available: ConceptOption[];
    notes: Note[];
}) {
    function destroy() {
        if (window.confirm(`¿Eliminar «${concept.name}»?`)) {
            router.delete(ConceptController.destroy.url(concept.id));
        }
    }

    function removePrerequisite(prerequisite: ConceptOption) {
        router.delete(
            ConceptPrerequisiteController.destroy.url({
                concept: concept.id,
                prerequisite: prerequisite.id,
            }),
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={concept.name} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4">
                <header className="space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {concept.name}
                        </h1>
                        <Badge variant="outline">
                            {kindLabels[concept.kind]}
                        </Badge>
                    </div>
                    <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                        <div className="flex gap-2">
                            <dt className="text-muted-foreground">Nivel</dt>
                            <dd>{levelLabel(concept.level)}</dd>
                        </div>
                        <div className="flex gap-2">
                            <dt className="text-muted-foreground">Objetivo</dt>
                            <dd>{levelLabel(concept.target_level)}</dd>
                        </div>
                    </dl>
                    {concept.description && (
                        <p className="text-sm whitespace-pre-line text-muted-foreground">
                            {concept.description}
                        </p>
                    )}
                    <div className="flex gap-3 pt-2">
                        <Button asChild variant="outline">
                            <Link href={edit(concept.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                        <Button variant="destructive" onClick={destroy}>
                            <Trash2 /> Eliminar
                        </Button>
                    </div>
                </header>

                <section aria-labelledby="prereq-title" className="space-y-3">
                    <h2 id="prereq-title" className="text-base font-medium">
                        Prerrequisitos
                    </h2>

                    {concept.prerequisites.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No requiere otros conceptos.
                        </p>
                    ) : (
                        <ul className="grid grid-cols-1 gap-2">
                            {concept.prerequisites.map((prerequisite) => (
                                <li
                                    key={prerequisite.id}
                                    className="flex items-center justify-between gap-2 rounded-lg border border-sidebar-border/70 px-3 py-2 dark:border-sidebar-border"
                                >
                                    <Link
                                        href={show(prerequisite.id)}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {prerequisite.name}
                                    </Link>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Quitar prerrequisito ${prerequisite.name}`}
                                        onClick={() =>
                                            removePrerequisite(prerequisite)
                                        }
                                    >
                                        <X />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}

                    {available.length > 0 && (
                        <Form
                            {...ConceptPrerequisiteController.store.form(
                                concept.id,
                            )}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="flex flex-wrap items-start gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Select name="prerequisite_id" required>
                                            <SelectTrigger
                                                className="w-64"
                                                aria-label="Añadir prerrequisito"
                                            >
                                                <SelectValue placeholder="Añadir prerrequisito…" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {available.map((option) => (
                                                    <SelectItem
                                                        key={option.id}
                                                        value={String(
                                                            option.id,
                                                        )}
                                                    >
                                                        {option.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.prerequisite_id}
                                        />
                                    </div>
                                    <Button disabled={processing}>
                                        Añadir
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </section>

                {concept.dependents.length > 0 && (
                    <section aria-labelledby="dep-title" className="space-y-3">
                        <h2 id="dep-title" className="text-base font-medium">
                            Es prerrequisito de
                        </h2>
                        <ul className="flex flex-wrap gap-2">
                            {concept.dependents.map((dependent) => (
                                <li key={dependent.id}>
                                    <Badge asChild variant="secondary">
                                        <Link href={show(dependent.id)}>
                                            {dependent.name}
                                        </Link>
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section aria-labelledby="res-title" className="space-y-3">
                    <h2 id="res-title" className="text-base font-medium">
                        Recursos asociados
                    </h2>
                    {concept.resources.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Ningún recurso asociado todavía. Asócialo al crear o
                            editar un recurso.
                        </p>
                    ) : (
                        <ul className="grid grid-cols-1 gap-2">
                            {concept.resources.map((resource) => (
                                <li key={resource.id}>
                                    <Link
                                        href={showResource(resource.id)}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sidebar-border/70 px-3 py-2 transition-colors hover:bg-accent dark:border-sidebar-border"
                                    >
                                        <span className="truncate">
                                            {resource.title}
                                        </span>
                                        <ResourceBadges resource={resource} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section aria-labelledby="prob-title" className="space-y-3">
                    <h2 id="prob-title" className="text-base font-medium">
                        Problemas asociados
                    </h2>
                    {concept.problems.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Ningún problema asociado todavía. Asócialo al crear
                            o editar un problema.
                        </p>
                    ) : (
                        <ul className="grid grid-cols-1 gap-2">
                            {concept.problems.map((problem) => (
                                <li key={problem.id}>
                                    <Link
                                        href={showProblem(problem.id)}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sidebar-border/70 px-3 py-2 transition-colors hover:bg-accent dark:border-sidebar-border"
                                    >
                                        <span className="truncate">
                                            {problem.title}
                                        </span>
                                        <ProblemBadges problem={problem} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <NotesPanel
                    notes={notes}
                    storeForm={NoteController.storeForConcept.form(concept.id)}
                    withTimestamps={false}
                />
            </div>
        </>
    );
}

ShowConcept.layout = (props: { concept: Concept }) => ({
    breadcrumbs: [
        { title: 'Conceptos', href: index() },
        { title: props.concept.name, href: show(props.concept.id) },
    ],
});
