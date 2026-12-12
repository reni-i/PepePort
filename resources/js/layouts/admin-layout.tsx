import { Head } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import { AdminHeader } from '@/components/admin/admin-header';
import { AdminSidebar } from '@/components/admin/admin-sidebar';
import type { BreadcrumbItem } from '@/types';

interface AdminLayoutProps {
    breadcrumbs?: BreadcrumbItem[];
    children: ReactNode;
}

export default function AdminLayout({
    breadcrumbs = [],
    children,
}: AdminLayoutProps) {
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        const root = document.documentElement;
        const hadDarkClass = root.classList.contains('dark');
        const previousColorScheme = root.style.colorScheme;

        root.classList.remove('dark');
        root.style.colorScheme = 'light';

        return () => {
            if (hadDarkClass) {
                root.classList.add('dark');
            }
            root.style.colorScheme = previousColorScheme;
        };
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

            <div className="flex min-h-screen w-full bg-[#F7F8FA] font-['Poppins',sans-serif] text-[#1B2434] antialiased selection:bg-[#EAF0FF] selection:text-[#2750B4]">
                <AdminSidebar
                    mobileOpen={mobileOpen}
                    onMobileOpenChange={setMobileOpen}
                />

                <div className="flex min-w-0 flex-1 flex-col">
                    <AdminHeader
                        breadcrumbs={breadcrumbs}
                        onOpenMobileSidebar={() => setMobileOpen(true)}
                    />
                    <main className="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6 lg:p-8">
                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
