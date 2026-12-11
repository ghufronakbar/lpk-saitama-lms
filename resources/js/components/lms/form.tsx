import { Form } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

/** What Wayfinder's `.form()` returns: PUT/DELETE are spoofed via `_method`. */
export type FormAction = {
    action: string;
    method: 'get' | 'post' | 'put' | 'patch' | 'delete';
};

export type FormErrors = Record<string, string | undefined>;

const controlClass =
    'flex w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive md:text-sm dark:bg-input/30';

export function Field({
    label,
    htmlFor,
    error,
    hint,
    className,
    children,
}: {
    label: ReactNode;
    htmlFor?: string;
    error?: string;
    hint?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid gap-1.5', className)}>
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} className="text-xs" />
        </div>
    );
}

/**
 * Native select: works inside Inertia <Form> without extra state and is the
 * friendliest picker on phones.
 */
export function NativeSelect({
    options,
    placeholder,
    className,
    ...props
}: ComponentProps<'select'> & {
    /** Options with a `group` are shown under an <optgroup> of that name. */
    options: (Option & { group?: string })[];
    placeholder?: string;
}) {
    const groups = [...new Set(options.map((option) => option.group ?? ''))];
    const render = (list: Option[]) =>
        list.map((option) => (
            <option key={option.value} value={option.value}>
                {option.label}
            </option>
        ));

    return (
        <select className={cn(controlClass, 'h-9 pr-8', className)} {...props}>
            {placeholder !== undefined && (
                <option value="">{placeholder}</option>
            )}
            {groups.length > 1 || groups[0] !== ''
                ? groups.map((group) => (
                      <optgroup key={group} label={group}>
                          {render(
                              options.filter((o) => (o.group ?? '') === group),
                          )}
                      </optgroup>
                  ))
                : render(options)}
        </select>
    );
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(controlClass, 'min-h-20 py-2', className)}
            {...props}
        />
    );
}

export function CheckField({
    name,
    label,
    description,
    defaultChecked,
    value = '1',
    id,
}: {
    name: string;
    label: ReactNode;
    description?: ReactNode;
    defaultChecked?: boolean;
    value?: string;
    id?: string;
}) {
    const inputId = id ?? `check-${name}-${value}`;

    return (
        <label
            htmlFor={inputId}
            className="flex cursor-pointer items-start gap-2.5 text-sm"
        >
            <input
                id={inputId}
                type="checkbox"
                name={name}
                value={value}
                defaultChecked={defaultChecked}
                className="mt-0.5 size-4 shrink-0 accent-primary"
            />
            <span className="grid gap-0.5">
                <span className="leading-tight font-medium">{label}</span>
                {description && (
                    <span className="text-xs text-muted-foreground">
                        {description}
                    </span>
                )}
            </span>
        </label>
    );
}

/**
 * Checkbox chips for picking several values (days, classrooms, levels).
 * Submitted as `name[]`.
 */
export function ChoiceChips({
    name,
    options,
    defaultValue = [],
}: {
    name: string;
    options: Option[];
    defaultValue?: string[];
}) {
    return (
        <div className="flex flex-wrap gap-1.5">
            {options.map((option) => (
                <label
                    key={option.value}
                    className="cursor-pointer rounded-md border px-2.5 py-1 text-sm has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground"
                >
                    <input
                        type="checkbox"
                        name={`${name}[]`}
                        value={option.value}
                        defaultChecked={defaultValue.includes(
                            String(option.value),
                        )}
                        className="sr-only"
                    />
                    {option.label}
                </label>
            ))}
        </div>
    );
}

/**
 * A dialog that wraps one Inertia form. It closes itself on success; the
 * server's flash toast tells the user what happened.
 */
export function FormDialog({
    trigger,
    title,
    description,
    form,
    submitLabel = 'Simpan',
    destructive = false,
    wide = false,
    children,
}: {
    trigger: ReactNode;
    title: string;
    description?: ReactNode;
    form: FormAction;
    submitLabel?: string;
    destructive?: boolean;
    wide?: boolean;
    children?: (state: {
        errors: FormErrors;
        processing: boolean;
    }) => ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent
                className={cn(
                    'max-h-[92vh] overflow-y-auto',
                    wide ? 'sm:max-w-2xl' : 'sm:max-w-lg',
                )}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    {description && (
                        <DialogDescription>{description}</DialogDescription>
                    )}
                </DialogHeader>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            {children?.({ errors, processing })}
                            <DialogFooter className="pt-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    variant={
                                        destructive ? 'destructive' : 'default'
                                    }
                                >
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export function inputProps(name: string, errors: FormErrors) {
    return {
        id: name,
        name,
        'aria-invalid': errors[name] ? true : undefined,
    } as const;
}
