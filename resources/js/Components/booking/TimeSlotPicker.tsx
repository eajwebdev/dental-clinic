import { formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Day, Slot } from '@/types';
import { Stethoscope } from 'lucide-react';
import { dayLabel, dayStyle, dayTypeLabel, doctorNames } from './day-status';

const HELP: Partial<Record<Day['status'], string>> = {
    full: 'Every slot is taken. Please choose another day.',
    closed: 'The clinic is closed on this day.',
    past: 'There are no times left to book on this day.',
    out_of_window: 'Booking for this date opens closer to the day.',
};

interface Props {
    day?: Day;
    selected?: string | null;
    onSelect: (time: string) => void;
}

export default function TimeSlotPicker({ day, selected, onSelect }: Props) {
    if (!day) {
        return <p className="text-muted-foreground">Choose a day to see its open times.</p>;
    }

    const { icon: Icon, iconClass } = dayStyle(day);
    const groups: [string, Slot[]][] = [
        ['Morning', day.slots.filter((slot) => slot.time < '12:00')],
        ['Afternoon', day.slots.filter((slot) => slot.time >= '12:00')],
    ];
    const showSlots = ['available', 'limited', 'full'].includes(day.status);

    return (
        <div>
            <h3 className="text-2xl">{formatDate(day.date, 'EEEE, MMMM d')}</h3>
            <p className="mt-1 flex items-center gap-1.5 text-sm font-medium">
                <Icon aria-hidden className={cn('size-4', iconClass)} />
                {[dayLabel(day), dayTypeLabel(day)].filter(Boolean).join(' · ')}
            </p>
            {day.doctors.length > 0 && (
                <p className="text-muted-foreground mt-1 flex items-center gap-1.5 text-sm">
                    <Stethoscope aria-hidden className="size-4" /> {doctorNames(day)} in
                </p>
            )}
            {day.note && <p className="mt-1 text-sm">{day.note}</p>}
            {HELP[day.status] && <p className="mt-4">{HELP[day.status]}</p>}

            {showSlots &&
                groups.map(
                    ([name, slots]) =>
                        slots.length > 0 && (
                            <fieldset key={name} className="mt-5">
                                <legend className="mb-2 text-sm font-medium">{name}</legend>
                                <div className="grid grid-cols-2 gap-2">
                                    {slots.map((slot) => {
                                        const note = slot.bookable
                                            ? `${slot.remaining} ${slot.remaining === 1 ? 'spot' : 'spots'} left`
                                            : slot.remaining === 0
                                              ? 'Full'
                                              : 'Too soon to book';
                                        return (
                                            <button
                                                key={slot.time}
                                                type="button"
                                                disabled={!slot.bookable}
                                                aria-pressed={slot.time === selected}
                                                onClick={() => onSelect(slot.time)}
                                                className={cn(
                                                    'focus-visible:ring-ring min-h-14 rounded-lg border px-3 py-2 text-left transition-colors focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none',
                                                    slot.bookable
                                                        ? 'border-sage-500 hover:border-sage-700 hover:bg-sage-100 bg-white'
                                                        : 'text-muted-foreground cursor-not-allowed border-dashed bg-transparent',
                                                    slot.time === selected && 'bg-sage-700 hover:bg-sage-700 text-cream border-sage-700',
                                                )}
                                            >
                                                <span className={cn('block font-semibold tabular-nums', !slot.bookable && 'line-through')}>
                                                    {formatTime(slot.time)}
                                                </span>
                                                <span className="block text-xs">{note}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </fieldset>
                        ),
                )}
        </div>
    );
}
