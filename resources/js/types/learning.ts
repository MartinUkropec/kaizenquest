export type TaskStatus = 'not_started' | 'in_progress' | 'done' | 'skipped';
export type TaskType = 'learn' | 'practice' | 'project';

export type ProgressData = {
    done_hours: number;
    total_hours: number;
    done_count: number;
    total_count: number;
    percent: number;
};

export type ModuleSummary = {
    id: number;
    slug: string;
    code: string | null;
    title: string;
    goal: string | null;
    is_milestone: boolean;
    is_custom: boolean;
    known_percent: number;
    planned_hours: number;
    logged_hours: number;
    planned_start_on: string | null;
    planned_end_on: string | null;
    progress: ProgressData;
};

export type PhaseData = {
    id: number;
    slug: string;
    title: string;
    description: string | null;
    month_from: number;
    month_to: number;
    progress: ProgressData;
    planned_end_on: string | null;
    modules: ModuleSummary[];
};

export type TaskSummary = {
    id: number;
    title: string;
    type: TaskType;
    type_label: string;
    difficulty: number;
    status: TaskStatus;
    status_label: string;
    estimated_hours: number;
    logged_hours: number;
    has_proof: boolean;
    is_custom: boolean;
};

export type Resource = { title: string; url: string };

export type ModuleDetail = ModuleSummary & {
    phase: { id: number; title: string };
    definition_of_done: string | null;
    definition_of_done_html: string | null;
    resources: Resource[];
    tasks: TaskSummary[];
};

export type TimeEntryData = {
    id: number;
    started_at: string;
    ended_at: string | null;
    minutes: number;
    note: string | null;
};

export type TaskDetail = TaskSummary & {
    description: string | null;
    description_html: string | null;
    notes: string | null;
    notes_html: string | null;
    proof_url: string | null;
    skip_reason: string | null;
    requires_proof: boolean;
    started_at: string | null;
    completed_at: string | null;
    module: { slug: string; code: string | null; title: string };
    time_entries: TimeEntryData[];
};

export type RunningTimer = {
    task_id: number;
    task_title: string;
    started_at: string;
};

export type LevelData = {
    number: number;
    title: string;
    xp: number;
    min_xp: number;
    next_min_xp: number | null;
    next_title: string | null;
    progress: number;
};

export type Celebration = { title: string; description: string };

export type TutorMessageData = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    html: string | null;
};

export type QuizQuestionData = {
    id: number;
    question: string;
    options: string[];
    answered_index: number | null;
    correct_index: number | null;
    explanation: string | null;
};

export type QuizData = {
    id: number;
    status: 'pending' | 'ready' | 'failed';
    error: string | null;
    created_at: string | null;
    questions: QuizQuestionData[];
};

export type ModuleAiData = {
    tutor: TutorMessageData[];
    quiz: QuizData | null;
    can_generate_quiz: boolean;
    notes_changed: boolean;
    min_notes_chars: number;
};
