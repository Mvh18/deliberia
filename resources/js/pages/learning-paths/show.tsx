import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
    type DragEndEvent,
} from '@dnd-kit/core';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Check,
    GripVertical,
    Pencil,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import LearningPathController from '@/actions/App/Http/Controllers/LearningPathController';
import LearningPathItemController from '@/actions/App/Http/Controllers/LearningPathItemController';
import InputError from '@/components/input-error';
import { ProgressBar } from '@/components/progress-bar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { difficultyLabels } from '@/lib/problems';
import { typeLabels } from '@/lib/resources';
import { edit, index, show } from '@/routes/learning-paths';
import { show as showProblem } from '@/routes/problems';
import { show as showResource } from '@/routes/resources';
import type {
    Difficulty,
    LearningPath,
    PathCandidates,
    PathItem,
    ResourceType,
} from '@/types';

export default function ShowLearningPath({
    path,
    items,
    candidates,
}: {
    path: LearningPath;
    items: PathItem[];
    candidates: PathCandidates;
}) {
    // Orden local: se aplica al instante y el servidor lo confirma al recargar.
    const [order, setOrder] = useState(items);

    useEffect(() => setOrder(items), [items]);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    function persist(next: PathItem[]) {
        setOrder(next);
        router.put(
            LearningPathItemController.reorder.url(path.id),
            { ids: next.map((item) => item.id) },
            { preserveScroll: true },
        );
    }

    function move(from: number, to: number) {
        if (to < 0 || to >= order.length) {
            return;
        }

        persist(arrayMove(order, from, to));
    }

    function onDragEnd({ active, over }: DragEndEvent) {
        if (over && active.id !== over.id) {
            move(
                order.findIndex((i) => i.id === active.id),
                order.findIndex((i) => i.id === over.id),
            );
        }
    }

    function removeItem(item: PathItem) {
        router.delete(
            LearningPathItemController.destroy.url({
                learning_path: path.id,
                item: item.id,
            }),
            { preserveScroll: true },
        );
    }

    function destroy() {
        if (
            window.confirm(
                `¿Eliminar la ruta «${path.name}»? Sus recursos y problemas no se borran.`,
            )
        ) {
            router.delete(LearningPathController.destroy.url(path.id));
        }
    }

    return (
        <>
            <Head title={path.name} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4">
                <header className="space-y-3">
                    <h1 className="text-xl font-semibold tracking-tight">
                        {path.name}
                    </h1>
                    {path.description && (
                        <p className="text-sm whitespace-pre-line text-muted-foreground">
                            {path.description}
                        </p>
                    )}
                    <div className="space-y-1">
                        <ProgressBar
                            value={path.progress}
                            label="Avance de la ruta"
                        />
                        <p className="text-sm text-muted-foreground">
                            {path.completed_items_count} de {path.items_count}{' '}
                            completados · {path.progress} %
                        </p>
                    </div>
                    <div className="flex gap-3">
                        <Button asChild variant="outline">
                            <Link href={edit(path.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                        <Button variant="destructive" onClick={destroy}>
                            <Trash2 /> Eliminar
                        </Button>
                    </div>
                </header>

                <section aria-labelledby="items-title" className="space-y-3">
                    <h2 id="items-title" className="text-base font-medium">
                        Elementos
                    </h2>

                    {order.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            La ruta está vacía. Añade recursos y problemas
                            abajo.
                        </p>
                    ) : (
                        <DndContext
                            sensors={sensors}
                            collisionDetection={closestCenter}
                            onDragEnd={onDragEnd}
                        >
                            <SortableContext
                                items={order.map((i) => i.id)}
                                strategy={verticalListSortingStrategy}
                            >
                                <ol className="grid grid-cols-1 gap-2">
                                    {order.map((item, i) => (
                                        <SortableRow
                                            key={item.id}
                                            item={item}
                                            index={i}
                                            isLast={i === order.length - 1}
                                            onMove={(to) => move(i, to)}
                                            onRemove={() => removeItem(item)}
                                        />
                                    ))}
                                </ol>
                            </SortableContext>
                        </DndContext>
                    )}
                </section>

                <AddItems pathId={path.id} candidates={candidates} />
            </div>
        </>
    );
}

function SortableRow({
    item,
    index,
    isLast,
    onMove,
    onRemove,
}: {
    item: PathItem;
    index: number;
    isLast: boolean;
    onMove: (to: number) => void;
    onRemove: () => void;
}) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: item.id });

    const href =
        item.type === 'problem'
            ? showProblem(item.item_id)
            : showResource(item.item_id);

    const subtype =
        item.type === 'problem'
            ? difficultyLabels[item.subtype as Difficulty]
            : typeLabels[item.subtype as ResourceType];

    return (
        <li
            ref={setNodeRef}
            style={{ transform: CSS.Transform.toString(transform), transition }}
            className={`flex flex-wrap items-center gap-2 rounded-lg border border-sidebar-border/70 bg-background px-2 py-2 sm:flex-nowrap dark:border-sidebar-border ${isDragging ? 'z-10 shadow-md' : ''}`}
        >
            <button
                type="button"
                className="cursor-grab touch-none rounded p-1 text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                aria-label={`Arrastrar ${item.title}`}
                {...attributes}
                {...listeners}
            >
                <GripVertical className="size-4" />
            </button>
            <span className="w-6 text-sm text-muted-foreground tabular-nums">
                {index + 1}
            </span>
            <Link
                href={href}
                className="min-w-0 flex-1 basis-[calc(100%-5rem)] truncate underline-offset-4 hover:underline sm:basis-0"
            >
                {item.title}
            </Link>
            <Badge variant="outline">
                {item.type === 'problem' ? 'Problema' : 'Recurso'}
            </Badge>
            {subtype && <Badge variant="secondary">{subtype}</Badge>}
            {item.completed && (
                <Badge>
                    <Check className="size-3" /> Hecho
                </Badge>
            )}
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Subir ${item.title}`}
                disabled={index === 0}
                onClick={() => onMove(index - 1)}
            >
                <ArrowUp />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Bajar ${item.title}`}
                disabled={isLast}
                onClick={() => onMove(index + 1)}
            >
                <ArrowDown />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Quitar ${item.title} de la ruta`}
                onClick={onRemove}
            >
                <X />
            </Button>
        </li>
    );
}

function AddItems({
    pathId,
    candidates,
}: {
    pathId: number;
    candidates: PathCandidates;
}) {
    const [query, setQuery] = useState('');

    const matches = useMemo(() => {
        const q = query.trim().toLowerCase();

        if (q === '') {
            return [];
        }

        return [
            ...candidates.resources.map((r) => ({
                type: 'resource' as const,
                id: r.id,
                title: r.title,
            })),
            ...candidates.problems.map((p) => ({
                type: 'problem' as const,
                id: p.id,
                title: p.title,
            })),
        ]
            .filter((c) => c.title.toLowerCase().includes(q))
            .slice(0, 8);
    }, [query, candidates]);

    return (
        <section aria-labelledby="add-title" className="space-y-3">
            <h2 id="add-title" className="text-base font-medium">
                Añadir a la ruta
            </h2>
            <Input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Busca un recurso o problema por título…"
                aria-label="Buscar recurso o problema"
            />

            {query.trim() !== '' && matches.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Sin resultados entre lo que aún no está en la ruta.
                </p>
            )}

            <ul className="grid grid-cols-1 gap-2">
                {matches.map((match) => (
                    <li key={`${match.type}-${match.id}`}>
                        <Form
                            {...LearningPathItemController.store.form(pathId)}
                            options={{ preserveScroll: true }}
                            className="flex items-center justify-between gap-2 rounded-lg border border-sidebar-border/70 px-3 py-2 dark:border-sidebar-border"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="item_type"
                                        value={match.type}
                                    />
                                    <input
                                        type="hidden"
                                        name="item_id"
                                        value={match.id}
                                    />
                                    <span className="min-w-0 flex-1 truncate">
                                        {match.title}
                                    </span>
                                    <Badge variant="outline">
                                        {match.type === 'problem'
                                            ? 'Problema'
                                            : 'Recurso'}
                                    </Badge>
                                    <Button size="sm" disabled={processing}>
                                        Añadir
                                    </Button>
                                    <InputError message={errors.item_id} />
                                </>
                            )}
                        </Form>
                    </li>
                ))}
            </ul>
        </section>
    );
}

ShowLearningPath.layout = (props: { path: LearningPath }) => ({
    breadcrumbs: [
        { title: 'Rutas', href: index() },
        { title: props.path.name, href: show(props.path.id) },
    ],
});
