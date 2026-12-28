import type { ConceptKind, ConceptLevel } from './concept';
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
    /** ID del elemento dentro de la ruta (no del recurso, problema o concepto). */
    id: number;
    type: 'resource' | 'problem' | 'concept';
    item_id: number;
    title: string;
    subtype: string | null;
    completed: boolean;
    /** Solo en conceptos. */
    level?: ConceptLevel | null;
    target_level?: ConceptLevel;
};

export type PathCandidates = {
    resources: { id: number; title: string; type: ResourceType }[];
    problems: { id: number; title: string; difficulty: Difficulty | null }[];
    concepts: {
        id: number;
        name: string;
        kind: ConceptKind;
        level: ConceptLevel | null;
        target_level: ConceptLevel;
    }[];
};
