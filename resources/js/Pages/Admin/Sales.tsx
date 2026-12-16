import { Pagination, Panel } from '@/Components/admin/ui';
import { Button } from '@/Components/ui/button';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatPeso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminPayment, Paginated } from '@/types/admin';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';

interface Share {
    name: string;
    total: number;
    count: number;
}

interface Props {
    month: string;
    previous: string;
    next: string;
    today: string;
    totals: { today: number; week: number; month: number; expenses: number };
    days: { date: string; total: number }[];
    methods: Share[];
    services: Share[];
    payments: Paginated<AdminPayment & { bookingId: number; name: string; service: string }>;
}

function DailyChart({ days, today }: { days: Props['days']; today: string }) {
    const [active, setActive] = useState<string | null>(null);
    const max = Math.max(...days.map((day) => day.total), 1);
    const shown = days.find((day) => day.date === active) ?? days.find((day) => day.date === today) ?? days[0];

    return (
        <>
            <div aria-hidden>
                <p className="mb-3 text-sm">
                    {formatDate(shown.date, 'EEEE, MMMM d')}: <span className="font-semibold tabular-nums">{formatPeso(shown.total)}</span>
                </p>
                <div className="flex h-40 items-end gap-0.5 border-b" onMouseLeave={() => setActive(null)}>
                    {days.map((day) => (
                        <div key={day.date} className="flex h-full min-w-0 flex-1 items-end justify-center" onMouseEnter={() => setActive(day.date)}>
                            <div
                                className={cn('w-full max-w-6 rounded-t', day.date === shown.date ? 'bg-sage-900' : 'bg-sage-500')}
                                style={{ height: `${(day.total / max) * 100}%` }}
                            />
                        </div>
                    ))}
                </div>
                <div className="text-muted-foreground mt-1 flex gap-0.5 text-center text-xs tabular-nums">
                    {days.map((day, i) => (
                        <span key={day.date} className="min-w-0 flex-1">
                            {i % 5 === 0 ? i + 1 : ''}
                        </span>
                    ))}
                </div>
            </div>
            <table className="sr-only">
                <caption>Sales for each day</caption>
                <tbody>
                    {days
                        .filter((day) => day.total > 0)
                        .map((day) => (
                            <tr key={day.date}>
                                <th scope="row">{formatDate(day.date)}</th>
                                <td>{formatPeso(day.total)}</td>
                            </tr>
                        ))}
                </tbody>
            </table>
        </>
    );
}

function Shares({ title, rows }: { title: string; rows: Share[] }) {
    const max = Math.max(...rows.map((row) => row.total), 1);

    return (
        <Panel title={title}>
            {rows.length === 0 && <p className="text-muted-foreground">No payments yet.</p>}
            <ul className="space-y-3">
                {rows.map((row) => (
                    <li key={row.name} className="text-sm">
                        <span className="flex justify-between gap-3">
                            <span>
                                <span className="font-medium">{row.name}</span> <span className="text-muted-foreground">({row.count})</span>
                            </span>
                            <span className="font-semibold tabular-nums">{formatPeso(row.total)}</span>
                        </span>
                        <span aria-hidden className="bg-sage-100 mt-1 block h-2 rounded-full">
                            <span className="bg-sage-700 block h-full rounded-full" style={{ width: `${(row.total / max) * 100}%` }} />
                        </span>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

export default function Sales({ month, previous, next, today, totals, days, methods, services, payments }: Props) {
    const monthName = formatDate(`${month}-01`, 'MMMM yyyy');
    const figures: [string, number][] = [
        ['Today', totals.today],
        ['This week', totals.week],
        [monthName, totals.month],
    ];

    return (
        <AdminLayout
            title="Sales"
            actions={
                <div className="flex items-center gap-1">
                    <Button variant="outline" size="icon" className="size-11" asChild>
                        <Link href={`/admin/sales?month=${previous}`} aria-label="Previous month">
                            <ChevronLeft />
                        </Link>
                    </Button>
                    <span className="min-w-36 text-center font-medium">{monthName}</span>
                    <Button variant="outline" size="icon" className="size-11" asChild>
                        <Link href={`/admin/sales?month=${next}`} aria-label="Next month">
                            <ChevronRight />
                        </Link>
                    </Button>
                </div>
            }
        >
            <dl className="bg-paper mb-5 grid grid-cols-3 divide-x rounded-2xl border py-5 text-center">
                {figures.map(([label, value]) => (
                    <div key={label} className="flex flex-col-reverse justify-end gap-1 px-1">
                        <dt className="text-sm">{label}</dt>
                        <dd className="text-xl font-semibold tabular-nums sm:text-4xl">{formatPeso(value)}</dd>
                    </div>
                ))}
            </dl>

            <Link
                href={`/admin/expenses?month=${month}`}
                className="bg-paper hover:border-sage-700 mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-1 rounded-2xl border px-6 py-4"
            >
                <span className="font-medium">{monthName} after expenses</span>
                <span className="text-sm tabular-nums">
                    {formatPeso(totals.month)} sales − {formatPeso(totals.expenses)} expenses ={' '}
                    <span className={cn('text-2xl font-semibold', totals.month - totals.expenses < 0 && 'text-[#8a302d]')}>
                        {totals.month - totals.expenses < 0 ? '−' : ''}
                        {formatPeso(Math.abs(totals.month - totals.expenses))}
                    </span>
                </span>
            </Link>

            <div className="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">
                <div className="min-w-0 space-y-5">
                    <Panel title="Each day">
                        <DailyChart days={days} today={today} />
                    </Panel>
                    <Panel title="Payments">
                        {payments.data.length === 0 && <p>No payments in {monthName}. Record one from a booking.</p>}
                        <ul className="divide-y">
                            {payments.data.map((payment) => (
                                <li key={payment.id} className="flex items-center justify-between gap-3 py-3">
                                    <span className="min-w-0">
                                        <Link href={`/admin/bookings/${payment.bookingId}`} className="font-medium hover:underline">
                                            {payment.name}
                                        </Link>
                                        <span className="text-muted-foreground block text-sm">
                                            {payment.service} · {payment.at}
                                        </span>
                                    </span>
                                    <span className="text-right">
                                        <span className="block font-semibold tabular-nums">
                                            {payment.voided ? <s>{formatPeso(payment.amount)}</s> : formatPeso(payment.amount)}
                                        </span>
                                        <span className="text-muted-foreground block text-sm">{payment.voided ? 'Voided' : payment.method}</span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <Pagination page={payments} />
                    </Panel>
                </div>
                <div className="space-y-5">
                    <Shares title="By payment type" rows={methods} />
                    <Shares title="By service" rows={services} />
                </div>
            </div>
        </AdminLayout>
    );
}
