import { Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import AdminLayout from '@/Layouts/AdminLayout';
import { WEEKDAYS } from '@/types/admin';
import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';

interface Doctor {
    id: number;
    name: string;
    short_name: string;
    title: string | null;
    bio: string | null;
    credentials: string | null;
    working_days: number[];
    sort: number;
    is_active: boolean;
    photo: string | null;
}

function DoctorForm({ doctor, onDone }: { doctor: Doctor | null; onDone?: () => void }) {
    const prefix = `doctor-${doctor?.id ?? 'new'}`;
    const form = useForm({
        name: doctor?.name ?? '',
        short_name: doctor?.short_name ?? '',
        title: doctor?.title ?? '',
        bio: doctor?.bio ?? '',
        credentials: doctor?.credentials ?? '',
        working_days: doctor?.working_days ?? [1, 2, 3, 4, 5, 6],
        sort: doctor?.sort ?? 10,
        is_active: doctor?.is_active ?? true,
        photo: null as File | null,
    });
    const { data, setData, errors } = form;

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                // PHP reads uploads only from POST, so an update is a POST with _method.
                form.transform((current) => ({ ...current, ...(doctor && { _method: 'PUT' }) }) as never);
                form.post(doctor ? `/admin/doctors/${doctor.id}` : '/admin/doctors', {
                    preserveScroll: true,
                    onSuccess: () => {
                        setData('photo', null);
                        onDone?.();
                    },
                });
            }}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <Field id={`${prefix}-name`} label="Full name" error={errors.name}>
                    <Input id={`${prefix}-name`} value={data.name} onChange={(e) => setData('name', e.target.value)} />
                </Field>
                <Field id={`${prefix}-short`} label="Name on the calendar" error={errors.short_name}>
                    <Input id={`${prefix}-short`} value={data.short_name} onChange={(e) => setData('short_name', e.target.value)} />
                </Field>
            </div>
            <Field id={`${prefix}-title`} label="Title" error={errors.title}>
                <Input id={`${prefix}-title`} value={data.title} onChange={(e) => setData('title', e.target.value)} />
            </Field>
            <Field id={`${prefix}-bio`} label="Short bio" error={errors.bio}>
                <Textarea id={`${prefix}-bio`} value={data.bio} onChange={(e) => setData('bio', e.target.value)} />
            </Field>
            <Field id={`${prefix}-credentials`} label="Credentials" error={errors.credentials}>
                <Textarea id={`${prefix}-credentials`} value={data.credentials} onChange={(e) => setData('credentials', e.target.value)} />
            </Field>
            <fieldset>
                <legend className="mb-1 text-sm font-medium">Usual working days</legend>
                <div className="flex flex-wrap gap-x-5">
                    {WEEKDAYS.map((name, day) => (
                        <label key={name} className="flex min-h-11 items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.working_days.includes(day)}
                                onCheckedChange={(checked) =>
                                    setData(
                                        'working_days',
                                        checked ? [...data.working_days, day].sort() : data.working_days.filter((item) => item !== day),
                                    )
                                }
                            />
                            {name.slice(0, 3)}
                        </label>
                    ))}
                </div>
                <InputError message={errors.working_days} />
            </fieldset>
            <div className="flex items-end gap-4">
                {doctor?.photo && <img src={doctor.photo} alt="" className="h-20 w-16 rounded-lg object-cover" />}
                <div className="min-w-0 flex-1">
                    <Field id={`${prefix}-photo`} label="Photo" hint="JPG, PNG or WebP" error={errors.photo}>
                        <Input
                            id={`${prefix}-photo`}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) => setData('photo', e.target.files?.[0] ?? null)}
                        />
                    </Field>
                </div>
            </div>
            <label className="flex min-h-11 items-center gap-3">
                <Checkbox checked={data.is_active} onCheckedChange={(checked) => setData('is_active', checked === true)} /> Sees patients at the
                clinic
            </label>
            <Button type="submit" className="justify-self-start" disabled={form.processing}>
                {doctor ? 'Save doctor' : 'Add doctor'}
            </Button>
        </form>
    );
}

export default function Doctors({ doctors }: { doctors: Doctor[] }) {
    const [adding, setAdding] = useState(false);

    return (
        <AdminLayout
            title="Doctors"
            actions={
                <Button onClick={() => setAdding(!adding)} aria-expanded={adding}>
                    <Plus /> New doctor
                </Button>
            }
        >
            {adding && (
                <Panel title="New doctor" className="mb-5">
                    <DoctorForm doctor={null} onDone={() => setAdding(false)} />
                </Panel>
            )}
            <div className="grid items-start gap-5 xl:grid-cols-2">
                {doctors.map((doctor) => (
                    <Panel key={doctor.id} title={doctor.name}>
                        <DoctorForm doctor={doctor} />
                    </Panel>
                ))}
            </div>
        </AdminLayout>
    );
}
