import Logo from '@/Components/Logo';
import { telHref } from '@/lib/format';

interface Props {
    address: string;
    phones: string[];
}

export default function SiteFooter({ address, phones }: Props) {
    return (
        <footer className="bg-sage-900 text-cream">
            <div className="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-[1fr_auto_auto] md:gap-16">
                <div>
                    <Logo variant="white" size="md" lazy />
                    <p className="mt-5 max-w-xs text-sm leading-relaxed">{address}</p>
                </div>
                <nav aria-label="Footer" className="text-sm">
                    {['Services', 'Schedule', 'About', 'Contact'].map((label) => (
                        <a key={label} href={`/#${label.toLowerCase()}`} className="flex min-h-11 items-center hover:underline">
                            {label}
                        </a>
                    ))}
                </nav>
                <div className="text-sm">
                    {phones.map((phone) => (
                        <a key={phone} href={telHref(phone)} className="flex min-h-11 items-center tabular-nums hover:underline">
                            {phone}
                        </a>
                    ))}
                    <a href="/login" className="flex min-h-11 items-center hover:underline">
                        Staff log in
                    </a>
                </div>
            </div>
            <p className="border-t border-white/15 px-4 py-5 text-center text-sm">© {new Date().getFullYear()} Alipan Dental Clinic</p>
        </footer>
    );
}
