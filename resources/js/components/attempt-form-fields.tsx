import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ratingLabels, resultLabels, toDateInput } from '@/lib/problems';
import type { Attempt, ConceptOption } from '@/types';

const NONE = 'none';

/** Campos del intento y su diario, para formularios no controlados de Inertia. */
export function AttemptFormFields({
    attempt,
    patterns,
    errors,
}: {
    attempt?: Attempt;
    patterns: ConceptOption[];
    errors: Record<string, string>;
}) {
    return (
        <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="result">Resultado</Label>
                    <Select
                        name="result"
                        defaultValue={attempt?.result ?? 'solved'}
                    >
                        <SelectTrigger id="result">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {Object.entries(resultLabels).map(([key, text]) => (
                                <SelectItem key={key} value={key}>
                                    {text}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.result} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="self_rating">Autoevaluación</Label>
                    <Select
                        name="self_rating"
                        defaultValue={String(attempt?.self_rating ?? 3)}
                    >
                        <SelectTrigger id="self_rating">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {Object.entries(ratingLabels).map(([key, text]) => (
                                <SelectItem key={key} value={key}>
                                    {text}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.self_rating} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="duration_minutes">Duración (minutos)</Label>
                    <Input
                        id="duration_minutes"
                        name="duration_minutes"
                        type="number"
                        min={0}
                        max={1440}
                        required
                        defaultValue={attempt?.duration_minutes}
                    />
                    <InputError message={errors.duration_minutes} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="language">Lenguaje</Label>
                    <Input
                        id="language"
                        name="language"
                        required
                        maxLength={50}
                        defaultValue={attempt?.language}
                        placeholder="Python"
                    />
                    <InputError message={errors.language} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="attempted_at">Fecha (opcional)</Label>
                    <Input
                        id="attempted_at"
                        name="attempted_at"
                        type="date"
                        defaultValue={
                            attempt ? toDateInput(attempt.attempted_at) : ''
                        }
                    />
                    <InputError message={errors.attempted_at} />
                </div>

                <div className="flex items-center gap-2 self-end pb-2">
                    <input type="hidden" name="used_hint" value="0" />
                    <Checkbox
                        id="used_hint"
                        name="used_hint"
                        value="1"
                        defaultChecked={attempt?.used_hint ?? false}
                    />
                    <Label htmlFor="used_hint" className="font-normal">
                        Usé una pista
                    </Label>
                </div>
            </div>

            <fieldset className="space-y-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <legend className="px-1 text-sm font-medium">
                    Diario de la solución (opcional)
                </legend>

                <div className="grid gap-2">
                    <Label htmlFor="approach">Enfoque en una frase</Label>
                    <Input
                        id="approach"
                        name="approach"
                        maxLength={500}
                        defaultValue={attempt?.approach ?? ''}
                    />
                    <InputError message={errors.approach} />
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="time_complexity">
                            Complejidad temporal
                        </Label>
                        <Input
                            id="time_complexity"
                            name="time_complexity"
                            maxLength={100}
                            placeholder="O(n)"
                            defaultValue={attempt?.time_complexity ?? ''}
                        />
                        <InputError message={errors.time_complexity} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="space_complexity">
                            Complejidad espacial
                        </Label>
                        <Input
                            id="space_complexity"
                            name="space_complexity"
                            maxLength={100}
                            placeholder="O(1)"
                            defaultValue={attempt?.space_complexity ?? ''}
                        />
                        <InputError message={errors.space_complexity} />
                    </div>
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="pattern_id">Patrón reconocido</Label>
                    <Select
                        name="pattern_id"
                        defaultValue={
                            attempt?.pattern_id
                                ? String(attempt.pattern_id)
                                : NONE
                        }
                    >
                        <SelectTrigger id="pattern_id">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={NONE}>Ninguno</SelectItem>
                            {patterns.map((pattern) => (
                                <SelectItem
                                    key={pattern.id}
                                    value={String(pattern.id)}
                                >
                                    {pattern.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.pattern_id} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="mistakes">Errores cometidos</Label>
                    <Textarea
                        id="mistakes"
                        name="mistakes"
                        rows={3}
                        defaultValue={attempt?.mistakes ?? ''}
                    />
                    <InputError message={errors.mistakes} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="code">
                        Código (solo se guarda, no se ejecuta)
                    </Label>
                    <Textarea
                        id="code"
                        name="code"
                        rows={8}
                        spellCheck={false}
                        className="font-mono text-sm"
                        defaultValue={attempt?.code ?? ''}
                    />
                    <InputError message={errors.code} />
                </div>
            </fieldset>
        </div>
    );
}
