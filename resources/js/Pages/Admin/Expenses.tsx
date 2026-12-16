import { ConfirmDialog, Pagination, Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatDate, formatPeso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Paginated } from '@/types/admin';
import { Link, router, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Paperclip } from 'lucide-react';
import { useState } from 'react';

interface Choice {
    value: string;
    label: string;
}

interface Expense {
    id: number;
    date: string;
    category: string;
    categoryLabel: string;
    description: string;
    amount: number;
    payee: string | null;
    method: string;
    methodLabel: string;
    reference: string | null;
    receipt: string | null;
    by: string | null;
}

interface Props {
    month: string;
    previous: string;
    next: string;
    category: string | null;
    totals: { expenses: number; income: number; net: number };
    categories: Choice[];
    methods: Choice[];
    byCategory: { name: string; total: number; count: number }[];
    expenses: Paginated<Expense>;
}

function ExpenseForm({
    expense,
    categories,
    methods,
    onDone,
}: {
    expense: Expense | null;
    categories: Choice[];
    methods: Choice[];
    onDone: () => void;
}) {
    const form = useForm({
        date: expense?.date ?? new Date().toLocaleDateString('en-CA'),
        category: expense?.category ?? categories[0].value,
        description: expense?.description ?? '',
        amount: expense?.amount ?? ('' as number | ''),
        payee: expense?.payee ?? '',
        method: expense?.method ?? 'cash',
        reference: expense?.reference ?? '',
        receipt: null as File | null,
        remove_receipt: false,
    });
    const { data, setData, errors } = form;

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                // PHP reads uploads only from POST, so an update is a POST with _method.
                form.transform((current) => ({ ...current, ...(expense && { _method: 'PUT' }) }) as never);
                form.post(expense ? `/admin/expenses/${expense.id}` : '/admin/expenses', {
                    preserveScroll: true,
                    forceFormData: true,
                    onSuccess: onDone,
                });
            }}
        >
            <div className="grid grid-cols-2 gap-3">
                <Field id="date" label="Date" error={errors.date}>
                    <Input id="date" type="date" value={data.date} onChange={(e) => setData('date', e.target.value)} />
                </Field>
                <Field id="amount" label="Amount (₱)" error={errors.amount}>
                    <Input
                        id="amount"
                        type="number"
                        inputMode="numeric"
                        min={1}
                        value={data.amount}
                        onChange={(e) => setData('amount', e.target.value === '' ? '' : Number(e.target.value))}
                    />
                </Field>
            </div>
            <Field id="category" label="Category" error={errors.category}>
                <NativeSelect id="category" value={data.category} onChange={(e) => setData('category', e.target.value)}>
                    {categories.map((choice) => (
                        <option key={choice.value} value={choice.value}>
                            {choice.label}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field id="description" label="What for" error={errors.description}>
                <Input id="description" maxLength={200} value={data.description} onChange={(e) => setData('description', e.target.value)} />
            </Field>
            <Field id="payee" label="Paid to" hint="Optional" error={errors.payee}>
                <Input id="payee" maxLength={100} value={data.payee} onChange={(e) => setData('payee', e.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field id="method" label="Paid by" error={errors.method}>
                    <NativeSelect id="method" value={data.method} onChange={(e) => setData('method', e.target.value)}>
                        {methods.map((choice) => (
                            <option key={choice.value} value={choice.value}>
                                {choice.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
                <Field id="reference" label="Reference / OR no." hint="Optional" error={errors.reference}>
                    <Input id="reference" maxLength={60} value={data.reference} onChange={(e) => setData('reference', e.target.value)} />
                </Field>
            </div>
            <Field id="receipt" label="Receipt photo or PDF" hint="Optional" error={errors.receipt}>
                <Input id="receipt" type="file" accept="image/*,application/pdf" onChange={(e) => setData('receipt', e.target.files?.[0] ?? null)} />
            </Field>
            {expense?.receipt && (
                <label className="flex min-h-11 items-center gap-3 text-sm">
                    <Checkbox checked={data.remove_receipt} onCheckedChange={(checked) => setData('remove_receipt', checked === true)} /> Remove the
                    saved receipt
                </label>
            )}
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {expense ? 'Save expense' : 'Add expense'}
                </Button>
                {expense && (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Close
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function Expenses({ month, previous, next, category, totals, categories, methods, byCategory, expenses }: Props) {
    const [editing, setEditing] = useState<Expense | null>(null);
    const [deleting, setDeleting] = useState<Expense | null>(null);
    const [formKey, setFormKey] = useState(0);
    const monthName = formatDate(`${month}-01`, 'MMMM yyyy');
    const link = (params: Record<string, string | null>) =>
        '/admin/expenses?' +
        new URLSearchParams(Object.entries({ month, category, ...params }).filter((entry): entry is [string, string] => !!entry[1]));
    const max = Math.max(...byCategory.map((row) => row.total), 1);
    const figures: [string, number][] = [
        ['Sales', totals.income],
        ['Expenses', totals.expenses],
        ['Net', totals.net],
    ];

    return (
        <AdminLayout
            title="Expenses"
            actions={
                <div className="flex items-center gap-1">
                    <Button variant="outline" size="icon" className="size-11" asChild>
                        <Link href={link({ month: previous })} aria-label="Previous month">
                            <ChevronLeft />
                        </Link>
                    </Button>
                    <span className="min-w-36 text-center font-medium">{monthName}</span>
                    <Button variant="outline" size="icon" className="size-11" asChild>
                        <Link href={link({ month: next })} aria-label="Next month">
                            <ChevronRight />
                        </Link>
                    </Button>
                </div>
            }
        >
            <dl className="bg-paper mb-5 grid grid-cols-3 divide-x rounded-2xl border py-5 text-center">
                {figures.map(([label, value]) => (
                    <div key={label} className="flex flex-col-reverse justify-end gap-1 px-1">
                        <dt className="text-sm">
                            {label} in {formatDate(`${month}-01`, 'MMMM')}
                        </dt>
                        <dd className={cn('text-xl font-semibold tabular-nums sm:text-4xl', label === 'Net' && value < 0 && 'text-[#8a302d]')}>
                            {value < 0 ? `−${formatPeso(-value)}` : formatPeso(value)}
                        </dd>
                    </div>
                ))}
            </dl>

            <div className="grid items-start gap-5 lg:grid-cols-[1fr_24rem]">
                <div className="min-w-0 space-y-5">
                    <Panel
                        title="Spending"
                        action={
                            <NativeSelect
                                aria-label="Category"
                                className="w-auto"
                                value={category ?? ''}
                                onChange={(e) => router.get(link({ category: e.target.value || null }), {}, { preserveScroll: true })}
                            >
                                <option value="">All categories</option>
                                {categories.map((choice) => (
                                    <option key={choice.value} value={choice.value}>
                                        {choice.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        }
                    >
                        {expenses.data.length === 0 && <p className="text-muted-foreground">No expenses in {monthName}.</p>}
                        <ul className="divide-y">
                            {expenses.data.map((expense) => (
                                <li key={expense.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <span className="min-w-0">
                                        <span className="font-medium">{expense.description}</span>
                                        <span className="text-muted-foreground block text-sm">
                                            {[formatDate(expense.date), expense.categoryLabel, expense.payee, expense.methodLabel, expense.reference]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </span>
                                    <span className="flex items-center gap-1">
                                        <span className="mr-2 font-semibold tabular-nums">{formatPeso(expense.amount)}</span>
                                        {expense.receipt && (
                                            <Button variant="ghost" size="icon" className="size-11" asChild>
                                                <a
                                                    href={expense.receipt}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    aria-label={`Receipt for ${expense.description}`}
                                                >
                                                    <Paperclip />
                                                </a>
                                            </Button>
                                        )}
                                        <Button variant="outline" onClick={() => setEditing(expense)}>
                                            Edit<span className="sr-only"> {expense.description}</span>
                                        </Button>
                                        <Button variant="link" className="text-destructive" onClick={() => setDeleting(expense)}>
                                            Delete<span className="sr-only"> {expense.description}</span>
                                        </Button>
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <Pagination page={expenses} />
                    </Panel>
                    <Panel title="By category">
                        {byCategory.length === 0 && <p className="text-muted-foreground">Nothing yet.</p>}
                        <ul className="space-y-3">
                            {byCategory.map((row) => (
                                <li key={row.name} className="text-sm">
                                    <span className="flex justify-between gap-3">
                                        <span>
                                            <span className="font-medium">{row.name}</span>{' '}
                                            <span className="text-muted-foreground">({row.count})</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">{formatPeso(row.total)}</span>
                                    </span>
                                    <span aria-hidden className="bg-sage-100 mt-1 block h-2 rounded-full">
                                        <span className="bg-sage-700 block h-full rounded-full" style={{ width: `${(row.total / max) * 100}%` }} />
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>
                <Panel title={editing ? 'Edit expense' : 'Add an expense'} className="order-first lg:order-none">
                    <ExpenseForm
                        key={editing?.id ?? `new-${formKey}`}
                        expense={editing}
                        categories={categories}
                        methods={methods}
                        onDone={() => {
                            setEditing(null);
                            setFormKey(formKey + 1);
                        }}
                    />
                </Panel>
            </div>
            <ConfirmDialog
                open={deleting !== null}
                title="Delete this expense?"
                confirmLabel="Delete expense"
                destructive
                onConfirm={() => router.delete(`/admin/expenses/${deleting?.id}`, { preserveScroll: true, onFinish: () => setDeleting(null) })}
                onClose={() => setDeleting(null)}
            >
                <p>
                    {deleting?.description}, {deleting && formatPeso(deleting.amount)}. Its receipt is deleted too.
                </p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
