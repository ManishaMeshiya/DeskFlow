import { Deferred, Head, router } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import CategoryChart from '@/components/reports/category-chart';
import PerDayChart from '@/components/reports/per-day-chart';
import StatCard from '@/components/reports/stat-card';
import StatsSkeleton from '@/components/reports/stats-skeleton';
import { type BreadcrumbItem, type CompanyStats } from '@/types';

type Props = {
    stats?: CompanyStats; // undefined until the deferred request finishes
};

function formatMinutes(minutes: number | null): string {
    if (minutes === null) return '—';
    if (minutes < 60) return `${minutes} min`;
    return `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
}

function secondsAgo(iso: string): string {
    const seconds = Math.max(
        0,
        Math.floor((Date.now() - new Date(iso).getTime()) / 1000),
    );
    return seconds < 60
        ? `${seconds}s ago`
        : `${Math.floor(seconds / 60)} min ago`;
}

export default function ReportsIndex({ stats }: Props) {
    function refresh() {
        router.reload({ only: ['stats'] });
    }

    return (
        <>
            <Head title="Reports" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Reports</h1>
                        <p className="text-sm text-muted-foreground">
                            How your support team is doing
                        </p>
                    </div>

                    {stats && (
                        <button
                            type="button"
                            onClick={refresh}
                            className="inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground"
                        >
                            <RefreshCw className="size-3.5" />
                            Updated {secondsAgo(stats.generated_at)}
                        </button>
                    )}
                </div>

                <Deferred data="stats" fallback={<StatsSkeleton />}>
                    {stats && (
                        <>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <StatCard
                                    label="Open tickets"
                                    value={stats.open}
                                />
                                <StatCard
                                    label="Unassigned"
                                    value={stats.unassigned}
                                    highlight={stats.unassigned > 0}
                                />
                                <StatCard
                                    label="Avg. first response (30 days)"
                                    value={formatMinutes(
                                        stats.avg_first_response_minutes,
                                    )}
                                />
                            </div>

                            <div className="grid gap-4 lg:grid-cols-2">
                                <PerDayChart data={stats.per_day} />
                                <CategoryChart data={stats.by_category} />
                            </div>
                        </>
                    )}
                </Deferred>
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [
        { title: 'Reports', href: ReportController().url },
    ] satisfies BreadcrumbItem[],
};
