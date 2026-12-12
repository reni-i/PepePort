import { Link, useForm, type InertiaLinkProps } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Loader2, Save } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { ImageUploadField } from '@/components/admin/image-upload-field';
import type { UmkmOption } from '@/components/admin/umkm-status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { getUmkmCategoryPhoto } from '@/data/umkm-visuals';
import type { RouteDefinition } from '@/wayfinder';

export interface UmkmFormValues {
    name: string;
    slug: string;
    category: string;
    short_description: string;
    description: string;
    address: string;
    google_maps_url: string;
    village_area_verified: boolean;
    image: File | null;
    remove_image: boolean;
    image_attribution: string;
    image_source_url: string;
    is_image_illustration: boolean;
    source_contact: string;
    public_contact: string;
    social_url: string;
    is_contact_public: boolean;
    discovery_source: string;
    source_url: string;
    source_checked_at: string;
    confirmation_note: string;
    verification_status: string;
    is_active: boolean;
    is_featured: boolean;
    sort_order: string;
}

interface UmkmFormProps {
    mode: 'create' | 'edit';
    categories: string[];
    discoverySources: UmkmOption[];
    verificationStatuses: UmkmOption[];
    existingImageUrl?: string | null;
    initialValues?: Partial<UmkmFormValues>;
    submitRoute: RouteDefinition<'post' | 'put'>;
    cancelHref: NonNullable<InertiaLinkProps['href']>;
}

const MAX_SLUG_LENGTH = 180;

function slugifyName(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, MAX_SLUG_LENGTH);
}

