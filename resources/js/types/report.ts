export type CompanyStats = {
    open: number;
    unassigned: number;
    avg_first_response_minutes: number | null;
    by_category: { name: string; total: number }[];
    per_day: { date: string; total: number }[];
    generated_at: string;
};
