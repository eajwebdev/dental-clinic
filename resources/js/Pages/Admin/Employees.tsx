import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import AdminLayout from '@/Layouts/AdminLayout';
import { CAMERA_PROBLEMS, loadFaceApi, readFace, useCamera } from '@/lib/face';
import { router, useForm } from '@inertiajs/react';
import { CircleAlert, LoaderCircle, ScanFace, UserRound } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface Employee {
    id: number;
    name: string;
    position: string | null;
    phone: string | null;
    is_active: boolean;
    enrolledAt: string | null;
    photo: string | null;
}

const PROMPTS = ['Look straight at the camera.', 'Turn your head a little to the left.', 'Turn your head a little to the right.'];

function EmployeeForm({ employee, onDone }: { employee: Employee | null; onDone: () => void }) {
    const form = useForm({
        name: employee?.name ?? '',
        position: employee?.position ?? '',
        phone: employee?.phone ?? '',
        is_active: employee?.is_active ?? true,
    });
    const { data, setData, errors } = form;
    const options = { preserveScroll: true, onSuccess: onDone };

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                if (employee) form.put(`/admin/employees/${employee.id}`, options);
                else form.post('/admin/employees', options);
            }}
        >
            <Field id="name" label="Full name" error={errors.name}>
                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field id="position" label="Position" hint="Optional" error={errors.position}>
                    <Input id="position" value={data.position} onChange={(e) => setData('position', e.target.value)} />
                </Field>
                <Field id="phone" label="Phone" hint="Optional" error={errors.phone}>
                    <Input id="phone" type="tel" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                </Field>
            </div>
            <label className="flex min-h-11 items-center gap-3">
                <Checkbox checked={data.is_active} onCheckedChange={(checked) => setData('is_active', checked === true)} /> Still working here
            </label>
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {employee ? 'Save employee' : 'Add employee'}
                </Button>
                {employee && (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Close
                    </Button>
                )}
            </div>
        </form>
    );
}

