import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ResourceBadges } from '@/components/resource-badges';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePollWhile } from '@/hooks/use-poll-while';
import {
    formatDuration,
    metadataLabels,
    statusLabels,
    typeLabels,
} from '@/lib/resources';
import { create, index, show } from '@/routes/resources';
import type { Paginated, Resource } from '@/types';

const ALL = 'all';

type Filters = { type: string | null; status: string | null };

export default function ResourcesIndex({
    resources,
    filters,
}: {
    resources: Paginated<Resource>;
    filters: Filters;
}) {
    usePollWhile(
        resources.data.some((r) => r.metadata_status === 'pending'),
        ['resources'],
    );

    function applyFilter(key: keyof Filters, value: string) {
        router.get(
            index.url(),
            {
                ...filters,
                [key]: value === ALL ? undefined : value,
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Recursos" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Recursos
                    </h1>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Nuevo recurso
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-wrap gap-3">
                    <FilterSelect
                        label="Tipo"
                        value={filters.type}
                        options={typeLabels}
                        onChange={(v) => applyFilter('type', v)}
                    />
                    <FilterSelect
                        label="Estado"
                        value={filters.status}
                        options={statusLabels}
                        onChange={(v) => applyFilter('status', v)}
                    />
                </div>

                {resources.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No hay recursos todavía. Registra un video de YouTube
                        pegando su URL, o un artículo o curso a mano.
                    </p>
                ) : (
                    <ul className="grid grid-cols-1 gap-3">
                        {resources.data.map((resource) => (
                            <li key={resource.id}>
                                <ResourceRow resource={resource} />
                            </li>
                        ))}
                    </ul>
                )}

                {resources.last_page > 1 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Paginación"
                    >
                        {resources.links.map((link, i) =>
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
                                        {stripEntities(link.label)}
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

/** Las etiquetas del paginador de Laravel llegan con entidades HTML (&laquo;). */
function stripEntities(label: string): string {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace(/&[a-z]+;/g, '');
}

function ResourceRow({ resource }: { resource: Resource }) {
    const duration = formatDuration(resource.duration_seconds);
    const note = metadataLabels[resource.metadata_status];

    return (
        <Link
            href={show(resource.id)}
            className="flex items-center gap-4 rounded-xl border border-sidebar-border/70 p-3 transition-colors hover:bg-accent dark:border-sidebar-border"
        >
            {resource.thumbnail_url ? (
                <img
                    src={resource.thumbnail_url}
                    alt=""
                    className="aspect-video w-32 shrink-0 rounded-md object-cover"
                    loading="lazy"
                />
            ) : (
                <div
                    aria-hidden
                    className="aspect-video w-32 shrink-0 rounded-md bg-muted"
                />
            )}
            <div className="min-w-0 flex-1 space-y-1">
                <p className="truncate font-medium">{resource.title}</p>
                <p className="truncate text-sm text-muted-foreground">
                    {[resource.author, duration].filter(Boolean).join(' · ')}
                </p>
                <ResourceBadges resource={resource} />
                {note && (
                    <p className="text-xs text-muted-foreground">{note}</p>
                )}
            </div>
        </Link>
    );
}

function FilterSelect({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string | null;
    options: Record<string, string>;
    onChange: (value: string) => void;
}) {
    return (
        <Select value={value ?? ALL} onValueChange={onChange}>
            <SelectTrigger className="w-44" aria-label={label}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={ALL}>{label}: todos</SelectItem>
                {Object.entries(options).map(([key, text]) => (
                    <SelectItem key={key} value={key}>
                        {text}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

ResourcesIndex.layout = {
    breadcrumbs: [{ title: 'Recursos', href: index() }],
};
