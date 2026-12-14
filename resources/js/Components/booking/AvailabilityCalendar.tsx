import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Day } from '@/types';
import { addDays, addMonths, endOfMonth, format, getDay, parseISO, startOfMonth } from 'date-fns';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { KeyboardEvent, useEffect, useRef, useState } from 'react';
import { LEGEND, dayLabel, dayShortLabel, dayStyle, dayTypeLabel, doctorNames } from './day-status';

const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MONTHS_AHEAD = 12;

interface Props {
    month: string;
    days?: Day[];
    failed: boolean;
    today: string;
    selected: string | null;
    compact?: boolean;
    onMonthChange: (month: string) => void;
    onSelect: (date: string) => void;
    onRetry: () => void;
}

const ymd = (date: Date) => format(date, 'yyyy-MM-dd');

export default function AvailabilityCalendar({ month, days, failed, today, selected, compact, onMonthChange, onSelect, onRetry }: Props) {
    const grid = useRef<HTMLDivElement>(null);
    const strip = useRef<HTMLDivElement>(null);
    const [focusDate, setFocusDate] = useState<string | null>(null);
    const moveFocus = useRef(false);

    const first = startOfMonth(parseISO(`${month}-01`));
    const lead = getDay(first);
    const currentMonth = today.slice(0, 7);
    const lastMonth = format(addMonths(parseISO(`${currentMonth}-01`), MONTHS_AHEAD), 'yyyy-MM');
    const active = [focusDate, selected, today].find((date) => date?.startsWith(month)) ?? `${month}-01`;

    const cells: (Day | null)[] = days ? [...Array<null>(lead).fill(null), ...days] : [];
    while (cells.length % 7) cells.push(null);
    const weeks = Array.from({ length: cells.length / 7 }, (_, i) => cells.slice(i * 7, i * 7 + 7));
    const activeWeek = weeks.findIndex((week) => week.some((day) => day?.date === active));

    useEffect(() => {
        if (moveFocus.current && days) {
            grid.current?.querySelector<HTMLButtonElement>(`[data-date="${active}"]`)?.focus();
            moveFocus.current = false;
        }
    }, [active, days]);

    // On phones, open the strip on the week that matters instead of the first of the month.
    useEffect(() => {
        const el = strip.current;
        if (el && activeWeek >= 0) el.scrollTo({ left: activeWeek * el.clientWidth });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [month, !!days]);

    const changeMonth = (step: number) => {
        const next = format(addMonths(first, step), 'yyyy-MM');
        if (next >= currentMonth && next <= lastMonth) onMonthChange(next);
    };

    const onKeyDown = (event: KeyboardEvent) => {
        const date = parseISO(active);
        const target = {
            ArrowLeft: addDays(date, -1),
            ArrowRight: addDays(date, 1),
            ArrowUp: addDays(date, -7),
            ArrowDown: addDays(date, 7),
            Home: addDays(date, -getDay(date)),
            End: addDays(date, 6 - getDay(date)),
            PageUp: addMonths(date, -1),
            PageDown: addMonths(date, 1),
        }[event.key];
        if (!target) return;
        event.preventDefault();
        const next = ymd(target);
        if (next < `${currentMonth}-01` || next > ymd(endOfMonth(parseISO(`${lastMonth}-01`)))) return;
        moveFocus.current = true;
        setFocusDate(next);
        if (!next.startsWith(month)) onMonthChange(next.slice(0, 7));
    };

    const slideWeek = (step: number) => {
        const el = strip.current;
        if (!el) return;
        const index = Math.round(el.scrollLeft / el.clientWidth) + step;
        if (index < 0) changeMonth(-1);
        else if (index >= weeks.length) changeMonth(1);
        else el.scrollTo({ left: index * el.clientWidth, behavior: 'smooth' });
    };

    const describe = (day: Day) =>
        [formatDate(day.date, 'EEEE, MMMM d'), dayLabel(day), dayTypeLabel(day), day.doctors.length ? `${doctorNames(day)} in` : null, day.note]
            .filter(Boolean)
            .join('. ');

    const renderDay = (day: Day, view: 'grid' | 'strip') => {
        const style = dayStyle(day);
        const Icon = style.icon;
        const inactive = day.status === 'past' || day.status === 'out_of_window';
        const roomy = view === 'grid';

        return (
            <button
                key={day.date}
                type="button"
                data-date={day.date}
                tabIndex={view === 'grid' && day.date !== active ? -1 : 0}
                aria-label={describe(day)}
                aria-pressed={day.date === selected}
                aria-current={day.date === today ? 'date' : undefined}
                onFocus={() => setFocusDate(day.date)}
                onClick={() => onSelect(day.date)}
                className={cn(
                    'focus-visible:ring-ring flex w-full flex-col rounded-lg border text-left transition-colors focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none',
                    style.cell,
                    roomy ? 'min-h-24 gap-1 p-2 lg:min-h-28 lg:p-3' : 'min-h-16 items-center justify-center gap-0.5 px-0.5 py-1.5 text-center',
                    inactive && 'text-muted-foreground',
                    day.date === selected && 'ring-sage-700 border-sage-700 ring-2',
                )}
            >
                <span className={cn('flex items-center', roomy && 'w-full justify-between')}>
                    <span
                        className={cn(
                            'text-base font-semibold tabular-nums',
                            day.date === today && 'bg-sage-900 text-cream flex size-7 items-center justify-center rounded-full',
                        )}
                    >
                        {Number(day.date.slice(8))}
                    </span>
                    {roomy && !inactive && <Icon aria-hidden className={cn('size-4', style.iconClass)} />}
                </span>
                {!roomy && !inactive && <Icon aria-hidden className={cn('size-3.5', style.iconClass)} />}
                {!inactive && (
                    <span className={cn('leading-tight font-medium', roomy ? 'text-xs' : 'text-[11px]')}>
                        {roomy ? dayLabel(day) : dayShortLabel(day)}
                    </span>
                )}
                {roomy && !inactive && day.status !== 'closed' && (
                    <span className="text-muted-foreground mt-auto hidden text-xs leading-tight lg:block">
                        {dayTypeLabel(day) ?? doctorNames(day)}
                        {dayTypeLabel(day) && `, ${doctorNames(day)}`}
                    </span>
                )}
                {roomy && day.status === 'closed' && day.note && (
                    <span className="text-muted-foreground hidden text-xs leading-tight lg:block">{day.note}</span>
                )}
            </button>
        );
    };

    return (
        <div>
            <div className="mb-4 flex items-center justify-between gap-2">
                <Button variant="outline" size="icon" aria-label="Previous month" disabled={month <= currentMonth} onClick={() => changeMonth(-1)}>
                    <ChevronLeft />
                </Button>
                <h3 className="text-2xl" aria-live="polite">
                    {format(first, 'MMMM yyyy')}
                </h3>
                <Button variant="outline" size="icon" aria-label="Next month" disabled={month >= lastMonth} onClick={() => changeMonth(1)}>
                    <ChevronRight />
                </Button>
            </div>

            {failed && !days ? (
                <div className="rounded-lg border p-8 text-center">
                    <p className="mb-4">The schedule did not load. Check your connection and try again.</p>
                    <Button variant="outline" onClick={onRetry}>
                        Try again
                    </Button>
                </div>
            ) : (
                <>
                    {!compact && (
                        <div className="hidden sm:block" ref={grid} onKeyDown={onKeyDown} role="group" aria-label="Choose a date">
                            <div className="text-muted-foreground mb-2 grid grid-cols-7 gap-1.5 text-center text-xs font-medium" aria-hidden>
                                {WEEKDAYS.map((name) => (
                                    <span key={name}>{name.slice(0, 3)}</span>
                                ))}
                            </div>
                            <div className="grid grid-cols-7 gap-1.5" aria-busy={!days}>
                                {days
                                    ? cells.map((day, i) => (day ? renderDay(day, 'grid') : <span key={i} />))
                                    : Array.from({ length: 35 }, (_, i) => <Skeleton key={i} className="h-24 lg:h-28" />)}
                            </div>
                        </div>
                    )}

                    <div className={cn(!compact && 'sm:hidden')}>
                        <div className="text-muted-foreground mb-1 grid grid-cols-7 gap-1 text-center text-xs font-medium" aria-hidden>
                            {WEEKDAYS.map((name) => (
                                <span key={name}>{name.slice(0, 3)}</span>
                            ))}
                        </div>
                        {days ? (
                            <div
                                ref={strip}
                                className="flex snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto"
                                role="group"
                                aria-label="Choose a date. Swipe for other weeks."
                            >
                                {weeks.map((week, i) => (
                                    <div key={i} className="grid w-full shrink-0 snap-start grid-cols-7 gap-1 p-0.5">
                                        {week.map((day, j) => (day ? renderDay(day, 'strip') : <span key={j} />))}
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <Skeleton className="h-18" />
                        )}
                        <div className="mt-2 flex items-center justify-between">
                            <Button variant="ghost" size="sm" className="h-11" onClick={() => slideWeek(-1)}>
                                <ChevronLeft /> Earlier
                            </Button>
                            <Button variant="ghost" size="sm" className="h-11" onClick={() => slideWeek(1)}>
                                Later <ChevronRight />
                            </Button>
                        </div>
                    </div>
                </>
            )}

            <ul className="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm" aria-label="Legend">
                {LEGEND.map(({ icon: Icon, iconClass, label }) => (
                    <li key={label} className="flex items-center gap-1.5">
                        <Icon aria-hidden className={cn('size-4', iconClass)} /> {label}
                    </li>
                ))}
            </ul>
        </div>
    );
}
