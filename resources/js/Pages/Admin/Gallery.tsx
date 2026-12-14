import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import AdminLayout from '@/Layouts/AdminLayout';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Photo {
    id: number;
    url: string;
    caption: string | null;
}

export default function Gallery({ images }: { images: Photo[] }) {
    const [removing, setRemoving] = useState<Photo | null>(null);
    const [inputKey, setInputKey] = useState(0);
    const form = useForm({ image: null as File | null, caption: '' });

    return (
        <AdminLayout title="Gallery">
            <Panel title="Add a photo" className="mb-5">
                <form
                    className="grid items-end gap-4 sm:grid-cols-[1fr_1fr_auto]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/admin/gallery', {
                            preserveScroll: true,
                            onSuccess: () => {
                                form.reset();
                                setInputKey(inputKey + 1);
                            },
                        });
                    }}
                >
                    <Field id="image" label="Photo" hint="JPG, PNG or WebP" error={form.errors.image}>
                        <Input
                            key={inputKey}
                            id="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) => form.setData('image', e.target.files?.[0] ?? null)}
                        />
                    </Field>
                    <Field id="caption" label="What it shows" hint="Read aloud to blind visitors" error={form.errors.caption}>
                        <Input id="caption" maxLength={150} value={form.data.caption} onChange={(e) => form.setData('caption', e.target.value)} />
                    </Field>
                    <Button type="submit" disabled={!form.data.image || form.processing}>
                        Upload
                    </Button>
                </form>
            </Panel>
            {images.length === 0 ? (
                <p>No photos yet. The gallery section stays hidden on the website until you add one.</p>
            ) : (
                <ul className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    {images.map((image) => (
                        <li key={image.id} className="bg-paper overflow-hidden rounded-xl border">
                            <img src={image.url} alt={image.caption ?? ''} className="aspect-[4/3] w-full object-cover" />
                            <div className="flex items-center justify-between gap-2 px-3 py-1">
                                <span className="truncate text-sm">{image.caption}</span>
                                <Button variant="link" className="text-destructive px-0" onClick={() => setRemoving(image)}>
                                    Remove<span className="sr-only"> {image.caption}</span>
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
            <ConfirmDialog
                open={removing !== null}
                title="Remove this photo?"
                confirmLabel="Remove photo"
                destructive
                onConfirm={() => router.delete(`/admin/gallery/${removing?.id}`, { preserveScroll: true, onFinish: () => setRemoving(null) })}
                onClose={() => setRemoving(null)}
            >
                <p>It disappears from the website right away.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
