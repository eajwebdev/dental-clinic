import Logo from '@/Components/Logo';
import { cn } from '@/lib/utils';
import { SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CalendarCog,
    CalendarDays,
    ClipboardList,
    Clock,
    ContactRound,
    History,
    Images,
    LayoutDashboard,
    LogOut,
    LucideIcon,
    Menu,
    Package,
    PanelLeftClose,
    PanelLeftOpen,
    ReceiptText,
    Settings,
    Sparkles,
    Stethoscope,
    Timer,
    UserCog,
    Users,
    Wallet,
    X,
} from 'lucide-react';
import { ReactNode, useEffect, useState } from 'react';
import { toast } from 'sonner';

interface NavItem {
    href: string;
    label: string;
    icon: LucideIcon;
}

const DAILY: NavItem[] = [
    { href: '/admin', label: 'Dashboard', icon: LayoutDashboard },
    { href: '/admin/bookings', label: 'Bookings', icon: ClipboardList },
    { href: '/admin/calendar', label: 'Calendar', icon: CalendarDays },
    { href: '/admin/patients', label: 'Patients', icon: Users },
    { href: '/admin/clock', label: 'Time clock', icon: Clock },
    { href: '/admin/inventory', label: 'Inventory', icon: Package },
];

// The phone's bottom bar has room for four; the rest open under More.
const MOBILE = DAILY.slice(0, 4);

const SETUP: NavItem[] = [
    { href: '/admin/sales', label: 'Sales', icon: Wallet },
    { href: '/admin/expenses', label: 'Expenses', icon: ReceiptText },
    { href: '/admin/attendance', label: 'Attendance', icon: Timer },
    { href: '/admin/employees', label: 'Employees', icon: ContactRound },
    { href: '/admin/schedule', label: 'Schedule', icon: CalendarCog },
    { href: '/admin/doctors', label: 'Doctors', icon: Stethoscope },
    { href: '/admin/services', label: 'Services', icon: Sparkles },
    { href: '/admin/gallery', label: 'Gallery', icon: Images },
    { href: '/admin/users', label: 'Users', icon: UserCog },
    { href: '/admin/activity', label: 'Activity', icon: History },
    { href: '/admin/settings', label: 'Settings', icon: Settings },
];

const COLLAPSED_KEY = 'admin-sidebar-collapsed';

function storedCollapsed(): boolean {
    try {
        return localStorage.getItem(COLLAPSED_KEY) === '1';
    } catch {
        return false;
    }
}

interface Props {
    title: string;
    actions?: ReactNode;
    children: ReactNode;
}

export default function AdminLayout({ title, actions, children }: Props) {
    const { props, url } = usePage<SharedData>();
    const [collapsed, setCollapsed] = useState(storedCollapsed);
    const [more, setMore] = useState(false);
    const user = props.auth.user;
    const path = url.split('?')[0];

    useEffect(() => {
        if (props.flash.success) toast.success(props.flash.success);
    }, [props.flash]);

    const toggle = () => {
        setCollapsed(!collapsed);
        try {
            localStorage.setItem(COLLAPSED_KEY, collapsed ? '0' : '1');
        } catch {
            // Private browsing: the sidebar just opens expanded next time.
        }
    };

    const isActive = (href: string) => (href === '/admin' ? path === href : path.startsWith(href));
    const setup = user?.isAdmin ? SETUP : [];

    const renderLink = ({ href, label, icon: Icon }: NavItem, small: boolean) => (
        <Link
            key={href}
            href={href}
            onClick={() => setMore(false)}
            aria-current={isActive(href) ? 'page' : undefined}
            title={small ? label : undefined}
            className={cn(
                'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none',
                isActive(href) && 'bg-white/15',
                small && 'justify-center',
            )}
        >
            <Icon aria-hidden className="size-5 shrink-0" />
            <span className={cn(small && 'sr-only')}>{label}</span>
        </Link>
    );

    const logOut = (small: boolean) => (
        <button
            type="button"
            onClick={() => router.post('/logout')}
            title={small ? 'Log out' : undefined}
            className={cn('flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-white/10', small && 'justify-center')}
        >
            <LogOut aria-hidden className="size-5 shrink-0" />
            <span className={cn(small && 'sr-only')}>Log out</span>
        </button>
    );

    return (
        <div className="min-h-svh lg:flex">
            <Head title={title} />
            <aside
                className={cn(
                    'bg-sage-900 text-cream sticky top-0 hidden h-svh shrink-0 flex-col overflow-y-auto p-3 lg:flex print:hidden',
                    collapsed ? 'w-18' : 'w-60',
                )}
            >
                <Link href="/admin" className={cn('mb-6 flex h-16 items-center', collapsed ? 'justify-center' : 'px-2')}>
                    {collapsed ? <Logo variant="mark" size="sm" /> : <Logo variant="white" size="sm" />}
                </Link>
                <nav className="flex-1 space-y-1" aria-label="Admin">
                    {DAILY.map((item) => renderLink(item, collapsed))}
                    {setup.length > 0 && <div className="my-3 border-t border-white/15" />}
                    {setup.map((item) => renderLink(item, collapsed))}
                </nav>
                <div className="mt-4 border-t border-white/15 pt-3">
                    {!collapsed && <p className="truncate px-3 pb-1 text-sm">{user?.name}</p>}
                    {logOut(collapsed)}
                    <button
                        type="button"
                        onClick={toggle}
                        aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                        className={cn(
                            'flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-white/10',
                            collapsed && 'justify-center',
                        )}
                    >
                        {collapsed ? <PanelLeftOpen className="size-5" /> : <PanelLeftClose className="size-5" />}
                        {!collapsed && 'Collapse'}
                    </button>
                </div>
            </aside>

            <div className="min-w-0 flex-1 pb-24 lg:pb-10">
                <header className="flex flex-wrap items-center justify-between gap-3 px-4 pt-6 pb-5 sm:px-8 lg:pt-8">
                    <Logo variant="mono" size="sm" lazy className="hidden print:block" />
                    <h1 className="text-4xl">{title}</h1>
                    <div className="flex flex-wrap gap-2 print:hidden">{actions}</div>
                </header>
                <main className="px-4 sm:px-8">{children}</main>
            </div>

            {more && (
                <div className="bg-sage-900 text-cream fixed inset-x-0 bottom-16 z-40 max-h-[70svh] overflow-y-auto rounded-t-2xl p-4 lg:hidden">
                    {[...DAILY.slice(MOBILE.length), ...setup].map((item) => renderLink(item, false))}
                    {logOut(false)}
                </div>
            )}
            <nav
                className="bg-sage-900 text-cream fixed inset-x-0 bottom-0 z-40 grid h-16 grid-cols-5 border-t border-white/15 lg:hidden print:hidden"
                aria-label="Admin, mobile"
            >
                {MOBILE.map(({ href, label, icon: Icon }) => (
                    <Link
                        key={href}
                        // A phone has room for one day at a time.
                        href={href === '/admin/calendar' ? `${href}?view=day` : href}
                        aria-current={isActive(href) ? 'page' : undefined}
                        className={cn('flex flex-col items-center justify-center gap-1 text-[11px] font-medium', isActive(href) && 'bg-white/15')}
                    >
                        <Icon aria-hidden className="size-5" /> {label}
                    </Link>
                ))}
                <button
                    type="button"
                    aria-expanded={more}
                    onClick={() => setMore(!more)}
                    className="flex flex-col items-center justify-center gap-1 text-[11px] font-medium"
                >
                    {more ? <X aria-hidden className="size-5" /> : <Menu aria-hidden className="size-5" />} More
                </button>
            </nav>
        </div>
    );
}
