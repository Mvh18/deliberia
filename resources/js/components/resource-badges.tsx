import { Badge } from '@/components/ui/badge';
import { statusLabels, typeLabels } from '@/lib/resources';
import type { Resource } from '@/types';

export function ResourceBadges({
    resource,
}: {
    resource: Pick<Resource, 'type' | 'status'>;
}) {
    return (
        <div className="flex flex-wrap items-center gap-2">
            <Badge variant="outline">{typeLabels[resource.type]}</Badge>
            <Badge
                variant={
                    resource.status === 'completed' ? 'default' : 'secondary'
                }
            >
                {statusLabels[resource.status]}
            </Badge>
        </div>
    );
}
