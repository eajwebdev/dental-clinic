import AddBookingDialog from '@/Components/admin/AddBookingDialog';
import { ConfirmDialog } from '@/Components/admin/ui';
import { dayStyle, dayTypeLabel } from '@/Components/booking/day-status';
import { Button } from '@/Components/ui/button';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatTime, formatWhen } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminBooking, AdminDay } from '@/types/admin';
import { Link, router } from '@inertiajs/react';
import { addDays, addMonths, format, parseISO } from 'date-fns';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { DragEvent, useState } from 'react';
import { toast } from 'sonner';

type View = 'day' | 'week' | 'month';

interface Props {
    view: View;
    date: string;
    today: string;
    days: AdminDay[];
    bookings: AdminBooking[];
}

interface Move {
    booking: AdminBooking;
    date: string;
    time: string;
    force: boolean;
}

export default function Calendar({ view, date, today, days, bookings }: Props) {
    const [pending, setPending] = useState<Move | null>(null);
    const [over, setOver] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const go = (nextView: View, nextDate: string) => router.get('/admin/calendar', { view: nextView, date: nextDate }, { preserveScroll: true });
    const step = (direction: number) => {
        const current = parseISO(date);
        const next = view === 'month' ? addMonths(current, direction) : addDays(current, view === 'week' ? 7 * direction : direction);
        go(view, format(next, 'yyyy-MM-dd'));
    };

    const move = ({ booking, date: toDate, time, force }: Move) => {
        setBusy(true);
        router.patch(
            `/admin/bookings/${booking.id}/reschedule`,
            { date: toDate, time, force },
            {
                preserveScroll: true,
                onSuccess: () => setPending(null),
                onError: (errors) => {
                    if (errors.can_force) {
                        setPending({ booking, date: toDate, time, force: true });
                    } else {
                        setPending(null);
                        toast.error(errors.booking ?? 'The booking was not moved.');
                    }
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const dropProps = (toDate: string, time?: string) => ({
        onDragOver: (event: DragEvent) => {
            event.preventDefault();
            setOver(`${toDate} ${time ?? ''}`);
        },
        onDragLeave: () => setOver(null),
        onDrop: (event: DragEvent) => {
            event.preventDefault();
            setOver(null);
            const booking = bookings.find((item) => item.id === Number(event.dataTransfer.getData('text/plain')));
            const toTime = time ?? booking?.time;
            if (!booking || !toTime || (booking.date === toDate && booking.time === toTime)) return;
            setPending({ booking, date: toDate, time: toTime, force: false });
        },
    });

    const chip = (booking: AdminBooking) => {
        const movable = booking.status === 'pending' || booking.status === 'confirmed';
        return (
            <Link
                key={booking.id}
                href={`/admin/bookings/${booking.id}`}
                draggable={movable}
                onDragStart={(event: DragEvent) => event.dataTransfer.setData('text/plain', String(booking.id))}
                className={cn(
                    'block truncate rounded-md border px-2 py-1.5 text-xs font-medium',
                    movable && 'cursor-grab',
                    booking.status === 'pending' ? 'border-limited border-dashed bg-[#fbf1dc]' : 'border-sage-300 bg-sage-100',
                    !movable && 'bg-white',
                )}
                title={`${formatTime(booking.time)} ${booking.name}, ${booking.service ?? 'Consultation'}${booking.status === 'pending' ? ' (pending)' : ''}`}
            >
                {view === 'month' && <span className="tabular-nums">{formatTime(booking.time).replace(':00', '')} </span>}
                {booking.name}
                {view !== 'month' && <span className="block truncate font-normal">{booking.service ?? 'Consultation'}</span>}
            </Link>
        );
    };

    // Includes booked times that are no longer on the schedule, so no booking is ever hidden.
    const times = [...new Set([...days.flatMap((day) => day.slots.map((slot) => slot.time)), ...bookings.map((booking) => booking.time)])].sort();
    const title =
        view === 'month'
            ? formatDate(date, 'MMMM yyyy')
            : view === 'day'
              ? formatDate(date, 'EEEE, MMMM d')
              : `${formatDate(days[0].date, 'MMM d')} to ${formatDate(days[days.length - 1].date, 'MMM d, yyyy')}`;

    const dayHeading = (day: AdminDay) => {
        const { icon: Icon, iconClass } = dayStyle(day);
        return (
            <Link href={`/admin/calendar?view=day&date=${day.date}`} className="block px-2 py-2 hover:underline">
                <span className={cn('block font-semibold', day.date === today && 'text-sage-700 underline underline-offset-4')}>
                    {formatDate(day.date, 'EEE d')}
                </span>
                <span className="flex items-center gap-1 text-xs font-normal">
                    <Icon aria-hidden className={cn('size-3.5 shrink-0', iconClass)} />
                    {day.capacity ? `${day.booked}/${day.capacity}` : 'Closed'}
                    {dayTypeLabel(day) && `, ${dayTypeLabel(day)?.toLowerCase()}`}
                </span>
            </Link>
        );
    };

    return (
        <AdminLayout title="Calendar" actions={<AddBookingDialog />}>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="icon" aria-label="Previous" onClick={() => step(-1)}>
                        <ChevronLeft />
                    </Button>
                    <Button variant="outline" size="icon" aria-label="Next" onClick={() => step(1)}>
                        <ChevronRight />
                    </Button>
                    <Button variant="outline" onClick={() => go(view, today)}>
                        Today
                    </Button>
                    <h2 className="ml-1 text-2xl">{title}</h2>
                </div>
                <div className="flex rounded-full border bg-white p-1" role="group" aria-label="View">
                    {(['day', 'week', 'month'] as const).map((name) => (
                        <button
                            key={name}
                            type="button"
                            aria-pressed={view === name}
                            onClick={() => go(name, date)}
                            className="aria-pressed:bg-sage-700 aria-pressed:text-cream min-h-11 rounded-full px-4 text-sm font-medium capitalize"
                        >
                            {name}
                        </button>
                    ))}
                </div>
            </div>
            <p className="text-muted-foreground mb-3 hidden text-sm lg:block">
                Drag a booking to move it. Dashed bookings are waiting to be confirmed.
            </p>

            <div className="bg-paper overflow-x-auto rounded-2xl border" tabIndex={0} role="region" aria-label={`Bookings, ${title}`}>
                {view === 'month' ? (
                    <div className="grid min-w-[52rem] grid-cols-7">
                        {days.map((day) => (
                            <div
                                key={day.date}
                                {...dropProps(day.date)}
                                className={cn(
                                    'min-h-28 min-w-0 border-r border-b p-1.5',
                                    !day.capacity && 'bg-cream',
                                    over === `${day.date} ` && 'bg-sage-300',
                                )}
                            >
                                {dayHeading(day)}
                                <div className="space-y-1">{bookings.filter((booking) => booking.date === day.date).map(chip)}</div>
                            </div>
                        ))}
                    </div>
                ) : times.length === 0 ? (
                    <p className="p-10 text-center">The clinic is closed.</p>
                ) : (
                    <table className={cn('w-full table-fixed border-collapse text-left text-sm', view === 'week' && 'min-w-[60rem]')}>
                        <thead>
                            <tr className="border-b">
                                <th scope="col" className="w-22 px-3 font-normal">
                                    <span className="sr-only">Time</span>
                                </th>
                                {days.map((day) => (
                                    <th key={day.date} scope="col" className="border-l align-top">
                                        {dayHeading(day)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {times.map((time) => (
                                <tr key={time} className="border-b last:border-0">
                                    <th scope="row" className="px-3 py-3 align-top text-xs font-semibold whitespace-nowrap tabular-nums">
                                        {formatTime(time)}
                                    </th>
                                    {days.map((day) => {
                                        const open = day.slots.some((slot) => slot.time === time);
                                        return (
                                            <td
                                                key={day.date}
                                                {...(open ? dropProps(day.date, time) : {})}
                                                data-slot-cell={`${day.date} ${time}`}
                                                className={cn(
                                                    'h-16 space-y-1 border-l p-1.5 align-top',
                                                    !open && 'bg-cream',
                                                    over === `${day.date} ${time}` && 'bg-sage-300',
                                                )}
                                            >
                                                {bookings.filter((booking) => booking.date === day.date && booking.time === time).map(chip)}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>

            <ConfirmDialog
                open={pending !== null}
                title={pending?.force ? 'That time is already full' : 'Move this booking?'}
                confirmLabel={pending?.force ? 'Move anyway' : 'Move booking'}
                busy={busy}
                onConfirm={() => pending && move(pending)}
                onClose={() => setPending(null)}
            >
                {pending && (
                    <p>
                        {pending.booking.name}: {formatWhen(pending.booking.date, pending.booking.time)} to{' '}
                        <strong>{formatWhen(pending.date, pending.time)}</strong>.
                        {pending.force ? ' This goes over your limit.' : pending.booking.email && ' The patient gets an email.'}
                    </p>
                )}
            </ConfirmDialog>
        </AdminLayout>
    );
}
