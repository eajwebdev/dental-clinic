import { activityText } from '@/Components/admin/ActivityText';
import PaymentPanel, { BookingPayment } from '@/Components/admin/PaymentPanel';
import SlotFields from '@/Components/admin/SlotFields';
import { ConfirmDialog, Panel, StatusBadge } from '@/Components/admin/ui';
import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatTime, telHref } from '@/lib/format';
import { AdminBooking, LogEntry, SOURCE_LABELS } from '@/types/admin';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
import { useState } from 'react';

interface Props {
    booking: AdminBooking;
    activity: LogEntry[];
    payments: BookingPayment[];
    paymentMethods: { value: string; label: string }[];
}

export default function BookingShow({ booking, activity, payments, paymentMethods }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [asking, setAsking] = useState<'cancel' | null>(null);
    const [reason, setReason] = useState('');
    const move = useForm({ date: booking.date, time: booking.time, doctor_id: booking.doctorId });
    const notes = useForm({ admin_notes: booking.adminNotes ?? '' });
    const moveErrors = move.errors as Partial<Record<string, string>>;
    const active = booking.status === 'pending' || booking.status === 'confirmed';
    const visited = booking.status === 'completed' || booking.status === 'no_show';

    const setStatus = (status: string) =>
        router.patch(`/admin/bookings/${booking.id}/status`, { status, reason }, { preserveScroll: true, onFinish: () => setAsking(null) });

    const reschedule = (force: boolean) => {
        move.transform((data) => ({ ...data, force }));
        move.patch(`/admin/bookings/${booking.id}/reschedule`, { preserveScroll: true });
    };

    const rows: [string, React.ReactNode][] = [
        ['Date', formatDate(booking.date, 'EEEE, MMMM d, yyyy')],
        ['Time', `${formatTime(booking.time)} to ${formatTime(booking.end)}`],
        ['Service', booking.service ?? 'Not sure / Consultation'],
        ['Doctor', booking.doctor ?? 'No preference'],
        [
            'Patient',
            booking.patientId ? (
                <Link className="underline" href={`/admin/patients/${booking.patientId}`}>
                    {booking.name}
                </Link>
            ) : (
                booking.name
            ),
        ],
        [
            'Mobile',
            <a key="phone" className="-my-2.5 inline-flex min-h-11 items-center tabular-nums underline" href={telHref(booking.phone)}>
                {booking.phone}
            </a>,
        ],
        ['Email', booking.email ?? 'None given'],
        ['Visit', booking.isNew ? 'New patient' : 'Returning patient'],
        ['Source', SOURCE_LABELS[booking.source]],
        ...(booking.notes ? [['Concern', booking.notes] as [string, React.ReactNode]] : []),
        ...(booking.cancelledReason ? [['Cancelled because', booking.cancelledReason] as [string, React.ReactNode]] : []),
    ];

    return (
        <AdminLayout
            title={booking.name}
            actions={
                <Button variant="outline" asChild>
                    <a href={`/admin/bookings/${booking.id}/slip`} target="_blank" rel="noreferrer">
                        <FileText /> Booking slip
                    </a>
                </Button>
            }
        >
            <Link href="/admin/bookings" className="mb-4 inline-flex min-h-11 items-center gap-2 text-sm hover:underline">
                <ArrowLeft aria-hidden className="size-4" /> All bookings
            </Link>
            <InputError message={errors.booking} className="mb-4 font-medium" />
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">
                <div className="space-y-5">
                    <Panel title={booking.reference} action={<StatusBadge status={booking.status} />}>
                        <dl className="divide-y">
                            {rows.map(([label, value]) => (
                                <div key={label} className="grid grid-cols-[8rem_1fr] gap-3 py-2.5">
                                    <dt className="text-muted-foreground text-sm">{label}</dt>
                                    <dd className="font-medium break-words">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        <div className="mt-5 flex flex-wrap gap-2">
                            {booking.status === 'pending' && <Button onClick={() => setStatus('confirmed')}>Confirm</Button>}
                            {active && (
                                <>
                                    <Button variant="outline" onClick={() => setStatus('completed')}>
                                        Mark completed
                                    </Button>
                                    <Button variant="outline" onClick={() => setStatus('no_show')}>
                                        Mark no-show
                                    </Button>
                                    <Button variant="link" className="text-destructive" onClick={() => setAsking('cancel')}>
                                        Cancel booking
                                    </Button>
                                </>
                            )}
                            {visited && (
                                <Button variant="outline" onClick={() => setStatus('confirmed')}>
                                    Undo, back to confirmed
                                </Button>
                            )}
                        </div>
                    </Panel>

                    {active && (
                        <Panel title="Reschedule">
                            <SlotFields
                                date={move.data.date}
                                time={move.data.time}
                                doctorId={move.data.doctor_id}
                                errors={moveErrors}
                                onChange={(values) => move.setData(values)}
                            />
                            {moveErrors.can_force && (
                                <div role="alert" className="border-limited mt-4 rounded-lg border bg-[#fbf1dc] p-4">
                                    <p className="font-medium">That day or time is already full.</p>
                                    <Button variant="outline" className="mt-3" disabled={move.processing} onClick={() => reschedule(true)}>
                                        Move anyway
                                    </Button>
                                </div>
                            )}
                            <Button className="mt-4" disabled={move.processing || !move.data.time || !move.isDirty} onClick={() => reschedule(false)}>
                                Move booking
                            </Button>
                        </Panel>
                    )}
                </div>

                <div className="space-y-5">
                    <PaymentPanel booking={booking} payments={payments} methods={paymentMethods} />
                    <Panel title="Staff notes">
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                notes.patch(`/admin/bookings/${booking.id}/notes`, { preserveScroll: true });
                            }}
                        >
                            <Label htmlFor="admin_notes" className="sr-only">
                                Staff notes
                            </Label>
                            <Textarea
                                id="admin_notes"
                                maxLength={1000}
                                value={notes.data.admin_notes}
                                onChange={(e) => notes.setData('admin_notes', e.target.value)}
                            />
                            <Button type="submit" variant="outline" className="mt-3" disabled={notes.processing}>
                                Save notes
                            </Button>
                        </form>
                    </Panel>
                    <Panel title="History">
                        <ol className="space-y-3 text-sm">
                            {activity.map((entry) => (
                                <li key={entry.id}>
                                    <p className="font-medium">{activityText(entry)}</p>
                                    <p className="text-muted-foreground">
                                        {entry.by}, {entry.at}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    </Panel>
                </div>
            </div>

            <ConfirmDialog
                open={asking === 'cancel'}
                title="Cancel this booking?"
                confirmLabel="Cancel booking"
                destructive
                onConfirm={() => setStatus('cancelled')}
                onClose={() => setAsking(null)}
            >
                <p>The spot opens up right away{booking.email ? ', and the patient gets an email with your reason.' : '.'} This cannot be undone.</p>
                <Label htmlFor="cancel-reason" className="mt-4 mb-1.5 block">
                    Reason
                </Label>
                <Input id="cancel-reason" maxLength={200} value={reason} onChange={(e) => setReason(e.target.value)} />
            </ConfirmDialog>
        </AdminLayout>
    );
}
