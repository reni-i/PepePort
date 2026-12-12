import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Lock,
    Mail,
    ShieldCheck,
} from 'lucide-react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import { PepePortLogoMark, PublicMediaImage } from '@/components/public';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { home } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const { props } = usePage();
    const portalName = props.portal?.portal_name || 'PepePort';
    const villageName = props.portal?.village_name || 'Desa Pepe';
    const logoUrl = props.portal?.logo_url ?? null;

    return (
        <>
            <Head title={`Masuk Admin — ${portalName}`}>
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

            <div className="relative flex min-h-dvh w-full flex-col items-center justify-center overflow-x-clip bg-[#F7F8FA] px-4 py-8 font-['Poppins',sans-serif] text-[#1B2434] antialiased selection:bg-[#EAF0FF] selection:text-[#2750B4] sm:px-6 sm:py-12">
                {/* Dekorasi biru sangat halus pada background off-white */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 overflow-hidden"
                >
                    <div className="absolute -top-40 left-1/2 h-[420px] w-[760px] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(39,80,180,0.09)_0%,rgba(175,200,255,0.04)_45%,transparent_72%)]" />
                    <div className="absolute -right-28 -bottom-36 h-80 w-80 rounded-full bg-[#2750B4]/[0.05] blur-3xl" />
                    <div className="absolute -bottom-32 -left-28 h-72 w-72 rounded-full bg-[#AFC8FF]/20 blur-3xl" />
                </div>

                <main className="relative z-10 flex w-full max-w-[460px] flex-col items-center">
                    {/* Kartu Login Putih Terpusat */}
                    <div
                        data-testid="centered-login-card"
                        className="w-full rounded-2xl border border-slate-200/85 bg-white p-6 text-[#1B2434] shadow-[0_20px_50px_-15px_rgba(15,29,61,0.09),0_4px_16px_-4px_rgba(15,29,61,0.04)] [--accent-foreground:#2750B4] [--accent:#EAF0FF] [--background:#ffffff] [--border:#e2e8f0] [--color-accent-foreground:#2750B4] [--color-accent:#EAF0FF] [--color-background:#ffffff] [--color-border:#e2e8f0] [--color-foreground:#0F1D3D] [--color-input:#cbd5e1] [--color-muted-foreground:#64748b] [--color-primary-foreground:#ffffff] [--color-primary:#2750B4] [--color-ring:#2750B4] [--foreground:#0F1D3D] [--input:#cbd5e1] [--muted-foreground:#64748b] sm:p-9"
                    >
                        {/* Bagian Atas Kartu: Logo, Nama PepePort & Label Admin Portal */}
                        <div className="mb-6 flex items-center justify-between gap-3 border-b border-slate-100 pb-5">
                            <div className="flex items-center gap-3">
                                <PublicMediaImage
                                    src={logoUrl}
                                    alt={portalName}
                                    className="h-10 w-10 rounded-xl border border-slate-200 bg-slate-50 object-cover shadow-xs"
                                    fallback={
                                        <span className="flex h-10 w-10 items-center justify-center rounded-xl border border-[#2750B4]/15 bg-[#EAF0FF]/70 p-1.5 shadow-xs">
                                            <PepePortLogoMark
                                                variant="color"
                                                className="h-full w-full"
                                            />
                                        </span>
                                    }
                                />
                                <div>
                                    <span className="block text-base font-bold tracking-tight text-[#0F1D3D]">
                                        {portalName}
                                    </span>
                                    <span className="block text-[11px] font-medium text-slate-500">
                                        {villageName} • Kec. Sedati
                                    </span>
                                </div>
                            </div>

                            <span className="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-[#2750B4]/15 bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <ShieldCheck className="h-3.5 w-3.5" />
                                <span>Admin Portal</span>
                            </span>
                        </div>

                        {/* Judul & Deskripsi Form */}
                        <div className="mb-6">
                            <h1 className="text-2xl font-bold tracking-tight text-[#0F1D3D]">
                                Selamat Datang Kembali
                            </h1>
                            <p className="mt-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Masuk menggunakan akun administrator resmi untuk
                                mengelola konten dan layanan {portalName}.
                            </p>
                        </div>

                        {status && (
                            <div
                                role="status"
                                className="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 sm:text-sm"
                            >
                                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                <span>{status}</span>
                            </div>
                        )}

                        <PasskeyVerify
                            label="Masuk dengan Passkey"
                            loadingLabel="Memverifikasi passkey..."
                            separator="atau masuk dengan email"
                        />

                        <Form
                            {...store.form()}
                            resetOnSuccess={['password']}
                            className="flex flex-col gap-5"
                        >
                            {({ processing, errors }) => {
                                const hasAuthError = Boolean(
                                    errors.email || errors.password,
                                );

                                return (
                                    <>
                                        {hasAuthError && (
                                            <div
                                                role="alert"
                                                className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700"
                                            >
                                                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                                                <span>
                                                    {errors.email ??
                                                        errors.password ??
                                                        'Email atau kata sandi tidak valid.'}
                                                </span>
                                            </div>
                                        )}

                                        <div className="space-y-4">
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor="email"
                                                    className="text-xs font-semibold text-[#0F1D3D] sm:text-sm"
                                                >
                                                    Alamat Email
                                                </Label>
                                                <div className="relative">
                                                    <Mail
                                                        aria-hidden="true"
                                                        className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                    />
                                                    <Input
                                                        id="email"
                                                        type="email"
                                                        name="email"
                                                        required
                                                        autoFocus
                                                        tabIndex={1}
                                                        autoComplete="email"
                                                        placeholder="admin@desa.pepe.id"
                                                        className="h-11 rounded-xl border-slate-200 bg-white pl-10 text-sm text-[#1B2434] placeholder:text-slate-400 focus-visible:border-[#2750B4] focus-visible:ring-[#2750B4]/20"
                                                    />
                                                </div>
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <div className="flex items-center justify-between gap-2">
                                                    <Label
                                                        htmlFor="password"
                                                        className="text-xs font-semibold text-[#0F1D3D] sm:text-sm"
                                                    >
                                                        Kata Sandi
                                                    </Label>
                                                    {canResetPassword && (
                                                        <Link
                                                            href={request()}
                                                            className="text-xs font-medium text-[#2750B4] underline-offset-4 transition-colors hover:text-[#0F1D3D] hover:underline"
                                                            tabIndex={5}
                                                        >
                                                            Lupa kata sandi?
                                                        </Link>
                                                    )}
                                                </div>
                                                <div className="relative">
                                                    <Lock
                                                        aria-hidden="true"
                                                        className="pointer-events-none absolute top-1/2 left-3.5 z-10 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                    />
                                                    <PasswordInput
                                                        id="password"
                                                        name="password"
                                                        required
                                                        tabIndex={2}
                                                        autoComplete="current-password"
                                                        placeholder="Masukkan kata sandi"
                                                        className="h-11 rounded-xl border-slate-200 bg-white pl-10 text-sm text-[#1B2434] placeholder:text-slate-400 focus-visible:border-[#2750B4] focus-visible:ring-[#2750B4]/20"
                                                    />
                                                </div>
                                                <InputError
                                                    message={errors.password}
                                                />
                                            </div>

                                            <div className="flex items-center gap-2.5 pt-1">
                                                <Checkbox
                                                    id="remember"
                                                    name="remember"
                                                    tabIndex={3}
                                                    className="border-slate-300 data-[state=checked]:border-[#2750B4] data-[state=checked]:bg-[#2750B4]"
                                                />
                                                <Label
                                                    htmlFor="remember"
                                                    className="cursor-pointer text-xs font-medium text-slate-600 sm:text-sm"
                                                >
                                                    Ingat sesi saya di perangkat
                                                    ini
                                                </Label>
                                            </div>
                                        </div>

                                        <Button
                                            type="submit"
                                            className="mt-1 h-11 w-full rounded-xl bg-[#2750B4] text-sm font-semibold text-white shadow-xs transition-colors hover:bg-[#1E3F91] focus-visible:ring-[#2750B4]/30"
                                            tabIndex={4}
                                            disabled={processing}
                                            data-test="login-button"
                                        >
                                            {processing && (
                                                <Spinner className="mr-1.5" />
                                            )}
                                            <span>Masuk ke Dashboard</span>
                                        </Button>
                                    </>
                                );
                            }}
                        </Form>
                    </div>

                    {/* Tautan Kembali ke Portal Publik di bawah kartu */}
                    <div className="mt-6 flex flex-col items-center gap-2 text-center">
                        <Link
                            href={home()}
                            className="inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-white/80 px-4 py-2 text-xs font-semibold text-[#0F1D3D] shadow-xs backdrop-blur-xs transition-colors hover:border-[#2750B4]/30 hover:bg-white hover:text-[#2750B4] sm:text-sm"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            <span>Kembali ke Portal Publik</span>
                        </Link>
                        <p className="text-[11px] text-slate-500">
                            Akses khusus perangkat dan administrator{' '}
                            {villageName}.
                        </p>
                    </div>
                </main>
            </div>
        </>
    );
}
