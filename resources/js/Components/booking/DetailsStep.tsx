import Field from '@/Components/Field';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { cn } from '@/lib/utils';
import { BookingForm } from './BookingDialog';

interface Props {
    data: BookingForm;
    errors: Partial<Record<string, string>>;
    setData: <K extends keyof BookingForm>(key: K, value: BookingForm[K]) => void;
}

export default function DetailsStep({ data, errors, setData }: Props) {
    return (
        <div className="grid gap-5">
            <Field id="name" label="Full name" error={errors.name}>
                <Input id="name" autoComplete="name" maxLength={100} value={data.name} onChange={(e) => setData('name', e.target.value)} />
            </Field>
            <div className="grid gap-5 sm:grid-cols-2">
                <Field id="phone" label="Mobile number" hint="11 digits, like 0917 123 4567" error={errors.phone}>
                    <Input
                        id="phone"
                        type="tel"
                        inputMode="tel"
                        autoComplete="tel-national"
                        maxLength={20}
                        value={data.phone}
                        onChange={(e) => setData('phone', e.target.value)}
                    />
                </Field>
                <Field id="email" label="Email (optional)" hint="Needed for an email confirmation and reminder" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="email"
                        maxLength={150}
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </Field>
            </div>
            <fieldset>
                <legend className="mb-1.5 text-sm font-medium">Have you visited us before?</legend>
                <div className="grid grid-cols-2 gap-2">
                    {[
                        { value: true, label: 'No, first visit' },
                        { value: false, label: 'Yes, returning' },
                    ].map((option) => (
                        <label
                            key={option.label}
                            className={cn(
                                'has-focus-visible:ring-ring flex min-h-11 cursor-pointer items-center justify-center rounded-lg border bg-white px-3 text-sm has-focus-visible:ring-2',
                                data.is_new_patient === option.value && 'border-sage-700 bg-sage-100 font-semibold',
                            )}
                        >
                            <input
                                type="radio"
                                name="is_new_patient"
                                className="sr-only"
                                checked={data.is_new_patient === option.value}
                                onChange={() => setData('is_new_patient', option.value)}
                            />
                            {option.label}
                        </label>
                    ))}
                </div>
            </fieldset>
            <Field id="notes" label="Concern or notes (optional)" error={errors.notes}>
                <Textarea
                    id="notes"
                    maxLength={1000}
                    placeholder="For example: toothache on the lower left for three days"
                    value={data.notes}
                    onChange={(e) => setData('notes', e.target.value)}
                />
            </Field>
            {/* Hidden from people and screen readers. Bots fill it in and get rejected. */}
            <div className="absolute -left-[9999px]" aria-hidden>
                <label>
                    Website
                    <input tabIndex={-1} autoComplete="off" value={data.website} onChange={(e) => setData('website', e.target.value)} />
                </label>
            </div>
        </div>
    );
}
