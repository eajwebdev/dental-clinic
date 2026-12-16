import { Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { currentPosition } from '@/lib/face';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, LocateFixed } from 'lucide-react';
import { useState } from 'react';

type SettingsData = Record<(typeof LIMITS)[number][0], number> &
    Record<(typeof INFO)[number][0], string> & {
        booking_mode: string;
        messenger_page: string;
        require_confirmation: boolean;
        attendance_require_location: boolean;
        attendance_latitude: number | string;
        attendance_longitude: number | string;
        attendance_radius_meters: number;
        attendance_face_threshold: number;
        attendance_start_time: string;
        attendance_grace_minutes: number;
    };

const STRICTNESS = [
    { value: 0.45, label: 'Strict: fewer mix-ups, may ask to scan again' },
    { value: 0.5, label: 'Normal (recommended)' },
    { value: 0.55, label: 'Relaxed: for poor light or older cameras' },
];

const MODES = [
    { value: 'online', label: 'Online', hint: 'Patients book on the website.' },
    { value: 'messenger', label: 'Messenger', hint: 'Book Now opens Messenger. You add each booking here.' },
    { value: 'both', label: 'Both', hint: 'Patients choose either one.' },
];

const LIMITS = [
    ['default_daily_max', 'Max bookings per day', ''],
    ['slot_capacity', 'Max patients per slot', ''],
    ['slot_minutes', 'Slot length (minutes)', 'Existing bookings keep their times'],
    ['booking_window_days', 'Days ahead patients can book', ''],
    ['lead_time_minutes', 'Shortest notice (minutes)', '120 means 2 hours before'],
    ['low_slots_threshold', 'Show "Few slots left" at', ''],
    ['cancellation_cutoff_hours', 'Online cancelling closes (hours before)', ''],
] as const;

const INFO = [
    ['clinic_name', 'Clinic name', 'text', ''],
    ['tagline', 'Tagline', 'text', ''],
    ['phone_globe', 'Globe number', 'tel', ''],
    ['phone_smart', 'Smart number', 'tel', ''],
    ['email', 'Public email', 'email', ''],
    ['notification_email', 'Send new bookings to', 'email', 'Blank turns these emails off'],
    ['address', 'Address', 'text', ''],
    ['facebook_url', 'Facebook page link', 'url', ''],
    ['map_embed_url', 'Google Maps embed link', 'url', 'In Maps: Share, then Embed a map'],
    ['banner_text', 'Announcement banner', 'text', 'Blank hides it'],
] as const;

