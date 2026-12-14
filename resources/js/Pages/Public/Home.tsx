import { BookingStart } from '@/Components/booking/BookingDialog';
import Logo from '@/Components/Logo';
import ContactSection from '@/Components/public/ContactSection';
import ScheduleSection from '@/Components/public/ScheduleSection';
import SiteFooter from '@/Components/public/SiteFooter';
import SiteHeader from '@/Components/public/SiteHeader';
import { Button } from '@/Components/ui/button';
import { formatPeso } from '@/lib/format';
import { messengerMessage, openMessenger } from '@/lib/messenger';
import { cn } from '@/lib/utils';
import { ClinicInfo, Service, WeeklyHours } from '@/types';
import { Head } from '@inertiajs/react';
import { getDay, parseISO } from 'date-fns';
import { Banknote, CreditCard, Landmark, MessageCircle, QrCode, Smartphone, WalletCards } from 'lucide-react';
import { Suspense, lazy, useState } from 'react';

const BookingDialog = lazy(() => import('@/Components/booking/BookingDialog'));

interface Doctor {
    id: number;
    name: string;
    title: string | null;
    bio: string | null;
    credentials: string | null;
    photo: string | null;
}

interface Props {
    clinic: ClinicInfo;
    openStatus: { open: boolean; label: string };
    today: string;
    services: Service[];
    doctors: Doctor[];
    gallery: { id: number; url: string; caption: string | null }[];
    hours: WeeklyHours[];
}

const PAYMENTS = [
    { icon: Banknote, label: 'Cash' },
    { icon: Smartphone, label: 'GCash' },
    { icon: Smartphone, label: 'Maya' },
    { icon: CreditCard, label: 'Debit, credit and prepaid cards' },
    { icon: QrCode, label: 'QR Ph' },
    { icon: Landmark, label: 'Bank transfer' },
    { icon: WalletCards, label: 'Apple Pay' },
    { icon: WalletCards, label: 'Google Pay' },
];

const HEADING = 'text-4xl sm:text-5xl';
const CONTAINER = 'mx-auto max-w-6xl px-4 sm:px-6';

