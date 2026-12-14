import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/learning-paths';
import type { LearningPath } from '@/types';

export default function LearningPathsIndex({
    paths,
}: {
    paths: LearningPath[];
}) {
    return (
        <>
            <Head title="Rutas" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Rutas de aprendizaje
                    </h1>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Nueva ruta
                        </Link>
                    </Button>
                </div>

                {paths.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No hay rutas todavía. Crea una y añade recursos y
                        problemas en el orden en que quieres estudiarlos.
                    </p>
                ) : (
                    <ul className="grid gap-3">
                        {paths.map((path) => (
                            <li key={path.id}>
                                <Link
                                    href={show(path.id)}
                                    className="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-4 transition-colors hover:bg-accent dark:border-sidebar-border"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="font-medium">
                                            {path.name}
                                        </p>
                                        <span className="text-sm text-muted-foreground">
                                            {path.completed_items_count} /{' '}
                                            {path.items_count} · {path.progress}{' '}
                                            %
                                        </span>
                                    </div>
                                    <ProgressBar
                                        value={path.progress}
                                        label={`Avance de ${path.name}`}
                                    />
                                    {path.description && (
                                        <p className="line-clamp-2 text-sm text-muted-foreground">
                                            {path.description}
                                        </p>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

LearningPathsIndex.layout = {
    breadcrumbs: [{ title: 'Rutas', href: index() }],
};
