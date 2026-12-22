import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import Navbar from '@/components/navbar';
import { Toaster } from '@/components/ui/sonner';

export default function LayoutPengunjung({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-latar">
            <Navbar />
            <main className="flex-1">{children}</main>
            <Footer />
            <Toaster />
        </div>
    );
}
