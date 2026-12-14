import { Form, Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Pencil, Trash2 } from 'lucide-react';
import AttemptController from '@/actions/App/Http/Controllers/AttemptController';
import ProblemController from '@/actions/App/Http/Controllers/ProblemController';
import NoteController from '@/actions/App/Http/Controllers/NoteController';
import { AttemptFormFields } from '@/components/attempt-form-fields';
import { NotesPanel } from '@/components/notes-panel';
import { ProblemBadges } from '@/components/problem-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePollWhile } from '@/hooks/use-poll-while';
import { formatDate, ratingLabels, resultLabels } from '@/lib/problems';
import { metadataLabels } from '@/lib/resources';
import { edit as editAttempt } from '@/routes/attempts';
import { show as showConcept } from '@/routes/concepts';
import { edit, index, show } from '@/routes/problems';
import type { Attempt, ConceptOption, Note, Problem } from '@/types';

type AttemptWithPattern = Attempt & {
    pattern?: { id: number; name: string } | null;
};

export default function ShowProblem({
    problem,
    attempts,
    patterns,
    notes,
}: {
    problem: Problem;
    attempts: AttemptWithPattern[];
    patterns: ConceptOption[];
    notes: Note[];
}) {
    usePollWhile(problem.metadata_status === 'pending', ['problem']);

    const note = metadataLabels[problem.metadata_status];

    function destroy() {
        if (
            window.confirm(
                `¿Eliminar «${problem.title}» y sus ${attempts.length} intentos?`,
            )
        ) {
            router.delete(ProblemController.destroy.url(problem.id));
        }
    }

    return (
        <>
            <Head title={problem.title} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4">
                <header className="space-y-3">
                    <h1 className="text-xl font-semibold tracking-tight">
                        {problem.title}
                    </h1>
                    <ProblemBadges problem={problem} />
                    {problem.concepts && problem.concepts.length > 0 && (
                        <ul
                            className="flex flex-wrap gap-2"
                            aria-label="Conceptos"
                        >
                            {problem.concepts.map((concept) => (
                                <li key={concept.id}>
                                    <Badge asChild variant="secondary">
                                        <Link href={showConcept(concept.id)}>
                                            {concept.name}
                                        </Link>
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    )}
                    {note && (
                        <p
                            className="text-sm text-muted-foreground"
                            role="status"
                        >
                            {note}
                        </p>
                    )}
                    <a
                        href={problem.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1 text-sm underline underline-offset-4"
                    >
                        Abrir en LeetCode
                        <ExternalLink className="size-3.5" />
                    </a>
                    <div className="flex gap-3 pt-1">
                        <Button asChild variant="outline">
                            <Link href={edit(problem.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                        <Button variant="destructive" onClick={destroy}>
                            <Trash2 /> Eliminar
                        </Button>
                    </div>
                </header>

                <section aria-labelledby="new-attempt" className="space-y-4">
                    <h2 id="new-attempt" className="text-base font-medium">
                        Registrar intento
                    </h2>
                    <Form
                        {...AttemptController.store.form(problem.id)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <AttemptFormFields
                                    patterns={patterns}
                                    errors={errors}
                                />
                                <Button disabled={processing}>
                                    Guardar intento
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <NotesPanel
                    notes={notes}
                    storeForm={NoteController.storeForProblem.form(problem.id)}
                    withTimestamps={false}
                />

                <section aria-labelledby="history" className="space-y-4">
                    <h2 id="history" className="text-base font-medium">
                        Historial de intentos
                    </h2>
                    {attempts.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Todavía no has intentado este problema.
                        </p>
                    ) : (
                        <ol className="grid gap-3">
                            {attempts.map((attempt) => (
                                <li key={attempt.id}>
                                    <AttemptCard attempt={attempt} />
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </div>
        </>
    );
}

function AttemptCard({ attempt }: { attempt: AttemptWithPattern }) {
    function destroy() {
        if (window.confirm('¿Eliminar este intento?')) {
            router.delete(AttemptController.destroy.url(attempt.id), {
                preserveScroll: true,
            });
        }
    }

    const journal: [string, string | null | undefined][] = [
        ['Enfoque', attempt.approach],
        ['Tiempo', attempt.time_complexity],
        ['Espacio', attempt.space_complexity],
        ['Patrón', attempt.pattern?.name],
        ['Errores', attempt.mistakes],
    ];

    return (
        <article className="space-y-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge
                        variant={
                            attempt.result === 'solved'
                                ? 'default'
                                : 'secondary'
                        }
                    >
                        {resultLabels[attempt.result]}
                    </Badge>
                    <span className="text-sm text-muted-foreground">
                        {formatDate(attempt.attempted_at)} ·{' '}
                        {attempt.duration_minutes} min · {attempt.language} ·{' '}
                        {ratingLabels[attempt.self_rating]}
                        {attempt.used_hint && ' · con pista'}
                    </span>
                </div>
                <div className="flex gap-1">
                    <Button asChild variant="ghost" size="icon">
                        <Link
                            href={editAttempt(attempt.id)}
                            aria-label="Editar intento"
                        >
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Eliminar intento"
                        onClick={destroy}
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>

            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                {journal.map(
                    ([label, value]) =>
                        value && (
                            <div key={label} className="contents">
                                <dt className="text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="whitespace-pre-line">{value}</dd>
                            </div>
                        ),
                )}
            </dl>

            {attempt.code && (
                // El código se pinta como texto: React lo escapa y nunca se ejecuta.
                <pre className="overflow-x-auto rounded-md bg-muted p-3 text-sm">
                    <code>{attempt.code}</code>
                </pre>
            )}
        </article>
    );
}

ShowProblem.layout = (props: { problem: Problem }) => ({
    breadcrumbs: [
        { title: 'Problemas', href: index() },
        { title: props.problem.title, href: show(props.problem.id) },
    ],
});
