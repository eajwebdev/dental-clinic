import { Panel } from '@/Components/admin/ui';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatPeso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Item {
    id: number;
    name: string;
    category: string | null;
    unit: string;
    quantity: number;
    reorder_level: number;
    unit_cost: number | null;
    notes: string | null;
    is_active: boolean;
    low: boolean;
}

interface Movement {
    id: number;
    item: string;
    unit: string;
    change: number;
    balance: number;
    reason: string;
    note: string | null;
    by: string | null;
    at: string | null;
}

interface Props {
    items: Item[];
    stockValue: number;
    reasons: { value: string; label: string }[];
    canManage: boolean;
    movements: Movement[];
}

function ItemForm({ item, categories, onDone }: { item: Item | null; categories: string[]; onDone: () => void }) {
    const form = useForm({
        name: item?.name ?? '',
        category: item?.category ?? '',
        unit: item?.unit ?? 'pcs',
        quantity: 0,
        reorder_level: item?.reorder_level ?? 0,
        unit_cost: item?.unit_cost ?? ('' as number | ''),
        notes: item?.notes ?? '',
        is_active: item?.is_active ?? true,
    });
    const { data, setData, errors } = form;
    const options = { preserveScroll: true, onSuccess: onDone };
    const number = (value: string) => (value === '' ? '' : Number(value));

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                if (item) form.put(`/admin/inventory/${item.id}`, options);
                else form.post('/admin/inventory', options);
            }}
        >
            <Field id="name" label="Item" error={errors.name}>
                <Input id="name" maxLength={100} value={data.name} onChange={(e) => setData('name', e.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field id="category" label="Category" hint="Optional" error={errors.category}>
                    <Input
                        id="category"
                        list="categories"
                        maxLength={50}
                        value={data.category}
                        onChange={(e) => setData('category', e.target.value)}
                    />
                    <datalist id="categories">
                        {categories.map((category) => (
                            <option key={category} value={category} />
                        ))}
                    </datalist>
                </Field>
                <Field id="unit" label="Counted in" hint="pcs, box, bottle…" error={errors.unit}>
                    <Input id="unit" maxLength={20} value={data.unit} onChange={(e) => setData('unit', e.target.value)} />
                </Field>
            </div>
            <div className="grid grid-cols-3 gap-3">
                {!item && (
                    <Field id="quantity" label="On hand now" error={errors.quantity}>
                        <Input
                            id="quantity"
                            type="number"
                            min={0}
                            value={data.quantity}
                            onChange={(e) => setData('quantity', Number(e.target.value))}
                        />
                    </Field>
                )}
                <Field id="reorder_level" label="Warn at" hint="Low stock" error={errors.reorder_level}>
                    <Input
                        id="reorder_level"
                        type="number"
                        min={0}
                        value={data.reorder_level}
                        onChange={(e) => setData('reorder_level', Number(e.target.value))}
                    />
                </Field>
                <Field id="unit_cost" label="Cost each (₱)" hint="Optional" error={errors.unit_cost}>
                    <Input
                        id="unit_cost"
                        type="number"
                        min={0}
                        value={data.unit_cost}
                        onChange={(e) => setData('unit_cost', number(e.target.value))}
                    />
                </Field>
            </div>
            <Field id="notes" label="Notes" hint="Supplier, where it is kept…" error={errors.notes}>
                <Input id="notes" maxLength={300} value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
            </Field>
            <label className="flex min-h-11 items-center gap-3">
                <Checkbox checked={data.is_active} onCheckedChange={(checked) => setData('is_active', checked === true)} /> Still stocked
            </label>
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {item ? 'Save item' : 'Add item'}
                </Button>
                {item && (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Close
                    </Button>
                )}
            </div>
        </form>
    );
}

