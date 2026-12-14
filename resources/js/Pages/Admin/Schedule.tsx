import SchedulePoster from '@/Components/admin/SchedulePoster';
import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import WeeklyHoursForm, { WeeklyRow } from '@/Components/admin/WeeklyHoursForm';
import { dayStyle, dayTypeLabel, doctorNames } from '@/Components/booking/day-status';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { DayType } from '@/types';
import { AdminDay, WEEKDAYS } from '@/types/admin';
import { router, useForm } from '@inertiajs/react';
import { addMonths, format, getDay, parseISO } from 'date-fns';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';

interface Override {
    date: string;
    type: DayType;
    start: string | null;
    end: string | null;
    max_bookings: number | null;
    note: string | null;
    doctor_ids: number[];
}

interface Props {
    month: string;
    today: string;
    days: AdminDay[];
    overrides: Override[];
    weekly: WeeklyRow[];
    doctors: { id: number; short_name: string }[];
    contact: { globe: string; smart: string };
}

const TYPES: [DayType, string][] = [
    ['regular', 'Regular hours'],
    ['closed', 'Closed'],
    ['morning_only', 'Morning only'],
    ['afternoon_only', 'Afternoon only'],
    ['custom_hours', 'Custom hours'],
];

const BLANK = { type: 'regular' as DayType, start: '08:00', end: '17:00', max_bookings: '', note: '', doctor_ids: [] as number[] };

