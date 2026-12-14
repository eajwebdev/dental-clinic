import InputError from '@/Components/input-error';
import SiteFooter from '@/Components/public/SiteFooter';
import SiteHeader from '@/Components/public/SiteHeader';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { formatDate, formatTime, telHref } from '@/lib/format';
import { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { CalendarPlus, Download } from 'lucide-react';
import { useState } from 'react';

interface Props {
    booking: {
        reference: string;
        date: string;
        time: string;
        end: string;
        status: string;
        statusLabel: string;
        name: string;
        service: string | null;
        doctor: string | null;
    };
    canCancel: boolean;
    cutoffHours: number;
    cancelUrl: string;
    icsUrl: string;
    googleUrl: string;
    clinic: { phone_globe: string; phone_smart: string; address: string };
}

export default function ManageBooking({ booking, canCancel, cutoffHours, cancelUrl, icsUrl, googleUrl, clinic }: Props) {
    const { flash, errors } = usePage<SharedData & { errors: Record<string, string> }>().props;
    const [asking, setAsking] = useState(false);
    const form = useForm({ reason: '' });
    const active = booking.status === 'pending' || booking.status === 'confirmed';
    const phones = [clinic.phone_globe, clinic.phone_smart].filter(Boolean);
    const rows = [
        ['Status', booking.statusLabel],
        ['Reference', booking.reference],
        ['Date', formatDate(booking.date, 'EEEE, MMMM d, yyyy')],
        ['Time', `${formatTime(booking.time)} to ${formatTime(booking.end)}`],
        ['Patient', booking.name],
        ['Service', booking.service ?? 'Consultation'],
        ...(booking.doctor ? [['Doctor', booking.doctor]] : []),
    ];

    return (
        <div className="flex min-h-svh flex-col">
            <Head title="Your booking" />
            <SiteHeader />
            <main className="mx-auto w-full max-w-xl flex-1 px-4 py-12">
                {flash.success && (
                    <p role="status" className="bg-sage-100 mb-6 rounded-lg border p-4 font-medium">
                        {flash.success}
                    </p>
                )}
                <InputError message={errors.booking} className="mb-6 font-medium" />
                <h1 className="text-4xl">Your booking</h1>
                <dl className="bg-paper mt-6 divide-y rounded-2xl border">
                    {rows.map(([label, value]) => (
                        <div key={label} className="flex justify-between gap-4 px-5 py-3.5">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="text-right font-medium">{value}</dd>
                        </div>
                    ))}
                </dl>

                {active ? (
                    <>
                        <div className="mt-6 grid gap-2 sm:grid-cols-2">
                            <Button variant="outline" asChild>
                                <a href={googleUrl} target="_blank" rel="noopener noreferrer">
                                    <CalendarPlus /> Google Calendar
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a href={icsUrl}>
                                    <Download /> Other calendar (.ics)
                                </a>
                            </Button>
                        </div>
                        {canCancel && (
                            <Button variant="link" className="text-destructive mt-4 w-full" onClick={() => setAsking(true)}>
                                Cancel this booking
                            </Button>
                        )}
                        <p className="mt-4 text-sm">
                            {canCancel
                                ? `You can cancel here up to ${cutoffHours} hours before your visit. To move it to another time, please call `
                                : 'It is too late to cancel online. To change this booking, please call '}
                            {phones.map((phone, i) => (
                                <span key={phone}>
                                    {i > 0 && ' or '}
                                    <a className="font-medium underline" href={telHref(phone)}>
                                        {phone}
                                    </a>
                                </span>
                            ))}
                            .
                        </p>
                    </>
                ) : (
                    <Button className="mt-6" asChild>
                        <a href="/#schedule">Book a new appointment</a>
                    </Button>
                )}
            </main>
            <SiteFooter address={clinic.address} phones={phones} />

            <Dialog open={asking} onOpenChange={setAsking}>
                <DialogContent className="w-[calc(100%-2rem)] rounded-2xl">
                    <DialogTitle className="text-2xl">Cancel this booking?</DialogTitle>
                    <DialogDescription>Your slot opens up for someone else right away. This cannot be undone.</DialogDescription>
                    <div className="grid gap-1.5">
                        <Label htmlFor="reason">Reason (optional)</Label>
                        <Input id="reason" maxLength={200} value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} />
                    </div>
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button variant="outline" onClick={() => setAsking(false)}>
                            Keep booking
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={form.processing}
                            onClick={() => form.post(cancelUrl, { onFinish: () => setAsking(false) })}
                        >
                            Cancel booking
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
