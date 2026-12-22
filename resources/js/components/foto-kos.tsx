import { House } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Foto kos, atau ilustrasi rumah biru muda bila pemilik belum mengunggah foto. */
export default function FotoKos({
    src,
    alt,
    className,
}: {
    src: string | null | undefined;
    alt: string;
    className?: string;
}) {
    if (src) {
        return (
            <img
                src={src}
                alt={alt}
                loading="lazy"
                className={cn('h-full w-full object-cover', className)}
            />
        );
    }

    return (
        <div
            role="img"
            aria-label={`${alt} (belum ada foto)`}
            className={cn(
                'flex h-full w-full items-center justify-center bg-gradient-to-br from-biru-200 to-biru-500',
                className,
            )}
        >
            <House className="size-12 text-white/85" strokeWidth={2} />
        </div>
    );
}
