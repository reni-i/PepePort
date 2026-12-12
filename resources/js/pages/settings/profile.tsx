import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    Loader2,
    Mail,
    Save,
    ShieldCheck,
} from 'lucide-react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/hooks/use-initials';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;
    const isAdmin = auth.user?.role === 'admin';
    const getInitials = useInitials();

    setLayoutProps({
        breadcrumbs: isAdmin
            ? [
                  { title: 'Dashboard Admin', href: adminDashboard() },
                  { title: 'Pengaturan Akun', href: edit() },
                  { title: 'Profil', href: edit() },
              ]
            : [{ title: 'Profile settings', href: edit() }],
    });

    if (isAdmin) {
        const isEmailVerified = auth.user.email_verified_at !== null;

        return (
            <>
                <Head title="Pengaturan Profil Admin — PepePort" />

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Identitas Akun */}
                    <aside className="lg:col-span-4">
                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <div className="flex flex-col items-start gap-4">
                                <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#0F1D3D] text-lg font-bold tracking-wide text-white shadow-xs">
                                    {getInitials(auth.user.name)}
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h2 className="truncate text-base font-semibold text-[#0F1D3D]">
                                        {auth.user.name}
                                    </h2>
                                    <p className="flex items-center gap-1.5 text-xs break-all text-slate-500">
                                        <Mail className="h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                        {auth.user.email}
                                    </p>
                                </div>

                                <div className="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                                    <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]">
                                        <ShieldCheck className="h-3 w-3" />
                                        Administrator Portal
                                    </Badge>

                                    {isEmailVerified ? (
                                        <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                            <CheckCircle2 className="h-3 w-3" />
                                            Email Terverifikasi
                                        </Badge>
                                    ) : (
                                        <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                            <AlertCircle className="h-3 w-3" />
                                            Belum Terverifikasi
                                        </Badge>
                                    )}
                                </div>
                            </div>
                        </section>
                    </aside>

                    {/* Form Edit Profil */}
                    <div className="lg:col-span-8">
                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <div className="mb-5 border-b border-slate-100 pb-4">
                                <h2 className="text-base font-semibold text-[#0F1D3D]">
                                    Informasi Profil Administrator
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Perbarui nama tampilan dan alamat email yang
                                    digunakan untuk masuk ke panel admin
                                    PepePort.
                                </p>
                            </div>

                            <Form
                                {...ProfileController.update.form()}
                                options={{
                                    preserveScroll: true,
                                }}
                                className="space-y-5"
                            >
                                {({
                                    processing,
                                    errors,
                                    recentlySuccessful,
                                }) => (
                                    <>
                                        <div className="space-y-1.5">
                                            <Label
                                                htmlFor="name"
                                                className="text-xs font-semibold text-[#0F1D3D]"
                                            >
                                                Nama Administrator{' '}
                                                <span className="text-red-500">
                                                    *
                                                </span>
                                            </Label>

                                            <Input
                                                id="name"
                                                name="name"
                                                defaultValue={auth.user.name}
                                                required
                                                autoComplete="name"
                                                placeholder="Nama lengkap administrator"
                                                className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                            />

                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label
                                                htmlFor="email"
                                                className="text-xs font-semibold text-[#0F1D3D]"
                                            >
                                                Alamat Email{' '}
                                                <span className="text-red-500">
                                                    *
                                                </span>
                                            </Label>

                                            <Input
                                                id="email"
                                                type="email"
                                                name="email"
                                                defaultValue={auth.user.email}
                                                required
                                                autoComplete="username"
                                                placeholder="admin@desa.pepe.id"
                                                className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                            />

                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>

                                        {mustVerifyEmail &&
                                            !isEmailVerified && (
                                                <div className="rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800">
                                                    <p>
                                                        Alamat email Anda belum
                                                        terverifikasi.{' '}
                                                        <Link
                                                            href={send()}
                                                            as="button"
                                                            className="font-semibold text-[#2750B4] underline underline-offset-4 hover:text-[#0F1D3D]"
                                                        >
                                                            Kirim ulang tautan
                                                            verifikasi email
                                                        </Link>
                                                        .
                                                    </p>

                                                    {status ===
                                                        'verification-link-sent' && (
                                                        <p className="mt-2 font-semibold text-emerald-700">
                                                            Tautan verifikasi
                                                            baru telah dikirim
                                                            ke alamat email
                                                            Anda.
                                                        </p>
                                                    )}
                                                </div>
                                            )}

                                        {recentlySuccessful && (
                                            <div className="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                                                <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                                                <span>
                                                    Perubahan profil berhasil
                                                    disimpan.
                                                </span>
                                            </div>
                                        )}

                                        <div className="flex items-center justify-end border-t border-slate-100 pt-4">
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                data-test="update-profile-button"
                                                className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                            >
                                                {processing ? (
                                                    <>
                                                        <Loader2 className="h-4 w-4 animate-spin" />
                                                        Menyimpan...
                                                    </>
                                                ) : (
                                                    <>
                                                        <Save className="h-4 w-4" />
                                                        Simpan Perubahan
                                                    </>
                                                )}
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </section>
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}
