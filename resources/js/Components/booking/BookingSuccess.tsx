import { Button } from '@/Components/ui/button';
import { formatDate, formatTime } from '@/lib/format';
import { BookedSummary } from '@/types';
import { CalendarPlus, CircleCheck, Download } from 'lucide-react';

export default function BookingSuccess({ booked, onClose }: { booked: BookedSummary; onClose: () => void }) {
    return (
        <div className="mx-auto max-w-md py-4 text-center">
            <CircleCheck aria-hidden className="text-sage-700 mx-auto size-14" strokeWidth={1.5} />
            <h3 className="mt-4 text-3xl">{booked.confirmed ? 'You are booked' : 'Request received'}</h3>
            <p className="mt-2">{booked.confirmed ? 'Please arrive 10 minutes early.' : 'Your slot is held. The clinic will confirm it soon.'}</p>

            <dl className="my-6 divide-y rounded-lg border text-left">
                {[
                    ['Reference', booked.reference],
                    ['Date', formatDate(booked.date, 'EEEE, MMMM d, yyyy')],
                    ['Time', `${formatTime(booked.time)} to ${formatTime(booked.end)}`],
                    ['Service', booked.service ?? 'Consultation'],
                ].map(([label, value]) => (
                    <div key={label} className="flex justify-between gap-4 px-4 py-3">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="text-right font-medium">{value}</dd>
                    </div>
                ))}
            </dl>

            <div className="grid gap-2 sm:grid-cols-2">
                <Button variant="outline" asChild>
                    <a href={booked.googleUrl} target="_blank" rel="noopener noreferrer">
                        <CalendarPlus /> Google Calendar
                    </a>
                </Button>
                <Button variant="outline" asChild>
                    <a href={booked.icsUrl}>
                        <Download /> Other calendar (.ics)
                    </a>
                </Button>
            </div>
            <p className="mt-5 text-sm">
                {booked.emailed ? 'We are emailing you these details. ' : 'You did not give an email, so save this link. '}
                <a className="font-medium underline underline-offset-4" href={booked.manageUrl}>
                    View or cancel this booking
                </a>
            </p>
            <Button className="mt-6 w-full" onClick={onClose}>
                Done
            </Button>
        </div>
    );
}
