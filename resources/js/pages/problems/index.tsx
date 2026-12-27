import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ProblemBadges } from '@/components/problem-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePollWhile } from '@/hooks/use-poll-while';
import { difficultyLabels } from '@/lib/problems';
import { metadataLabels } from '@/lib/resources';
import { create, index, show } from '@/routes/problems';
import type { ConceptOption, Paginated, Problem } from '@/types';

const ALL = 'all';

type Filters = { difficulty: string | null; concept: number | null };

export default function ProblemsIndex({
    problems,
    filters,
    concepts,
}: {
    problems: Paginated<Problem>;
    filters: Filters;
    concepts: ConceptOption[];
}) {
    usePollWhile(
        problems.data.some((p) => p.metadata_status === 'pending'),
        ['problems'],
    );

    function applyFilter(key: keyof Filters, value: string) {
        router.get(
            index.url(),
            { ...filters, [key]: value === ALL ? undefined : value },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Problemas" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Problemas
                    </h1>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Nuevo problema
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-wrap gap-3">
                    <Select
                        value={filters.difficulty ?? ALL}
                        onValueChange={(v) => applyFilter('difficulty', v)}
                    >
                        <SelectTrigger className="w-48" aria-label="Dificultad">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                Dificultad: todas
                            </SelectItem>
                            {Object.entries(difficultyLabels).map(
                                ([key, text]) => (
                                    <SelectItem key={key} value={key}>
                                        {text}
                                    </SelectItem>
                                ),
                            )}
                        </SelectContent>
                    </Select>
                    <Select
                        value={filters.concept ? String(filters.concept) : ALL}
                        onValueChange={(v) => applyFilter('concept', v)}
                    >
                        <SelectTrigger className="w-56" aria-label="Concepto">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Concepto: todos</SelectItem>
                            {concepts.map((concept) => (
                                <SelectItem
                                    key={concept.id}
                                    value={String(concept.id)}
                                >
                                    {concept.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {problems.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No hay problemas todavía. Registra uno pegando su URL de
                        LeetCode.
                    </p>
                ) : (
                    <ul className="grid grid-cols-1 gap-3">
                        {problems.data.map((problem) => {
                            const note =
                                metadataLabels[problem.metadata_status];

                            return (
                                <li key={problem.id}>
                                    <Link
                                        href={show(problem.id)}
                                        className="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-3 transition-colors hover:bg-accent dark:border-sidebar-border"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="truncate font-medium">
                                                {problem.title}
                                            </p>
                                            <span className="text-xs text-muted-foreground">
                                                {problem.attempts_count ?? 0}{' '}
                                                {problem.attempts_count === 1
                                                    ? 'intento'
                                                    : 'intentos'}
                                            </span>
                                        </div>
                                        <ProblemBadges problem={problem} />
                                        {problem.concepts &&
                                            problem.concepts.length > 0 && (
                                                <ul className="flex flex-wrap gap-1">
                                                    {problem.concepts.map(
                                                        (concept) => (
                                                            <li
                                                                key={concept.id}
                                                            >
                                                                <Badge variant="secondary">
                                                                    {
                                                                        concept.name
                                                                    }
                                                                </Badge>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            )}
                                        {note && (
                                            <p className="text-xs text-muted-foreground">
                                                {note}
                                            </p>
                                        )}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                )}

                {problems.last_page > 1 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Paginación"
                    >
                        {problems.links.map((link, i) =>
                            link.url ? (
                                <Button
                                    key={i}
                                    asChild
                                    size="sm"
                                    variant={
                                        link.active ? 'default' : 'outline'
                                    }
                                >
                                    <Link href={link.url} preserveState>
                                        {link.label
                                            .replace('&laquo;', '«')
                                            .replace('&raquo;', '»')
                                            .replace(/&[a-z]+;/g, '')}
                                    </Link>
                                </Button>
                            ) : null,
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

ProblemsIndex.layout = {
    breadcrumbs: [{ title: 'Problemas', href: index() }],
};
