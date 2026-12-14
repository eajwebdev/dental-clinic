import { LogEntry } from '@/types/admin';

const ACTIONS: Record<string, string> = {
    created: 'Booked',
    confirmed: 'Confirmed',
    completed: 'Marked completed',
    no_show: 'Marked no-show',
    cancelled: 'Cancelled',
    rescheduled: 'Rescheduled',
    paid: 'Paid',
    payment_voided: 'Voided payment of',
};

export function activityText(entry: LogEntry): string {
    const changes = entry.changes ?? {};
    const parts = [ACTIONS[entry.action] ?? entry.action];
    if (entry.action === 'rescheduled') parts.push(`from ${changes.from} to ${changes.to}`);
    if (entry.action === 'created' && changes.source) parts.push(`(${String(changes.source).replace('_', '-')})`);
    if (changes.amount) parts.push(`${changes.amount} by ${changes.method}`);
    if (changes.over_limit) parts.push('over the limit');
    return parts.join(' ');
}
