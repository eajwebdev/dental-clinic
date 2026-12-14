import Field from '@/Components/Field';
import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import SlotFields from './SlotFields';

interface Service {
    id: number;
    name: string;
}

const BLANK = {
    source: 'messenger',
    date: '',
    time: '',
    service_id: null as number | null,
    doctor_id: null as number | null,
    name: '',
    phone: '',
    email: '',
    is_new_patient: true,
    notes: '',
    admin_notes: '',
};

export default function AddBookingDialog() {
    const [open, setOpen] = useState(false);
    const [services, setServices] = useState<Service[]>([]);
    const form = useForm(BLANK);
    const { data, setData, processing } = form;
    const errors = form.errors as Partial<Record<string, string>>;

    useEffect(() => {
        if (!open || services.length) return;
        fetch('/admin/service-options', { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .then(setServices)
            .catch(() => undefined);
    }, [open, services.length]);

    const save = (force: boolean) => {
        form.transform((current) => ({ ...current, force }));
        form.post('/admin/bookings', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                form.clearErrors();
                setOpen(false);
            },
        });
    };

    return (
        <>
            <Button onClick={() => setOpen(true)}>
                <Plus /> Add booking
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    className="h-dvh max-w-2xl content-start overflow-y-auto sm:h-auto sm:max-h-[92dvh] sm:rounded-2xl"
                    onInteractOutside={(event) => event.preventDefault()}
                >
                    <DialogTitle className="text-2xl">Add booking</DialogTitle>
                    <DialogDescription>For Messenger, walk-in and phone patients. It counts toward the day's limit right away.</DialogDescription>
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            save(false);
                        }}
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field id="source" label="Where did they book?" error={errors.source}>
                                <NativeSelect id="source" value={data.source} onChange={(e) => setData('source', e.target.value)}>
                                    <option value="messenger">Messenger</option>
                                    <option value="walk_in">Walk-in</option>
                                    <option value="phone">Phone</option>
                                </NativeSelect>
                            </Field>
                            <Field id="service" label="Service" error={errors.service_id}>
                                <NativeSelect
                                    id="service"
                                    value={data.service_id ?? ''}
                                    onChange={(e) => setData('service_id', e.target.value ? Number(e.target.value) : null)}
                                >
                                    <option value="">Not sure / Consultation</option>
                                    {services.map((service) => (
                                        <option key={service.id} value={service.id}>
                                            {service.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                        <SlotFields
                            date={data.date}
                            time={data.time}
                            doctorId={data.doctor_id}
                            errors={errors}
                            onChange={(values) => setData((current) => ({ ...current, ...values }))}
                        />
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field id="patient-name" label="Patient name" error={errors.name}>
                                <Input id="patient-name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                            </Field>
                            <Field id="patient-phone" label="Mobile number" error={errors.phone}>
                                <Input id="patient-phone" type="tel" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                            </Field>
                            <Field id="patient-email" label="Email (optional)" error={errors.email}>
                                <Input id="patient-email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                            </Field>
                        </div>
                        <label className="flex min-h-11 items-center gap-3 text-sm">
                            <Checkbox checked={data.is_new_patient} onCheckedChange={(checked) => setData('is_new_patient', checked === true)} />
                            New patient
                        </label>
                        <Field id="staff-notes" label="Staff notes (patients never see these)" error={errors.admin_notes}>
                            <Textarea id="staff-notes" value={data.admin_notes} onChange={(e) => setData('admin_notes', e.target.value)} />
                        </Field>

                        {errors.booking && (
                            <div role="alert" className="border-limited rounded-lg border bg-[#fbf1dc] p-4">
                                <p className="font-medium">{errors.can_force ? 'This would go over your limit.' : errors.booking}</p>
                                {errors.can_force && (
                                    <>
                                        <p className="mt-1 text-sm">
                                            The day or time is already full. You can still add this patient if the clinic can take them.
                                        </p>
                                        <Button type="button" variant="outline" className="mt-3" disabled={processing} onClick={() => save(true)}>
                                            Add anyway
                                        </Button>
                                    </>
                                )}
                            </div>
                        )}
                        <InputError message={errors.is_new_patient} />
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Close
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Add booking
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
