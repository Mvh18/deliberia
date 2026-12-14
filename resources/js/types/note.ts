export type Note = {
    id: number;
    body: string;
    /** Segundo del video al que apunta la nota; solo en notas de videos. */
    timestamp_seconds: number | null;
    created_at: string;
    updated_at: string;
};
