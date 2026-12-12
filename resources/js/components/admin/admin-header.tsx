import { Link, router, usePage } from '@inertiajs/react';
import {
    ChevronDown,
    ExternalLink,
    LogOut,
    Menu,
    ShieldCheck,
    UserCog,
} from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { home, logout } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import type { BreadcrumbItem } from '@/types';

interface AdminHeaderProps {
    breadcrumbs?: BreadcrumbItem[];
    onOpenMobileSidebar: () => void;
}

export function AdminHeader({
    breadcrumbs = [],
    onOpenMobileSidebar,
}: AdminHeaderProps) {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    const adminName = auth.user?.name ?? 'Administrator';
    const adminEmail = auth.user?.email ?? '';
    const pageTitle =
        breadcrumbs.length > 0
            ? breadcrumbs[breadcrumbs.length - 1].title
            : 'Dashboard Admin';

    const handleLogout = () => {
        router.flushAll();
    };

    return (
        <header className="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
            <div className="flex min-w-0 items-center gap-3">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    onClick={onOpenMobileSidebar}
                    aria-label="Buka navigasi admin"
                    className="h-9 w-9 shrink-0 border-slate-200 text-[#1B2434] lg:hidden"
                >
                    <Menu className="h-4 w-4" />
                </Button>

                <div className="min-w-0">
                    {breadcrumbs.length > 0 ? (
                        <div className="hidden sm:block [&_a]:text-slate-500 [&_a:hover]:text-[#2750B4] [&_ol]:text-slate-500 [&_span[data-slot=breadcrumb-page]]:font-medium [&_span[data-slot=breadcrumb-page]]:text-[#0F1D3D]">
                            <Breadcrumbs breadcrumbs={breadcrumbs} />
                        </div>
                    ) : null}
                    <p
                        className={
                            breadcrumbs.length > 0
                                ? 'truncate text-sm font-semibold text-[#1B2434] sm:hidden'
                                : 'truncate text-sm font-semibold text-[#1B2434]'
                        }
                    >
                        {pageTitle}
                    </p>
                </div>
            </div>

            <div className="flex shrink-0 items-center gap-2.5 sm:gap-3">
                <a
                    href={home.url()}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-[#F7F8FA] px-3 py-1.5 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                >
                    <span className="hidden sm:inline">Portal Publik</span>
                    <span className="sm:hidden">Portal</span>
                    <ExternalLink className="h-3.5 w-3.5" />
                </a>

                <span className="hidden items-center gap-1.5 rounded-full bg-[#EAF0FF] px-2.5 py-1 text-[11px] font-semibold text-[#2750B4] md:inline-flex">
                    <ShieldCheck className="h-3.5 w-3.5" />
                    Administrator
                </span>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            type="button"
                            variant="ghost"
                            className="h-9 gap-2 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-[#1B2434] hover:bg-[#F7F8FA]"
                        >
                            <Avatar className="h-6 w-6">
                                <AvatarFallback className="bg-[#0F1D3D] text-[10px] font-semibold text-white">
                                    {getInitials(adminName)}
                                </AvatarFallback>
                            </Avatar>
                            <span className="hidden max-w-36 truncate sm:inline">
                                {adminName}
                            </span>
                            <ChevronDown className="h-3.5 w-3.5 text-slate-400" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        className="w-60 border-slate-200 bg-white font-['Poppins',sans-serif] text-[#1B2434]"
                    >
                        <DropdownMenuLabel className="font-normal">
                            <div className="flex flex-col gap-1">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="truncate text-xs font-semibold text-[#1B2434]">
                                        {adminName}
                                    </span>
                                    <span className="rounded-full bg-[#EAF0FF] px-2 py-0.5 text-[10px] font-semibold text-[#2750B4]">
                                        Administrator
                                    </span>
                                </div>
                                {adminEmail && (
                                    <span className="truncate text-[11px] text-slate-500">
                                        {adminEmail}
                                    </span>
                                )}
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator className="bg-slate-200" />
                        <DropdownMenuItem
                            asChild
                            className="focus:bg-[#F7F8FA] focus:text-[#0F1D3D]"
                        >
                            <Link
                                href={profileEdit()}
                                prefetch
                                className="flex w-full cursor-pointer items-center gap-2 text-xs text-[#1B2434]"
                            >
                                <UserCog className="h-4 w-4 text-slate-500" />
                                <span>Pengaturan Profil</span>
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator className="bg-slate-200" />
                        <DropdownMenuItem
                            asChild
                            className="focus:bg-red-50 focus:text-red-700"
                        >
                            <Link
                                href={logout()}
                                method="post"
                                as="button"
                                onClick={handleLogout}
                                data-test="admin-logout-button"
                                className="flex w-full cursor-pointer items-center gap-2 text-xs text-red-600 focus:text-red-700"
                            >
                                <LogOut className="h-4 w-4" />
                                <span>Keluar</span>
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
