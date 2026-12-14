import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import ResourceController from '@/actions/App/Http/Controllers/ResourceController';
import InputError from '@/components/input-error';
import { ConceptSelector } from '@/components/concept-selector';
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
import { create, index } from '@/routes/resources';
import type { ConceptOption } from '@/types';

type Tab = 'video' | 'other';

export default function CreateResource({
    concepts,
}: {
    concepts: ConceptOption[];
}) {
    const [tab, setTab] = useState<Tab>('video');

    return (
        <>
            <Head title="Nuevo recurso" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold tracking-tight">
                    Nuevo recurso
                </h1>

                <div
                    role="tablist"
                    aria-label="Tipo de recurso"
                    className="flex gap-2"
                >
                    <Button
                        role="tab"
                        type="button"
                        aria-selected={tab === 'video'}
                        variant={tab === 'video' ? 'default' : 'outline'}
                        onClick={() => setTab('video')}
                    >
                        Video de YouTube
                    </Button>
                    <Button
                        role="tab"
                        type="button"
                        aria-selected={tab === 'other'}
                        variant={tab === 'other' ? 'default' : 'outline'}
                        onClick={() => setTab('other')}
                    >
                        Artículo o curso
                    </Button>
                </div>

                {tab === 'video' ? (
                    <VideoForm concepts={concepts} />
                ) : (
                    <ArticleForm concepts={concepts} />
                )}
            </div>
        </>
    );
}

function VideoForm({ concepts }: { concepts: ConceptOption[] }) {
    return (
        <Form {...ResourceController.store.form()} className="space-y-6">
            {({ processing, errors }) => (
                <>
                    <input type="hidden" name="type" value="video" />
                    <div className="grid gap-2">
                        <Label htmlFor="video-url">URL del video</Label>
                        <Input
                            id="video-url"
                            name="url"
                            type="url"
                            required
                            autoFocus
                            placeholder="https://www.youtube.com/watch?v=…"
                        />
                        <p className="text-sm text-muted-foreground">
                            El título, la duración y la miniatura se obtienen
                            solos en segundo plano.
                        </p>
                        <InputError message={errors.url} />
                    </div>
                    <ConceptSelector
                        concepts={concepts}
                        error={errors['concept_ids.0']}
                    />
                    <Button disabled={processing}>Registrar video</Button>
                </>
            )}
        </Form>
    );
}

function ArticleForm({ concepts }: { concepts: ConceptOption[] }) {
    return (
        <Form {...ResourceController.store.form()} className="space-y-6">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="type">Tipo</Label>
                        <Select name="type" defaultValue="article">
                            <SelectTrigger id="type" className="w-48">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="article">
                                    Artículo o documentación
                                </SelectItem>
                                <SelectItem value="course">Curso</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError message={errors.type} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="url">URL (https)</Label>
                        <Input
                            id="url"
                            name="url"
                            type="url"
                            required
                            placeholder="https://…"
                        />
                        <InputError message={errors.url} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="title">Título</Label>
                        <Input id="title" name="title" required />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="author">Autor (opcional)</Label>
                        <Input id="author" name="author" />
                        <InputError message={errors.author} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="duration_seconds">
                            Duración en segundos (opcional)
                        </Label>
                        <Input
                            id="duration_seconds"
                            name="duration_seconds"
                            type="number"
                            min={0}
                        />
                        <InputError message={errors.duration_seconds} />
                    </div>

                    <ConceptSelector
                        concepts={concepts}
                        error={errors['concept_ids.0']}
                    />
                    <Button disabled={processing}>Registrar recurso</Button>
                </>
            )}
        </Form>
    );
}

CreateResource.layout = {
    breadcrumbs: [
        { title: 'Recursos', href: index() },
        { title: 'Nuevo', href: create() },
    ],
};
