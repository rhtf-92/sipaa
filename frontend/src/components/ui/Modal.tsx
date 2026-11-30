import { useEffect, useId, useRef, type ReactNode } from 'react';
import { X } from 'lucide-react';
import { cn } from '../../lib/utils';

interface ModalProps {
    isOpen: boolean;
    onClose: () => void;
    title: string;
    children: ReactNode;
    size?: 'sm' | 'md' | 'lg' | 'xl';
}

const sizes = {
    sm: 'max-w-md',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
};

export function Modal({ isOpen, onClose, title, children, size = 'md' }: ModalProps) {
    const dialog = useRef<HTMLDialogElement>(null);
    const labelId = useId();

    useEffect(() => {
        const element = dialog.current;
        if (!isOpen || !element) return;
        const previousFocus = document.activeElement;
        const overflow = document.body.style.overflow;
        element.showModal();
        document.body.style.overflow = 'hidden';

        return () => {
            element.close();
            document.body.style.overflow = overflow;
            if (previousFocus instanceof HTMLElement) previousFocus.focus();
        };
    }, [isOpen]);

    return (
        <dialog
            ref={dialog}
            aria-labelledby={labelId}
            onCancel={(event) => { event.preventDefault(); onClose(); }}
            onClick={(event) => {
                if (event.target === event.currentTarget) {
                    const rect = event.currentTarget.getBoundingClientRect();
                    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) onClose();
                }
            }}
            className={cn('m-auto w-[calc(100%-2rem)] rounded-xl bg-white shadow-xl backdrop:bg-black/50', sizes[size])}
        >
            {isOpen && <>
                <div className="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <h3 id={labelId} className="text-lg font-semibold text-gray-900">{title}</h3>
                    <button type="button" onClick={onClose} aria-label="Cerrar diálogo" className="rounded-lg p-1 hover:bg-gray-100">
                        <X size={20} />
                    </button>
                </div>
                <div className="px-6 py-4">{children}</div>
            </>}
        </dialog>
    );
}
