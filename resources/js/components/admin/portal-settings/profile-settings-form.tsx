import { router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Building2,
    Globe,
    Landmark,
    Loader2,
    MapPin,
    Plus,
    Save,
    ScrollText,
    Trash2,
} from 'lucide-react';
import { useEffect, useRef, type FormEvent } from 'react';
import { ImageUploadField } from '@/components/admin/image-upload-field';
import type {
    MissionItem,
    PortalProfileData,
    PublicFacilityItem,
} from '@/components/admin/portal-settings/types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { update as portalSettingsUpdate } from '@/routes/admin/portal-settings';

interface ProfileFormValues {
    portal_name: string;
    portal_tagline: string;
    logo: File | null;
    remove_logo: boolean;
    hero_subtitle: string;
    hero_title: string;
    hero_description: string;
    hero_image: File | null;
    remove_hero_image: boolean;
    hero_image_caption: string;
    village_name: string;
    district_name: string;
    regency_name: string;
    province_name: string;
    region_code: string;
    postal_code: string;
    area_size: string;
    population_summary: string;
    territory_divisions: string;
    profile_hero_subtitle: string;
    profile_hero_title: string;
    profile_hero_description: string;
    history_title: string;
    history_paragraphs: string[];
    history_image: File | null;
    remove_history_image: boolean;
    vision_text: string;
    missions: MissionItem[];
    public_facilities: PublicFacilityItem[];
    office_address: string;
    service_hours: string;
    official_phone: string;
    official_email: string;
    official_instagram: string;
    map_latitude: string;
    map_longitude: string;
    sync_collections: boolean;
}

function buildInitialValues(profile: PortalProfileData): ProfileFormValues {
    return {
        portal_name: profile.portal_name ?? '',
        portal_tagline: profile.portal_tagline ?? '',
        logo: null,
        remove_logo: false,
        hero_subtitle: profile.hero_subtitle ?? '',
        hero_title: profile.hero_title ?? '',
        hero_description: profile.hero_description ?? '',
        hero_image: null,
        remove_hero_image: false,
        hero_image_caption: profile.hero_image_caption ?? '',
        village_name: profile.village_name ?? '',
        district_name: profile.district_name ?? '',
        regency_name: profile.regency_name ?? '',
        province_name: profile.province_name ?? '',
        region_code: profile.region_code ?? '',
        postal_code: profile.postal_code ?? '',
        area_size: profile.area_size ?? '',
        population_summary: profile.population_summary ?? '',
        territory_divisions: profile.territory_divisions ?? '',
        profile_hero_subtitle: profile.profile_hero_subtitle ?? '',
        profile_hero_title: profile.profile_hero_title ?? '',
        profile_hero_description: profile.profile_hero_description ?? '',
        history_title: profile.history_title ?? '',
        history_paragraphs: profile.history_paragraphs ?? [],
        history_image: null,
        remove_history_image: false,
        vision_text: profile.vision_text ?? '',
        missions: profile.missions ?? [],
        public_facilities: profile.public_facilities ?? [],
        office_address: profile.office_address ?? '',
        service_hours: profile.service_hours ?? '',
        official_phone: profile.official_phone ?? '',
        official_email: profile.official_email ?? '',
        official_instagram: profile.official_instagram ?? '',
        map_latitude: profile.map_latitude ?? '',
        map_longitude: profile.map_longitude ?? '',
        sync_collections: true,
    };
}

