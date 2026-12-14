import { ConfirmDialog, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { formatPeso } from '@/lib/format';
import { SharedData } from '@/types';
import { AdminBooking, AdminPayment } from '@/types/admin';
import { router, useForm, usePage } from '@inertiajs/react';
import { CircleCheckBig } from 'lucide-react';
import { useState } from 'react';

export type BookingPayment = AdminPayment & { reference: string | null };

interface Props {
    booking: AdminBooking;
    payments: BookingPayment[];
    methods: { value: string; label: string }[];
}

export default function PaymentPanel({ booking, payments, methods }: Props) {
    const isAdmin = usePage<SharedData>().props.auth.user?.isAdmin;
    const [voiding, setVoiding] = useState<BookingPayment | null>(null);
    const form = useForm({ amount: '', method: 'cash', reference: '' });
    const canPay = booking.status === 'confirmed' || booking.status === 'completed';
    const total = payments.reduce((sum, payment) => sum + (payment.voided ? 0 : payment.amount), 0);

    if (!canPay && payments.length === 0) return null;

    return (
        <Panel
            title="Payment"
            action={
                total > 0 && (
                    <span className="text-sage-900 inline-flex items-center gap-1.5 font-semibold tabular-nums">
                        <CircleCheckBig aria-hidden className="size-4" /> {formatPeso(total)} paid
                    </span>
                )
            }
        >
            {payments.length > 0 && (
                <ul className="mb-5 divide-y border-y">
                    {payments.map((payment) => (
                        <li key={payment.id} className="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span className="min-w-0">
                                <span className="block font-medium tabular-nums">
                                    {payment.voided ? <s>{formatPeso(payment.amount)}</s> : formatPeso(payment.amount)} · {payment.method}
                                    {payment.voided && ' (voided)'}
                                </span>
                                <span className="text-muted-foreground block break-words">
                                    {payment.reference && `Ref. ${payment.reference}, `}
                                    {payment.at}
                                </span>
                            </span>
                            {isAdmin && !payment.voided && (
                                <Button variant="link" className="text-destructive" onClick={() => setVoiding(payment)}>
                                    Void<span className="sr-only"> {formatPeso(payment.amount)}</span>
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {canPay && (
                <form
                    className="grid gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(`/admin/bookings/${booking.id}/payments`, { preserveScroll: true, onSuccess: () => form.reset() });
                    }}
                >
                    <div className="grid grid-cols-2 gap-3">
                        <Field id="amount" label="Amount (₱)" error={form.errors.amount}>
                            <Input
                                id="amount"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                required
                                value={form.data.amount}
                                onChange={(e) => form.setData('amount', e.target.value)}
                            />
                        </Field>
                        <Field id="method" label="Paid with" error={form.errors.method}>
                            <NativeSelect id="method" value={form.data.method} onChange={(e) => form.setData('method', e.target.value)}>
                                {methods.map((method) => (
                                    <option key={method.value} value={method.value}>
                                        {method.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>
                    {form.data.method !== 'cash' && (
                        <Field id="pay-reference" label="Reference number" hint="Optional" error={form.errors.reference}>
                            <Input
                                id="pay-reference"
                                maxLength={60}
                                value={form.data.reference}
                                onChange={(e) => form.setData('reference', e.target.value)}
                            />
                        </Field>
                    )}
                    <Button type="submit" disabled={form.processing}>
                        Record payment
                    </Button>
                </form>
            )}

            <ConfirmDialog
                open={voiding !== null}
                title="Void this payment?"
                confirmLabel="Void payment"
                destructive
                onConfirm={() => router.patch(`/admin/payments/${voiding?.id}/void`, {}, { preserveScroll: true, onFinish: () => setVoiding(null) })}
                onClose={() => setVoiding(null)}
            >
                <p>{voiding && formatPeso(voiding.amount)} comes off your sales. The payment stays in the history, marked as voided.</p>
            </ConfirmDialog>
        </Panel>
    );
}
