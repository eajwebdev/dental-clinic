import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { WEEKDAYS } from '@/types/admin';
import { useForm } from '@inertiajs/react';
import { Panel } from './ui';

export interface WeeklyRow {
    weekday: number;
    is_open: boolean;
    start: string | null;
    end: string | null;
    break_start: string | null;
    break_end: string | null;
}

interface Props {
    weekly: WeeklyRow[];
    options: (retry: () => void) => object;
}

const TIMES = [
    ['start', 'opens'],
    ['end', 'closes'],
    ['break_start', 'break starts'],
    ['break_end', 'break ends'],
] as const;

export default function WeeklyHoursForm({ weekly, options }: Props) {
    const form = useForm({ hours: weekly as object[] });
    const hours = form.data.hours as WeeklyRow[];
    const errors = Object.entries(form.errors)
        .filter(([key]) => key !== 'conflicts')
        .map(([, message]) => message);

    const set = (index: number, values: Partial<WeeklyRow>) =>
        form.setData(
            'hours',
            hours.map((row, i) => (i === index ? { ...row, ...values } : row)),
        );

    const save = (confirm = false) => {
        form.transform((data) => ({ ...data, confirm }) as never);
        form.put(
            '/admin/schedule/weekly',
            options(() => save(true)),
        );
    };

    return (
        <Panel title="Weekly hours" className="mt-5">
            <div className="divide-y">
                {hours.map((row, index) => (
                    <div key={row.weekday} className="grid grid-cols-2 items-end gap-3 py-3 md:grid-cols-[9rem_repeat(4,1fr)]">
                        <label className="col-span-2 flex min-h-11 items-center gap-3 font-medium md:col-span-1">
                            <Checkbox checked={row.is_open} onCheckedChange={(checked) => set(index, { is_open: checked === true })} />
                            {WEEKDAYS[row.weekday]}
                        </label>
                        {row.is_open ? (
                            TIMES.map(([key, label]) => (
                                <label key={key} className="text-muted-foreground text-xs first-letter:uppercase">
                                    <span className="sr-only">{WEEKDAYS[row.weekday]} </span>
                                    {label}
                                    <Input
                                        type="time"
                                        className="text-ink mt-1"
                                        value={row[key] ?? ''}
                                        onChange={(e) => set(index, { [key]: e.target.value || null })}
                                    />
                                </label>
                            ))
                        ) : (
                            <p className="text-muted-foreground col-span-2 self-center md:col-span-4">Closed</p>
                        )}
                    </div>
                ))}
            </div>
            {[...new Set(errors)].map((message) => (
                <InputError key={message} message={message} className="mt-2" />
            ))}
            <Button className="mt-4" disabled={form.processing} onClick={() => save()}>
                Save weekly hours
            </Button>
        </Panel>
    );
}
