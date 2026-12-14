import type { Difficulty } from './problem';
import type { ResourceType } from './resource';

export type LearningPath = {
    id: number;
    name: string;
    description: string | null;
    items_count: number;
    completed_items_count: number;
    /** Porcentaje entero de elementos completados (0–100). */
    progress: number;
};

export type PathItem = {
    /** ID del elemento dentro de la ruta (no del recurso o problema). */
    id: number;
    type: 'resource' | 'problem';
    item_id: number;
    title: string;
    subtype: string | null;
    completed: boolean;
};

export type PathCandidates = {
    resources: { id: number; title: string; type: ResourceType }[];
    problems: { id: number; title: string; difficulty: Difficulty | null }[];
};
