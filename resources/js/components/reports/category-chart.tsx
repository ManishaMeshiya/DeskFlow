import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

type Props = {
    data: { name: string; total: number }[];
};

export default function CategoryChart({ data }: Props) {
    return (
        <div className="rounded-xl border p-4">
            <h2 className="mb-4 text-sm font-medium">
                Open tickets by category
            </h2>

            {data.length === 0 ? (
                <p className="flex h-60 items-center justify-center text-sm text-muted-foreground">
                    No tagged open tickets yet.
                </p>
            ) : (
                <div className="h-60">
                    <ResponsiveContainer width="100%" height="100%">
                        <BarChart
                            data={data}
                            layout="vertical"
                            margin={{ top: 0, right: 10, left: 10, bottom: 0 }}
                        >
                            <CartesianGrid
                                strokeDasharray="3 3"
                                className="stroke-border"
                                horizontal={false}
                            />
                            <XAxis
                                type="number"
                                allowDecimals={false}
                                tick={{ fontSize: 12 }}
                            />
                            <YAxis
                                type="category"
                                dataKey="name"
                                width={90}
                                tick={{ fontSize: 12 }}
                            />
                            <Tooltip
                                formatter={(value) => [value, 'Open tickets']}
                            />
                            <Bar
                                dataKey="total"
                                fill="var(--chart-2)"
                                radius={[0, 4, 4, 0]}
                            />
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            )}
        </div>
    );
}
