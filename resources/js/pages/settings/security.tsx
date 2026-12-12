import { Form, Head, setLayoutProps, usePage } from '@inertiajs/react';
import { CheckCircle2, KeyRound, Loader2, Save } from 'lucide-react';
import { useRef } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as editProfile } from '@/routes/profile';
import { edit } from '@/routes/security';
import type { Auth } from '@/types';

// oxfmt-ignore
type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

export default function Security(props: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isAdmin = auth?.user?.role === 'admin';
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    setLayoutProps({
        breadcrumbs: isAdmin
            ? [
                  { title: 'Dashboard Admin', href: adminDashboard() },
                  { title: 'Pengaturan Akun', href: editProfile() },
                  { title: 'Keamanan', href: edit() },
              ]
            : [
                  {
                      title: 'Security settings',
                      href: edit(),
                  },
              ],
    });

    if (isAdmin) {
        return (
            <>
                <Head title="Keamanan Akun Admin — PepePort" />

                <div className="space-y-6">
                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                        <div className="mb-5 border-b border-slate-100 pb-4">
                            <div className="flex items-center gap-2">
                                <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <KeyRound className="h-3.5 w-3.5" />
                                </span>
                                <h2 className="text-base font-semibold text-[#0F1D3D]">
                                    Ubah Password
                                </h2>
                            </div>
                            <p className="mt-1 text-xs text-slate-500">
                                Pastikan akun administrator menggunakan password
                                yang panjang dan unik untuk menjaga keamanan
                                akses panel.
                            </p>
                        </div>

                        <Form
                            {...SecurityController.update.form()}
                            options={{
                                preserveScroll: true,
                            }}
                            resetOnError={[
                                'password',
                                'password_confirmation',
                                'current_password',
                            ]}
                            resetOnSuccess
                            onError={(errors) => {
                                if (errors.password) {
                                    passwordInput.current?.focus();
                                }

                                if (errors.current_password) {
                                    currentPasswordInput.current?.focus();
                                }
                            }}
                            className="max-w-xl space-y-5"
                        >
                            {({ errors, processing, recentlySuccessful }) => (
                                <>
                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor="current_password"
                                            className="text-xs font-semibold text-[#0F1D3D]"
                                        >
                                            Password Saat Ini{' '}
                                            <span className="text-red-500">
                                                *
                                            </span>
                                        </Label>

                                        <PasswordInput
                                            id="current_password"
                                            ref={currentPasswordInput}
                                            name="current_password"
                                            className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                            autoComplete="current-password"
                                            placeholder="Masukkan password saat ini"
                                        />

                                        <InputError
                                            message={errors.current_password}
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor="password"
                                            className="text-xs font-semibold text-[#0F1D3D]"
                                        >
                                            Password Baru{' '}
                                            <span className="text-red-500">
                                                *
                                            </span>
                                        </Label>

                                        <PasswordInput
                                            id="password"
                                            ref={passwordInput}
                                            name="password"
                                            className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                            autoComplete="new-password"
                                            placeholder="Minimal 8 karakter"
                                            passwordrules={props.passwordRules}
                                        />

                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor="password_confirmation"
                                            className="text-xs font-semibold text-[#0F1D3D]"
                                        >
                                            Konfirmasi Password Baru{' '}
                                            <span className="text-red-500">
                                                *
                                            </span>
                                        </Label>

                                        <PasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                            autoComplete="new-password"
                                            placeholder="Ulangi password baru"
                                            passwordrules={props.passwordRules}
                                        />

                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>

                                    {recentlySuccessful && (
                                        <div className="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                                            <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                                            <span>
                                                Password akun berhasil
                                                diperbarui.
                                            </span>
                                        </div>
                                    )}

                                    <div className="flex items-center pt-1">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            data-test="update-password-button"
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
                                                    Simpan Password
                                                </>
                                            )}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>

                    {props.canManageTwoFactor && (
                        <section className="rounded-xl border border-slate-200 bg-white p-6 text-[#1B2434] shadow-2xs [&_h3]:text-[#0F1D3D]">
                            <ManageTwoFactor
                                canManageTwoFactor={props.canManageTwoFactor}
                                requiresConfirmation={
                                    props.requiresConfirmation
                                }
                                twoFactorEnabled={props.twoFactorEnabled}
                            />
                        </section>
                    )}

                    {props.canManagePasskeys && (
                        <section className="rounded-xl border border-slate-200 bg-white p-6 text-[#1B2434] shadow-2xs [&_h3]:text-[#0F1D3D]">
                            <ManagePasskeys
                                canManagePasskeys={props.canManagePasskeys}
                                passkeys={props.passkeys}
                            />
                        </section>
                    )}
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Security settings" />

            <h1 className="sr-only">Security settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Update password"
                    description="Ensure your account is using a long, random password to stay secure"
                />

                <Form
                    {...SecurityController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    onError={(errors) => {
                        if (errors.password) {
                            passwordInput.current?.focus();
                        }

                        if (errors.current_password) {
                            currentPasswordInput.current?.focus();
                        }
                    }}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">
                                    Current password
                                </Label>

                                <PasswordInput
                                    id="current_password"
                                    ref={currentPasswordInput}
                                    name="current_password"
                                    className="mt-1 block w-full"
                                    autoComplete="current-password"
                                    placeholder="Current password"
                                />

                                <InputError message={errors.current_password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">New password</Label>

                                <PasswordInput
                                    id="password"
                                    ref={passwordInput}
                                    name="password"
                                    className="mt-1 block w-full"
                                    autoComplete="new-password"
                                    placeholder="New password"
                                    passwordrules={props.passwordRules}
                                />

                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>

                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    className="mt-1 block w-full"
                                    autoComplete="new-password"
                                    placeholder="Confirm password"
                                    passwordrules={props.passwordRules}
                                />

                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-password-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />
        </>
    );
}
