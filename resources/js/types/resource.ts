import type { ConceptOption } from './concept';

export type ResourceType = 'video' | 'article' | 'course';
export type ResourceStatus = 'pending' | 'in_progress' | 'completed';
export type MetadataStatus =
    | 'pending'
    | 'fetched'
    | 'failed'
    | 'not_applicable';

export type Resource = {
    id: number;
    type: ResourceType;
    url: string;
    youtube_video_id: string | null;
    title: string;
    author: string | null;
    duration_seconds: number | null;
    thumbnail_url: string | null;
    status: ResourceStatus;
    metadata_status: MetadataStatus;
    concepts?: ConceptOption[];
    created_at: string;
    updated_at: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    links: { url: string | null; label: string; active: boolean }[];
};
