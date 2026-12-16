import AddBookingDialog from '@/Components/admin/AddBookingDialog';
import { Panel, StatusBadge } from '@/Components/admin/ui';
import { dayLabel, dayStyle, dayTypeLabel, doctorNames } from '@/Components/booking/day-status';
import { Button } from '@/Components/ui/button';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatPeso, formatTime, formatWhen } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminBooking, AdminDay } from '@/types/admin';
import { Link, router } from '@inertiajs/react';
import { Printer } from 'lucide-react';

interface Props {
    counts: { today: number; week: number; pending: number };
    salesToday: number | null;
    lowStock: { id: number; name: string; quantity: number; unit: string }[];
    clockedIn: { name: string; in: boolean; since: string }[];
    capacity: { booked: number; max: number };
    todayBookings: AdminBooking[];
    pendingBookings: AdminBooking[];
    nextDays: AdminDay[];
}

export default function Dashboard({ counts, salesToday, lowStock, clockedIn, capacity, todayBookings, pendingBookings, nextDays }: Props) {
    const today = nextDays[0];
    const percent = capacity.max ? Math.min(100, Math.round((capacity.booked / capacity.max) * 100)) : 0;
    const times = [...new Set(todayBookings.map((booking) => booking.time))];

    return (
        <AdminLayout
            title="Dashboard"
            actions={
                <>
                    <Button variant="outline" asChild>
                        <a href={`/admin/daily-schedule?date=${today.date}`} target="_blank" rel="noreferrer">
                            <Printer /> Print today
                        </a>
                    </Button>
                    <AddBookingDialog />
                </>
            }
        >
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">
                <Panel title={formatDate(today.date, 'EEEE, MMMM d')}>
                    <p className="font-medium tabular-nums">
                        {capacity.max ? `${capacity.booked} of ${capacity.max} booked` : 'Closed today'}
                        {today.doctors.length > 0 && <span className="text-muted-foreground font-normal"> · {doctorNames(today)} in</span>}
                    </p>
                    {capacity.max > 0 && (
                        <div
                            className="bg-sage-100 mt-2 h-3 overflow-hidden rounded-full border"
                            role="meter"
                            aria-label="Booked today"
                            aria-valuemin={0}
                            aria-valuemax={capacity.max}
                            aria-valuenow={capacity.booked}
                        >
                            <div className={cn('h-full', percent >= 100 ? 'bg-full' : 'bg-sage-700')} style={{ width: `${percent}%` }} />
                        </div>
                    )}

                    {todayBookings.length === 0 ? (
                        <p className="text-muted-foreground mt-6">No bookings today yet.</p>
                    ) : (
                        <ol className="mt-6 space-y-4">
                            {times.map((time) => (
                                <li key={time} className="grid grid-cols-[5rem_1fr] gap-3">
                                    <span className="pt-3 text-sm font-semibold tabular-nums">{formatTime(time)}</span>
                                    <ul className="space-y-2">
                                        {todayBookings
                                            .filter((booking) => booking.time === time)
                                            .map((booking) => (
                                                <li key={booking.id}>
                                                    <Link
                                                        href={`/admin/bookings/${booking.id}`}
                                                        className="hover:border-sage-700 flex min-h-11 flex-wrap items-center justify-between gap-2 rounded-lg border bg-white px-3 py-2"
                                                    >
                                                        <span>
                                                            <span className="font-medium">{booking.name}</span>
                                                            <span className="text-muted-foreground block text-sm">
                                                                {[booking.service ?? 'Consultation', booking.doctor].filter(Boolean).join(' · ')}
                                                            </span>
                                                        </span>
                                                        <StatusBadge status={booking.status} />
                                                    </Link>
                                                </li>
                                            ))}
                                    </ul>
                                </li>
                            ))}
                        </ol>
                    )}
                </Panel>

                <div className="space-y-5">
                    <dl className="bg-paper grid grid-cols-3 divide-x rounded-2xl border py-4 text-center">
                        {[
                            ['Today', counts.today],
                            ['This week', counts.week],
                            ['Pending', counts.pending],
                        ].map(([label, value]) => (
                            <div key={label} className="flex flex-col-reverse">
                                <dt className="text-sm">{label}</dt>
                                <dd className="text-3xl font-semibold tabular-nums">{value}</dd>
                            </div>
                        ))}
                    </dl>

                    {salesToday !== null && (
                        <Link
                            href="/admin/sales"
                            className="bg-paper hover:border-sage-700 flex items-center justify-between rounded-2xl border px-6 py-4"
                        >
                            <span className="font-medium">Sales today</span>
                            <span className="text-3xl font-semibold tabular-nums">{formatPeso(salesToday)}</span>
                        </Link>
                    )}

                    <Panel title="Waiting for you">
                        {pendingBookings.length === 0 ? (
                            <p className="text-muted-foreground">Nothing to confirm.</p>
                        ) : (
                            <ul className="divide-y">
                                {pendingBookings.map((booking) => (
                                    <li key={booking.id} className="flex items-center justify-between gap-3 py-2">
                                        <Link href={`/admin/bookings/${booking.id}`} className="min-w-0 hover:underline">
                                            <span className="block truncate font-medium">{booking.name}</span>
                                            <span className="text-muted-foreground block text-sm">{formatWhen(booking.date, booking.time)}</span>
                                        </Link>
                                        <Button
                                            size="sm"
                                            className="h-11"
                                            onClick={() =>
                                                router.patch(
                                                    `/admin/bookings/${booking.id}/status`,
                                                    { status: 'confirmed' },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Confirm
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel
                        title="Staff today"
                        action={
                            <Link href="/admin/clock" className="text-sm font-medium underline">
                                Time clock
                            </Link>
                        }
                    >
                        {clockedIn.length === 0 ? (
                            <p className="text-muted-foreground">Nobody has clocked in yet.</p>
                        ) : (
                            <ul className="divide-y">
                                {clockedIn.map((person) => (
                                    <li key={person.name} className="flex items-center justify-between gap-3 py-2 text-sm">
                                        <span className="font-medium">{person.name}</span>
                                        <span className="text-muted-foreground">{person.in ? `In since ${person.since}` : 'Clocked out'}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    {lowStock.length > 0 && (
                        <Panel
                            title="Running low"
                            action={
                                <Link href="/admin/inventory" className="text-sm font-medium underline">
                                    Inventory
                                </Link>
                            }
                        >
                            <ul className="divide-y">
                                {lowStock.map((item) => (
                                    <li key={item.id} className="flex items-center justify-between gap-3 py-2 text-sm">
                                        <span className="font-medium">{item.name}</span>
                                        <span className="font-semibold text-[#6f4c0b] tabular-nums">
                                            {item.quantity} {item.unit} left
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    )}

                    <Panel title="Next 7 days">
                        <ul className="divide-y">
                            {nextDays.map((day) => {
                                const { icon: Icon, iconClass } = dayStyle(day);
                                return (
                                    <li key={day.date}>
                                        <Link
                                            href={`/admin/calendar?view=day&date=${day.date}`}
                                            className="flex min-h-11 items-center justify-between gap-2 py-1.5 hover:underline"
                                        >
                                            <span className="font-medium">{formatDate(day.date)}</span>
                                            <span className="flex items-center gap-1.5 text-sm">
                                                <Icon aria-hidden className={cn('size-4', iconClass)} />
                                                {day.capacity ? `${day.booked}/${day.capacity}` : dayLabel(day)}
                                                {dayTypeLabel(day) && `, ${dayTypeLabel(day)?.toLowerCase()}`}
                                            </span>
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </Panel>
                </div>
            </div>
        </AdminLayout>
    );
}
