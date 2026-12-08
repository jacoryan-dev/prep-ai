export type Shared = {
    auth: { user: { id: number; name: string; email: string; role: 'candidate' | 'admin' } | null };
    flashNotice: string | null;
};

export type Subject = { id: number; name: string };
export type Competition = { id: number; name: string; court: string; demo: boolean; notices: Notice[] };
export type Notice = {
    id: number; title: string; position: string; board: string; year: number;
    reference_minutes: number; reference_total: number; subjects: Subject[];
    competition: Competition; reference_papers: Paper[];
};
export type Paper = { id: number; title: string; source: string | null; notice: Notice; questions_count: number };
export type Option = { position: number; body: string };
export type Question = { id: number; position: number; subject: string; topic: string | null; statement: string; options: Option[] };
export type ReviewQuestion = Question & { correct: number; choice: number; explanation: string | null };
export type Simulation = {
    id: number; total: number; duration: number; competition: string;
    court: string; demo: boolean; notice: string; year: number; subjects: string[];
};
export type HistoryRow = Simulation & { date: string; percent: number | null };
export type Breakdown = { name: string; subject?: string; correct: number; wrong: number; blank: number; total: number };
export type Metrics = {
    correct: number; wrong: number; blank: number; score: number; max_score: number;
    percent: number; average_seconds: number; subjects: Breakdown[]; topics: Breakdown[];
};
