import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { LearningPath } from '@/types';

export function PathFormFields({
    path,
    errors,
}: {
    path?: Pick<LearningPath, 'name' | 'description'>;
    errors: Partial<Record<'name' | 'description', string>>;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxLength={255}
                    autoFocus
                    defaultValue={path?.name}
                    placeholder="Algoritmos para entrevistas"
                />
                <InputError message={errors.name} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="description">Descripción (opcional)</Label>
                <Textarea
                    id="description"
                    name="description"
                    rows={4}
                    defaultValue={path?.description ?? ''}
                />
                <InputError message={errors.description} />
            </div>
        </>
    );
}
