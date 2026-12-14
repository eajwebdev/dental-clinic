import AddBookingDialog from '@/Components/admin/AddBookingDialog';
import { Pagination, StatusBadge } from '@/Components/admin/ui';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatWhen } from '@/lib/format';
import { AdminBooking, Option, Paginated, SOURCE_LABELS, STATUS_LABELS } from '@/types/admin';
import { Link, router } from '@inertiajs/react';
import { Download, Search } from 'lucide-react';
import { FormEvent } from 'react';

interface Props {
    bookings: Paginated<AdminBooking>;
    filters: Partial<Record<'search' | 'status' | 'source' | 'doctor' | 'service' | 'from' | 'to', string>>;
    services: Option[];
    doctors: { id: number; short_name: string }[];
}

export default function BookingsIndex({ bookings, filters, services, doctors }: Props) {
    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const values = Object.fromEntries([...new FormData(event.currentTarget)].filter(([, value]) => value !== ''));
        router.get('/admin/bookings', values as Record<string, string>, { preserveState: true });
    };
    const query = new URLSearchParams(filters as Record<string, string>).toString();

    const selects = [
        { name: 'status', label: 'Status', options: Object.entries(STATUS_LABELS) },
        { name: 'source', label: 'Source', options: Object.entries(SOURCE_LABELS) },
        { name: 'doctor', label: 'Doctor', options: doctors.map((doctor) => [String(doctor.id), doctor.short_name]) },
        { name: 'service', label: 'Service', options: services.map((service) => [String(service.id), service.name]) },
    ] as const;

    return (
        <AdminLayout
            title="Bookings"
            actions={
                <>
                    <Button variant="outline" asChild>
                        <a href={`/admin/bookings/export${query && `?${query}`}`}>
                            <Download /> Export CSV
                        </a>
                    </Button>
                    <AddBookingDialog />
                </>
            }
        >
            <form key={query} onSubmit={apply} className="bg-paper grid grid-cols-2 gap-3 rounded-2xl border p-4 md:grid-cols-4 xl:grid-cols-8">
                <label className="col-span-2 text-sm font-medium">
                    Search
                    <Input name="search" className="mt-1" placeholder="Name, mobile or reference" defaultValue={filters.search} />
                </label>
                {selects.map((select) => (
                    <label key={select.name} className="text-sm font-medium">
                        {select.label}
                        <NativeSelect name={select.name} className="mt-1" defaultValue={filters[select.name] ?? ''}>
                            <option value="">All</option>
                            {select.options.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                    </label>
                ))}
                <label className="text-sm font-medium">
                    From
                    <Input type="date" name="from" className="mt-1" defaultValue={filters.from} />
                </label>
                <label className="text-sm font-medium">
                    To
                    <Input type="date" name="to" className="mt-1" defaultValue={filters.to} />
                </label>
                <div className="col-span-full flex gap-2">
                    <Button type="submit">
                        <Search /> Apply
                    </Button>
                    {query && (
                        <Button variant="ghost" asChild>
                            <Link href="/admin/bookings">Clear</Link>
                        </Button>
                    )}
                </div>
            </form>

            {bookings.data.length === 0 ? (
                <p className="mt-8 text-center">No bookings match. Try clearing the filters.</p>
            ) : (
                <div className="bg-paper mt-5 overflow-hidden rounded-2xl border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-sage-100 hidden md:table-header-group">
                            <tr>
                                {['When', 'Patient', 'Service', 'Doctor', 'Source', 'Status'].map((heading) => (
                                    <th key={heading} scope="col" className="px-4 py-3 font-semibold">
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {bookings.data.map((booking) => (
                                <tr
                                    key={booking.id}
                                    className="hover:bg-sage-100/60 relative grid grid-cols-[1fr_auto] gap-x-3 px-4 py-3 md:table-row md:p-0"
                                >
                                    <td className="font-medium tabular-nums md:px-4 md:py-3">{formatWhen(booking.date, booking.time)}</td>
                                    <td className="order-2 md:px-4 md:py-3">
                                        {/* The stretched link makes the whole row tappable. */}
                                        <Link
                                            href={`/admin/bookings/${booking.id}`}
                                            className="font-medium after:absolute after:inset-0 hover:underline"
                                        >
                                            {booking.name}
                                        </Link>
                                        <span className="text-muted-foreground block tabular-nums">{booking.phone}</span>
                                    </td>
                                    <td className="order-3 col-span-2 md:px-4 md:py-3">{booking.service ?? 'Consultation'}</td>
                                    <td className="hidden md:table-cell md:px-4 md:py-3">{booking.doctor ?? 'No preference'}</td>
                                    <td className="hidden md:table-cell md:px-4 md:py-3">{SOURCE_LABELS[booking.source]}</td>
                                    <td className="order-1 md:px-4 md:py-3">
                                        <StatusBadge status={booking.status} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={bookings} />
        </AdminLayout>
    );
}
