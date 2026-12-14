import { Badge } from '@/components/ui/badge';
import { difficultyLabels } from '@/lib/problems';
import type { Problem } from '@/types';

export function ProblemBadges({
    problem,
}: {
    problem: Pick<Problem, 'difficulty' | 'is_paid_only'> & {
        solved?: boolean;
    };
}) {
    return (
        <div className="flex flex-wrap items-center gap-2">
            {problem.difficulty && (
                <Badge variant="outline">
                    {difficultyLabels[problem.difficulty]}
                </Badge>
            )}
            {problem.is_paid_only && (
                <Badge variant="secondary">Requiere suscripción</Badge>
            )}
            {problem.solved && <Badge>Resuelto</Badge>}
        </div>
    );
}