function StockDialog({ item, reasons, onClose }: { item: Item; reasons: Props['reasons']; onClose: () => void }) {
    const form = useForm({ reason: 'used', quantity: '' as number | '', note: '' });
    const { data, setData, errors } = form;
    const correcting = data.reason === 'adjusted';

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90dvh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl">
                <DialogTitle className="text-2xl">{item.name}</DialogTitle>
                <DialogDescription>
                    {item.quantity} {item.unit} on hand.
                </DialogDescription>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(`/admin/inventory/${item.id}/stock`, { preserveScroll: true, onSuccess: onClose });
                    }}
                >
                    <div className="grid grid-cols-2 gap-3">
                        <Field id="reason" label="What happened" error={errors.reason}>
                            <NativeSelect id="reason" value={data.reason} onChange={(e) => setData('reason', e.target.value)}>
                                {reasons.map((reason) => (
                                    <option key={reason.value} value={reason.value}>
                                        {reason.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            id="stock-quantity"
                            label={`How many (${item.unit})`}
                            hint={correcting ? 'Use minus for fewer, e.g. -2' : undefined}
                            error={errors.quantity}
                        >
                            <Input
                                id="stock-quantity"
                                type="number"
                                inputMode="numeric"
                                min={correcting ? undefined : 1}
                                value={data.quantity}
                                onChange={(e) => setData('quantity', e.target.value === '' ? '' : Number(e.target.value))}
                            />
                        </Field>
                    </div>
                    <Field id="note" label="Note" hint="Optional" error={errors.note}>
                        <Input id="note" maxLength={200} value={data.note} onChange={(e) => setData('note', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button type="button" variant="outline" onClick={onClose}>
                            Go back
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function Inventory({ items, stockValue, reasons, canManage, movements }: Props) {
    const [editing, setEditing] = useState<Item | null>(null);
    const [stocking, setStocking] = useState<Item | null>(null);
    const [formKey, setFormKey] = useState(0);
    const [lowOnly, setLowOnly] = useState(false);
    const categories = [...new Set(items.map((item) => item.category).filter((category): category is string => !!category))];
    const low = items.filter((item) => item.low).length;
    const shown = lowOnly ? items.filter((item) => item.low) : items;

    return (
        <AdminLayout title="Inventory">
            <div className={cn('grid items-start gap-5', canManage && 'lg:grid-cols-[1fr_24rem]')}>
                <div className="min-w-0 space-y-5">
                    <Panel
                        title="Supplies"
                        action={
                            <span className="flex flex-wrap items-center gap-3 text-sm">
                                {canManage && stockValue > 0 && <span className="text-muted-foreground">Worth about {formatPeso(stockValue)}</span>}
                                {low > 0 && (
                                    <label className="flex min-h-11 items-center gap-2">
                                        <Checkbox checked={lowOnly} onCheckedChange={(checked) => setLowOnly(checked === true)} /> Only low ({low})
                                    </label>
                                )}
                            </span>
                        }
                    >
                        {items.length === 0 && (
                            <p className="text-muted-foreground">
                                {canManage ? 'Add the supplies you want to keep count of.' : 'No items yet. An admin can add them.'}
                            </p>
                        )}
                        <ul className="divide-y">
                            {shown.map((item) => (
                                <li
                                    key={item.id}
                                    className={cn('flex flex-wrap items-center justify-between gap-3 py-3', !item.is_active && 'opacity-60')}
                                >
                                    <span className="min-w-0">
                                        <span className="font-medium">{item.name}</span>
                                        {!item.is_active && <span className="text-muted-foreground"> (not stocked)</span>}
                                        <span className="text-muted-foreground block text-sm">
                                            {[item.category, item.notes].filter(Boolean).join(' · ') || ' '}
                                        </span>
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2">
                                        {item.low && (
                                            <span className="border-limited rounded-full border bg-[#fbf1dc] px-2 py-0.5 text-xs font-semibold text-[#6f4c0b]">
                                                Low
                                            </span>
                                        )}
                                        <span className="mr-2 min-w-20 text-right font-semibold tabular-nums">
                                            {item.quantity} {item.unit}
                                        </span>
                                        <Button variant="outline" onClick={() => setStocking(item)}>
                                            Update stock<span className="sr-only"> of {item.name}</span>
                                        </Button>
                                        {canManage && (
                                            <Button variant="ghost" onClick={() => setEditing(item)}>
                                                Edit<span className="sr-only"> {item.name}</span>
                                            </Button>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                    <Panel title="Recent changes">
                        {movements.length === 0 && <p className="text-muted-foreground">Nothing yet.</p>}
                        <ul className="divide-y text-sm">
                            {movements.map((movement) => (
                                <li key={movement.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                    <span>
                                        <span className="font-medium">{movement.item}</span>
                                        <span className="text-muted-foreground block">
                                            {[movement.reason, movement.note, movement.by, movement.at].filter(Boolean).join(' · ')}
                                        </span>
                                    </span>
                                    <span className="text-right tabular-nums">
                                        <span className={cn('block font-semibold', movement.change < 0 ? 'text-[#8a302d]' : 'text-sage-900')}>
                                            {movement.change > 0 ? '+' : '−'}
                                            {Math.abs(movement.change)} {movement.unit}
                                        </span>
                                        <span className="text-muted-foreground">{movement.balance} left</span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>
                {canManage && (
                    <Panel title={editing ? `Edit ${editing.name}` : 'Add an item'}>
                        <ItemForm
                            key={editing?.id ?? `new-${formKey}`}
                            item={editing}
                            categories={categories}
                            onDone={() => {
                                setEditing(null);
                                setFormKey(formKey + 1);
                            }}
                        />
                    </Panel>
                )}
            </div>
            {stocking && <StockDialog item={stocking} reasons={reasons} onClose={() => setStocking(null)} />}
        </AdminLayout>
    );
}