export default function Settings({ settings }: { settings: SettingsData }) {
    const form = useForm<SettingsData>(settings);
    const { data, setData } = form;
    const errors = form.errors as Partial<Record<string, string>>;
    const set = (key: keyof SettingsData, value: string | number | boolean) => setData((current) => ({ ...current, [key]: value }));
    const [locating, setLocating] = useState(false);
    const [locationNote, setLocationNote] = useState<string | null>(null);

    const useHere = async () => {
        setLocating(true);
        setLocationNote(null);
        try {
            const here = await currentPosition();
            setData((current) => ({
                ...current,
                attendance_latitude: Number(here.latitude.toFixed(6)),
                attendance_longitude: Number(here.longitude.toFixed(6)),
            }));
            setLocationNote(`Found, accurate to about ${Math.round(here.accuracy)} m. Save to keep it.`);
        } catch (error) {
            setLocationNote(error instanceof Error ? error.message : 'Could not find the location.');
        } finally {
            setLocating(false);
        }
    };

    return (
        <AdminLayout title="Settings">
            <form
                className="grid max-w-4xl gap-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put('/admin/settings', { preserveScroll: true });
                }}
            >
                <Panel title="How patients book">
                    <fieldset className="grid gap-2 sm:grid-cols-3">
                        <legend className="sr-only">Booking mode</legend>
                        {MODES.map((mode) => (
                            <label
                                key={mode.value}
                                className={cn(
                                    'has-focus-visible:ring-ring cursor-pointer rounded-lg border bg-white p-4 has-focus-visible:ring-2',
                                    data.booking_mode === mode.value && 'border-sage-700 bg-sage-100',
                                )}
                            >
                                <span className="flex items-center gap-2 font-semibold">
                                    <input
                                        type="radio"
                                        name="booking_mode"
                                        className="accent-sage-700 size-4"
                                        checked={data.booking_mode === mode.value}
                                        onChange={() => set('booking_mode', mode.value)}
                                    />
                                    {mode.label}
                                </span>
                                <span className="mt-1 block text-sm">{mode.hint}</span>
                            </label>
                        ))}
                    </fieldset>
                    <div className="mt-5 grid gap-5 sm:grid-cols-2">
                        <Field id="messenger_page" label="Messenger page name" hint="The name after facebook.com/" error={errors.messenger_page}>
                            <Input id="messenger_page" value={data.messenger_page} onChange={(e) => set('messenger_page', e.target.value)} />
                        </Field>
                        <label className="flex min-h-11 items-start gap-3 sm:pt-6">
                            <Checkbox
                                className="mt-0.5"
                                checked={data.require_confirmation}
                                onCheckedChange={(checked) => set('require_confirmation', checked === true)}
                            />
                            <span>
                                I confirm each online booking myself
                                <span className="text-muted-foreground block text-sm">When off, online bookings are confirmed right away.</span>
                            </span>
                        </label>
                    </div>
                </Panel>

                <Panel title="Limits">
                    <div className="grid gap-5 sm:grid-cols-2">
                        {LIMITS.map(([key, label, hint]) => (
                            <Field key={key} id={key} label={label} hint={hint} error={errors[key]}>
                                <Input id={key} type="number" min={0} value={data[key]} onChange={(e) => set(key, Number(e.target.value))} />
                            </Field>
                        ))}
                    </div>
                </Panel>

                <Panel title="Clinic information">
                    <div className="grid gap-5 sm:grid-cols-2">
                        {INFO.map(([key, label, type, hint]) => (
                            <Field key={key} id={key} label={label} hint={hint} error={errors[key]}>
                                <Input id={key} type={type} value={data[key]} onChange={(e) => set(key, e.target.value)} />
                            </Field>
                        ))}
                    </div>
                </Panel>

                <Panel title="Attendance">
                    <label className="flex min-h-11 items-start gap-3">
                        <Checkbox
                            className="mt-0.5"
                            checked={data.attendance_require_location}
                            onCheckedChange={(checked) => set('attendance_require_location', checked === true)}
                        />
                        <span>
                            Staff must be at the clinic to clock in
                            <span className="text-muted-foreground block text-sm">
                                The time clock asks for the device's location and refuses scans from farther than the distance below.
                            </span>
                        </span>
                    </label>
                    <div className="mt-5 grid gap-5 sm:grid-cols-3">
                        <Field id="attendance_latitude" label="Clinic latitude" error={errors.attendance_latitude}>
                            <Input
                                id="attendance_latitude"
                                inputMode="decimal"
                                value={data.attendance_latitude}
                                onChange={(e) => set('attendance_latitude', e.target.value)}
                            />
                        </Field>
                        <Field id="attendance_longitude" label="Clinic longitude" error={errors.attendance_longitude}>
                            <Input
                                id="attendance_longitude"
                                inputMode="decimal"
                                value={data.attendance_longitude}
                                onChange={(e) => set('attendance_longitude', e.target.value)}
                            />
                        </Field>
                        <Field id="attendance_radius_meters" label="Allowed distance (metres)" error={errors.attendance_radius_meters}>
                            <Input
                                id="attendance_radius_meters"
                                type="number"
                                min={20}
                                value={data.attendance_radius_meters}
                                onChange={(e) => set('attendance_radius_meters', Number(e.target.value))}
                            />
                        </Field>
                    </div>
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                        <Button type="button" variant="outline" onClick={useHere} disabled={locating}>
                            {locating ? <LoaderCircle className="animate-spin" /> : <LocateFixed />} Use this device's location
                        </Button>
                        <p aria-live="polite" className="text-muted-foreground text-sm">
                            {locationNote ?? 'Do this while at the clinic. Phone GPS is usually within 10 to 50 m.'}
                        </p>
                    </div>
                    <div className="mt-5 grid gap-5 sm:grid-cols-3">
                        <Field id="attendance_start_time" label="Work starts at" error={errors.attendance_start_time}>
                            <Input
                                id="attendance_start_time"
                                type="time"
                                value={data.attendance_start_time}
                                onChange={(e) => set('attendance_start_time', e.target.value)}
                            />
                        </Field>
                        <Field id="attendance_grace_minutes" label="Late after (minutes)" hint="Grace period" error={errors.attendance_grace_minutes}>
                            <Input
                                id="attendance_grace_minutes"
                                type="number"
                                min={0}
                                value={data.attendance_grace_minutes}
                                onChange={(e) => set('attendance_grace_minutes', Number(e.target.value))}
                            />
                        </Field>
                        <Field id="attendance_face_threshold" label="Face matching" error={errors.attendance_face_threshold}>
                            <NativeSelect
                                id="attendance_face_threshold"
                                value={data.attendance_face_threshold}
                                onChange={(e) => set('attendance_face_threshold', Number(e.target.value))}
                            >
                                {STRICTNESS.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>
                </Panel>

                <div className="bg-cream sticky bottom-16 flex items-center gap-4 border-t py-4 lg:bottom-0">
                    <Button type="submit" disabled={form.processing}>
                        Save settings
                    </Button>
                    {form.hasErrors && <p className="text-destructive text-sm font-medium">Some fields need fixing.</p>}
                </div>
            </form>
        </AdminLayout>
    );
}