function EnrollDialog({ employee, onClose }: { employee: Employee; onClose: () => void }) {
    const video = useRef<HTMLVideoElement>(null);
    const camera = useCamera(video);
    const [modelsReady, setModelsReady] = useState(false);
    const [samples, setSamples] = useState<number[][]>([]);
    const [photo, setPhoto] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);

    useEffect(() => {
        loadFaceApi()
            .then(() => setModelsReady(true))
            .catch(() => setProblem('Face recognition could not load. Check the internet connection and try again.'));
    }, []);

    const capture = async () => {
        if (!video.current) return;
        setBusy(true);
        setProblem(null);
        const face = await readFace(video.current);
        setBusy(false);
        if (!face.ok) return setProblem(face.problem);

        const next = [...samples, face.descriptor];
        setSamples(next);
        if (!photo) setPhoto(face.photo);
        if (next.length < PROMPTS.length) return;

        setBusy(true);
        router.put(
            `/admin/employees/${employee.id}/face`,
            { descriptors: next, photo: photo ?? face.photo },
            {
                preserveScroll: true,
                onSuccess: onClose,
                onError: (errors) => {
                    setProblem(Object.values(errors)[0] ?? 'The face could not be saved.');
                    setSamples([]);
                    setPhoto(null);
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const cameraProblem = camera !== 'starting' && camera !== 'ready' ? CAMERA_PROBLEMS[camera] : null;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[95dvh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl sm:max-w-xl">
                <DialogTitle className="text-2xl">Register {employee.name}</DialogTitle>
                <DialogDescription>
                    Takes {PROMPTS.length} quick photos. Only {employee.name.split(' ')[0]} should be in front of the camera, in good light.
                </DialogDescription>
                <div className="relative aspect-[4/3] overflow-hidden rounded-xl bg-black">
                    <video ref={video} playsInline muted className="size-full -scale-x-100 object-cover" aria-label="Camera preview" />
                    {(camera === 'starting' || !modelsReady) && !cameraProblem && (
                        <p className="absolute inset-x-0 bottom-0 flex items-center justify-center gap-2 bg-black/60 p-3 text-white">
                            <LoaderCircle className="size-4 animate-spin" /> Getting the camera ready…
                        </p>
                    )}
                </div>
                <ol className="flex gap-2" aria-label="Photos taken">
                    {PROMPTS.map((prompt, i) => (
                        <li
                            key={prompt}
                            className={i < samples.length ? 'bg-sage-700 h-2 flex-1 rounded-full' : 'bg-sage-100 h-2 flex-1 rounded-full'}
                        >
                            <span className="sr-only">
                                Photo {i + 1} {i < samples.length ? 'taken' : 'not taken'}
                            </span>
                        </li>
                    ))}
                </ol>
                <p aria-live="polite" className="text-lg font-medium">
                    {samples.length < PROMPTS.length ? PROMPTS[samples.length] : 'Saving…'}
                </p>
                {(cameraProblem || problem) && (
                    <p className="flex items-center gap-2 font-medium text-[#8a302d]">
                        <CircleAlert className="size-5 shrink-0" /> {cameraProblem ?? problem}
                    </p>
                )}
                <div className="flex justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button disabled={camera !== 'ready' || !modelsReady || busy} onClick={capture}>
                        {busy ? <LoaderCircle className="animate-spin" /> : <ScanFace />} Take photo {Math.min(samples.length + 1, PROMPTS.length)} of{' '}
                        {PROMPTS.length}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

export default function Employees({ employees }: { employees: Employee[] }) {
    const [editing, setEditing] = useState<Employee | null>(null);
    const [enrolling, setEnrolling] = useState<Employee | null>(null);
    const [forgetting, setForgetting] = useState<Employee | null>(null);
    const [formKey, setFormKey] = useState(0);

    return (
        <AdminLayout title="Employees">
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_24rem]">
                <Panel>
                    {employees.length === 0 && <p className="text-muted-foreground">Add the people who clock in, then register each face.</p>}
                    <ul className="divide-y">
                        {employees.map((employee) => (
                            <li key={employee.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div className="flex items-center gap-3">
                                    {employee.photo ? (
                                        <img src={employee.photo} alt="" className="size-12 rounded-full object-cover" />
                                    ) : (
                                        <span className="bg-sage-100 text-sage-900 flex size-12 items-center justify-center rounded-full">
                                            <UserRound aria-hidden className="size-6" />
                                        </span>
                                    )}
                                    <div>
                                        <p className="font-medium">
                                            {employee.name}
                                            {!employee.is_active && <span className="text-muted-foreground font-normal"> (left)</span>}
                                        </p>
                                        <p className="text-muted-foreground text-sm">
                                            {[
                                                employee.position,
                                                employee.enrolledAt ? `Face registered ${employee.enrolledAt}` : 'No face registered',
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex flex-wrap gap-1">
                                    {employee.is_active && (
                                        <Button variant={employee.enrolledAt ? 'outline' : 'default'} onClick={() => setEnrolling(employee)}>
                                            <ScanFace /> {employee.enrolledAt ? 'Register again' : 'Register face'}
                                        </Button>
                                    )}
                                    <Button variant="outline" onClick={() => setEditing(employee)}>
                                        Edit<span className="sr-only"> {employee.name}</span>
                                    </Button>
                                    {employee.enrolledAt && (
                                        <Button variant="link" className="text-destructive" onClick={() => setForgetting(employee)}>
                                            Delete face<span className="sr-only"> of {employee.name}</span>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title={editing ? `Edit ${editing.name}` : 'Add an employee'}>
                    <EmployeeForm
                        key={editing?.id ?? `new-${formKey}`}
                        employee={editing}
                        onDone={() => {
                            setEditing(null);
                            setFormKey(formKey + 1);
                        }}
                    />
                    <p className="text-muted-foreground mt-5 text-sm">
                        Face data is a set of numbers kept on the clinic's server. It is used only to clock people in. Delete it when someone leaves.
                    </p>
                </Panel>
            </div>

            {enrolling && <EnrollDialog employee={enrolling} onClose={() => setEnrolling(null)} />}
            <ConfirmDialog
                open={forgetting !== null}
                title={`Delete ${forgetting?.name}'s face data?`}
                confirmLabel="Delete face data"
                destructive
                onConfirm={() =>
                    router.delete(`/admin/employees/${forgetting?.id}/face`, { preserveScroll: true, onFinish: () => setForgetting(null) })
                }
                onClose={() => setForgetting(null)}
            >
                <p>They can no longer clock in with their face until it is registered again. Past times stay.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
