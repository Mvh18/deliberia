import { Head, Link } from '@inertiajs/react';
import { Code2, Library, Plus } from 'lucide-react';
import { ResourceBadges } from '@/components/resource-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { difficultyLabels, formatDate, resultLabels } from '@/lib/problems';
import { dashboard } from '@/routes';
import {
    create as createProblem,
    show as showProblem,
} from '@/routes/problems';
import {
    create as createResource,
    show as showResource,
} from '@/routes/resources';
import type { Difficulty, Resource } from '@/types';

type DashboardProps = {
    in_progress: Pick<Resource, 'id' | 'title' | 'type' | 'status'>[];
    solved: { total: number; by_difficulty: Record<Difficulty, number> };
    recent_attempts: {
        id: number;
        result: 'solved' | 'partial' | 'failed';
        duration_minutes: number;
        language: string;
        attempted_at: string;
        problem: { id: number; title: string };
    }[];
    counts: { resources: number; problems: number };
};

export default function Dashboard({
    in_progress,
    solved,
    recent_attempts,
    counts,
}: DashboardProps) {
    const isEmpty = counts.resources === 0 && counts.problems === 0;

    return (
        <>
            <Head title="Panel" />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Panel
                    </h1>
                    <div className="flex flex-wrap gap-3">
                        <Button asChild variant="outline">
                            <Link href={createResource()}>
                                <Plus /> Recurso
                            </Link>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={createProblem()}>
                                <Plus /> Problema
                            </Link>
                        </Button>
                    </div>
                </div>

                {isEmpty && (
                    <section className="space-y-3 rounded-xl border border-dashed border-sidebar-border p-6">
                        <h2 className="text-base font-medium">
                            Empieza tu práctica deliberada
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Aún no has registrado nada. Añade un video de
                            YouTube o un artículo para estudiar, o un problema
                            de LeetCode para practicar.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild>
                                <Link href={createResource()}>
                                    <Library /> Registrar el primer recurso
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link href={createProblem()}>
                                    <Code2 /> Registrar el primer problema
                                </Link>
                            </Button>
                        </div>
                    </section>
                )}

                <section aria-labelledby="solved-title" className="space-y-3">
                    <h2 id="solved-title" className="text-base font-medium">
                        Problemas resueltos: {solved.total}
                    </h2>
                    <dl className="grid gap-3 sm:grid-cols-3">
                        {(Object.keys(difficultyLabels) as Difficulty[]).map(
                            (difficulty) => (
                                <div
                                    key={difficulty}
                                    className="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                                >
                                    <dt className="text-sm text-muted-foreground">
                                        {difficultyLabels[difficulty]}
                                    </dt>
                                    <dd className="text-2xl font-semibold tabular-nums">
                                        {solved.by_difficulty[difficulty]}
                                    </dd>
                                </div>
                            ),
                        )}
                    </dl>
                </section>

                <div className="grid grid-cols-1 gap-8 md:grid-cols-2">
                    <section
                        aria-labelledby="progress-title"
                        className="space-y-3"
                    >
                        <h2
                            id="progress-title"
                            className="text-base font-medium"
                        >
                            Recursos en progreso
                        </h2>
                        {in_progress.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No tienes recursos en progreso. Marca uno como
                                «En progreso» desde su detalle.
                            </p>
                        ) : (
                            <ul className="grid grid-cols-1 gap-2">
                                {in_progress.map((resource) => (
                                    <li key={resource.id}>
                                        <Link
                                            href={showResource(resource.id)}
                                            className="flex flex-col gap-1 rounded-lg border border-sidebar-border/70 px-3 py-2 transition-colors hover:bg-accent dark:border-sidebar-border"
                                        >
                                            <span className="truncate">
                                                {resource.title}
                                            </span>
                                            <ResourceBadges
                                                resource={resource}
                                            />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section
                        aria-labelledby="attempts-title"
                        className="space-y-3"
                    >
                        <h2
                            id="attempts-title"
                            className="text-base font-medium"
                        >
                            Intentos recientes
                        </h2>
                        {recent_attempts.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Todavía no has registrado intentos. Abre un
                                problema y guarda el primero.
                            </p>
                        ) : (
                            <ul className="grid grid-cols-1 gap-2">
                                {recent_attempts.map((attempt) => (
                                    <li key={attempt.id}>
                                        <Link
                                            href={showProblem(
                                                attempt.problem.id,
                                            )}
                                            className="flex flex-col gap-1 rounded-lg border border-sidebar-border/70 px-3 py-2 transition-colors hover:bg-accent dark:border-sidebar-border"
                                        >
                                            <span className="truncate">
                                                {attempt.problem.title}
                                            </span>
                                            <span className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                                <Badge
                                                    variant={
                                                        attempt.result ===
                                                        'solved'
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {
                                                        resultLabels[
                                                            attempt.result
                                                        ]
                                                    }
                                                </Badge>
                                                {formatDate(
                                                    attempt.attempted_at,
                                                )}{' '}
                                                · {attempt.duration_minutes} min
                                                · {attempt.language}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Panel', href: dashboard() }],
};
