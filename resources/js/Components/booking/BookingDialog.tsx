import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { useAvailability } from '@/hooks/use-availability';
import { formatPeso, formatWhen, telHref } from '@/lib/format';
import { messengerMessage, openMessenger } from '@/lib/messenger';
import { cn } from '@/lib/utils';
import { BookedSummary, BookingMode, Service, SharedData } from '@/types';
import { useForm } from '@inertiajs/react';
import { LazyMotion, domAnimation, m, useReducedMotion } from 'framer-motion';
import { ArrowLeft, LoaderCircle, MessageCircle } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import AvailabilityCalendar from './AvailabilityCalendar';
import BookingSuccess from './BookingSuccess';
import DetailsStep from './DetailsStep';
import TimeSlotPicker from './TimeSlotPicker';

export interface BookingStart {
    date?: string;
    time?: string;
    serviceId?: number;
}

export type BookingForm = {
    service_id: number | null;
    doctor_id: number | null;
    date: string;
    time: string;
    name: string;
    phone: string;
    email: string;
    is_new_patient: boolean;
    notes: string;
    consent: boolean;
    confirm_duplicate: boolean;
    website: string;
};

interface Props {
    start: BookingStart;
    services: Service[];
    mode: BookingMode;
    messengerPage: string;
    phones: string[];
    cutoffHours: number;
    today: string;
    onClose: () => void;
    onBooked: () => void;
}

type Step = 'service' | 'time' | 'details' | 'review';

const TITLES: Record<Step, string> = {
    service: 'What do you need?',
    time: 'Choose a date and time',
    details: 'Your details',
    review: 'Check and confirm',
};

