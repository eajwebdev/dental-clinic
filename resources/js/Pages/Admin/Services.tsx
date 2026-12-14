import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatPeso } from '@/lib/format';
import { Service as PublicService } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Service extends PublicService {
    sort: number;
    is_active: boolean;
}

function ServiceForm({ service, onDone }: { service: Service | null; onDone: () => void }) {
    const form = useForm({
        name: service?.name ?? '',
        description: service?.description ?? '',
        duration_minutes: service?.duration_minutes ?? 60,
        price_from: service?.price_from ?? ('' as number | ''),
        sort: service?.sort ?? 0,
        is_active: service?.is_active ?? true,
    });
    const { data, setData, errors } = form;
    const options = { preserveScroll: true, onSuccess: onDone };

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                if (service) form.put(`/admin/services/${service.id}`, options);
                else form.post('/admin/services', options);
            }}
        >
            <Field id="name" label="Name" error={errors.name}>
                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
            </Field>
            <Field id="description" label="Description" error={errors.description}>
                <Textarea id="description" maxLength={500} value={data.description} onChange={(e) => setData('description', e.target.value)} />
            </Field>
            <div className="grid grid-cols-3 gap-3">
                <Field id="duration" label="Minutes" error={errors.duration_minutes}>
                    <Input
                        id="duration"
                        type="number"
                        min={5}
                        value={data.duration_minutes}
                        onChange={(e) => setData('duration_minutes', Number(e.target.value))}
                    />
                </Field>
                <Field id="price" label="From (₱)" hint="Optional" error={errors.price_from}>
                    <Input
                        id="price"
                        type="number"
                        min={0}
                        value={data.price_from}
                        onChange={(e) => setData('price_from', e.target.value === '' ? '' : Number(e.target.value))}
                    />
                </Field>
                <Field id="sort" label="Order" hint="Lowest first" error={errors.sort}>
                    <Input id="sort" type="number" min={0} value={data.sort} onChange={(e) => setData('sort', Number(e.target.value))} />
                </Field>
            </div>
            <label className="flex min-h-11 items-center gap-3">
                <Checkbox checked={data.is_active} onCheckedChange={(checked) => setData('is_active', checked === true)} /> Show on the website
            </label>
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {service ? 'Save service' : 'Add service'}
                </Button>
                {service && (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Close
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function Services({ services }: { services: Service[] }) {
    const [editing, setEditing] = useState<Service | null>(null);
    const [deleting, setDeleting] = useState<Service | null>(null);
    const [formKey, setFormKey] = useState(0);

    return (
        <AdminLayout title="Services">
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_24rem]">
                <Panel>
                    <ul className="divide-y">
                        {services.map((service) => (
                            <li key={service.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div>
                                    <p className="font-medium">
                                        {service.name}
                                        {!service.is_active && <span className="text-muted-foreground font-normal"> (hidden)</span>}
                                    </p>
                                    <p className="text-muted-foreground text-sm">
                                        {service.duration_minutes} min
                                        {service.price_from !== null && `, from ${formatPeso(service.price_from)}`}
                                    </p>
                                </div>
                                <div className="flex gap-1">
                                    <Button variant="outline" onClick={() => setEditing(service)}>
                                        Edit<span className="sr-only"> {service.name}</span>
                                    </Button>
                                    <Button variant="link" className="text-destructive" onClick={() => setDeleting(service)}>
                                        Delete<span className="sr-only"> {service.name}</span>
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title={editing ? `Edit ${editing.name}` : 'Add a service'}>
                    <ServiceForm
                        key={editing?.id ?? `new-${formKey}`}
                        service={editing}
                        onDone={() => {
                            setEditing(null);
                            setFormKey(formKey + 1);
                        }}
                    />
                </Panel>
            </div>
            <ConfirmDialog
                open={deleting !== null}
                title={`Delete ${deleting?.name}?`}
                confirmLabel="Delete service"
                destructive
                onConfirm={() => router.delete(`/admin/services/${deleting?.id}`, { preserveScroll: true, onFinish: () => setDeleting(null) })}
                onClose={() => setDeleting(null)}
            >
                <p>Past bookings stay, but they will no longer show this service. To keep it on record, hide it instead.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
