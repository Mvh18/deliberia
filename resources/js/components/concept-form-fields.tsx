import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { kindLabels, levelLabels, NOT_STARTED_LABEL } from '@/lib/concepts';
import type { Concept } from '@/types';

/** El Select no admite un valor vacío: el servidor lo convierte en nulo. */
const NONE = 'none';

export function ConceptFormFields({
    concept,
    errors,
}: {
    concept?: Concept;
    errors: Partial<
        Record<
            'kind' | 'name' | 'description' | 'level' | 'target_level',
            string
        >
    >;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="kind">Tipo</Label>
                <Select name="kind" defaultValue={concept?.kind ?? 'concept'}>
                    <SelectTrigger id="kind" className="w-48">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {Object.entries(kindLabels).map(([key, text]) => (
                            <SelectItem key={key} value={key}>
                                {text}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError message={errors.kind} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxLength={120}
                    defaultValue={concept?.name}
                    placeholder="Two pointers, Índices compuestos…"
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-6 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="level">Nivel actual</Label>
                    <Select
                        name="level"
                        defaultValue={String(concept?.level ?? NONE)}
                    >
                        <SelectTrigger id="level" className="w-48">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={NONE}>
                                {NOT_STARTED_LABEL}
                            </SelectItem>
                            {Object.entries(levelLabels).map(([key, text]) => (
                                <SelectItem key={key} value={key}>
                                    {text}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.level} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="target_level">Objetivo</Label>
                    <Select
                        name="target_level"
                        defaultValue={String(concept?.target_level ?? 3)}
                    >
                        <SelectTrigger id="target_level" className="w-48">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {Object.entries(levelLabels).map(([key, text]) => (
                                <SelectItem key={key} value={key}>
                                    {text}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.target_level} />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="description">Descripción (opcional)</Label>
                <textarea
                    id="description"
                    name="description"
                    rows={4}
                    maxLength={2000}
                    defaultValue={concept?.description ?? ''}
                    className="min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                />
                <InputError message={errors.description} />
            </div>
        </>
    );
}
