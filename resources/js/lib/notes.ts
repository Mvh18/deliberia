import { formatDuration } from '@/lib/resources';

/** 754 → "12:34". */
export function formatTimestamp(seconds: number): string {
    return formatDuration(seconds) ?? '0:00';
}

/**
 * "12:34" → 754; "1:02:05" → 3725; "90" → 90. Devuelve null si el texto no es válido.
 * Cadena vacía → '' (sin marca).
 */
export function parseTimestamp(text: string): number | '' | null {
    const value = text.trim();

    if (value === '') {
        return '';
    }

    if (!/^\d+(:\d{1,2}){0,2}$/.test(value)) {
        return null;
    }

    return value
        .split(':')
        .map(Number)
        .reduce((total, part) => total * 60 + part, 0);
}
