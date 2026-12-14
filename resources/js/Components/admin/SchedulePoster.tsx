import { dayTypeLabel } from '@/Components/booking/day-status';
import Logo from '@/Components/Logo';
import { Button } from '@/Components/ui/button';
import { formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { AdminDay, WEEKDAYS } from '@/types/admin';
import { getDay, parseISO } from 'date-fns';
import { toPng } from 'html-to-image';
import { ImageDown } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';

interface Props {
    month: string;
    days: AdminDay[];
    contact: { globe: string; smart: string };
}

/** Draws the month off screen at 1080 x 1350, the portrait size Facebook shows uncropped. */
export default function SchedulePoster({ month, days, contact }: Props) {
    const poster = useRef<HTMLDivElement>(null);
    const [busy, setBusy] = useState(false);

    const download = async () => {
        if (!poster.current) return;
        setBusy(true);
        try {
            await document.fonts.ready;
            const link = document.createElement('a');
            link.href = await toPng(poster.current, { width: 1080, height: 1350, pixelRatio: 2, backgroundColor: '#f2f0e8' });
            link.download = `alipan-schedule-${month}.png`;
            link.click();
        } catch {
            toast.error('The image could not be created. Please try again.');
        } finally {
            setBusy(false);
        }
    };

    const hours = (day: AdminDay) => {
        if (!day.opens || !day.closes) return 'Closed';
        if (day.type === 'custom_hours') return `${formatTime(day.opens)} to ${formatTime(day.closes)}`;
        return dayTypeLabel(day) ?? 'Open';
    };

    return (
        <>
            <Button variant="outline" disabled={busy} onClick={download}>
                <ImageDown /> {busy ? 'Creating image' : 'Export month as image'}
            </Button>
            <div className="pointer-events-none fixed top-0 -left-[3000px]" aria-hidden>
                <div ref={poster} className="bg-cream text-ink flex h-[1350px] w-[1080px] flex-col p-10">
                    <div className="border-sage-300 flex h-full w-full flex-col items-center border-4 px-8 py-7">
                        <Logo variant="horizontal" size="lg" />
                        <p className="font-heading text-sage-900 mt-3 text-6xl font-semibold">{formatDate(`${month}-01`, 'MMMM yyyy')}</p>
                        <p className="font-script text-sage-700 text-4xl">Clinic schedule</p>
                        <div className="mt-5 grid w-full grid-cols-7 gap-1.5 text-center text-lg font-semibold">
                            {WEEKDAYS.map((name) => (
                                <span key={name}>{name.slice(0, 3)}</span>
                            ))}
                        </div>
                        <div className="mt-1.5 grid w-full flex-1 auto-rows-fr grid-cols-7 gap-1.5">
                            {Array.from({ length: getDay(parseISO(`${month}-01`)) }, (_, i) => (
                                <span key={i} />
                            ))}
                            {days.map((day) => (
                                <div
                                    key={day.date}
                                    className={cn(
                                        'border-sage-300 flex min-w-0 flex-col rounded-lg border p-2',
                                        day.opens ? 'bg-paper' : 'border-dashed',
                                    )}
                                >
                                    <span className="text-2xl leading-none font-semibold">{Number(day.date.slice(8))}</span>
                                    <span className={cn('mt-2 text-base leading-tight font-semibold', !day.opens && 'text-[#9c3936]')}>
                                        {hours(day)}
                                    </span>
                                    <span className="mt-1 text-sm leading-tight whitespace-pre-line">
                                        {day.opens ? day.doctors.map((doctor) => doctor.name).join('\n') : day.note}
                                    </span>
                                </div>
                            ))}
                        </div>
                        <p className="font-script text-sage-700 mt-5 text-4xl">Book your appointments now!</p>
                        <p className="mt-2 text-xl font-medium">
                            {contact.globe} (Globe) · {contact.smart} (Smart)
                        </p>
                    </div>
                </div>
            </div>
        </>
    );
}
