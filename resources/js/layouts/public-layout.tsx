import { Head, usePage } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import Footer from '@/components/landing/Footer';
import Navbar from '@/components/landing/Navbar';
import { PepeBotModal } from '@/components/public';
import { extractPathname } from '@/lib/public-navigation';

interface PublicLayoutProps {
    children: React.ReactNode;
}

interface PublicSectionProps {
    id?: string;
    tone?: 'white' | 'offWhite' | 'navy';
    bordered?: boolean;
    children: React.ReactNode;
    className?: string;
}

const sectionToneClasses = {
    white: 'bg-white text-[#1B2434]',
    offWhite: 'bg-[#F7F8FA] text-[#1B2434]',
    navy: 'bg-[#0F1D3D] text-white',
};

export function PublicSection({
    id,
    tone = 'white',
    bordered = true,
    children,
    className = '',
}: PublicSectionProps) {
    const borderClass = bordered
        ? tone === 'navy'
            ? 'border-b border-white/10'
            : 'border-b border-slate-200'
        : '';

    return (
        <section
            id={id}
            className={`py-14 sm:py-20 ${sectionToneClasses[tone]} ${borderClass} ${className}`}
        >
            <div className="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                {children}
            </div>
        </section>
    );
}

export default function PublicLayout({ children }: PublicLayoutProps) {
    const { url, props } = usePage();
    const auth = props.auth;
    const isHome = extractPathname(url) === '/';
    const [hasOpenedPepeBot, setHasOpenedPepeBot] = useState(false);
    const [isPepeBotOpen, setIsPepeBotOpen] = useState(false);

    const handleOpenPepeBot = useCallback(() => {
        setHasOpenedPepeBot(true);
        setIsPepeBotOpen(true);
    }, []);

    const handleClosePepeBot = useCallback(() => {
        setIsPepeBotOpen(false);
    }, []);

    return (
        <>
            <Head>
                <link
                    head-key="poppins-preconnect-1"
                    rel="preconnect"
                    href="https://fonts.googleapis.com"
                />
                <link
                    head-key="poppins-preconnect-2"
                    rel="preconnect"
                    href="https://fonts.gstatic.com"
                    crossOrigin="anonymous"
                />
                <link
                    head-key="poppins-font"
                    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
                    rel="stylesheet"
                />
            </Head>

            <div className="flex min-h-screen flex-col scroll-smooth bg-white font-['Poppins',sans-serif] text-[#1B2434] antialiased selection:bg-[#EAF0FF] selection:text-[#2750B4]">
                <Navbar
                    user={auth?.user}
                    isPepeBotOpen={isPepeBotOpen}
                    onOpenPepeBot={handleOpenPepeBot}
                />
                <main
                    className={`w-full flex-1 overflow-x-clip ${
                        isHome ? '' : 'pt-20 sm:pt-24'
                    }`}
                >
                    {children}
                </main>
                <Footer />
            </div>

            {hasOpenedPepeBot && (
                <PepeBotModal
                    isOpen={isPepeBotOpen}
                    onClose={handleClosePepeBot}
                />
            )}
        </>
    );
}
