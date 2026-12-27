import type { ConceptKind, ConceptLevel } from '@/types';

export const kindLabels: Record<ConceptKind, string> = {
    concept: 'Concepto',
    pattern: 'Patrón',
};

export const levelLabels: Record<ConceptLevel, string> = {
    1: 'Conozco',
    2: 'Comprendo',
    3: 'Aplico',
    4: 'Defiendo',
};

export const NOT_STARTED_LABEL = 'Sin empezar';

export function levelLabel(level: ConceptLevel | null): string {
    return level === null ? NOT_STARTED_LABEL : levelLabels[level];
}
