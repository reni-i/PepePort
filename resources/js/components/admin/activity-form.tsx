import { Link, router, useForm, type InertiaLinkProps } from '@inertiajs/react';
import { ArrowLeft, Loader2, RefreshCw, Save } from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { ImageUploadField } from '@/components/admin/image-upload-field';
import { RichTextEditor } from '@/components/admin/rich-text-editor';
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
import type { RouteDefinition } from '@/wayfinder';

export interface ActivityFormValues {
    title: string;
    slug: string;
    category: string;
    summary: string;
    description: string;
    activity_date: string;
    date_label: string;
    start_time: string;
    end_time: string;
    time_label: string;
    location: string;
    organizer: string;
    image: File | null;
    remove_image: boolean;
    image_attribution: string;
    image_source_url: string;
    source_name: string;
    source_url: string;
    publication_status: 'draft' | 'published';
    is_featured: boolean;
}

interface ActivityFormProps {
    mode: 'create' | 'edit';
    categories: string[];
    existingImageUrl?: string | null;
    initialValues?: Partial<ActivityFormValues>;
    submitRoute: RouteDefinition<'post' | 'put'>;
    cancelHref: NonNullable<InertiaLinkProps['href']>;
}

const MAX_SLUG_LENGTH = 180;

function slugifyTitle(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, MAX_SLUG_LENGTH);
}

