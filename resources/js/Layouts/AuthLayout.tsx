import Logo from '@/Components/Logo';
import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';

export default function AuthLayout({ title, description, children }: { title: string; description: string; children: ReactNode }) {
    return (
        <main className="flex min-h-svh items-center justify-center p-4">
            <div className="bg-paper w-full max-w-md rounded-2xl border p-6 sm:p-10">
                <Link href="/" className="mx-auto mb-6 block w-fit">
                    <Logo size="md" />
                </Link>
                <h1 className="text-center text-3xl">{title}</h1>
                <p className="text-muted-foreground mt-2 mb-8 text-center text-sm">{description}</p>
                {children}
            </div>
        </main>
    );
}
