import type { AttemptResult, Difficulty } from '@/types';

export const difficultyLabels: Record<Difficulty, string> = {
    easy: 'Fácil',
    medium: 'Media',
    hard: 'Difícil',
};

export const resultLabels: Record<AttemptResult, string> = {
    solved: 'Resuelto',
    partial: 'Parcial',
    failed: 'Fallido',
};

export const ratingLabels: Record<number, string> = {
    1: '1 · Otra vez',
    2: '2 · Difícil',
    3: '3 · Bien',
    4: '4 · Fácil',
};

/** "2026-12-14T10:30:00.000000Z" → "2026-12-14" (valor de un input date). */
export function toDateInput(iso: string): string {
    return iso.slice(0, 10);
}

export function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('es', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
