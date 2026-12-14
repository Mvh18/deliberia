import type { MetadataStatus, ResourceStatus, ResourceType } from '@/types';

export const typeLabels: Record<ResourceType, string> = {
    video: 'Video',
    article: 'Artículo',
    course: 'Curso',
};

export const statusLabels: Record<ResourceStatus, string> = {
    pending: 'Pendiente',
    in_progress: 'En progreso',
    completed: 'Completado',
};

export const metadataLabels: Record<MetadataStatus, string | null> = {
    pending: 'Obteniendo metadatos…',
    failed: 'No se pudieron obtener los metadatos: edítalos a mano.',
    fetched: null,
    not_applicable: null,
};

/** 3725 → "1:02:05"; 125 → "2:05". */
export function formatDuration(seconds: number | null): string | null {
    if (seconds === null) {
        return null;
    }

    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    const ss = String(s).padStart(2, '0');

    return h > 0 ? `${h}:${String(m).padStart(2, '0')}:${ss}` : `${m}:${ss}`;
}
