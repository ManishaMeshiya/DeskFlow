import {
    CartesianGrid,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

type Props = {
    data: { date: string; total: number }[];
};

function shortDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
}

export default function PerDayChart({ data }: Props) {
    return (
        <div className="rounded-xl border p-4">
            <h2 className="mb-4 text-sm font-medium">
                New tickets, last 14 days
            </h2>

            <div className="h-60">
                <ResponsiveContainer width="100%" height="100%">
                    <LineChart
                        data={data}
                        margin={{ top: 5, right: 10, left: -20, bottom: 0 }}
                    >
                        <CartesianGrid
                            strokeDasharray="3 3"
                            className="stroke-border"
                            vertical={false}
                        />
                        <XAxis
                            dataKey="date"
                            tickFormatter={shortDate}
                            tick={{ fontSize: 12 }}
                            interval="preserveStartEnd"
                        />
                        <YAxis allowDecimals={false} tick={{ fontSize: 12 }} />
                        <Tooltip
                            labelFormatter={(label) =>
                                typeof label === 'string'
                                    ? shortDate(label)
                                    : label
                            }
                            formatter={(value) => [value, 'Tickets']}
                        />
                        <Line
                            type="monotone"
                            dataKey="total"
                            stroke="var(--chart-1)"
                            strokeWidth={2}
                            dot={false}
                        />
                    </LineChart>
                </ResponsiveContainer>
            </div>
        </div>
    );
}
