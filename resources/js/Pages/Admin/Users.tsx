import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import InputError from '@/Components/input-error';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { SharedData } from '@/types';
import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface User {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'staff';
}

function UserForm({ user, onDone }: { user: User | null; onDone: () => void }) {
    const form = useForm({ name: user?.name ?? '', email: user?.email ?? '', role: user?.role ?? 'staff', password: '' });
    const { data, setData, errors } = form;
    const options = { preserveScroll: true, onSuccess: onDone };

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                if (user) form.put(`/admin/users/${user.id}`, options);
                else form.post('/admin/users', options);
            }}
        >
            <Field id="name" label="Name" error={errors.name}>
                <Input id="name" autoComplete="off" value={data.name} onChange={(e) => setData('name', e.target.value)} />
            </Field>
            <Field id="email" label="Email" error={errors.email}>
                <Input id="email" type="email" autoComplete="off" value={data.email} onChange={(e) => setData('email', e.target.value)} />
            </Field>
            <Field id="role" label="Role" error={errors.role}>
                <NativeSelect id="role" value={data.role} onChange={(e) => setData('role', e.target.value as User['role'])}>
                    <option value="staff">Staff: bookings and patients</option>
                    <option value="admin">Admin: everything</option>
                </NativeSelect>
            </Field>
            <Field
                id="password"
                label={user ? 'New password' : 'Password'}
                hint={user ? 'Blank keeps the current one' : undefined}
                error={errors.password}
            >
                <Input
                    id="password"
                    type="password"
                    autoComplete="new-password"
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                />
            </Field>
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {user ? 'Save user' : 'Add user'}
                </Button>
                {user && (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Close
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function Users({ users }: { users: User[] }) {
    const { auth, errors } = usePage<SharedData & { errors: Record<string, string> }>().props;
    const [editing, setEditing] = useState<User | null>(null);
    const [removing, setRemoving] = useState<User | null>(null);
    const [formKey, setFormKey] = useState(0);

    return (
        <AdminLayout title="Users">
            <InputError message={errors.user} className="mb-4" />
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_24rem]">
                <Panel>
                    <ul className="divide-y">
                        {users.map((user) => (
                            <li key={user.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div className="min-w-0">
                                    <p className="font-medium">
                                        {user.name} <span className="text-muted-foreground font-normal">({user.role})</span>
                                    </p>
                                    <p className="text-muted-foreground text-sm break-all">{user.email}</p>
                                </div>
                                <div className="flex gap-1">
                                    <Button variant="outline" onClick={() => setEditing(user)}>
                                        Edit<span className="sr-only"> {user.name}</span>
                                    </Button>
                                    {user.id !== auth.user?.id && (
                                        <Button variant="link" className="text-destructive" onClick={() => setRemoving(user)}>
                                            Remove<span className="sr-only"> {user.name}</span>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title={editing ? `Edit ${editing.name}` : 'Add a user'}>
                    <UserForm
                        key={editing?.id ?? `new-${formKey}`}
                        user={editing}
                        onDone={() => {
                            setEditing(null);
                            setFormKey(formKey + 1);
                        }}
                    />
                </Panel>
            </div>
            <ConfirmDialog
                open={removing !== null}
                title={`Remove ${removing?.name}?`}
                confirmLabel="Remove user"
                destructive
                onConfirm={() => router.delete(`/admin/users/${removing?.id}`, { preserveScroll: true, onFinish: () => setRemoving(null) })}
                onClose={() => setRemoving(null)}
            >
                <p>They can no longer log in.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
