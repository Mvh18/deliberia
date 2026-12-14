import type { ConceptOption } from './concept';
import type { MetadataStatus } from './resource';

export type Difficulty = 'easy' | 'medium' | 'hard';
export type AttemptResult = 'solved' | 'partial' | 'failed';

export type Problem = {
    id: number;
    platform: 'leetcode';
    slug: string;
    url: string;
    title: string;
    difficulty: Difficulty | null;
    is_paid_only: boolean;
    metadata_status: MetadataStatus;
    concepts?: ConceptOption[];
    attempts_count?: number;
    solved?: boolean;
    created_at: string;
    updated_at: string;
};

export type Attempt = {
    id: number;
    problem_id: number;
    result: AttemptResult;
    duration_minutes: number;
    self_rating: 1 | 2 | 3 | 4;
    used_hint: boolean;
    language: string;
    attempted_at: string;
    approach: string | null;
    time_complexity: string | null;
    space_complexity: string | null;
    pattern_id: number | null;
    pattern?: { id: number; name: string } | null;
    mistakes: string | null;
    code: string | null;
};
