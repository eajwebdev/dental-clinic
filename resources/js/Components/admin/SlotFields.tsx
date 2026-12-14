import { dayLabel, dayTypeLabel, doctorNames } from '@/Components/booking/day-status';
import Field from '@/Components/Field';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { useAvailability } from '@/hooks/use-availability';
import { formatTime } from '@/lib/format';

interface Props {
    date: string;
    time: string;
    doctorId: number | null;
    errors: Partial<Record<string, string>>;
    onChange: (values: { date: string; time: string; doctor_id: number | null }) => void;
}

/** Date, time and doctor for staff. Full times stay selectable; saving one asks for confirmation. */
export default function SlotFields({ date, time, doctorId, errors, onChange }: Props) {
    const { findDay } = useAvailability((date || new Date().toISOString()).slice(0, 7));
    const day = findDay(date || null);
    const summary =
        day && [dayLabel(day), dayTypeLabel(day), day.doctors.length ? `${doctorNames(day)} in` : null, day.note].filter(Boolean).join(' · ');

    return (
        <div className="grid gap-4 sm:grid-cols-3">
            <Field id="date" label="Date" hint={summary} error={errors.date}>
                <Input id="date" type="date" value={date} onChange={(e) => onChange({ date: e.target.value, time: '', doctor_id: null })} />
            </Field>
            <Field id="time" label="Time" error={errors.time}>
                <NativeSelect
                    id="time"
                    value={time}
                    disabled={!day?.slots.length}
                    onChange={(e) => onChange({ date, time: e.target.value, doctor_id: doctorId })}
                >
                    <option value="">{day && !day.slots.length ? 'Closed' : 'Choose a time'}</option>
                    {day?.slots.map((slot) => (
                        <option key={slot.time} value={slot.time}>
                            {formatTime(slot.time)} ({slot.remaining ? `${slot.remaining} left` : 'full'})
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field id="doctor" label="Doctor" error={errors.doctor_id}>
                <NativeSelect
                    id="doctor"
                    value={doctorId ?? ''}
                    onChange={(e) => onChange({ date, time, doctor_id: e.target.value ? Number(e.target.value) : null })}
                >
                    <option value="">No preference</option>
                    {day?.doctors.map((doctor) => (
                        <option key={doctor.id} value={doctor.id}>
                            {doctor.name}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
        </div>
    );
}
