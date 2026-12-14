import { Panel, StatusBadge } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Textarea } from '@/Components/ui/textarea';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatTime, telHref } from '@/lib/format';
import { AdminBooking } from '@/types/admin';
import { Link, useForm } from '@inertiajs/react';

interface Props {
    patient: { id: number; name: string; phone: string; email: string | null; notes: string | null };
    bookings: AdminBooking[];
}

export default function PatientShow({ patient, bookings }: Props) {
    const form = useForm({ notes: patient.notes ?? '' });

    return (
        <AdminLayout title={patient.name}>
            <p className="mb-5 tabular-nums">
                <a className="inline-flex min-h-11 items-center underline" href={telHref(patient.phone)}>
                    {patient.phone}
                </a>
                {patient.email && ` · ${patient.email}`}
            </p>
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">
                <Panel title="Visits">
                    <ul className="divide-y">
                        {bookings.map((booking) => (
                            <li key={booking.id}>
                                <Link
                                    href={`/admin/bookings/${booking.id}`}
                                    className="flex flex-wrap items-center justify-between gap-2 py-3 hover:underline"
                                >
                                    <span>
                                        <span className="font-medium">
                                            {formatDate(booking.date, 'MMM d, yyyy')}, {formatTime(booking.time)}
                                        </span>
                                        <span className="text-muted-foreground block text-sm">{booking.service ?? 'Consultation'}</span>
                                    </span>
                                    <StatusBadge status={booking.status} />
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title="Notes">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.patch(`/admin/patients/${patient.id}`, { preserveScroll: true });
                        }}
                    >
                        <Field id="notes" label="Only clinic staff can see these" error={form.errors.notes}>
                            <Textarea
                                id="notes"
                                className="min-h-40"
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                            />
                        </Field>
                        <Button type="submit" className="mt-3" disabled={form.processing}>
                            Save notes
                        </Button>
                    </form>
                </Panel>
            </div>
        </AdminLayout>
    );
}