function normalizeManualSlugInput(value: string): string {
    return value
        .toLowerCase()
        .replace(/[\s_]+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
        .replace(/-+/g, '-')
        .replace(/^-+/, '')
        .slice(0, MAX_SLUG_LENGTH);
}

function todayDateInput(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function ActivityForm({
    mode,
    categories,
    existingImageUrl = null,
    initialValues,
    submitRoute,
    cancelHref,
}: ActivityFormProps) {
    const form = useForm<ActivityFormValues>({
        title: initialValues?.title ?? '',
        slug: initialValues?.slug ?? '',
        category: initialValues?.category ?? categories[0] ?? 'Sosial',
        summary: initialValues?.summary ?? '',
        description: initialValues?.description ?? '',
        activity_date: initialValues?.activity_date ?? todayDateInput(),
        date_label: initialValues?.date_label ?? '',
        start_time: initialValues?.start_time ?? '',
        end_time: initialValues?.end_time ?? '',
        time_label: initialValues?.time_label ?? '',
        location: initialValues?.location ?? '',
        organizer: initialValues?.organizer ?? 'Pemerintah Desa Pepe',
        image: null,
        remove_image: false,
        image_attribution: initialValues?.image_attribution ?? '',
        image_source_url: initialValues?.image_source_url ?? '',
        source_name: initialValues?.source_name ?? '',
        source_url: initialValues?.source_url ?? '',
        publication_status: initialValues?.publication_status ?? 'draft',
        is_featured: initialValues?.is_featured ?? false,
    });

    const [slugManuallyEdited, setSlugManuallyEdited] = useState(
        mode === 'edit' || (initialValues?.slug ?? '') !== '',
    );

    const isSubmittingRef = useRef(false);

    useEffect(() => {
        const removeBeforeListener = router.on('before', (event) => {
            if (
                isSubmittingRef.current &&
                event.detail.visit.method === 'get'
            ) {
                return false;
            }
        });

        const removeFinishListener = router.on('finish', () => {
            isSubmittingRef.current = false;
        });

        return () => {
            removeBeforeListener();
            removeFinishListener();
        };
    }, []);

    const handleTitleChange = (nextTitle: string) => {
        form.setData((prev) => ({
            ...prev,
            title: nextTitle,
            slug: slugManuallyEdited ? prev.slug : slugifyTitle(nextTitle),
        }));
    };

    const handleSlugChange = (rawSlug: string) => {
        setSlugManuallyEdited(true);
        form.setData('slug', normalizeManualSlugInput(rawSlug));
    };

    const handleRegenerateSlug = () => {
        setSlugManuallyEdited(false);
        form.setData('slug', slugifyTitle(form.data.title));
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing || isSubmittingRef.current) {
            return;
        }

        isSubmittingRef.current = true;

        if (mode === 'create') {
            form.post(submitRoute.url, {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => {
                    isSubmittingRef.current = false;
                },
            });

            return;
        }

        form.transform((data) => ({
            ...data,
            _method: 'put',
        }));

        form.post(submitRoute.url, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                isSubmittingRef.current = false;
            },
        });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* Main Content Column */}
                <div className="space-y-6 lg:col-span-8">
                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <div className="mb-5 border-b border-slate-100 pb-4">
                            <h2 className="text-base font-semibold text-[#0F1D3D]">
                                Informasi Kegiatan
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Lengkapi judul, alamat URL, ringkasan, dan
                                uraian lengkap kegiatan desa.
                            </p>
                        </div>

                        <div className="space-y-5">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-title"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Judul Kegiatan{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="activity-title"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        handleTitleChange(event.target.value)
                                    }
                                    maxLength={200}
                                    placeholder="Contoh: Musyawarah Desa Pembahasan RKPDes 2027"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.title} />
                            </div>

                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Label
                                        htmlFor="activity-slug"
                                        className="text-xs font-semibold text-[#0F1D3D]"
                                    >
                                        Slug URL{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <button
                                        type="button"
                                        onClick={handleRegenerateSlug}
                                        className="inline-flex items-center gap-1 text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                    >
                                        <RefreshCw className="h-3 w-3" />
                                        Sesuaikan dari Judul
                                    </button>
                                </div>
                                <div className="flex items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50/70 focus-within:border-[#2750B4] focus-within:ring-2 focus-within:ring-[#2750B4]/20">
                                    <span className="shrink-0 border-r border-slate-200 px-3 py-2 text-xs font-medium text-slate-500">
                                        /kegiatan/
                                    </span>
                                    <input
                                        id="activity-slug"
                                        type="text"
                                        value={form.data.slug}
                                        onChange={(event) =>
                                            handleSlugChange(event.target.value)
                                        }
                                        maxLength={MAX_SLUG_LENGTH}
                                        placeholder="nama-kegiatan-desa-pepe"
                                        className="w-full bg-white px-3 py-2 text-xs font-medium text-[#1B2434] focus:outline-none sm:text-sm"
                                    />
                                </div>
                                <InputError message={form.errors.slug} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-summary"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Ringkasan Kegiatan{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Textarea
                                    id="activity-summary"
                                    rows={3}
                                    value={form.data.summary}
                                    onChange={(event) =>
                                        form.setData(
                                            'summary',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={1000}
                                    placeholder="Ringkasan singkat mengenai tujuan dan peserta kegiatan untuk ditampilkan pada kartu daftar dan kalender..."
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.summary} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-description"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Deskripsi Kegiatan{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <RichTextEditor
                                    id="activity-description"
                                    value={form.data.description}
                                    onChange={(html) =>
                                        form.setData('description', html)
                                    }
                                    disabled={form.processing}
                                    hasError={Boolean(form.errors.description)}
                                />
                                <p className="text-[11px] text-slate-500">
                                    Konten disanitasi otomatis di server sebelum
                                    disimpan dan dipublikasikan.
                                </p>
                                <InputError message={form.errors.description} />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <div className="mb-5 border-b border-slate-100 pb-4">
                            <h2 className="text-base font-semibold text-[#0F1D3D]">
                                Jadwal &amp; Lokasi Pelaksanaan
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Tentukan tanggal, jam pelaksanaan, serta tempat
                                kegiatan. Status waktu otomatis mengikuti
                                tanggal pelaksanaan.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-date"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Tanggal Kegiatan{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="activity-date"
                                    type="date"
                                    value={form.data.activity_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'activity_date',
                                            event.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError
                                    message={form.errors.activity_date}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-date-label"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Label Tanggal Khusus (Opsional)
                                </Label>
                                <Input
                                    id="activity-date-label"
                                    value={form.data.date_label}
                                    onChange={(event) =>
                                        form.setData(
                                            'date_label',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={120}
                                    placeholder="Kosongkan untuk format tanggal otomatis"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.date_label} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-start-time"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Waktu Mulai (Opsional)
                                </Label>
                                <Input
                                    id="activity-start-time"
                                    type="time"
                                    value={form.data.start_time}
                                    onChange={(event) =>
                                        form.setData(
                                            'start_time',
                                            event.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.start_time} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-end-time"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Waktu Selesai (Opsional)
                                </Label>
                                <Input
                                    id="activity-end-time"
                                    type="time"
                                    value={form.data.end_time}
                                    onChange={(event) =>
                                        form.setData(
                                            'end_time',
                                            event.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.end_time} />
                            </div>

                            <div className="space-y-2 sm:col-span-2">
                                <Label
                                    htmlFor="activity-time-label"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Keterangan Waktu Tambahan (Opsional)
                                </Label>
                                <Input
                                    id="activity-time-label"
                                    value={form.data.time_label}
                                    onChange={(event) =>
                                        form.setData(
                                            'time_label',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={120}
                                    placeholder="Contoh: Sesuai Jadwal Resmi atau 08:00 WIB - Selesai (kosongkan jika memakai jam mulai/selesai)"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.time_label} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-location"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Lokasi Kegiatan{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="activity-location"
                                    value={form.data.location}
                                    onChange={(event) =>
                                        form.setData(
                                            'location',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={255}
                                    placeholder="Balai Desa Pepe, Kecamatan Sedati"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.location} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-organizer"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Penyelenggara
                                </Label>
                                <Input
                                    id="activity-organizer"
                                    value={form.data.organizer}
                                    onChange={(event) =>
                                        form.setData(
                                            'organizer',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={180}
                                    placeholder="Pemerintah Desa Pepe"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.organizer} />
                            </div>
                        </div>
                    </section>
                </div>

                {/* Settings & Media Column */}
                <div className="space-y-6 lg:col-span-4">
                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <h2 className="mb-4 border-b border-slate-100 pb-3 text-base font-semibold text-[#0F1D3D]">
                            Pengaturan Publikasi
                        </h2>

                        <div className="space-y-4">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-publication-status"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Status Publikasi{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Select
                                    value={form.data.publication_status}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'publication_status',
                                            value as 'draft' | 'published',
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="activity-publication-status"
                                        className="w-full border-slate-200 bg-white text-sm text-[#0F1D3D] dark:bg-white"
                                    >
                                        <SelectValue placeholder="Pilih status" />
                                    </SelectTrigger>
                                    <SelectContent className="bg-white text-[#0F1D3D]">
                                        <SelectItem value="draft">
                                            Draft (Belum Tayang)
                                        </SelectItem>
                                        <SelectItem value="published">
                                            Dipublikasikan (Tayang di Portal)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    message={form.errors.publication_status}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-category"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Kategori{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Select
                                    value={form.data.category}
                                    onValueChange={(value) =>
                                        form.setData('category', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="activity-category"
                                        className="w-full border-slate-200 bg-white text-sm text-[#0F1D3D] dark:bg-white"
                                    >
                                        <SelectValue placeholder="Pilih kategori" />
                                    </SelectTrigger>
                                    <SelectContent className="bg-white text-[#0F1D3D]">
                                        {categories.map((category) => (
                                            <SelectItem
                                                key={category}
                                                value={category}
                                            >
                                                {category}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.category} />
                            </div>

                            <div className="flex items-start gap-2.5 rounded-lg border border-slate-200/80 bg-[#F7F8FA] p-3">
                                <Checkbox
                                    id="activity-featured"
                                    checked={form.data.is_featured}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'is_featured',
                                            checked === true,
                                        )
                                    }
                                    className="mt-0.5"
                                />
                                <div className="space-y-0.5">
                                    <Label
                                        htmlFor="activity-featured"
                                        className="cursor-pointer text-xs font-semibold text-[#0F1D3D]"
                                    >
                                        Jadikan Agenda Sorotan
                                    </Label>
                                    <p className="text-[11px] leading-snug text-slate-500">
                                        Diprioritaskan pada blok agenda
                                        mendatang dan pratinjau beranda.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <ImageUploadField
                            id="activity-image"
                            name="image"
                            label="Gambar Utama"
                            value={form.data.image}
                            onChange={(file) => form.setData('image', file)}
                            existingImageUrl={existingImageUrl}
                            existingImageAlt={
                                form.data.title || 'Gambar utama kegiatan'
                            }
                            removeExisting={form.data.remove_image}
                            onRemoveExistingChange={(remove) =>
                                form.setData('remove_image', remove)
                            }
                            error={form.errors.image}
                            helperText="Format JPG, JPEG, PNG, atau WebP (maks. 2 MB). Opsional."
                            disabled={form.processing}
                            loading={form.processing}
                        />

                        <div className="mt-4 space-y-4 border-t border-slate-100 pt-4">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-image-attribution"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Atribusi / Lisensi Gambar (Opsional)
                                </Label>
                                <Input
                                    id="activity-image-attribution"
                                    value={form.data.image_attribution}
                                    onChange={(event) =>
                                        form.setData(
                                            'image_attribution',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={255}
                                    placeholder="Ilustrasi kegiatan sejenis — Wikimedia Commons (CC BY-SA 4.0)"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                                />
                                <InputError
                                    message={form.errors.image_attribution}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-image-source-url"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    URL Lisensi / Sumber Gambar (Opsional)
                                </Label>
                                <Input
                                    id="activity-image-source-url"
                                    type="url"
                                    value={form.data.image_source_url}
                                    onChange={(event) =>
                                        form.setData(
                                            'image_source_url',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={500}
                                    placeholder="https://commons.wikimedia.org/wiki/..."
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                                />
                                <InputError
                                    message={form.errors.image_source_url}
                                />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <h2 className="mb-4 border-b border-slate-100 pb-3 text-base font-semibold text-[#0F1D3D]">
                            Referensi Kegiatan (Opsional)
                        </h2>
                        <div className="space-y-4">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-source-name"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Nama Sumber Referensi
                                </Label>
                                <Input
                                    id="activity-source-name"
                                    value={form.data.source_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'source_name',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={160}
                                    placeholder="Website Resmi Desa Pepe"
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                                />
                                <InputError message={form.errors.source_name} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="activity-source-url"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    URL Referensi Kegiatan
                                </Label>
                                <Input
                                    id="activity-source-url"
                                    type="url"
                                    value={form.data.source_url}
                                    onChange={(event) =>
                                        form.setData(
                                            'source_url',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={500}
                                    placeholder="https://pepe-sedati.desa.id/..."
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] dark:bg-white"
                                />
                                <InputError message={form.errors.source_url} />
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <div className="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <Button
                    asChild
                    type="button"
                    variant="outline"
                    disabled={form.processing}
                    className="border-slate-200 bg-white text-xs font-semibold text-[#1B2434] dark:bg-white"
                >
                    <Link href={cancelHref} prefetch>
                        <ArrowLeft className="h-4 w-4" />
                        Batal
                    </Link>
                </Button>

                <Button
                    type="submit"
                    disabled={form.processing}
                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                >
                    {form.processing ? (
                        <>
                            <Loader2 className="h-4 w-4 animate-spin" />
                            Menyimpan...
                        </>
                    ) : (
                        <>
                            <Save className="h-4 w-4" />
                            {mode === 'create'
                                ? 'Simpan Kegiatan'
                                : 'Simpan Perubahan'}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
