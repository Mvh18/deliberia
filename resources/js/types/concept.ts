export type ConceptKind = 'concept' | 'pattern';

/** 1 Conozco, 2 Comprendo, 3 Aplico, 4 Defiendo. */
export type ConceptLevel = 1 | 2 | 3 | 4;

export type ConceptOption = {
    id: number;
    kind: ConceptKind;
    name: string;
};

export type Concept = ConceptOption & {
    description: string | null;
    /** Nivel actual; null si no se ha empezado. */
    level: ConceptLevel | null;
    target_level: ConceptLevel;
    created_at: string;
    updated_at: string;
};
