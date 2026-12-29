import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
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
import { create, index, show } from '@/routes/concepts';
import type { Concept } from '@/types';

type ConceptRow = Concept & {
    prerequisites_count: number;
    resources_count: number;
};

const ALL = 'all';

export default function ConceptsIndex({
    concepts,
    filters,
}: {
    concepts: ConceptRow[];
    filters: { kind: string | null };
}) {
    function filterKind(value: string) {
        router.get(index.url(), value === ALL ? {} : { kind: value }, {
            preserveState: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title="Conceptos" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Conceptos y patrones
                    </h1>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Nuevo concepto
                        </Link>
                    </Button>
                </div>

                <Select value={filters.kind ?? ALL} onValueChange={filterKind}>
                    <SelectTrigger className="w-48" aria-label="Tipo">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Tipo: todos</SelectItem>
                        {Object.entries(kindLabels).map(([key, text]) => (
                            <SelectItem key={key} value={key}>
                                {text}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {concepts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Aún no hay conceptos. Crea uno (por ejemplo «Índices
                        compuestos») o un patrón (por ejemplo «Two pointers»).
                    </p>
                ) : (
                    <ul className="grid gap-3">
                        {concepts.map((concept) => (
                            <li key={concept.id}>
                                <Link
                                    href={show(concept.id)}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sidebar-border/70 p-3 transition-colors hover:bg-accent dark:border-sidebar-border"
                                >
                                    <span className="flex items-center gap-2 font-medium">
                                        {concept.name}
                                        <Badge variant="outline">
                                            {kindLabels[concept.kind]}
                                        </Badge>
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {levelLabel(concept.level)} →{' '}
                                        {levelLabel(concept.target_level)} ·{' '}
                                        {concept.prerequisites_count}{' '}
                                        prerrequisitos ·{' '}
                                        {concept.resources_count} recursos
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

ConceptsIndex.layout = {
    breadcrumbs: [{ title: 'Conceptos', href: index() }],
};
