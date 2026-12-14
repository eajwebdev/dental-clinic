import { Pagination, Panel } from '@/Components/admin/ui';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate } from '@/lib/format';
import { Paginated } from '@/types/admin';
import { Link, router } from '@inertiajs/react';

interface Patient {
    id: number;
    name: string;
    phone: string;
    email: string | null;
    visits: number;
    last: string | null;
}

export default function Patients({ patients, search }: { patients: Paginated<Patient>; search: string }) {
    return (
        <AdminLayout title="Patients">
            <form
                className="mb-5 flex max-w-lg gap-2"
                onSubmit={(event) => {
                    event.preventDefault();
                    router.get('/admin/patients', { search: String(new FormData(event.currentTarget).get('search')) });
                }}
            >
                <Input name="search" aria-label="Search patients" placeholder="Name or mobile number" defaultValue={search} />
                <Button type="submit">Search</Button>
            </form>
            <Panel>
                {patients.data.length === 0 && <p>{search ? 'No patients match.' : 'Patients appear here after their first booking.'}</p>}
                <ul className="divide-y">
                    {patients.data.map((patient) => (
                        <li key={patient.id}>
                            <Link
                                href={`/admin/patients/${patient.id}`}
                                className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3 hover:underline"
                            >
                                <span>
                                    <span className="font-medium">{patient.name}</span>
                                    <span className="text-muted-foreground block text-sm tabular-nums">
                                        {[patient.phone, patient.email].filter(Boolean).join(' · ')}
                                    </span>
                                </span>
                                <span className="text-sm">
                                    {patient.visits} {patient.visits === 1 ? 'booking' : 'bookings'}
                                    {patient.last && `, latest ${formatDate(patient.last, 'MMM d, yyyy')}`}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            </Panel>
            <Pagination page={patients} />
        </AdminLayout>
    );
}
