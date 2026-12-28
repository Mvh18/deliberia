import { Form, router } from '@inertiajs/react';
import { Clock, Pencil, Trash2 } from 'lucide-react';
import { useState, type RefObject } from 'react';
import NoteController from '@/actions/App/Http/Controllers/NoteController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { YouTubePlayerHandle } from '@/components/youtube-player';
import { formatTimestamp, parseTimestamp } from '@/lib/notes';
import type { Note } from '@/types';

type Props = {
    notes: Note[];
    /** Formulario de alta: `NoteController.storeForResource.form(id)`, `…storeForProblem…` o `…storeForConcept…`. */
    storeForm: { action: string; method: 'post' };
    /** Solo en videos hay marca de tiempo; el reproductor permite saltar y capturar el segundo. */
    player?: RefObject<YouTubePlayerHandle | null>;
    withTimestamps: boolean;
};

export function NotesPanel({
    notes,
    storeForm,
    player,
    withTimestamps,
}: Props) {
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <section aria-labelledby="notes-title" className="space-y-4">
            <h2 id="notes-title" className="text-base font-medium">
                Notas
            </h2>

            <NoteForm
                form={storeForm}
                submitLabel="Añadir nota"
                player={player}
                withTimestamps={withTimestamps}
                resetOnSuccess
            />

            {notes.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Todavía no hay notas.
                </p>
            ) : (
                <ul className="grid gap-3">
                    {notes.map((note) => (
                        <li
                            key={note.id}
                            className="rounded-xl border border-sidebar-border/70 p-3 dark:border-sidebar-border"
                        >
                            {editing === note.id ? (
                                <NoteForm
                                    form={NoteController.update.form(note.id)}
                                    note={note}
                                    submitLabel="Guardar"
                                    player={player}
                                    withTimestamps={withTimestamps}
                                    onDone={() => setEditing(null)}
                                />
                            ) : (
                                <NoteRow
                                    note={note}
                                    player={player}
                                    onEdit={() => setEditing(note.id)}
                                />
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function NoteRow({
    note,
    player,
    onEdit,
}: {
    note: Note;
    player?: RefObject<YouTubePlayerHandle | null>;
    onEdit: () => void;
}) {
    function destroy() {
        if (window.confirm('¿Eliminar esta nota?')) {
            router.delete(NoteController.destroy.url(note.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <div className="flex items-start gap-3">
            <div className="min-w-0 flex-1 space-y-1">
                {note.timestamp_seconds !== null && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        // Al pulsar, el reproductor salta a ese segundo y reproduce.
                        onClick={() =>
                            player?.current?.seekAndPlay(
                                note.timestamp_seconds!,
                            )
                        }
                        aria-label={`Ir al minuto ${formatTimestamp(note.timestamp_seconds)} del video`}
                    >
                        <Clock /> {formatTimestamp(note.timestamp_seconds)}
                    </Button>
                )}
                <p className="text-sm whitespace-pre-line">{note.body}</p>
            </div>
            <div className="flex gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Editar nota"
                    onClick={onEdit}
                >
                    <Pencil />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Eliminar nota"
                    onClick={destroy}
                >
                    <Trash2 />
                </Button>
            </div>
        </div>
    );
}

function NoteForm({
    form,
    note,
    submitLabel,
    player,
    withTimestamps,
    resetOnSuccess = false,
    onDone,
}: {
    form: { action: string; method: 'post' };
    note?: Note;
    submitLabel: string;
    player?: RefObject<YouTubePlayerHandle | null>;
    withTimestamps: boolean;
    resetOnSuccess?: boolean;
    onDone?: () => void;
}) {
    const [timestamp, setTimestamp] = useState(
        note?.timestamp_seconds != null
            ? formatTimestamp(note.timestamp_seconds)
            : '',
    );

    const parsed = parseTimestamp(timestamp);

    return (
        <Form
            {...form}
            options={{ preserveScroll: true }}
            resetOnSuccess={resetOnSuccess ? ['body'] : undefined}
            onSuccess={() => {
                if (resetOnSuccess) {
                    setTimestamp('');
                }

                onDone?.();
            }}
            className="space-y-3"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={`body-${note?.id ?? 'new'}`}>
                            {note ? 'Nota' : 'Nueva nota'}
                        </Label>
                        <Textarea
                            id={`body-${note?.id ?? 'new'}`}
                            name="body"
                            rows={3}
                            required
                            defaultValue={note?.body}
                        />
                        <InputError message={errors.body} />
                    </div>

                    {withTimestamps && (
                        <div className="grid gap-2">
                            <Label htmlFor={`ts-${note?.id ?? 'new'}`}>
                                Marca de tiempo (mm:ss, opcional)
                            </Label>
                            <div className="flex flex-wrap items-center gap-2">
                                <Input
                                    id={`ts-${note?.id ?? 'new'}`}
                                    value={timestamp}
                                    onChange={(e) =>
                                        setTimestamp(e.target.value)
                                    }
                                    placeholder="12:34"
                                    className="w-32"
                                    inputMode="numeric"
                                    aria-invalid={parsed === null}
                                />
                                {player && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            const now =
                                                player.current?.getCurrentTime();

                                            if (now != null) {
                                                setTimestamp(
                                                    formatTimestamp(now),
                                                );
                                            }
                                        }}
                                    >
                                        <Clock /> Usar segundo actual
                                    </Button>
                                )}
                            </div>
                            {/* Si el texto no se entiende se envía tal cual y el servidor lo rechaza. */}
                            <input
                                type="hidden"
                                name="timestamp_seconds"
                                value={parsed === null ? timestamp : parsed}
                            />
                            {parsed === null && (
                                <p className="text-sm text-red-600 dark:text-red-400">
                                    Usa el formato mm:ss, por ejemplo 12:34.
                                </p>
                            )}
                            <InputError message={errors.timestamp_seconds} />
                        </div>
                    )}

                    <div className="flex gap-2">
                        <Button disabled={processing || parsed === null}>
                            {submitLabel}
                        </Button>
                        {onDone && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onDone}
                            >
                                Cancelar
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
