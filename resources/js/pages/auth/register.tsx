import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { login } from '@/routes';

export default function Register() {
    return (
        <>
            <Head title="Registrasi Dinonaktifkan" />

            <div className="flex flex-col gap-4 text-center">
                <p className="text-sm text-muted-foreground">
                    Pendaftaran akun publik dinonaktifkan pada portal digital
                    Desa Pepe.
                </p>
                <div className="text-sm text-muted-foreground">
                    <TextLink href={login()}>Kembali ke halaman login</TextLink>
                </div>
            </div>
        </>
    );
}

Register.layout = {
    title: 'Registrasi Tidak Tersedia',
    description:
        'Portal informasi PepePort tidak membuka pendaftaran akun publik',
};
