import Logo from '@/Components/Logo';
import { Button } from '@/Components/ui/button';
import { Menu, X } from 'lucide-react';
import { useState } from 'react';

const LINKS = [
    { href: '/#services', label: 'Services' },
    { href: '/#schedule', label: 'Schedule' },
    { href: '/#about', label: 'About' },
    { href: '/#contact', label: 'Contact' },
];

export default function SiteHeader({ onBook }: { onBook?: () => void }) {
    const [open, setOpen] = useState(false);

    return (
        <header className="bg-cream/95 sticky top-0 z-40 border-b backdrop-blur">
            <div className="mx-auto flex h-18 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="/" className="shrink-0">
                    <Logo variant="horizontal" size="sm" className="print:hidden" />
                    <Logo variant="mono" size="sm" lazy className="hidden print:block" />
                </a>
                <nav className="hidden items-center gap-1 md:flex" aria-label="Main">
                    {LINKS.map((link) => (
                        <a key={link.href} href={link.href} className="hover:text-sage-700 px-4 py-3 text-sm font-medium">
                            {link.label}
                        </a>
                    ))}
                </nav>
                <div className="flex items-center gap-2">
                    {onBook && <Button onClick={onBook}>Book Now</Button>}
                    <Button
                        variant="ghost"
                        size="icon"
                        className="md:hidden"
                        aria-expanded={open}
                        aria-controls="mobile-menu"
                        aria-label={open ? 'Close menu' : 'Open menu'}
                        onClick={() => setOpen(!open)}
                    >
                        {open ? <X /> : <Menu />}
                    </Button>
                </div>
            </div>
            {open && (
                <nav id="mobile-menu" className="bg-cream border-t px-4 py-2 md:hidden" aria-label="Main">
                    {LINKS.map((link) => (
                        <a key={link.href} href={link.href} onClick={() => setOpen(false)} className="block py-3 text-lg font-medium">
                            {link.label}
                        </a>
                    ))}
                </nav>
            )}
        </header>
    );
}