export default function Schedule({ month, today, days, overrides, weekly, doctors, contact }: Props) {
    const [selected, setSelected] = useState<string[]>([]);
    const [conflicts, setConflicts] = useState<{ list: string[]; retry: () => void } | null>(null);
    const form = useForm(BLANK);
    const { data, setData } = form;
    const errors = form.errors as Partial<Record<string, string>>;
    const changed = new Set(overrides.map((override) => override.date));

    const toggle = (date: string) => {
        const next = selected.includes(date) ? selected.filter((item) => item !== date) : [...selected, date].sort();
        setSelected(next);
        // A single day loads its current settings. With several, the form applies to all of them.
        if (next.length === 1) {
            const current = overrides.find((override) => override.date === next[0]);
            form.clearErrors();
            setData(
                current
                    ? {
                          type: current.type,
                          start: current.start ?? '08:00',
                          end: current.end ?? '17:00',
                          max_bookings: current.max_bookings ? String(current.max_bookings) : '',
                          note: current.note ?? '',
                          doctor_ids: current.doctor_ids,
                      }
                    : BLANK,
            );
        }
    };

    /** The server refuses changes that strand bookings until staff have seen the list. */
    const options = (retry: () => void) => ({
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            setSelected([]);
            setConflicts(null);
        },
        onError: (failure: Record<string, string>) => setConflicts(failure.conflicts ? { list: failure.conflicts.split('\n'), retry } : null),
    });

    const save = (confirm = false) => {
        form.transform((current) => ({ ...current, max_bookings: current.max_bookings || null, dates: selected, confirm }) as never);
        form.post(
            '/admin/schedule/dates',
            options(() => save(true)),
        );
    };
    const reset = (confirm = false) => router.delete('/admin/schedule/dates', { data: { dates: selected, confirm }, ...options(() => reset(true)) });

    const changeMonth = (step: number) => {
        setSelected([]);
        router.get('/admin/schedule', { month: format(addMonths(parseISO(`${month}-01`), step), 'yyyy-MM') }, { preserveScroll: true });
    };

    return (
        <AdminLayout title="Schedule" actions={<SchedulePoster month={month} days={days} contact={contact} />}>
            <div className="grid items-start gap-5 xl:grid-cols-[1fr_22rem]">
                <Panel>
                    <div className="mb-3 flex items-center justify-between">
                        <Button variant="outline" size="icon" aria-label="Previous month" onClick={() => changeMonth(-1)}>
                            <ChevronLeft />
                        </Button>
                        <h2 className="text-2xl">{formatDate(`${month}-01`, 'MMMM yyyy')}</h2>
                        <Button variant="outline" size="icon" aria-label="Next month" onClick={() => changeMonth(1)}>
                            <ChevronRight />
                        </Button>
                    </div>
                    <p className="text-muted-foreground mb-4 text-sm">
                        Choose one or more days, then set their hours. Days with a dot have special settings.
                    </p>
                    <div className="mb-1 grid grid-cols-7 gap-1 text-center text-xs font-medium" aria-hidden>
                        {WEEKDAYS.map((name) => (
                            <span key={name}>{name.slice(0, 3)}</span>
                        ))}
                    </div>
                    <div className="grid grid-cols-7 gap-1 sm:gap-1.5">
                        {Array.from({ length: getDay(parseISO(`${month}-01`)) }, (_, i) => (
                            <span key={i} />
                        ))}
                        {days.map((day) => {
                            const { icon: Icon, iconClass } = dayStyle(day);
                            const isSelected = selected.includes(day.date);
                            const text = day.opens ? (dayTypeLabel(day) ?? 'Open') : 'Closed';
                            return (
                                <button
                                    key={day.date}
                                    type="button"
                                    disabled={day.date < today}
                                    aria-pressed={isSelected}
                                    aria-label={`${formatDate(day.date, 'EEEE, MMMM d')}. ${text}. ${day.booked} booked. ${day.note ?? ''}`}
                                    onClick={() => toggle(day.date)}
                                    className={cn(
                                        'focus-visible:ring-ring relative flex min-h-16 min-w-0 flex-col rounded-lg border p-1.5 text-left text-xs focus-visible:ring-2 focus-visible:outline-none disabled:opacity-45 sm:min-h-24 sm:p-2',
                                        day.opens ? 'bg-white' : 'bg-cream border-closed border-dashed',
                                        isSelected && 'border-sage-700 ring-sage-700 bg-sage-100 ring-2',
                                    )}
                                >
                                    <span className="text-base font-semibold tabular-nums">{Number(day.date.slice(8))}</span>
                                    {changed.has(day.date) && <span className="bg-gold absolute top-1 right-1 size-2 rounded-full" />}
                                    <span className="flex items-center gap-1 font-medium">
                                        <Icon aria-hidden className={cn('size-3.5 shrink-0', iconClass)} />
                                        <span className="hidden sm:inline">{text}</span>
                                    </span>
                                    <span className="text-muted-foreground hidden sm:block">{day.opens ? doctorNames(day) : day.note}</span>
                                    {day.capacity > 0 && (
                                        <span className="mt-auto tabular-nums">
                                            {day.booked}
                                            <span className="hidden sm:inline">/{day.capacity}</span>
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>
                </Panel>

                <Panel
                    title={selected.length === 1 ? formatDate(selected[0], 'EEE, MMMM d') : `${selected.length || 'No'} days chosen`}
                    className="xl:sticky xl:top-6"
                >
                    {selected.length === 0 ? (
                        <p className="text-muted-foreground">Choose days on the calendar to change them.</p>
                    ) : (
                        <form
                            className="grid gap-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                save();
                            }}
                        >
                            <Field id="type" label="Hours" error={errors.type}>
                                <NativeSelect id="type" value={data.type} onChange={(e) => setData('type', e.target.value as DayType)}>
                                    {TYPES.map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            {data.type === 'custom_hours' && (
                                <div className="grid grid-cols-2 gap-3">
                                    <Field id="start" label="Opens" error={errors.start}>
                                        <Input id="start" type="time" value={data.start} onChange={(e) => setData('start', e.target.value)} />
                                    </Field>
                                    <Field id="end" label="Closes" error={errors.end}>
                                        <Input id="end" type="time" value={data.end} onChange={(e) => setData('end', e.target.value)} />
                                    </Field>
                                </div>
                            )}
                            {data.type !== 'closed' && (
                                <>
                                    <fieldset>
                                        <legend className="text-sm font-medium">Doctors in</legend>
                                        {doctors.map((doctor) => (
                                            <label key={doctor.id} className="flex min-h-11 items-center gap-3">
                                                <Checkbox
                                                    checked={data.doctor_ids.includes(doctor.id)}
                                                    onCheckedChange={(checked) =>
                                                        setData(
                                                            'doctor_ids',
                                                            checked
                                                                ? [...data.doctor_ids, doctor.id]
                                                                : data.doctor_ids.filter((id) => id !== doctor.id),
                                                        )
                                                    }
                                                />
                                                {doctor.short_name}
                                            </label>
                                        ))}
                                        <p className="text-muted-foreground text-xs">Leave all unchecked to use their usual working days.</p>
                                    </fieldset>
                                    <Field id="max" label="Max bookings" hint="Blank uses the default" error={errors.max_bookings}>
                                        <Input
                                            id="max"
                                            type="number"
                                            min={1}
                                            max={500}
                                            value={data.max_bookings}
                                            onChange={(e) => setData('max_bookings', e.target.value)}
                                        />
                                    </Field>
                                </>
                            )}
                            <Field
                                id="note"
                                label={data.type === 'closed' ? 'Reason' : 'Note'}
                                hint="Patients see this on the calendar"
                                error={errors.note}
                            >
                                <Input id="note" maxLength={150} value={data.note} onChange={(e) => setData('note', e.target.value)} />
                            </Field>
                            <Button type="submit" disabled={form.processing}>
                                Save {selected.length === 1 ? 'day' : `${selected.length} days`}
                            </Button>
                            {selected.some((date) => changed.has(date)) && (
                                <Button type="button" variant="outline" onClick={() => reset()}>
                                    Remove special settings
                                </Button>
                            )}
                        </form>
                    )}
                </Panel>
            </div>

            <WeeklyHoursForm weekly={weekly} options={options} />

            <ConfirmDialog
                open={conflicts !== null}
                title="Some bookings no longer fit"
                confirmLabel="Save anyway"
                onConfirm={() => conflicts?.retry()}
                onClose={() => setConflicts(null)}
            >
                <p>These bookings stay as they are. Please call the patients to move or cancel them:</p>
                <ul className="mt-3 list-disc space-y-1 pl-5">
                    {conflicts?.list.map((item) => (
                        <li key={item}>{item}</li>
                    ))}
                </ul>
            </ConfirmDialog>
        </AdminLayout>
    );
}