function normalizeManualSlug(value: string): string {
    return value
        .toLowerCase()
        .replace(/[\s_]+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
        .replace(/-+/g, '-')
        .replace(/^-+/, '')
        .slice(0, MAX_SLUG_LENGTH);
}

export function UmkmForm({
    mode,
    categories,
    discoverySources,
    verificationStatuses,
    existingImageUrl = null,
    initialValues,
    submitRoute,
    cancelHref,
}: UmkmFormProps) {
    const form = useForm<UmkmFormValues>({
        name: initialValues?.name ?? '',
        slug: initialValues?.slug ?? '',
        category: initialValues?.category ?? categories[0] ?? '',
        short_description: initialValues?.short_description ?? '',
        description: initialValues?.description ?? '',
        address: initialValues?.address ?? '',
        google_maps_url: initialValues?.google_maps_url ?? '',
        village_area_verified: initialValues?.village_area_verified ?? false,
        image: null,
        remove_image: false,
        image_attribution: initialValues?.image_attribution ?? '',
        image_source_url: initialValues?.image_source_url ?? '',
        is_image_illustration: initialValues?.is_image_illustration ?? false,
        source_contact: initialValues?.source_contact ?? '',
        public_contact: initialValues?.public_contact ?? '',
        social_url: initialValues?.social_url ?? '',
        is_contact_public: initialValues?.is_contact_public ?? false,
        discovery_source:
            initialValues?.discovery_source ??
            discoverySources[0]?.value ??
            'google_maps',
        source_url: initialValues?.source_url ?? '',
        source_checked_at: initialValues?.source_checked_at ?? '',
        confirmation_note: initialValues?.confirmation_note ?? '',
        verification_status: initialValues?.verification_status ?? 'candidate',
        is_active: initialValues?.is_active ?? false,
        is_featured: initialValues?.is_featured ?? false,
        sort_order: initialValues?.sort_order ?? '0',
    });

    const mappedCategoryPhoto = getUmkmCategoryPhoto(form.data.slug);

    const [slugManuallyEdited, setSlugManuallyEdited] = useState(
        mode === 'edit' || (initialValues?.slug ?? '') !== '',
    );

    const isAttemptingVerifyWithoutArea =
        form.data.verification_status === 'verified' &&
        !form.data.village_area_verified;

    const handleNameChange = (value: string) => {
        form.setData((prev) => ({
            ...prev,
            name: value,
            slug: slugManuallyEdited ? prev.slug : slugifyName(value),
        }));
    };

    const handleSlugChange = (value: string) => {
        const normalized = normalizeManualSlug(value);
        setSlugManuallyEdited(normalized !== '');
        form.setData('slug', normalized);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        if (submitRoute.method === 'put') {
            form.transform((data) => ({
                ...data,
                _method: 'put',
            }));

            form.post(submitRoute.url, {
                forceFormData: true,
                preserveScroll: true,
            });

            return;
        }

        form.post(submitRoute.url, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            {/* 1. Identitas Usaha */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        1. Identitas Usaha
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Nama usaha, slug URL, kategori, serta deskripsi yang
                        tersedia dari sumber valid.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Nama Usaha <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="umkm-name"
                            required
                            maxLength={160}
                            value={form.data.name}
                            onChange={(e) => handleNameChange(e.target.value)}
                            placeholder="Contoh: Rujak Cingur Bu Umi"
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-slug"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Slug URL <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="umkm-slug"
                            required
                            maxLength={180}
                            value={form.data.slug}
                            onChange={(e) => handleSlugChange(e.target.value)}
                            placeholder="rujak-cingur-bu-umi"
                            className="border-slate-200 font-mono text-xs"
                        />
                        <InputError message={form.errors.slug} />
                    </div>
                </div>

                <div className="space-y-1.5 md:max-w-sm">
                    <Label
                        htmlFor="umkm-category"
                        className="text-xs font-semibold text-[#1B2434]"
                    >
                        Kategori Usaha <span className="text-rose-600">*</span>
                    </Label>
                    <Select
                        value={form.data.category}
                        onValueChange={(value) =>
                            form.setData('category', value)
                        }
                    >
                        <SelectTrigger
                            id="umkm-category"
                            className="w-full border-slate-200 bg-white text-sm text-[#0F1D3D] dark:bg-white"
                        >
                            <SelectValue placeholder="Pilih kategori" />
                        </SelectTrigger>
                        <SelectContent className="bg-white text-[#0F1D3D]">
                            {categories.map((cat) => (
                                <SelectItem key={cat} value={cat}>
                                    {cat}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={form.errors.category} />
                </div>

                <div className="space-y-1.5">
                    <Label
                        htmlFor="umkm-short-description"
                        className="text-xs font-semibold text-[#1B2434]"
                    >
                        Deskripsi Singkat (Opsional)
                    </Label>
                    <Textarea
                        id="umkm-short-description"
                        rows={2}
                        maxLength={500}
                        value={form.data.short_description}
                        onChange={(e) =>
                            form.setData('short_description', e.target.value)
                        }
                        placeholder="Ringkasan singkat usaha jika sudah diketahui dari sumber atau pemilik."
                        className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                    />
                    <InputError message={form.errors.short_description} />
                </div>

                <div className="space-y-1.5">
                    <Label
                        htmlFor="umkm-description"
                        className="text-xs font-semibold text-[#1B2434]"
                    >
                        Deskripsi Lengkap (Opsional)
                    </Label>
                    <Textarea
                        id="umkm-description"
                        rows={4}
                        maxLength={5000}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        placeholder="Uraian lengkap layanan/produk jika sudah terkonfirmasi."
                        className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                    />
                    <InputError message={form.errors.description} />
                </div>
            </section>

            {/* 2. Informasi Lokasi */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        2. Informasi Lokasi &amp; Batas Wilayah Desa Pepe
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Pastikan lokasi tidak tertukar dengan desa tetangga
                        seperti Pabean, Damarsi, atau Buncitan.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-address"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Alamat / Lokasi Tercatat (Opsional)
                        </Label>
                        <Input
                            id="umkm-address"
                            maxLength={255}
                            value={form.data.address}
                            onChange={(e) =>
                                form.setData('address', e.target.value)
                            }
                            placeholder="Contoh: Jl. Pepetani RT 09/RW 05, Tani Nelayan, Desa Pepe"
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.address} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-maps-url"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Tautan Google Maps (Opsional)
                        </Label>
                        <Input
                            id="umkm-maps-url"
                            type="url"
                            maxLength={500}
                            value={form.data.google_maps_url}
                            onChange={(e) =>
                                form.setData('google_maps_url', e.target.value)
                            }
                            placeholder="https://maps.google.com/..."
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.google_maps_url} />
                    </div>
                </div>

                <div className="space-y-1.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                    <div className="flex items-start gap-2.5">
                        <Checkbox
                            id="umkm-village-area-verified"
                            checked={form.data.village_area_verified}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'village_area_verified',
                                    checked === true,
                                )
                            }
                        />
                        <div>
                            <Label
                                htmlFor="umkm-village-area-verified"
                                className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                            >
                                Lokasi telah dikonfirmasi berada di dalam batas
                                administratif Desa Pepe
                            </Label>
                            <p className="mt-0.5 text-[11px] text-slate-500">
                                Syarat wajib sebelum status dapat dinaikkan
                                menjadi Terverifikasi.
                            </p>
                        </div>
                    </div>
                    <InputError message={form.errors.village_area_verified} />
                </div>
            </section>

            {/* 3. Informasi Kontak */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        3. Informasi Kontak (Pemisahan Internal vs Publik)
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Kontak sumber/internal tidak pernah disalin otomatis ke
                        kontak publik maupun diekspos ke warga.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-source-contact"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kontak Sumber / Internal Admin (Opsional)
                        </Label>
                        <Input
                            id="umkm-source-contact"
                            maxLength={100}
                            value={form.data.source_contact}
                            onChange={(e) =>
                                form.setData('source_contact', e.target.value)
                            }
                            placeholder="Nomor catatan penelusuran untuk keperluan konfirmasi"
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.source_contact} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-public-contact"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kontak Publik Resmi (Opsional)
                        </Label>
                        <Input
                            id="umkm-public-contact"
                            maxLength={100}
                            value={form.data.public_contact}
                            onChange={(e) =>
                                form.setData('public_contact', e.target.value)
                            }
                            placeholder="Diisi hanya jika pemilik mengizinkan tayang"
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.public_contact} />
                    </div>
                </div>

                <div className="space-y-1.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                    <div className="flex items-start gap-2.5">
                        <Checkbox
                            id="umkm-is-contact-public"
                            checked={form.data.is_contact_public}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'is_contact_public',
                                    checked === true,
                                )
                            }
                        />
                        <div>
                            <Label
                                htmlFor="umkm-is-contact-public"
                                className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                            >
                                Pemilik mengizinkan kontak publik ditampilkan di
                                katalog
                            </Label>
                            <p className="mt-0.5 text-[11px] text-slate-500">
                                Bawaan tidak aktif. Memerlukan isi field Kontak
                                Publik Resmi di atas.
                            </p>
                        </div>
                    </div>
                    <InputError message={form.errors.is_contact_public} />
                </div>

                <div className="space-y-1.5">
                    <Label
                        htmlFor="umkm-social-url"
                        className="text-xs font-semibold text-[#1B2434]"
                    >
                        Tautan Media Sosial / Website Usaha (Opsional)
                    </Label>
                    <Input
                        id="umkm-social-url"
                        type="url"
                        maxLength={500}
                        value={form.data.social_url}
                        onChange={(e) =>
                            form.setData('social_url', e.target.value)
                        }
                        placeholder="https://instagram.com/... atau https://wa.me/..."
                        className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                    />
                    <InputError message={form.errors.social_url} />
                </div>
            </section>

            {/* 3B. Foto & Ilustrasi Produk */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        4. Gambar Utama &amp; Atribusi Visual
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Gunakan foto usaha resmi yang sah atau tandai sebagai
                        ilustrasi kategori produk apabila menggunakan visual
                        ilustratif berlisensi.
                    </p>
                </div>

                {!existingImageUrl && mappedCategoryPhoto && (
                    <div className="flex flex-col gap-3 rounded-lg border border-[#2750B4]/20 bg-[#EAF0FF]/50 p-3.5 sm:flex-row sm:items-center">
                        <img
                            src={mappedCategoryPhoto.image}
                            alt={mappedCategoryPhoto.alt}
                            className="h-14 w-20 shrink-0 rounded-md border border-slate-200 object-cover"
                        />
                        <div className="text-xs text-slate-700">
                            <p className="font-semibold text-[#0F1D3D]">
                                Visual saat ini: {mappedCategoryPhoto.label}
                            </p>
                            <p className="mt-0.5 leading-relaxed text-slate-600">
                                {mappedCategoryPhoto.caption} Unggah gambar baru
                                di bawah apabila foto asli usaha yang sah telah
                                tersedia.
                            </p>
                        </div>
                    </div>
                )}

                <ImageUploadField
                    id="umkm-image"
                    name="image"
                    label="Unggah Foto Usaha / Ilustrasi (Opsional)"
                    value={form.data.image}
                    onChange={(file) => form.setData('image', file)}
                    existingImageUrl={existingImageUrl}
                    existingImageAlt={form.data.name || 'Gambar usaha UMKM'}
                    removeExisting={form.data.remove_image}
                    onRemoveExistingChange={(remove) =>
                        form.setData('remove_image', remove)
                    }
                    error={form.errors.image}
                    helperText="Format JPG, JPEG, PNG, atau WebP (maks. 2 MB). Opsional."
                    disabled={form.processing}
                    loading={form.processing}
                />

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-image-attribution"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Keterangan / Atribusi Gambar (Opsional)
                        </Label>
                        <Input
                            id="umkm-image-attribution"
                            maxLength={255}
                            value={form.data.image_attribution}
                            onChange={(e) =>
                                form.setData(
                                    'image_attribution',
                                    e.target.value,
                                )
                            }
                            placeholder="Contoh: Foto pemilik usaha atau Wikimedia Commons (CC BY-SA 4.0)"
                            className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                        />
                        <InputError message={form.errors.image_attribution} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-image-source-url"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            URL Sumber / Lisensi Gambar (Opsional)
                        </Label>
                        <Input
                            id="umkm-image-source-url"
                            type="url"
                            maxLength={500}
                            value={form.data.image_source_url}
                            onChange={(e) =>
                                form.setData('image_source_url', e.target.value)
                            }
                            placeholder="https://..."
                            className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                        />
                        <InputError message={form.errors.image_source_url} />
                    </div>
                </div>

                <div className="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                    <Checkbox
                        id="umkm-is-image-illustration"
                        checked={form.data.is_image_illustration}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'is_image_illustration',
                                checked === true,
                            )
                        }
                    />
                    <div>
                        <Label
                            htmlFor="umkm-is-image-illustration"
                            className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                        >
                            Tandai gambar unggahan sebagai Ilustrasi kategori
                            produk
                        </Label>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Menampilkan label &ldquo;Ilustrasi kategori
                            produk&rdquo; pada kartu katalog dan halaman detail
                            agar warga tidak mengira sebagai foto asli toko.
                        </p>
                    </div>
                </div>
            </section>

            {/* 4. Sumber Informasi */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        4. Sumber Informasi &amp; Catatan Konfirmasi
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Jejak penemuan data dan bukti hasil pemeriksaan lapangan
                        atau konfirmasi perangkat desa.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-discovery-source"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Asal Penemuan Data{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Select
                            value={form.data.discovery_source}
                            onValueChange={(value) =>
                                form.setData('discovery_source', value)
                            }
                        >
                            <SelectTrigger
                                id="umkm-discovery-source"
                                className="w-full border-slate-200 bg-white text-sm text-[#0F1D3D] dark:bg-white"
                            >
                                <SelectValue placeholder="Pilih asal sumber" />
                            </SelectTrigger>
                            <SelectContent className="bg-white text-[#0F1D3D]">
                                {discoverySources.map((src) => (
                                    <SelectItem
                                        key={src.value}
                                        value={src.value}
                                    >
                                        {src.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.discovery_source} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-source-url"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Tautan URL Sumber (Opsional)
                        </Label>
                        <Input
                            id="umkm-source-url"
                            type="url"
                            maxLength={500}
                            value={form.data.source_url}
                            onChange={(e) =>
                                form.setData('source_url', e.target.value)
                            }
                            placeholder="https://..."
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.source_url} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-source-checked-at"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Tanggal Pemeriksaan Sumber
                        </Label>
                        <Input
                            id="umkm-source-checked-at"
                            type="date"
                            value={form.data.source_checked_at}
                            onChange={(e) =>
                                form.setData(
                                    'source_checked_at',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.source_checked_at} />
                    </div>
                </div>

                <div className="space-y-1.5">
                    <Label
                        htmlFor="umkm-confirmation-note"
                        className="text-xs font-semibold text-[#1B2434]"
                    >
                        Catatan Konfirmasi Internal Admin (Opsional)
                    </Label>
                    <Textarea
                        id="umkm-confirmation-note"
                        rows={3}
                        maxLength={2000}
                        value={form.data.confirmation_note}
                        onChange={(e) =>
                            form.setData('confirmation_note', e.target.value)
                        }
                        placeholder="Catatan hasil pengecekan lokasi, konfirmasi RT/Pemdes, atau alasan perubahan status."
                        className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                    />
                    <InputError message={form.errors.confirmation_note} />
                </div>
            </section>

            {/* 6. Pengelolaan */}
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="border-b border-slate-100 pb-3">
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        6. Pengelolaan Status, Unggulan &amp; Urutan
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Status verifikasi dan status aktif dikelola terpisah.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-verification-status"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Status Verifikasi
                        </Label>
                        <Select
                            value={form.data.verification_status}
                            onValueChange={(value) =>
                                form.setData('verification_status', value)
                            }
                        >
                            <SelectTrigger
                                id="umkm-verification-status"
                                className="w-full border-slate-200 bg-white text-sm text-[#0F1D3D] dark:bg-white"
                            >
                                <SelectValue placeholder="Pilih status" />
                            </SelectTrigger>
                            <SelectContent className="bg-white text-[#0F1D3D]">
                                {verificationStatuses.map((item) => (
                                    <SelectItem
                                        key={item.value}
                                        value={item.value}
                                    >
                                        {item.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.verification_status} />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="umkm-sort-order"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Urutan Tampilan
                        </Label>
                        <Input
                            id="umkm-sort-order"
                            type="number"
                            min={0}
                            max={9999}
                            value={form.data.sort_order}
                            onChange={(e) =>
                                form.setData('sort_order', e.target.value)
                            }
                            className="border-slate-200 text-sm"
                        />
                        <InputError message={form.errors.sort_order} />
                    </div>
                </div>

                {isAttemptingVerifyWithoutArea && (
                    <div className="flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            Centang konfirmasi lokasi Desa Pepe terlebih dahulu
                            sebelum mengubah status menjadi Terverifikasi.
                        </span>
                    </div>
                )}

                <div className="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                    <Checkbox
                        id="umkm-is-active"
                        checked={form.data.is_active}
                        onCheckedChange={(checked) =>
                            form.setData('is_active', checked === true)
                        }
                    />
                    <div>
                        <Label
                            htmlFor="umkm-is-active"
                            className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                        >
                            Tandai status usaha aktif (layak tampil saat sudah
                            terverifikasi)
                        </Label>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Kandidat tetap tidak ditayangkan di halaman publik
                            meskipun aktif sebelum berstatus Terverifikasi.
                        </p>
                    </div>
                </div>

                <div className="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                    <Checkbox
                        id="umkm-is-featured"
                        checked={form.data.is_featured}
                        onCheckedChange={(checked) =>
                            form.setData('is_featured', checked === true)
                        }
                    />
                    <div>
                        <Label
                            htmlFor="umkm-is-featured"
                            className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                        >
                            Jadikan UMKM Unggulan
                        </Label>
                        <p className="mt-0.5 text-[11px] text-slate-500">
                            Diprioritaskan tampil pada etalase beranda dan
                            urutan teratas katalog publik UMKM.
                        </p>
                    </div>
                </div>
            </section>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button
                    asChild
                    type="button"
                    variant="outline"
                    className="border-slate-200 bg-white text-xs font-medium text-[#1B2434] dark:bg-white"
                >
                    <Link href={cancelHref}>
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Batal
                    </Link>
                </Button>

                <Button
                    type="submit"
                    disabled={form.processing}
                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                >
                    {form.processing ? (
                        <>
                            <Loader2 className="h-3.5 w-3.5 animate-spin" />
                            Menyimpan...
                        </>
                    ) : (
                        <>
                            <Save className="h-3.5 w-3.5" />
                            {mode === 'create'
                                ? 'Simpan Data UMKM'
                                : 'Perbarui Data UMKM'}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
