import { cn } from '../../lib/utils';
import type { InputHTMLAttributes } from 'react';
import { forwardRef, useId } from 'react';

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
    label?: string;
    error?: string;
    helperText?: string;
}

const Input = forwardRef<HTMLInputElement, InputProps>(
    ({ className, label, error, helperText, id, type = 'text', ...props }, ref) => {
        const generatedId = useId();
        const inputId = id ?? generatedId;
        const descriptionId = error || helperText ? inputId + '-description' : undefined;
        return (
            <div className="w-full">
                {label && (
                    <label htmlFor={inputId} className="block text-sm font-medium text-gray-700 mb-1">
                        {label}
                    </label>
                )}
                <input
                    id={inputId}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={descriptionId}
                    type={type}
                    ref={ref}
                    className={cn(
                        'w-full px-3 py-2 border rounded-lg shadow-sm transition-colors',
                        'focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500',
                        'disabled:bg-gray-100 disabled:cursor-not-allowed',
                        error
                            ? 'border-red-500 focus:ring-red-500 focus:border-red-500'
                            : 'border-gray-300',
                        className
                    )}
                    {...props}
                />
                {error && <p id={descriptionId} role="alert" className="mt-1 text-sm text-red-600">{error}</p>}
                {helperText && !error && <p id={descriptionId} className="mt-1 text-sm text-gray-500">{helperText}</p>}
            </div>
        );
    }
);

Input.displayName = 'Input';

export { Input };