export default function BookingDialog({ start, services, mode, messengerPage, phones, cutoffHours, today, onClose, onBooked }: Props) {
    const online = mode !== 'messenger';
    const steps: Step[] = online ? ['service', 'time', 'details', 'review'] : ['service', 'time'];
    const [step, setStep] = useState<Step>(start.serviceId ? 'time' : 'service');
    const [month, setMonth] = useState((start.date ?? today).slice(0, 7));
    const [booked, setBooked] = useState<BookedSummary | null>(null);
    const { days, failed, reload, findDay } = useAvailability(month);
    const reduceMotion = useReducedMotion();
    const heading = useRef<HTMLHeadingElement>(null);
    const body = useRef<HTMLDivElement>(null);

    const form = useForm<BookingForm>({
        service_id: start.serviceId ?? null,
        doctor_id: null,
        date: start.date ?? '',
        time: start.time ?? '',
        name: '',
        phone: '',
        email: '',
        is_new_patient: true,
        notes: '',
        consent: false,
        confirm_duplicate: false,
        website: '',
    });
    const { data, setData, processing } = form;
    const errors = form.errors as Partial<Record<string, string>>;

    const day = findDay(data.date || null);
    const service = services.find((item) => item.id === data.service_id);
    const index = steps.indexOf(step);
    const hasTime = Boolean(data.date && data.time);

    // Each step starts at the top with the heading focused, so screen readers announce it.
    const firstRender = useRef(true);
    useEffect(() => {
        body.current?.scrollTo({ top: 0 });
        if (!firstRender.current) heading.current?.focus();
        firstRender.current = false;
    }, [step, booked]);

    const chooseDate = (date: string) => setData((current) => ({ ...current, date, time: '', doctor_id: null }));

    const submit = (confirmDuplicate = false) => {
        form.transform((current) => ({ ...current, confirm_duplicate: confirmDuplicate }));
        form.post('/bookings', {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                setBooked((page.props as unknown as SharedData).flash.booked);
                onBooked();
            },
            onError: (failure) => {
                const fields = Object.keys(failure);
                if (fields.some((key) => ['slot', 'date', 'time', 'doctor_id'].includes(key))) {
                    setData((current) => ({ ...current, time: '' }));
                    setStep('time');
                    reload();
                } else if (fields.some((key) => ['name', 'phone', 'email', 'notes'].includes(key))) {
                    setStep('details');
                }
            },
        });
    };

    const toMessenger = () => openMessenger(messengerPage, messengerMessage(data.date, data.time, service?.name));

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent
                className="flex h-dvh max-h-dvh max-w-none flex-col gap-0 overflow-hidden p-0 sm:h-auto sm:max-h-[92dvh] sm:max-w-3xl sm:rounded-2xl"
                onInteractOutside={(event) => event.preventDefault()}
            >
                <header className="border-b px-5 pt-5 pb-4 sm:px-8">
                    <DialogTitle ref={heading} tabIndex={-1} className="pr-10 text-2xl outline-none">
                        {booked ? 'Booking complete' : TITLES[step]}
                    </DialogTitle>
                    <DialogDescription className={cn(booked && 'sr-only')}>
                        {booked ? 'Your booking details' : `Step ${index + 1} of ${steps.length}`}
                    </DialogDescription>
                    {!booked && (
                        <div className="mt-3 flex gap-1.5" aria-hidden>
                            {steps.map((name, i) => (
                                <span key={name} className={cn('h-1 flex-1 rounded-full', i <= index ? 'bg-sage-700' : 'bg-sage-300')} />
                            ))}
                        </div>
                    )}
                </header>

                <div ref={body} className="relative flex-1 overflow-y-auto px-5 py-6 sm:px-8">
                    <LazyMotion features={domAnimation}>
                        <m.div
                            key={booked ? 'booked' : step}
                            initial={reduceMotion ? false : { opacity: 0, x: 16 }}
                            animate={{ opacity: 1, x: 0 }}
                            transition={{ duration: 0.2 }}
                        >
                            {booked && <BookingSuccess booked={booked} onClose={onClose} />}

                            {!booked && step === 'service' && (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {[null, ...services].map((item) => (
                                        <button
                                            key={item?.id ?? 'unsure'}
                                            type="button"
                                            aria-pressed={data.service_id === (item?.id ?? null)}
                                            onClick={() => {
                                                setData('service_id', item?.id ?? null);
                                                setStep(hasTime && online ? 'details' : 'time');
                                            }}
                                            className="hover:border-sage-700 hover:bg-sage-100 focus-visible:ring-ring aria-pressed:border-sage-700 min-h-16 rounded-lg border bg-white px-4 py-3 text-left transition-colors focus-visible:ring-2 focus-visible:outline-none"
                                        >
                                            <span className="block font-semibold">{item?.name ?? 'Not sure yet'}</span>
                                            <span className="text-muted-foreground block text-sm">
                                                {item
                                                    ? [`About ${item.duration_minutes} min`, item.price_from && `from ${formatPeso(item.price_from)}`]
                                                          .filter(Boolean)
                                                          .join(', ')
                                                    : 'Start with a consultation'}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            )}

                            {!booked && step === 'time' && (
                                <div className="grid gap-8 md:grid-cols-2">
                                    <div className="min-w-0">
                                        <AvailabilityCalendar
                                            compact
                                            month={month}
                                            days={days}
                                            failed={failed}
                                            today={today}
                                            selected={data.date || null}
                                            onMonthChange={setMonth}
                                            onSelect={chooseDate}
                                            onRetry={reload}
                                        />
                                    </div>
                                    <div className="min-w-0">
                                        <InputError message={errors.slot ?? errors.date ?? errors.time} className="mb-4 font-medium" />
                                        <TimeSlotPicker day={day} selected={data.time} onSelect={(time) => setData('time', time)} />
                                        {online && data.time && day && day.doctors.length > 1 && (
                                            <fieldset className="mt-6">
                                                <legend className="mb-2 text-sm font-medium">Preferred doctor (optional)</legend>
                                                <div className="flex flex-wrap gap-2">
                                                    {[{ id: null, name: 'Either' }, ...day.doctors].map((doctor) => (
                                                        <button
                                                            key={doctor.name}
                                                            type="button"
                                                            aria-pressed={data.doctor_id === doctor.id}
                                                            onClick={() => setData('doctor_id', doctor.id)}
                                                            className="aria-pressed:bg-sage-700 aria-pressed:text-cream min-h-11 rounded-full border bg-white px-4 text-sm"
                                                        >
                                                            {doctor.name}
                                                        </button>
                                                    ))}
                                                </div>
                                                <InputError message={errors.doctor_id} />
                                            </fieldset>
                                        )}
                                    </div>
                                </div>
                            )}

                            {!booked && step === 'details' && <DetailsStep data={data} errors={errors} setData={setData} />}

                            {!booked && step === 'review' && (
                                <div className="grid gap-6">
                                    <dl className="divide-y rounded-lg border">
                                        {[
                                            { label: 'When', value: formatWhen(data.date, data.time), edit: 'time' as const },
                                            { label: 'Service', value: service?.name ?? 'Consultation', edit: 'service' as const },
                                            {
                                                label: 'Doctor',
                                                value: day?.doctors.find((doctor) => doctor.id === data.doctor_id)?.name ?? 'Whoever is available',
                                                edit: 'time' as const,
                                            },
                                            {
                                                label: 'Patient',
                                                value: [data.name, data.phone, data.email].filter(Boolean).join(', '),
                                                edit: 'details' as const,
                                            },
                                        ].map((row) => (
                                            <div key={row.label} className="flex items-center gap-4 px-4 py-2">
                                                <dt className="text-muted-foreground w-16 shrink-0 text-sm">{row.label}</dt>
                                                <dd className="flex min-w-0 flex-1 items-center justify-between gap-4 font-medium">
                                                    <span className="min-w-0 break-words">{row.value}</span>
                                                    <Button variant="link" size="sm" className="h-11 px-1" onClick={() => setStep(row.edit)}>
                                                        Change<span className="sr-only"> {row.label}</span>
                                                    </Button>
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>

                                    <div className="text-sm">
                                        <p className="font-semibold">Clinic policies</p>
                                        <ul className="mt-1 list-disc space-y-1 pl-5">
                                            <li>Please arrive 10 minutes early.</li>
                                            <li>You can cancel online up to {cutoffHours} hours before your visit. After that, please call us.</li>
                                            <li>You pay at the clinic after your treatment.</li>
                                        </ul>
                                        <details className="mt-3">
                                            <summary className="cursor-pointer py-2 font-semibold">How we use your information</summary>
                                            <p className="mt-1">
                                                Under the Data Privacy Act of 2012 (RA 10173), we collect your name, contact details and the concern
                                                you describe only to schedule, confirm and prepare for your visit. Only clinic staff can see them. You
                                                can ask us to see, correct or delete your information at any time by calling {phones.join(' or ')}.
                                            </p>
                                        </details>
                                    </div>

                                    <div>
                                        <label className="flex cursor-pointer items-start gap-3 rounded-lg border bg-white p-4">
                                            <Checkbox
                                                className="mt-0.5 size-5"
                                                checked={data.consent}
                                                onCheckedChange={(checked) => setData('consent', checked === true)}
                                            />
                                            <span className="text-sm">
                                                I agree to the clinic policies and to the use of my information for this booking, as the Data Privacy
                                                Act allows.
                                            </span>
                                        </label>
                                        <InputError message={errors.consent ?? errors.booking} className="mt-2" />
                                    </div>

                                    {errors.duplicate && (
                                        <div role="alert" className="border-limited rounded-lg border bg-[#fbf1dc] p-4">
                                            <p className="font-medium">{errors.duplicate}</p>
                                            <Button variant="outline" className="mt-3" disabled={processing} onClick={() => submit(true)}>
                                                Yes, book another
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            )}
                        </m.div>
                    </LazyMotion>
                </div>

                {!booked && step !== 'service' && (
                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-4 sm:px-8">
                        <Button variant="ghost" onClick={() => setStep(steps[index - 1])}>
                            <ArrowLeft /> Back
                        </Button>
                        <div className="flex flex-wrap justify-end gap-2">
                            {step === 'time' && mode !== 'online' && messengerPage && (
                                <Button variant={online ? 'outline' : 'default'} disabled={!hasTime} onClick={toMessenger}>
                                    <MessageCircle /> {online ? 'Use Messenger' : 'Continue in Messenger'}
                                </Button>
                            )}
                            {step === 'time' && online && (
                                <Button disabled={!hasTime} onClick={() => setStep('details')}>
                                    Continue
                                </Button>
                            )}
                            {step === 'details' && (
                                <Button disabled={!data.name.trim() || !data.phone.trim()} onClick={() => setStep('review')}>
                                    Review booking
                                </Button>
                            )}
                            {step === 'review' && (
                                <Button disabled={!data.consent || processing} onClick={() => submit()}>
                                    {processing && <LoaderCircle className="animate-spin" />} Confirm booking
                                </Button>
                            )}
                        </div>
                        {step === 'time' && !online && (
                            <p className="text-muted-foreground w-full text-sm">
                                {messengerPage ? (
                                    'Your booking is confirmed once the clinic replies in Messenger.'
                                ) : (
                                    <>
                                        To book, please call{' '}
                                        {phones.map((phone, i) => (
                                            <span key={phone}>
                                                {i > 0 && ' or '}
                                                <a className="font-medium underline" href={telHref(phone)}>
                                                    {phone}
                                                </a>
                                            </span>
                                        ))}
                                        .
                                    </>
                                )}
                            </p>
                        )}
                    </footer>
                )}
            </DialogContent>
        </Dialog>
    );
}
