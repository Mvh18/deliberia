import { Head, Link, router } from '@inertiajs/react';
import { useRef } from 'react';
import { ExternalLink, Pencil, Trash2 } from 'lucide-react';
import ResourceController from '@/actions/App/Http/Controllers/ResourceController';
import NoteController from '@/actions/App/Http/Controllers/NoteController';
import { NotesPanel } from '@/components/notes-panel';
import { ResourceBadges } from '@/components/resource-badges';
import {
    YouTubePlayer,
    type YouTubePlayerHandle,
} from '@/components/youtube-player';
import { Badge } from '@/components/ui/badge';
import { show as showConcept } from '@/routes/concepts';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePollWhile } from '@/hooks/use-poll-while';
import { formatDuration, metadataLabels, statusLabels } from '@/lib/resources';
import { edit, index, show } from '@/routes/resources';
import type { Note, Resource, ResourceStatus } from '@/types';

export default function ShowResource({
    resource,
    notes,
}: {
    resource: Resource;
    notes: Note[];
}) {
    const player = useRef<YouTubePlayerHandle>(null);
    const isVideo =
        resource.type === 'video' && resource.youtube_video_id !== null;
    usePollWhile(resource.metadata_status === 'pending', ['resource']);

    const duration = formatDuration(resource.duration_seconds);
    const note = metadataLabels[resource.metadata_status];

    function changeStatus(status: ResourceStatus) {
        router.put(
            ResourceController.update.url(resource.id),
            {
                title: resource.title,
                author: resource.author,
                duration_seconds: resource.duration_seconds,
                thumbnail_url: resource.thumbnail_url,
                // La URL de un video no se edita: el servidor ignora el campo.
                url: resource.url,
                status,
            },
            { preserveScroll: true },
        );
    }

    function destroy() {
        if (window.confirm(`¿Eliminar «${resource.title}»?`)) {
            router.delete(ResourceController.destroy.url(resource.id));
        }
    }

    return (
        <>
            <Head title={resource.title} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                {isVideo ? (
                    <YouTubePlayer
                        ref={player}
                        videoId={resource.youtube_video_id as string}
                        title={resource.title}
                    />
                ) : (
                    resource.thumbnail_url && (
                        <img
                            src={resource.thumbnail_url}
                            alt=""
                            className="aspect-video w-full max-w-xl rounded-xl object-cover"
                        />
                    )
                )}

                <div className="space-y-2">
                    <h1 className="text-xl font-semibold tracking-tight">
                        {resource.title}
                    </h1>
                    <ResourceBadges resource={resource} />
                    {resource.concepts && resource.concepts.length > 0 && (
                        <ul
                            className="flex flex-wrap gap-2"
                            aria-label="Conceptos"
                        >
                            {resource.concepts.map((concept) => (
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
                </div>

                <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                    {resource.author && (
                        <>
                            <dt className="text-muted-foreground">Autor</dt>
                            <dd>{resource.author}</dd>
                        </>
                    )}
                    {duration && (
                        <>
                            <dt className="text-muted-foreground">Duración</dt>
                            <dd>{duration}</dd>
                        </>
                    )}
                    <dt className="text-muted-foreground">Enlace</dt>
                    <dd className="min-w-0">
                        <a
                            href={resource.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex max-w-full items-center gap-1 underline underline-offset-4"
                        >
                            <span className="truncate">{resource.url}</span>
                            <ExternalLink className="size-3.5 shrink-0" />
                        </a>
                    </dd>
                </dl>

                <div className="flex flex-wrap items-center gap-3">
                    <Select
                        value={resource.status}
                        onValueChange={changeStatus}
                    >
                        <SelectTrigger className="w-44" aria-label="Estado">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {Object.entries(statusLabels).map(([key, text]) => (
                                <SelectItem key={key} value={key}>
                                    {text}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Button asChild variant="outline">
                        <Link href={edit(resource.id)}>
                            <Pencil /> Editar
                        </Link>
                    </Button>
                    <Button variant="destructive" onClick={destroy}>
                        <Trash2 /> Eliminar
                    </Button>
                </div>

                <NotesPanel
                    notes={notes}
                    storeForm={NoteController.storeForResource.form(
                        resource.id,
                    )}
                    player={isVideo ? player : undefined}
                    withTimestamps={isVideo}
                />
            </div>
        </>
    );
}

ShowResource.layout = (props: { resource: Resource }) => ({
    breadcrumbs: [
        { title: 'Recursos', href: index() },
        { title: props.resource.title, href: show(props.resource.id) },
    ],
});
