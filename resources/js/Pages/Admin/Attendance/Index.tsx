import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link, router, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useState } from 'react';

interface Punch {
    id: number;
    type: 'in' | 'out';
    time: string;
    method: 'face' | 'manual';
    match: number | null;
    distance: number | null;
    photo: string | null;
    note: string | null;
}

interface Row {
    date: string;
    employeeId: number;
    name: string;
    in: string | null;
    out: string | null;
    minutes: number;
    late: boolean;
    open: boolean;
    punches: Punch[];
}

interface Props {
    month: string;
    previous: string;
    next: string;
    employee: number | null;
    employees: { id: number; name: string; is_active: boolean }[];
    rows: Row[];
    summary: { employeeId: number; name: string; days: number; minutes: number; late: number; open: number }[];
    startTime: string;
    voided: number;
}

export const hours = (minutes: number) => (minutes ? `${Math.floor(minutes / 60)}h ${String(minutes % 60).padStart(2, '0')}m` : '—');

function AddTimeDialog({ employees, onClose }: { employees: Props['employees']; onClose: () => void }) {
    const form = useForm({ employee_id: employees[0]?.id ?? '', type: 'out', date: new Date().toLocaleDateString('en-CA'), time: '', note: '' });
    const { data, setData, errors } = form;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90dvh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl">
                <DialogTitle className="text-2xl">Add a time</DialogTitle>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/admin/attendance', { preserveScroll: true, onSuccess: onClose });
                    }}
                >
                    <Field id="employee_id" label="Employee" error={errors.employee_id}>
                        <NativeSelect id="employee_id" value={data.employee_id} onChange={(e) => setData('employee_id', Number(e.target.value))}>
                            {employees.map((employee) => (
                                <option key={employee.id} value={employee.id}>
                                    {employee.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <div className="grid grid-cols-3 gap-3">
                        <Field id="type" label="Type" error={errors.type}>
                            <NativeSelect id="type" value={data.type} onChange={(e) => setData('type', e.target.value)}>
                                <option value="in">In</option>
                                <option value="out">Out</option>
                            </NativeSelect>
                        </Field>
                        <Field id="date" label="Date" error={errors.date}>
                            <Input id="date" type="date" value={data.date} onChange={(e) => setData('date', e.target.value)} />
                        </Field>
                        <Field id="time" label="Time" error={errors.time}>
                            <Input id="time" type="time" value={data.time} onChange={(e) => setData('time', e.target.value)} />
                        </Field>
                    </div>
                    <Field id="note" label="Reason" hint='For example "Forgot to clock out"' error={errors.note}>
                        <Input id="note" maxLength={200} value={data.note} onChange={(e) => setData('note', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="outline" onClick={onClose}>
                            Go back
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Add time
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function PunchList({ punches, onVoid }: { punches: Punch[]; onVoid: (punch: Punch) => void }) {
    return (
        <ul className="grid gap-3 py-3 sm:grid-cols-2">
            {punches.map((punch) => (
                <li key={punch.id} className="flex gap-3 rounded-lg border bg-white p-2">
                    {punch.photo ? (
                        <a href={punch.photo} target="_blank" rel="noreferrer" className="shrink-0">
                            <img src={punch.photo} alt={`Photo at ${punch.time}`} loading="lazy" className="h-20 w-24 rounded object-cover" />
                        </a>
                    ) : (
                        <span className="bg-sage-100 text-sage-900 flex h-20 w-24 shrink-0 items-center justify-center rounded text-xs">Manual</span>
                    )}
                    <span className="min-w-0 flex-1 text-sm">
                        <span className="block font-semibold">
                            {punch.type === 'in' ? 'In' : 'Out'} · {punch.time}
                        </span>
                        {punch.match !== null && <span className="text-muted-foreground block">Face match {punch.match}%</span>}
                        {punch.distance !== null && (
                            <span className="text-muted-foreground block">{punch.distance.toLocaleString()} m from the clinic</span>
                        )}
                        {punch.note && <span className="text-muted-foreground block">{punch.note}</span>}
                        <button type="button" className="text-destructive mt-1 text-sm font-medium hover:underline" onClick={() => onVoid(punch)}>
                            Void
                        </button>
                    </span>
                </li>
            ))}
        </ul>
    );
}

export default function AttendanceIndex({ month, previous, next, employee, employees, rows, summary, startTime, voided }: Props) {
    const [adding, setAdding] = useState(false);
    const [voiding, setVoiding] = useState<Punch | null>(null);
    const monthName = formatDate(`${month}-01`, 'MMMM yyyy');
    const query = (params: Record<string, string | number | null>) =>
        '/admin/attendance?' +
        new URLSearchParams(
            Object.entries({ month, employee, ...params })
                .filter(([, value]) => value !== null && value !== '')
                .map(([key, value]) => [key, String(value)]),
        );

    return (
        <AdminLayout
            title="Attendance"
            actions={
                <>
                    <div className="flex items-center gap-1">
                        <Button variant="outline" size="icon" className="size-11" asChild>
                            <Link href={query({ month: previous })} aria-label="Previous month">
                                <ChevronLeft />
                            </Link>
                        </Button>
                        <span className="min-w-36 text-center font-medium">{monthName}</span>
                        <Button variant="outline" size="icon" className="size-11" asChild>
                            <Link href={query({ month: next })} aria-label="Next month">
                                <ChevronRight />
                            </Link>
                        </Button>
                    </div>
                    <NativeSelect
                        aria-label="Employee"
                        className="w-auto"
                        value={employee ?? ''}
                        onChange={(e) => router.get(query({ employee: e.target.value || null }), {}, { preserveScroll: true })}
                    >
                        <option value="">Everyone</option>
                        {employees.map((person) => (
                            <option key={person.id} value={person.id}>
                                {person.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <Button onClick={() => setAdding(true)} disabled={employees.length === 0}>
                        <Plus /> Add a time
                    </Button>
                </>
            }
        >
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_24rem]">
                <Panel title="Time sheet" className="min-w-0">
                    {rows.length === 0 && (
                        <p className="text-muted-foreground">
                            No clock-ins in {monthName}. Staff clock in on the{' '}
                            <Link href="/admin/clock" className="underline">
                                Time clock
                            </Link>{' '}
                            page.
                        </p>
                    )}
                    <ul className="divide-y">
                        {rows.map((row) => (
                            <li key={`${row.date}-${row.employeeId}`}>
                                <details className="group">
                                    <summary className="flex min-h-11 cursor-pointer list-none flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3">
                                        <span>
                                            <span className="font-medium">{row.name}</span>
                                            <span className="text-muted-foreground block text-sm">{formatDate(row.date, 'EEE, MMM d')}</span>
                                        </span>
                                        <span className="flex flex-wrap items-center gap-2 text-sm tabular-nums">
                                            {row.late && <Flag tone="warn">Late</Flag>}
                                            {row.open && <Flag tone="bad">No clock-out</Flag>}
                                            <span>
                                                {row.in ?? '—'} to {row.out ?? '—'}
                                            </span>
                                            <span className="w-20 text-right font-semibold">{hours(row.minutes)}</span>
                                        </span>
                                    </summary>
                                    <PunchList punches={row.punches} onVoid={setVoiding} />
                                </details>
                            </li>
                        ))}
                    </ul>
                    {voided > 0 && (
                        <p className="text-muted-foreground mt-3 text-sm">{voided} voided time(s) this month are kept on record but not counted.</p>
                    )}
                </Panel>

                <Panel title={monthName}>
                    {summary.length === 0 && <p className="text-muted-foreground">Nothing yet.</p>}
                    {summary.length > 0 && (
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-muted-foreground text-left">
                                    <th className="pb-2 font-medium">Name</th>
                                    <th className="pb-2 text-right font-medium">Days</th>
                                    <th className="pb-2 text-right font-medium">Hours</th>
                                    <th className="pb-2 text-right font-medium">Late</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {summary.map((person) => (
                                    <tr key={person.employeeId}>
                                        <td className="py-2 font-medium">{person.name}</td>
                                        <td className="py-2 text-right tabular-nums">{person.days}</td>
                                        <td className="py-2 text-right tabular-nums">{hours(person.minutes)}</td>
                                        <td className="py-2 text-right tabular-nums">{person.late}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                    <p className="text-muted-foreground mt-4 text-xs">
                        Late means after {formatTime(startTime)} plus the grace period. Change both in{' '}
                        <Link href="/admin/settings" className="underline">
                            Settings
                        </Link>
                        . Days without a clock-out count no hours until fixed.
                    </p>
                </Panel>
            </div>

            {adding && <AddTimeDialog employees={employees.filter((person) => person.is_active)} onClose={() => setAdding(false)} />}
            <ConfirmDialog
                open={voiding !== null}
                title="Void this time?"
                confirmLabel="Void time"
                destructive
                onConfirm={() =>
                    router.patch(`/admin/attendance/${voiding?.id}/void`, {}, { preserveScroll: true, onFinish: () => setVoiding(null) })
                }
                onClose={() => setVoiding(null)}
            >
                <p>It stops counting on the time sheet but stays on record.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}

function Flag({ tone, children }: { tone: 'warn' | 'bad'; children: string }) {
    return (
        <span
            className={cn(
                'rounded-full border px-2 py-0.5 text-xs font-semibold',
                tone === 'warn' ? 'border-limited bg-[#fbf1dc] text-[#6f4c0b]' : 'border-[#e0aaa7] bg-[#f8e7e5] text-[#8a302d]',
            )}
        >
            {children}
        </span>
    );
}