export default function Home({ clinic, openStatus, today, services, doctors, gallery, hours }: Props) {
    const [booking, setBooking] = useState<BookingStart | null>(null);
    const [refreshKey, setRefreshKey] = useState(0);

    const book = (start: BookingStart = {}) => setBooking(start);
    const message = clinic.messenger_page ? () => openMessenger(clinic.messenger_page, messengerMessage()) : null;
    const phones = [clinic.phone_globe, clinic.phone_smart].filter(Boolean);
    const [lead, ...others] = doctors;

    return (
        <>
            <Head title="Dentist in Mabinay, Negros Oriental" />
            <a
                href="#schedule"
                className="bg-sage-900 text-cream sr-only z-50 rounded-full px-5 py-3 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Skip to the schedule
            </a>
            {clinic.banner_text && <p className="bg-sage-900 text-cream px-4 py-2.5 text-center text-sm font-medium">{clinic.banner_text}</p>}
            <SiteHeader onBook={() => book()} />

            <main>
                <section className={cn(CONTAINER, 'grid items-center gap-10 py-10 sm:py-16 md:grid-cols-[1.2fr_1fr] lg:gap-16 lg:py-20')}>
                    <div>
                        <p className="flex w-fit items-center gap-2 rounded-full border bg-white px-4 py-1.5 text-sm font-medium">
                            <span className={cn('size-2.5 rounded-full', openStatus.open ? 'bg-sage-700' : 'border-sage-700 border-2')} aria-hidden />
                            {openStatus.label}
                        </p>
                        <h1 className="mt-6 text-5xl leading-[1.05] sm:text-6xl lg:text-7xl">Healthy smiles start here in Mabinay</h1>
                        <p className="font-script text-sage-700 mt-6 text-3xl sm:text-4xl">Dr. Aimee V. Alipan</p>
                        <p className="mt-1">General Dentistry | Orthodontics</p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Button size="lg" onClick={() => book()}>
                                {clinic.booking_mode === 'messenger' ? 'Book Now' : 'Book Online'}
                            </Button>
                            {message && clinic.booking_mode !== 'online' && (
                                <Button size="lg" variant="outline" onClick={message}>
                                    <MessageCircle /> Message us
                                </Button>
                            )}
                            <Button size="lg" variant="outline" asChild>
                                <a href="#schedule">See open days</a>
                            </Button>
                        </div>
                    </div>
                    {/* Green wall, gold sign: the first thing patients see at the clinic. */}
                    <div className="bg-sage-900 mx-auto flex aspect-square w-full max-w-64 items-center justify-center rounded-t-[12rem] rounded-b-2xl sm:max-w-sm md:aspect-[4/5]">
                        <Logo variant="mark" size="lg" className="h-auto w-1/2" />
                    </div>
                </section>

                <ScheduleSection today={today} refreshKey={refreshKey} onBook={book} />

                <section id="services" className={cn(CONTAINER, 'py-16 sm:py-20')}>
                    <h2 className={HEADING}>What we can help with</h2>
                    <ul className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {services.map((service) => (
                            <li key={service.id} className="bg-paper flex flex-col rounded-2xl border p-5 sm:p-6">
                                <h3 className="text-2xl">{service.name}</h3>
                                {service.description && <p className="mt-2">{service.description}</p>}
                                <div className="mt-auto flex items-center justify-between gap-4 pt-3">
                                    <p className="text-muted-foreground text-sm">
                                        About {service.duration_minutes} min
                                        {service.price_from !== null && `, starting at ${formatPeso(service.price_from)}`}
                                    </p>
                                    <Button variant="outline" onClick={() => book({ serviceId: service.id })}>
                                        Book<span className="sr-only"> {service.name}</span>
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                {lead && (
                    <section id="about" className="bg-sage-100 border-y py-16 sm:py-20">
                        <div className={cn(CONTAINER, 'grid items-center gap-10 md:grid-cols-[18rem_1fr]')}>
                            {lead.photo ? (
                                <img
                                    src={lead.photo}
                                    alt={lead.name}
                                    loading="lazy"
                                    width={288}
                                    height={360}
                                    className="mx-auto aspect-[4/5] w-full max-w-72 rounded-2xl object-cover"
                                />
                            ) : (
                                <div className="bg-cream mx-auto flex aspect-[4/5] w-full max-w-72 items-center justify-center rounded-2xl border">
                                    <Logo size="md" lazy />
                                </div>
                            )}
                            <div>
                                <p className="font-script text-sage-700 text-3xl">Meet your dentist</p>
                                <h2 className={cn(HEADING, 'mt-1')}>{lead.name}</h2>
                                {lead.title && <p className="mt-2 font-medium">{lead.title}</p>}
                                {lead.bio && <p className="mt-5 max-w-2xl leading-relaxed whitespace-pre-line">{lead.bio}</p>}
                                {lead.credentials && <p className="text-muted-foreground mt-4 text-sm whitespace-pre-line">{lead.credentials}</p>}
                                {others.map((doctor) => (
                                    <div key={doctor.id} className="mt-6 border-t pt-5">
                                        <p className="font-semibold">{doctor.name} also sees patients here</p>
                                        {doctor.title && <p>{doctor.title}</p>}
                                        {doctor.bio && <p className="mt-2 max-w-2xl whitespace-pre-line">{doctor.bio}</p>}
                                        <p className="text-muted-foreground mt-1 text-sm">The calendar shows who is in each day.</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>
                )}

                {gallery.length > 0 && (
                    <section className={cn(CONTAINER, 'pt-16 sm:pt-20')}>
                        <h2 className={HEADING}>Inside the clinic</h2>
                        <ul className="mt-8 grid grid-cols-2 gap-3 md:grid-cols-3">
                            {gallery.map((image) => (
                                <li key={image.id}>
                                    <img
                                        src={image.url}
                                        alt={image.caption ?? 'Inside Alipan Dental Clinic'}
                                        loading="lazy"
                                        className="aspect-[4/3] w-full rounded-xl object-cover"
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section className={cn(CONTAINER, 'pt-16 sm:pt-20')}>
                    <h2 className={HEADING}>Cash or cashless</h2>
                    <p className="mt-3">Pay at the clinic after your treatment. There is nothing to pay online.</p>
                    <ul className="mt-6 flex flex-wrap gap-2.5">
                        {PAYMENTS.map(({ icon: Icon, label }) => (
                            <li key={label} className="bg-paper flex items-center gap-2 rounded-full border px-4 py-2.5 text-sm font-medium">
                                <Icon aria-hidden className="text-sage-700 size-4" /> {label}
                            </li>
                        ))}
                    </ul>
                </section>

                <ContactSection clinic={clinic} hours={hours} weekday={getDay(parseISO(today))} onMessage={message} />

                <section className="px-4 pb-16 text-center sm:pb-20">
                    <p className="font-script text-sage-700 text-4xl">{clinic.tagline}</p>
                    <Button size="lg" className="mt-6" onClick={() => book()}>
                        Book Now
                    </Button>
                </section>
            </main>

            <SiteFooter address={clinic.address} phones={phones} />

            {booking && (
                <Suspense
                    fallback={
                        <div role="status" className="bg-cream/90 fixed inset-0 z-50 flex items-center justify-center">
                            <Logo variant="mark" size="md" className="motion-safe:animate-pulse" />
                            <span className="sr-only">Loading</span>
                        </div>
                    }
                >
                    <BookingDialog
                        start={booking}
                        services={services}
                        mode={clinic.booking_mode}
                        messengerPage={clinic.messenger_page}
                        phones={phones}
                        cutoffHours={clinic.cancellation_cutoff_hours}
                        today={today}
                        onClose={() => setBooking(null)}
                        onBooked={() => setRefreshKey((key) => key + 1)}
                    />
                </Suspense>
            )}
        </>
    );
}
