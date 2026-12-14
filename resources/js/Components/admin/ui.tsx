import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { cn } from '@/lib/utils';
import { BookingStatus, Paginated, STATUS_LABELS } from '@/types/admin';
import { Link } from '@inertiajs/react';
import { Ban, CircleCheck, CircleCheckBig, CircleDashed, UserX } from 'lucide-react';
import { ReactNode } from 'react';

const STATUS = {
    pending: { icon: CircleDashed, className: 'bg-[#fbf1dc] border-limited text-[#6f4c0b]' },
    confirmed: { icon: CircleCheck, className: 'bg-sage-100 border-sage-500 text-sage-900' },
    completed: { icon: CircleCheckBig, className: 'bg-sage-700 border-sage-700 text-cream' },
    cancelled: { icon: Ban, className: 'bg-white border-closed text-[#62625b]' },
    no_show: { icon: UserX, className: 'bg-[#f8e7e5] border-[#e0aaa7] text-[#8a302d]' },
} as const;

export function StatusBadge({ status }: { status: BookingStatus }) {
    const { icon: Icon, className } = STATUS[status];
    return (
        <span className={cn('inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-semibold whitespace-nowrap', className)}>
            <Icon aria-hidden className="size-3.5" /> {STATUS_LABELS[status]}
        </span>
    );
}

export function Panel({ title, action, className, children }: { title?: string; action?: ReactNode; className?: string; children: ReactNode }) {
    return (
        <section className={cn('bg-paper rounded-2xl border p-4 sm:p-6', className)}>
            {(title || action) && (
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    {title && <h2 className="text-2xl">{title}</h2>}
                    {action}
                </div>
            )}
            {children}
        </section>
    );
}

export function Pagination({ page }: { page: Paginated<unknown> }) {
    if (!page.prev_page_url && !page.next_page_url) return null;
    return (
        <nav className="mt-4 flex items-center justify-between gap-4" aria-label="Pages">
            <p className="text-sm">
                {page.from} to {page.to} of {page.total}
            </p>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={page.prev_page_url}>Previous</Link>
                    </Button>
                )}
                {page.next_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={page.next_page_url}>Next</Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}

interface ConfirmProps {
    open: boolean;
    title: string;
    confirmLabel: string;
    destructive?: boolean;
    busy?: boolean;
    children: ReactNode;
    onConfirm: () => void;
    onClose: () => void;
}

export function ConfirmDialog({ open, title, confirmLabel, destructive, busy, children, onConfirm, onClose }: ConfirmProps) {
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90dvh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl">
                <DialogTitle className="pr-10 text-2xl">{title}</DialogTitle>
                <DialogDescription asChild>
                    <div className="text-ink">{children}</div>
                </DialogDescription>
                <div className="flex flex-wrap justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Go back
                    </Button>
                    <Button variant={destructive ? 'destructive' : 'default'} disabled={busy} onClick={onConfirm}>
                        {confirmLabel}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
