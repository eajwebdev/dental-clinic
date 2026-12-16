import { Panel } from '@/Components/admin/ui';
import { Button } from '@/Components/ui/button';
import AdminLayout from '@/Layouts/AdminLayout';
import { CAMERA_PROBLEMS, currentPosition, loadFaceApi, readFace, useCamera } from '@/lib/face';
import { cn } from '@/lib/utils';
import { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, LoaderCircle, MapPin, ScanFace } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface Props {
    requireLocation: boolean;
    enrolled: number;
    today: { id: number; name: string; type: 'in' | 'out'; time: string }[];
}

type Step = 'idle' | 'scanning' | 'locating' | 'sending';

const STEP_LABELS: Record<Step, string> = {
    idle: 'Scan my face',
    scanning: 'Looking…',
    locating: 'Checking location…',
    sending: 'Saving…',
};

export default function Clock({ requireLocation, enrolled, today }: Props) {
    const { props } = usePage<SharedData>();
    const video = useRef<HTMLVideoElement>(null);
    const camera = useCamera(video);
    const [modelsReady, setModelsReady] = useState(false);
    const [step, setStep] = useState<Step>('idle');
    const [problem, setProblem] = useState<string | null>(null);
    const [done, setDone] = useState<string | null>(null);

    useEffect(() => {
        loadFaceApi()
            .then(() => setModelsReady(true))
            .catch(() => setProblem('Face recognition could not load. Check the internet connection and reload.'));
    }, []);

    // The message clears itself so the next person sees a fresh screen.
    useEffect(() => {
        if (!done && !problem) return;
        const timer = setTimeout(() => {
            setDone(null);
            setProblem(null);
        }, 8000);
        return () => clearTimeout(timer);
    }, [done, problem]);

    const scan = async () => {
        if (!video.current) return;
        setProblem(null);
        setDone(null);
        setStep('scanning');
        try {
            const face = await readFace(video.current);
            if (!face.ok) throw new Error(face.problem);

            let location = {};
            if (requireLocation) {
                setStep('locating');
                location = await currentPosition();
            }

            setStep('sending');
            router.post(
                '/admin/clock',
                { descriptor: face.descriptor, photo: face.photo, ...location },
                {
                    preserveScroll: true,
                    onSuccess: (page) => setDone((page.props as unknown as SharedData).flash.success),
                    onError: (errors) => setProblem(Object.values(errors)[0] ?? 'Something went wrong. Try again.'),
                    onFinish: () => setStep('idle'),
                },
            );
        } catch (error) {
            setProblem(error instanceof Error ? error.message : 'Something went wrong. Try again.');
            setStep('idle');
        }
    };

    const cameraProblem = camera !== 'starting' && camera !== 'ready' ? CAMERA_PROBLEMS[camera] : null;
    const ready = camera === 'ready' && modelsReady && step === 'idle';

    return (
        <AdminLayout title="Time clock">
            <div className="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">
                <Panel>
                    <div className="relative mx-auto aspect-[4/3] max-w-2xl overflow-hidden rounded-xl bg-black">
                        <video ref={video} playsInline muted className="size-full -scale-x-100 object-cover" aria-label="Camera preview" />
                        {/* A guide oval helps people put their face where the detector looks for it. */}
                        <div aria-hidden className="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div className="h-[70%] w-[42%] rounded-[50%] border-4 border-dashed border-white/60" />
                        </div>
                        {(camera === 'starting' || !modelsReady) && !cameraProblem && (
                            <p className="absolute inset-x-0 bottom-0 flex items-center justify-center gap-2 bg-black/60 p-3 text-white">
                                <LoaderCircle className="size-4 animate-spin" /> Getting the camera ready…
                            </p>
                        )}
                    </div>

                    <div aria-live="polite" className="mx-auto mt-4 max-w-2xl">
                        {done && (
                            <p className="bg-sage-100 border-sage-500 text-sage-900 flex items-center gap-3 rounded-xl border p-4 text-lg font-semibold">
                                <CircleCheck className="size-6 shrink-0" /> {done}
                            </p>
                        )}
                        {(problem || cameraProblem) && (
                            <p className="flex items-center gap-3 rounded-xl border border-[#e0aaa7] bg-[#f8e7e5] p-4 font-medium text-[#8a302d]">
                                <CircleAlert className="size-6 shrink-0" /> {cameraProblem ?? problem}
                            </p>
                        )}
                    </div>

                    <div className="mx-auto mt-4 flex max-w-2xl flex-col items-center gap-3">
                        <Button size="lg" className="h-14 w-full max-w-sm text-lg" disabled={!ready} onClick={scan}>
                            {step === 'idle' ? <ScanFace className="size-6" /> : <LoaderCircle className="size-5 animate-spin" />}
                            {STEP_LABELS[step]}
                        </Button>
                        <p className="text-muted-foreground text-center text-sm">
                            The first scan of the day clocks you in, the next one clocks you out.
                            {requireLocation && (
                                <span className="mt-1 flex items-center justify-center gap-1">
                                    <MapPin aria-hidden className="size-4" /> Your location is checked against the clinic.
                                </span>
                            )}
                        </p>
                        {enrolled === 0 && (
                            <p className="text-sm font-medium">
                                No faces registered yet.{' '}
                                {props.auth.user?.isAdmin && (
                                    <Link href="/admin/employees" className="underline">
                                        Register them on the Employees page.
                                    </Link>
                                )}
                            </p>
                        )}
                    </div>
                </Panel>

                <Panel title="Today">
                    {today.length === 0 && <p className="text-muted-foreground">Nobody has clocked in yet.</p>}
                    <ul className="divide-y">
                        {today.map((entry) => (
                            <li key={entry.id} className="flex items-center justify-between gap-3 py-2.5">
                                <span className="font-medium">{entry.name}</span>
                                <span className="flex items-center gap-2 text-sm tabular-nums">
                                    <span
                                        className={cn(
                                            'rounded-full border px-2 py-0.5 text-xs font-semibold',
                                            entry.type === 'in'
                                                ? 'bg-sage-100 border-sage-500 text-sage-900'
                                                : 'border-closed bg-white text-[#62625b]',
                                        )}
                                    >
                                        {entry.type === 'in' ? 'In' : 'Out'}
                                    </span>
                                    {entry.time}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>
        </AdminLayout>
    );
}
