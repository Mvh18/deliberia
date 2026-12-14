import { Form, Head, Link } from '@inertiajs/react';
import ResourceController from '@/actions/App/Http/Controllers/ResourceController';
import { ConceptSelector } from '@/components/concept-selector';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { metadataLabels, statusLabels } from '@/lib/resources';
import { edit, index, show } from '@/routes/resources';
import type { ConceptOption, Resource } from '@/types';

export default function EditResource({
    resource,
    concepts,
}: {
    resource: Resource;
    concepts: ConceptOption[];
}) {
    const note = metadataLabels[resource.metadata_status];

    return (
        <>
            <Head title={`Editar ${resource.title}`} />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Editar recurso
                </h1>
                {note && (
                    <p className="text-sm text-muted-foreground" role="status">
                        {note}
                    </p>
                )}

                <Form
                    {...ResourceController.update.form(resource.id)}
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
                                    defaultValue={resource.title}
                                />
                                <InputError message={errors.title} />
                            </div>

                            {resource.type !== 'video' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="url">URL (https)</Label>
                                    <Input
                                        id="url"
                                        name="url"
                                        type="url"
                                        required
                                        defaultValue={resource.url}
                                    />
                                    <InputError message={errors.url} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="author">Autor</Label>
                                <Input
                                    id="author"
                                    name="author"
                                    defaultValue={resource.author ?? ''}
                                />
                                <InputError message={errors.author} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="duration_seconds">
                                    Duración en segundos
                                </Label>
                                <Input
                                    id="duration_seconds"
                                    name="duration_seconds"
                                    type="number"
                                    min={0}
                                    defaultValue={
                                        resource.duration_seconds ?? ''
                                    }
                                />
                                <InputError message={errors.duration_seconds} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="thumbnail_url">
                                    URL de la miniatura (https)
                                </Label>
                                <Input
                                    id="thumbnail_url"
                                    name="thumbnail_url"
                                    type="url"
                                    defaultValue={resource.thumbnail_url ?? ''}
                                />
                                <InputError message={errors.thumbnail_url} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="status">Estado</Label>
                                <Select
                                    name="status"
                                    defaultValue={resource.status}
                                >
                                    <SelectTrigger id="status" className="w-48">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {Object.entries(statusLabels).map(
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
                                <InputError message={errors.status} />
                            </div>

                            <ConceptSelector
                                concepts={concepts}
                                selected={(resource.concepts ?? []).map(
                                    (c) => c.id,
                                )}
                                error={errors['concept_ids.0']}
                            />

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>Guardar</Button>
                                <Button asChild variant="outline">
                                    <Link href={show(resource.id)}>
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

EditResource.layout = (props: { resource: Resource }) => ({
    breadcrumbs: [
        { title: 'Recursos', href: index() },
        { title: props.resource.title, href: show(props.resource.id) },
        { title: 'Editar', href: edit(props.resource.id) },
    ],
});
