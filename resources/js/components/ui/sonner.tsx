import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { Toaster as Sonner, toast, type ToasterProps } from 'sonner';

/** Tampilkan pesan flash dari Laravel (session 'sukses') sebagai toast. */
function useFlashToast() {
    const { flash } = usePage().props;

    useEffect(() => {
        if (flash?.sukses) {
            toast.success(flash.sukses);
        }
    }, [flash]);
}

function Toaster({ ...props }: ToasterProps) {
    useFlashToast();

    return (
        <Sonner
            theme="light"
            className="toaster group"
            position="bottom-center"
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
