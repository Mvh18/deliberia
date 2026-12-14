import { Link } from '@inertiajs/react';
import { useId } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { create } from '@/routes/concepts';
import type { ConceptOption } from '@/types';

/**
 * Casillas de conceptos para un formulario no controlado de Inertia.
 *
 * Envía siempre un `concept_ids[]` vacío: así el servidor distingue "no tocar los
 * conceptos" (no llega la clave) de "quitarlos todos" (llega vacía).
 */
export function ConceptSelector({
    concepts,
    selected = [],
    error,
}: {
    concepts: ConceptOption[];
    selected?: number[];
    error?: string;
}) {
    const groupId = useId();

    return (
        <fieldset className="grid gap-2" aria-describedby={`${groupId}-error`}>
            <legend className="text-sm font-medium">
                Conceptos (opcional)
            </legend>
            <input type="hidden" name="concept_ids[]" value="" />

            {concepts.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Aún no tienes conceptos.{' '}
                    <Link
                        href={create()}
                        className="underline underline-offset-4"
                    >
                        Crea el primero
                    </Link>
                    .
                </p>
            ) : (
                <ul className="grid gap-2 sm:grid-cols-2">
                    {concepts.map((concept) => {
                        const id = `${groupId}-${concept.id}`;

                        return (
                            <li
                                key={concept.id}
                                className="flex items-center gap-2"
                            >
                                <Checkbox
                                    id={id}
                                    name="concept_ids[]"
                                    value={String(concept.id)}
                                    defaultChecked={selected.includes(
                                        concept.id,
                                    )}
                                />
                                <Label htmlFor={id} className="font-normal">
                                    {concept.name}
                                    {concept.kind === 'pattern' && (
                                        <span className="ml-1 text-xs text-muted-foreground">
                                            (patrón)
                                        </span>
                                    )}
                                </Label>
                            </li>
                        );
                    })}
                </ul>
            )}

            {error && (
                <p
                    id={`${groupId}-error`}
                    className="text-sm text-red-600 dark:text-red-400"
                >
                    {error}
                </p>
            )}
        </fieldset>
    );
}