export function ProfileSettingsForm({
    profile,
}: {
    profile: PortalProfileData;
}) {
    const form = useForm<ProfileFormValues>(buildInitialValues(profile));
    const isSubmittingRef = useRef(false);

    useEffect(() => {
        const removeBeforeListener = router.on('before', (event) => {
            if (
                !form.isDirty ||
                isSubmittingRef.current ||
                event.detail.visit.prefetch
            ) {
                return;
            }

            const confirmed = window.confirm(
                'Perubahan pada pengaturan website & profil desa belum disimpan. Tetap tinggalkan halaman ini?',
            );

            if (!confirmed) {
                event.preventDefault();

                return false;
            }
        });

        const handleBeforeUnload = (event: BeforeUnloadEvent) => {
            if (!form.isDirty || isSubmittingRef.current) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        };

        window.addEventListener('beforeunload', handleBeforeUnload);

        return () => {
            removeBeforeListener();
            window.removeEventListener('beforeunload', handleBeforeUnload);
        };
    }, [form.isDirty]);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        form.transform((data) => ({
            ...data,
            _method: 'put',
        }));

        form.post(portalSettingsUpdate.url(), {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => {
                isSubmittingRef.current = true;
            },
            onSuccess: () => {
                form.setData((prev) => ({
                    ...prev,
                    logo: null,
                    remove_logo: false,
                    hero_image: null,
                    remove_hero_image: false,
                    history_image: null,
                    remove_history_image: false,
                }));
                form.setDefaults();
            },
            onFinish: () => {
                isSubmittingRef.current = false;
            },
        });
    };

    const getIndexedError = (prefix: string): string | undefined =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith(prefix),
        )?.[1];

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            {form.isDirty && (
                <div className="flex items-center gap-2.5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800">
                    <AlertTriangle className="h-4 w-4 shrink-0 text-amber-600" />
                    <span>
                        Terdapat perubahan yang belum disimpan. Simpan formulir
                        sebelum berpindah halaman.
                    </span>
                </div>
            )}

            {/* 1. Identitas Portal & Branding */}
            <section className="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <Globe className="h-4 w-4 text-[#2750B4]" />
                    <div>
                        <h2 className="text-sm font-semibold text-[#1B2434]">
                            Identitas Portal &amp; Branding
                        </h2>
                        <p className="text-xs text-slate-500">
                            Ditampilkan pada bilah navigasi atas dan footer
                            portal publik.
                        </p>
                    </div>
                </div>

                <div className="grid gap-5 md:grid-cols-2">
                    <div className="space-y-2">
                        <Label
                            htmlFor="portal-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Nama Portal <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="portal-name"
                            maxLength={80}
                            required
                            value={form.data.portal_name}
                            onChange={(e) =>
                                form.setData('portal_name', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.portal_name} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="portal-tagline"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Tagline Portal{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="portal-tagline"
                            maxLength={140}
                            required
                            value={form.data.portal_tagline}
                            onChange={(e) =>
                                form.setData('portal_tagline', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.portal_tagline} />
                    </div>

                    <div className="md:col-span-2">
                        <ImageUploadField
                            id="portal-logo"
                            name="logo"
                            label="Logo Portal (Opsional)"
                            value={form.data.logo}
                            onChange={(file) => form.setData('logo', file)}
                            existingImageUrl={profile.logo_url}
                            existingImageAlt="Logo portal saat ini"
                            removeExisting={form.data.remove_logo}
                            onRemoveExistingChange={(remove) =>
                                form.setData('remove_logo', remove)
                            }
                            error={form.errors.logo}
                            loading={form.processing}
                            aspectRatioClass="aspect-[3/1] max-w-xs"
                            helperText="Jika dikosongkan, portal tetap menampilkan inisial branding default secara aman."
                        />
                    </div>
                </div>
            </section>

            {/* 2. Hero Beranda & Halaman Profil */}
            <section className="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <Landmark className="h-4 w-4 text-[#2750B4]" />
                    <div>
                        <h2 className="text-sm font-semibold text-[#1B2434]">
                            Konten Hero Beranda &amp; Halaman Profil
                        </h2>
                        <p className="text-xs text-slate-500">
                            Teks pembuka dan gambar utama pada halaman beranda
                            dan profil desa.
                        </p>
                    </div>
                </div>

                <div className="grid gap-5 md:grid-cols-2">
                    <div className="space-y-2">
                        <Label
                            htmlFor="hero-subtitle"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Subjudul Hero Beranda{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="hero-subtitle"
                            maxLength={160}
                            required
                            value={form.data.hero_subtitle}
                            onChange={(e) =>
                                form.setData('hero_subtitle', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.hero_subtitle} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="hero-image-caption"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Keterangan Foto Hero
                        </Label>
                        <Input
                            id="hero-image-caption"
                            maxLength={255}
                            value={form.data.hero_image_caption}
                            onChange={(e) =>
                                form.setData(
                                    'hero_image_caption',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.hero_image_caption} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="hero-title"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Judul Utama Hero Beranda{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="hero-title"
                            maxLength={200}
                            required
                            value={form.data.hero_title}
                            onChange={(e) =>
                                form.setData('hero_title', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.hero_title} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="hero-description"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Deskripsi Hero Beranda{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Textarea
                            id="hero-description"
                            rows={3}
                            maxLength={2000}
                            required
                            value={form.data.hero_description}
                            onChange={(e) =>
                                form.setData('hero_description', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.hero_description} />
                    </div>

                    <div className="md:col-span-2">
                        <ImageUploadField
                            id="portal-hero-image"
                            name="hero_image"
                            label="Gambar Latar Hero Beranda (Opsional)"
                            value={form.data.hero_image}
                            onChange={(file) =>
                                form.setData('hero_image', file)
                            }
                            existingImageUrl={profile.hero_image_url}
                            existingImageAlt="Gambar hero portal saat ini"
                            removeExisting={form.data.remove_hero_image}
                            onRemoveExistingChange={(remove) =>
                                form.setData('remove_hero_image', remove)
                            }
                            error={form.errors.hero_image}
                            loading={form.processing}
                        />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="profile-hero-subtitle"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Subjudul Hero Halaman Profil
                        </Label>
                        <Input
                            id="profile-hero-subtitle"
                            maxLength={160}
                            value={form.data.profile_hero_subtitle}
                            onChange={(e) =>
                                form.setData(
                                    'profile_hero_subtitle',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError
                            message={form.errors.profile_hero_subtitle}
                        />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="profile-hero-title"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Judul Hero Halaman Profil
                        </Label>
                        <Input
                            id="profile-hero-title"
                            maxLength={200}
                            value={form.data.profile_hero_title}
                            onChange={(e) =>
                                form.setData(
                                    'profile_hero_title',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.profile_hero_title} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="profile-hero-description"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Deskripsi Hero Halaman Profil
                        </Label>
                        <Textarea
                            id="profile-hero-description"
                            rows={3}
                            maxLength={2000}
                            value={form.data.profile_hero_description}
                            onChange={(e) =>
                                form.setData(
                                    'profile_hero_description',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError
                            message={form.errors.profile_hero_description}
                        />
                    </div>
                </div>
            </section>

            {/* 3. Identitas Wilayah & Statistik Desa */}
            <section className="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <Building2 className="h-4 w-4 text-[#2750B4]" />
                    <div>
                        <h2 className="text-sm font-semibold text-[#1B2434]">
                            Identitas Wilayah &amp; Statistik Desa
                        </h2>
                        <p className="text-xs text-slate-500">
                            Biarkan kosong jika angka resmi belum ditetapkan
                            oleh perangkat desa.
                        </p>
                    </div>
                </div>

                <div className="grid gap-5 md:grid-cols-3">
                    <div className="space-y-2">
                        <Label
                            htmlFor="village-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Nama Desa <span className="text-rose-600">*</span>
                        </Label>
                        <Input
                            id="village-name"
                            maxLength={120}
                            required
                            value={form.data.village_name}
                            onChange={(e) =>
                                form.setData('village_name', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.village_name} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="district-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kecamatan
                        </Label>
                        <Input
                            id="district-name"
                            maxLength={120}
                            placeholder="Belum diisi"
                            value={form.data.district_name}
                            onChange={(e) =>
                                form.setData('district_name', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.district_name} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="regency-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kabupaten / Kota
                        </Label>
                        <Input
                            id="regency-name"
                            maxLength={120}
                            placeholder="Belum diisi"
                            value={form.data.regency_name}
                            onChange={(e) =>
                                form.setData('regency_name', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.regency_name} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="province-name"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Provinsi
                        </Label>
                        <Input
                            id="province-name"
                            maxLength={120}
                            placeholder="Belum diisi"
                            value={form.data.province_name}
                            onChange={(e) =>
                                form.setData('province_name', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.province_name} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="region-code"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kode Wilayah
                        </Label>
                        <Input
                            id="region-code"
                            maxLength={50}
                            placeholder="Belum diisi"
                            value={form.data.region_code}
                            onChange={(e) =>
                                form.setData('region_code', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.region_code} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="postal-code"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kode Pos (5 Digit)
                        </Label>
                        <Input
                            id="postal-code"
                            maxLength={15}
                            placeholder="Contoh: 61254"
                            value={form.data.postal_code}
                            onChange={(e) =>
                                form.setData('postal_code', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.postal_code} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="area-size"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Luas Wilayah
                        </Label>
                        <Input
                            id="area-size"
                            maxLength={80}
                            placeholder="Belum diisi"
                            value={form.data.area_size}
                            onChange={(e) =>
                                form.setData('area_size', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.area_size} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="population-summary"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Jumlah Penduduk
                        </Label>
                        <Input
                            id="population-summary"
                            maxLength={80}
                            placeholder="Belum diisi"
                            value={form.data.population_summary}
                            onChange={(e) =>
                                form.setData(
                                    'population_summary',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.population_summary} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="territory-divisions"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Pembagian Wilayah (Dusun/RW/RT)
                        </Label>
                        <Input
                            id="territory-divisions"
                            maxLength={120}
                            placeholder="Belum diisi"
                            value={form.data.territory_divisions}
                            onChange={(e) =>
                                form.setData(
                                    'territory_divisions',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.territory_divisions} />
                    </div>
                </div>
            </section>

            {/* 4. Sejarah, Visi & Misi, dan Fasilitas Publik */}
            <section className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <ScrollText className="h-4 w-4 text-[#2750B4]" />
                    <div>
                        <h2 className="text-sm font-semibold text-[#1B2434]">
                            Sejarah, Visi &amp; Misi, dan Fasilitas Publik
                        </h2>
                        <p className="text-xs text-slate-500">
                            Kelola narasi sejarah, rumusan visi-misi, serta
                            daftar fasilitas umum desa.
                        </p>
                    </div>
                </div>

                <div className="space-y-5">
                    <div className="space-y-2">
                        <Label
                            htmlFor="history-title"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Judul Bagian Sejarah
                        </Label>
                        <Input
                            id="history-title"
                            maxLength={200}
                            value={form.data.history_title}
                            onChange={(e) =>
                                form.setData('history_title', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.history_title} />
                    </div>

                    <ImageUploadField
                        id="portal-history-image"
                        name="history_image"
                        label="Gambar Ilustrasi Sejarah Desa (Opsional)"
                        value={form.data.history_image}
                        onChange={(file) => form.setData('history_image', file)}
                        existingImageUrl={profile.history_image_url}
                        existingImageAlt="Gambar sejarah desa saat ini"
                        removeExisting={form.data.remove_history_image}
                        onRemoveExistingChange={(remove) =>
                            form.setData('remove_history_image', remove)
                        }
                        error={form.errors.history_image}
                        loading={form.processing}
                    />

                    {/* Paragraf Sejarah */}
                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <Label className="text-xs font-semibold text-[#1B2434]">
                                Paragraf Narasi Sejarah
                            </Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('history_paragraphs', [
                                        ...form.data.history_paragraphs,
                                        '',
                                    ])
                                }
                                className="h-8 border-slate-200 text-xs text-[#2750B4]"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Paragraf
                            </Button>
                        </div>

                        {form.data.history_paragraphs.map(
                            (paragraph, index) => (
                                <div
                                    key={index}
                                    className="flex items-start gap-2"
                                >
                                    <Textarea
                                        rows={3}
                                        value={paragraph}
                                        placeholder={`Paragraf sejarah #${index + 1}`}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.history_paragraphs,
                                            ];
                                            next[index] = e.target.value;
                                            form.setData(
                                                'history_paragraphs',
                                                next,
                                            );
                                        }}
                                        className="border-slate-200 bg-white text-sm"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        aria-label={`Hapus paragraf ${index + 1}`}
                                        onClick={() =>
                                            form.setData(
                                                'history_paragraphs',
                                                form.data.history_paragraphs.filter(
                                                    (_, idx) => idx !== index,
                                                ),
                                            )
                                        }
                                        className="h-9 w-9 shrink-0 border-rose-200 text-rose-700 hover:bg-rose-50"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            ),
                        )}
                        <InputError
                            message={
                                form.errors.history_paragraphs ??
                                getIndexedError('history_paragraphs.')
                            }
                        />
                    </div>

                    {/* Visi */}
                    <div className="space-y-2 border-t border-slate-100 pt-5">
                        <Label
                            htmlFor="vision-text"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Visi Desa
                        </Label>
                        <Textarea
                            id="vision-text"
                            rows={3}
                            maxLength={2000}
                            value={form.data.vision_text}
                            onChange={(e) =>
                                form.setData('vision_text', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.vision_text} />
                    </div>

                    {/* Daftar Misi */}
                    <div className="space-y-3 border-t border-slate-100 pt-5">
                        <div className="flex items-center justify-between gap-2">
                            <Label className="text-xs font-semibold text-[#1B2434]">
                                Daftar Misi Desa
                            </Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('missions', [
                                        ...form.data.missions,
                                        {
                                            code: String(
                                                form.data.missions.length + 1,
                                            ).padStart(2, '0'),
                                            title: '',
                                            description: '',
                                        },
                                    ])
                                }
                                className="h-8 border-slate-200 text-xs text-[#2750B4]"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Misi
                            </Button>
                        </div>

                        {form.data.missions.map((mission, index) => (
                            <div
                                key={index}
                                className="grid gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4 md:grid-cols-12"
                            >
                                <div className="space-y-1 md:col-span-2">
                                    <Label className="text-[11px] text-slate-600">
                                        Kode
                                    </Label>
                                    <Input
                                        maxLength={20}
                                        value={mission.code}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.missions,
                                            ];
                                            next[index] = {
                                                ...next[index],
                                                code: e.target.value,
                                            };
                                            form.setData('missions', next);
                                        }}
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                </div>
                                <div className="space-y-1 md:col-span-4">
                                    <Label className="text-[11px] text-slate-600">
                                        Judul Misi
                                    </Label>
                                    <Input
                                        maxLength={160}
                                        value={mission.title}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.missions,
                                            ];
                                            next[index] = {
                                                ...next[index],
                                                title: e.target.value,
                                            };
                                            form.setData('missions', next);
                                        }}
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                </div>
                                <div className="space-y-1 md:col-span-5">
                                    <Label className="text-[11px] text-slate-600">
                                        Uraian Misi
                                    </Label>
                                    <Input
                                        maxLength={1000}
                                        value={mission.description}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.missions,
                                            ];
                                            next[index] = {
                                                ...next[index],
                                                description: e.target.value,
                                            };
                                            form.setData('missions', next);
                                        }}
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                </div>
                                <div className="flex items-end justify-end md:col-span-1">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        aria-label={`Hapus misi ${index + 1}`}
                                        onClick={() =>
                                            form.setData(
                                                'missions',
                                                form.data.missions.filter(
                                                    (_, idx) => idx !== index,
                                                ),
                                            )
                                        }
                                        className="h-9 w-9 border-rose-200 bg-white text-rose-700 hover:bg-rose-50"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                        ))}
                        <InputError
                            message={
                                form.errors.missions ??
                                getIndexedError('missions.')
                            }
                        />
                    </div>

                    {/* Fasilitas Publik */}
                    <div className="space-y-3 border-t border-slate-100 pt-5">
                        <div className="flex items-center justify-between gap-2">
                            <Label className="text-xs font-semibold text-[#1B2434]">
                                Daftar Fasilitas Publik Desa
                            </Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('public_facilities', [
                                        ...form.data.public_facilities,
                                        { name: '', status: '' },
                                    ])
                                }
                                className="h-8 border-slate-200 text-xs text-[#2750B4]"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Fasilitas
                            </Button>
                        </div>

                        {form.data.public_facilities.map((facility, index) => (
                            <div
                                key={index}
                                className="grid gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4 md:grid-cols-12"
                            >
                                <div className="space-y-1 md:col-span-5">
                                    <Label className="text-[11px] text-slate-600">
                                        Nama Fasilitas
                                    </Label>
                                    <Input
                                        maxLength={160}
                                        value={facility.name}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.public_facilities,
                                            ];
                                            next[index] = {
                                                ...next[index],
                                                name: e.target.value,
                                            };
                                            form.setData(
                                                'public_facilities',
                                                next,
                                            );
                                        }}
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                </div>
                                <div className="space-y-1 md:col-span-6">
                                    <Label className="text-[11px] text-slate-600">
                                        Keterangan / Status
                                    </Label>
                                    <Input
                                        maxLength={255}
                                        value={facility.status}
                                        onChange={(e) => {
                                            const next = [
                                                ...form.data.public_facilities,
                                            ];
                                            next[index] = {
                                                ...next[index],
                                                status: e.target.value,
                                            };
                                            form.setData(
                                                'public_facilities',
                                                next,
                                            );
                                        }}
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                </div>
                                <div className="flex items-end justify-end md:col-span-1">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        aria-label={`Hapus fasilitas ${index + 1}`}
                                        onClick={() =>
                                            form.setData(
                                                'public_facilities',
                                                form.data.public_facilities.filter(
                                                    (_, idx) => idx !== index,
                                                ),
                                            )
                                        }
                                        className="h-9 w-9 border-rose-200 bg-white text-rose-700 hover:bg-rose-50"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                        ))}
                        <InputError
                            message={
                                form.errors.public_facilities ??
                                getIndexedError('public_facilities.')
                            }
                        />
                    </div>
                </div>
            </section>

            {/* 5. Alamat, Kontak Resmi, & Koordinat Peta */}
            <section className="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                    <MapPin className="h-4 w-4 text-[#2750B4]" />
                    <div>
                        <h2 className="text-sm font-semibold text-[#1B2434]">
                            Alamat Balai Desa, Kontak Resmi, &amp; Koordinat
                        </h2>
                        <p className="text-xs text-slate-500">
                            Kosongkan bila informasi resmi belum tersedia agar
                            portal tetap menandai sebagai placeholder.
                        </p>
                    </div>
                </div>

                <div className="grid gap-5 md:grid-cols-2">
                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="office-address"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Alamat Lengkap Kantor Balai Desa
                        </Label>
                        <Textarea
                            id="office-address"
                            rows={2}
                            maxLength={500}
                            placeholder="Belum diisi"
                            value={form.data.office_address}
                            onChange={(e) =>
                                form.setData('office_address', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.office_address} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="service-hours"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Jam Operasional Pelayanan
                        </Label>
                        <Input
                            id="service-hours"
                            maxLength={200}
                            placeholder="Contoh: Senin–Jumat, 08.00–15.00 WIB"
                            value={form.data.service_hours}
                            onChange={(e) =>
                                form.setData('service_hours', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.service_hours} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="official-phone"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Nomor Telepon / WhatsApp Resmi
                        </Label>
                        <Input
                            id="official-phone"
                            maxLength={50}
                            placeholder="Belum diisi"
                            value={form.data.official_phone}
                            onChange={(e) =>
                                form.setData('official_phone', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.official_phone} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="official-email"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Email Resmi Desa
                        </Label>
                        <Input
                            id="official-email"
                            type="email"
                            maxLength={120}
                            placeholder="Belum diisi"
                            value={form.data.official_email}
                            onChange={(e) =>
                                form.setData('official_email', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.official_email} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="official-instagram"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Instagram Resmi Desa (URL)
                        </Label>
                        <Input
                            id="official-instagram"
                            type="url"
                            maxLength={255}
                            placeholder="https://www.instagram.com/pemdes_pepe"
                            value={form.data.official_instagram}
                            onChange={(e) =>
                                form.setData(
                                    'official_instagram',
                                    e.target.value,
                                )
                            }
                            className="border-slate-200 bg-white text-sm"
                        />
                        <InputError message={form.errors.official_instagram} />
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div className="space-y-2">
                            <Label
                                htmlFor="map-latitude"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Latitude Peta
                            </Label>
                            <Input
                                id="map-latitude"
                                placeholder="-7.xxxxxx"
                                value={form.data.map_latitude}
                                onChange={(e) =>
                                    form.setData('map_latitude', e.target.value)
                                }
                                className="border-slate-200 bg-white font-mono text-xs"
                            />
                            <InputError message={form.errors.map_latitude} />
                        </div>

                        <div className="space-y-2">
                            <Label
                                htmlFor="map-longitude"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Longitude Peta
                            </Label>
                            <Input
                                id="map-longitude"
                                placeholder="112.xxxxxx"
                                value={form.data.map_longitude}
                                onChange={(e) =>
                                    form.setData(
                                        'map_longitude',
                                        e.target.value,
                                    )
                                }
                                className="border-slate-200 bg-white font-mono text-xs"
                            />
                            <InputError message={form.errors.map_longitude} />
                        </div>
                    </div>
                </div>
            </section>

            <div className="flex justify-end">
                <Button
                    type="submit"
                    disabled={form.processing}
                    className="h-10 bg-[#2750B4] px-6 text-xs font-semibold text-white hover:bg-[#1E4094]"
                >
                    {form.processing ? (
                        <>
                            <Loader2 className="h-4 w-4 animate-spin" />
                            Menyimpan Pengaturan...
                        </>
                    ) : (
                        <>
                            <Save className="h-4 w-4" />
                            Simpan Pengaturan Website &amp; Profil
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
