import AvailabilityCalendar from '@/Components/booking/AvailabilityCalendar';
import { BookingStart } from '@/Components/booking/BookingDialog';
import TimeSlotPicker from '@/Components/booking/TimeSlotPicker';
import { useAvailability } from '@/hooks/use-availability';
import { useEffect, useRef, useState } from 'react';

interface Props {
    today: string;
    /** Changes after a booking, so the numbers refresh. */
    refreshKey: number;
    onBook: (start: BookingStart) => void;
}

export default function ScheduleSection({ today, refreshKey, onBook }: Props) {
    const [month, setMonth] = useState(today.slice(0, 7));
    const [selected, setSelected] = useState<string | null>(null);
    const { days, failed, reload, findDay } = useAvailability(month);
    const panel = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (refreshKey > 0) reload();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [refreshKey]);

    const select = (date: string) => {
        setSelected(date);
        // Below the two-column layout the times sit under the calendar, so bring them into view.
        if (window.innerWidth < 1024) requestAnimationFrame(() => panel.current?.scrollIntoView({ block: 'nearest' }));
    };

    return (
        <section id="schedule" className="bg-sage-100 border-y py-16 sm:py-20">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <h2 className="text-4xl sm:text-5xl">Find an open day</h2>
                <p className="mt-3 max-w-xl">Choose a day to see its times. The calendar counts every booking, including Messenger and walk-ins.</p>
                <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="bg-cream min-w-0 rounded-2xl border p-3 sm:p-6">
                        <AvailabilityCalendar
                            month={month}
                            days={days}
                            failed={failed}
                            today={today}
                            selected={selected}
                            onMonthChange={setMonth}
                            onSelect={select}
                            onRetry={reload}
                        />
                    </div>
                    <div ref={panel} className="bg-paper scroll-mb-4 self-start rounded-2xl border p-5 sm:p-6 lg:sticky lg:top-24" aria-live="polite">
                        <TimeSlotPicker day={findDay(selected)} onSelect={(time) => selected && onBook({ date: selected, time })} />
                    </div>
                </div>
            </div>
        </section>
    );
}
