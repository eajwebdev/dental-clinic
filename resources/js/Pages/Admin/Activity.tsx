import { activityText } from '@/Components/admin/ActivityText';
import { Pagination, Panel } from '@/Components/admin/ui';
import AdminLayout from '@/Layouts/AdminLayout';
import { LogEntry, Paginated } from '@/types/admin';
import { Link } from '@inertiajs/react';

type Entry = LogEntry & { bookingId: number | null; reference: string | null };

export default function Activity({ entries }: { entries: Paginated<Entry> }) {
    return (
        <AdminLayout title="Activity">
            <Panel>
                {entries.data.length === 0 && <p>Nothing yet. Every booking change will show here.</p>}
                <ol className="divide-y">
                    {entries.data.map((entry) => (
                        <li key={entry.id} className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3">
                            <span>
                                {entry.reference && (
                                    <Link href={`/admin/bookings/${entry.bookingId}`} className="font-medium underline">
                                        {entry.reference}
                                    </Link>
                                )}{' '}
                                {activityText(entry)}
                            </span>
                            <span className="text-muted-foreground text-sm">
                                {entry.by}, {entry.at}
                            </span>
                        </li>
                    ))}
                </ol>
            </Panel>
            <Pagination page={entries} />
        </AdminLayout>
    );
}
