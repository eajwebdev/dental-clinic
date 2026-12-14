import InputError from '@/Components/input-error';
import { Label } from '@/Components/ui/label';
import { ReactNode } from 'react';

interface FieldProps {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}

export default function Field({ id, label, hint, error, children }: FieldProps) {
    return (
        <div className="grid content-start gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p className="text-muted-foreground text-xs">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}
