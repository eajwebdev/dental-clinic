import { Button } from '@/Components/ui/button';
import { formatTime, telHref } from '@/lib/format';
import { cn } from '@/lib/utils';
import { ClinicInfo, WeeklyHours } from '@/types';
import { Facebook, Mail, MapPin, MessageCircle, Phone } from 'lucide-react';

const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const DEFAULT_MAP = `https://www.google.com/maps?q=${encodeURIComponent('Mabinay Central Business District, Mabinay, Negros Oriental')}&output=embed`;

interface Props {
    clinic: ClinicInfo;
    hours: WeeklyHours[];
    weekday: number;
    onMessage: (() => void) | null;
}

export default function ContactSection({ clinic, hours, weekday, onMessage }: Props) {
    const phones = [
        { phone: clinic.phone_globe, network: 'Globe' },
        { phone: clinic.phone_smart, network: 'Smart' },
    ].filter((item) => item.phone);

    return (
        <section id="contact" className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
            <h2 className="text-4xl sm:text-5xl">Visit us in Mabinay</h2>
            <div className="mt-8 grid gap-10 md:grid-cols-[1fr_4px_1fr]">
                <div className="space-y-1">
                    <p className="flex gap-3 py-2">
                        <MapPin aria-hidden className="text-sage-700 mt-0.5 size-5 shrink-0" /> {clinic.address}
                    </p>
                    {phones.map(({ phone, network }) => (
                        <a key={network} href={telHref(phone)} className="flex min-h-11 items-center gap-3 font-medium hover:underline">
                            <Phone aria-hidden className="text-sage-700 size-5 shrink-0" />
                            <span className="tabular-nums">{phone}</span>
                            <span className="text-muted-foreground text-sm font-normal">{network}</span>
                        </a>
                    ))}
                    <a href={`mailto:${clinic.email}`} className="flex min-h-11 items-center gap-3 font-medium break-all hover:underline">
                        <Mail aria-hidden className="text-sage-700 size-5 shrink-0" /> {clinic.email}
                    </a>
                    <div className="flex flex-wrap gap-2 pt-4">
                        {onMessage && (
                            <Button variant="outline" onClick={onMessage}>
                                <MessageCircle /> Messenger
                            </Button>
                        )}
                        {clinic.facebook_url && (
                            <Button variant="outline" asChild>
                                <a href={clinic.facebook_url} target="_blank" rel="noopener noreferrer">
                                    <Facebook /> Facebook page
                                </a>
                            </Button>
                        )}
                    </div>
                </div>
                <div className="dotted-divider hidden md:block" aria-hidden />
                <table className="w-full self-start">
                    <caption className="mb-2 text-left text-lg font-semibold">Regular hours</caption>
                    <tbody>
                        {[...hours.slice(1), ...hours.slice(0, 1)].map((hour) => (
                            <tr key={hour.weekday} className={cn('border-b', hour.weekday === weekday && 'font-semibold')}>
                                <th scope="row" className={cn('py-2.5 text-left', hour.weekday !== weekday && 'font-normal')}>
                                    {WEEKDAYS[hour.weekday]}
                                </th>
                                <td className="py-2.5 text-right tabular-nums">
                                    {hour.is_open ? `${formatTime(hour.start)} to ${formatTime(hour.end)}` : 'Closed'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <iframe
                title="Map to Alipan Dental Clinic"
                src={clinic.map_embed_url || DEFAULT_MAP}
                loading="lazy"
                referrerPolicy="no-referrer-when-downgrade"
                className="mt-10 h-80 w-full rounded-2xl border"
            />
        </section>
    );
}
