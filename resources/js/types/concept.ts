export type ConceptKind = 'concept' | 'pattern';

export type ConceptOption = {
    id: number;
    kind: ConceptKind;
    name: string;
};

export type Concept = ConceptOption & {
    description: string | null;
    created_at: string;
    updated_at: string;
};
