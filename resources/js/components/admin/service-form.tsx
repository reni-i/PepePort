import { Link, router, useForm, type InertiaLinkProps } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Loader2,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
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

export interface ServiceFormValues {
    title: string;
    slug: string;
    category: string;
    service_channel: string;
    short_description: string;
    description: string;
    requirements: string[];
    procedures: string[];
    estimated_duration: string;
    fee_information: string;
    additional_info: string;
    external_url: string;
    is_featured: boolean;
    sort_order: string;
    is_active: boolean;
}

interface ServiceFormProps {
    mode: 'create' | 'edit';
    categories: string[];
    initialValues?: Partial<ServiceFormValues>;
    submitRoute: RouteDefinition<'post' | 'put'>;
    cancelHref: NonNullable<InertiaLinkProps['href']>;
}

const MAX_TITLE_LENGTH = 200;
const MAX_SLUG_LENGTH = 160;
const MAX_SHORT_DESCRIPTION_LENGTH = 1000;
const MAX_DURATION_LENGTH = 150;
const MAX_FEE_LENGTH = 150;
const MAX_ADDITIONAL_INFO_LENGTH = 2000;
const MAX_LIST_ITEMS = 50;
const MAX_LIST_ITEM_LENGTH = 500;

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

export function ServiceForm({
    mode,
    categories,
    initialValues,
    submitRoute,
    cancelHref,
}: ServiceFormProps) {
    const form = useForm<ServiceFormValues>({
        title: initialValues?.title ?? '',
        slug: initialValues?.slug ?? '',
        category: initialValues?.category ?? categories[0] ?? '',
        service_channel: initialValues?.service_channel ?? 'kantor_desa',
        short_description: initialValues?.short_description ?? '',
        description: initialValues?.description ?? '',
        requirements:
            initialValues?.requirements && initialValues.requirements.length > 0
                ? initialValues.requirements
                : [''],
        procedures:
            initialValues?.procedures && initialValues.procedures.length > 0
                ? initialValues.procedures
                : [''],
        estimated_duration: initialValues?.estimated_duration ?? '',
        fee_information: initialValues?.fee_information ?? '',
        additional_info: initialValues?.additional_info ?? '',
        external_url: initialValues?.external_url ?? '',
        is_featured: initialValues?.is_featured ?? false,
        sort_order: initialValues?.sort_order ?? '0',
        is_active: initialValues?.is_active ?? true,
    });

    const [slugManuallyEdited, setSlugManuallyEdited] = useState(
        mode === 'edit' || (initialValues?.slug ?? '') !== '',
    );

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
                'Perubahan pada formulir layanan belum disimpan. Tetap tinggalkan halaman ini?',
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

    const handleTitleChange = (value: string) => {
        if (mode === 'create' && !slugManuallyEdited) {
            form.setData((prev) => ({
                ...prev,
                title: value,
                slug: slugifyTitle(value),
            }));

            return;
        }

        form.setData('title', value);
    };

    const handleListChange = (
        field: 'requirements' | 'procedures',
        index: number,
        value: string,
    ) => {
        const updated = [...form.data[field]];
        updated[index] = value;
        form.setData(field, updated);
    };

    const handleAddListItem = (field: 'requirements' | 'procedures') => {
        if (form.data[field].length >= MAX_LIST_ITEMS) {
            return;
        }

        form.setData(field, [...form.data[field], '']);
    };

    const handleRemoveListItem = (
        field: 'requirements' | 'procedures',
        index: number,
    ) => {
        if (form.data[field].length <= 1) {
            form.setData(field, ['']);

            return;
        }

        form.setData(
            field,
            form.data[field].filter((_, idx) => idx !== index),
        );
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        const options = {
            preserveScroll: true,
            onStart: () => {
                isSubmittingRef.current = true;
            },
            onError: () => {
                isSubmittingRef.current = false;
            },
            onFinish: () => {
                isSubmittingRef.current = false;
            },
        };

        if (submitRoute.method === 'put') {
            form.put(submitRoute.url, options);

            return;
        }

        form.post(submitRoute.url, options);
    };

    const requirementItemError = Object.entries(form.errors).find(([key]) =>
        key.startsWith('requirements.'),
    )?.[1];

    const procedureItemError = Object.entries(form.errors).find(([key]) =>
        key.startsWith('procedures.'),
    )?.[1];

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            {form.isDirty && (
                <div className="flex items-center gap-2.5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800">
                    <AlertTriangle className="h-4 w-4 shrink-0 text-amber-600" />
                    <span>
                        Terdapat perubahan yang belum disimpan. Simpan formulir
                        sebelum meninggalkan halaman.
                    </span>
                </div>
            )}

            {/* Informasi Utama */}
            <div className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div>
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        Informasi Dasar Layanan
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Judul, slug URL, kategori, serta ringkasan dan narasi
                        lengkap layanan desa.
                    </p>
                </div>

                <div className="grid gap-6 md:grid-cols-2">
                    <div className="space-y-2 md:col-span-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-title"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Judul Layanan{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.title.length}/{MAX_TITLE_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="service-title"
                            name="title"
                            type="text"
                            maxLength={MAX_TITLE_LENGTH}
                            required
                            value={form.data.title}
                            onChange={(e) => handleTitleChange(e.target.value)}
                            placeholder="Contoh: Surat Keterangan Domisili Warga"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.title} />
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-slug"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Slug <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.slug.length}/{MAX_SLUG_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="service-slug"
                            name="slug"
                            type="text"
                            maxLength={MAX_SLUG_LENGTH}
                            required
                            value={form.data.slug}
                            onChange={(e) => {
                                setSlugManuallyEdited(true);
                                form.setData(
                                    'slug',
                                    normalizeManualSlugInput(e.target.value),
                                );
                            }}
                            placeholder="contoh: surat-keterangan-domisili-warga"
                            className="border-slate-200 bg-white font-mono text-xs text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Gunakan huruf kecil, angka, dan tanda hubung (-).
                            Harus unik termasuk terhadap arsip terhapus.
                        </p>
                        <InputError message={form.errors.slug} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="service-category"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kategori <span className="text-rose-600">*</span>
                        </Label>
                        <Select
                            value={form.data.category}
                            onValueChange={(value) =>
                                form.setData('category', value)
                            }
                        >
                            <SelectTrigger
                                id="service-category"
                                className="h-9 w-full border-slate-200 bg-white text-sm text-[#1B2434]"
                            >
                                <SelectValue placeholder="Pilih kategori layanan" />
                            </SelectTrigger>
                            <SelectContent>
                                {categories.map((cat) => (
                                    <SelectItem key={cat} value={cat}>
                                        {cat}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.category} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="service-channel"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kanal Pengurusan{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Select
                            value={form.data.service_channel}
                            onValueChange={(value) => {
                                form.setData((prev) => ({
                                    ...prev,
                                    service_channel: value,
                                    external_url:
                                        value === 'plavon' &&
                                        prev.external_url.trim() === ''
                                            ? 'https://plavon.sidoarjokab.go.id/'
                                            : prev.external_url,
                                }));
                            }}
                        >
                            <SelectTrigger
                                id="service-channel"
                                className="h-9 w-full border-slate-200 bg-white text-sm text-[#1B2434]"
                            >
                                <SelectValue placeholder="Pilih kanal pengurusan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="kantor_desa">
                                    Kantor Desa Pepe (Administrasi Desa)
                                </SelectItem>
                                <SelectItem value="plavon">
                                    PLAVON Sidoarjo (Adminduk)
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.service_channel} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="service-external-url"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Tautan Eksternal (Opsional / PLAVON)
                        </Label>
                        <Input
                            id="service-external-url"
                            name="external_url"
                            type="url"
                            maxLength={255}
                            value={form.data.external_url}
                            onChange={(e) =>
                                form.setData('external_url', e.target.value)
                            }
                            placeholder="https://plavon.sidoarjokab.go.id/"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.external_url} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-short-description"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Deskripsi Singkat{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.short_description.length}/
                                {MAX_SHORT_DESCRIPTION_LENGTH}
                            </span>
                        </div>
                        <Textarea
                            id="service-short-description"
                            name="short_description"
                            required
                            maxLength={MAX_SHORT_DESCRIPTION_LENGTH}
                            rows={3}
                            value={form.data.short_description}
                            onChange={(e) =>
                                form.setData(
                                    'short_description',
                                    e.target.value,
                                )
                            }
                            placeholder="Ringkasan singkat yang ditampilkan pada kartu katalog layanan..."
                            className="min-h-20 border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.short_description} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="service-description"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Deskripsi Lengkap{' '}
                            <span className="text-rose-600">*</span>
                        </Label>
                        <Textarea
                            id="service-description"
                            name="description"
                            required
                            rows={6}
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            placeholder="Penjelasan menyeluruh mengenai tujuan layanan, ketentuan umum, dan cakupan pelayanan..."
                            className="min-h-36 border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Pisahkan paragraf dengan baris kosong untuk tampilan
                            yang rapi pada halaman detail.
                        </p>
                        <InputError message={form.errors.description} />
                    </div>
                </div>
            </div>

            {/* Persyaratan & Prosedur Dinamis */}
            <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 className="text-sm font-semibold text-[#1B2434]">
                                Persyaratan Dokumen{' '}
                                <span className="text-rose-600">*</span>
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Daftar berkas yang perlu disiapkan warga.
                            </p>
                        </div>
                        <span className="text-[11px] font-medium text-slate-500">
                            {form.data.requirements.length}/{MAX_LIST_ITEMS}{' '}
                            item
                        </span>
                    </div>

                    <div className="space-y-2.5">
                        {form.data.requirements.map((req, index) => (
                            <div key={index} className="flex items-start gap-2">
                                <span className="mt-2 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded bg-[#EAF0FF] text-[11px] font-bold text-[#2750B4]">
                                    {index + 1}
                                </span>
                                <div className="min-w-0 flex-1 space-y-1">
                                    <Input
                                        type="text"
                                        maxLength={MAX_LIST_ITEM_LENGTH}
                                        value={req}
                                        onChange={(e) =>
                                            handleListChange(
                                                'requirements',
                                                index,
                                                e.target.value,
                                            )
                                        }
                                        placeholder={`Persyaratan ke-${index + 1}...`}
                                        aria-label={`Persyaratan ke-${index + 1}`}
                                        className="border-slate-200 bg-white text-sm text-[#1B2434]"
                                    />
                                    <InputError
                                        message={
                                            form.errors[
                                                `requirements.${index}` as keyof typeof form.errors
                                            ]
                                        }
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        handleRemoveListItem(
                                            'requirements',
                                            index,
                                        )
                                    }
                                    aria-label={`Hapus persyaratan ke-${index + 1}`}
                                    className="mt-0.5 h-8 shrink-0 border-rose-200 px-2.5 text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        ))}
                    </div>

                    <InputError
                        message={
                            form.errors.requirements ?? requirementItemError
                        }
                    />

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={
                            form.data.requirements.length >= MAX_LIST_ITEMS
                        }
                        onClick={() => handleAddListItem('requirements')}
                        className="border-slate-200 bg-white text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        Tambah Persyaratan
                    </Button>
                </div>

                <div className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 className="text-sm font-semibold text-[#1B2434]">
                                Prosedur &amp; Langkah Pelayanan{' '}
                                <span className="text-rose-600">*</span>
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Urutan tahapan pengurusan dari awal hingga
                                selesai.
                            </p>
                        </div>
                        <span className="text-[11px] font-medium text-slate-500">
                            {form.data.procedures.length}/{MAX_LIST_ITEMS}{' '}
                            langkah
                        </span>
                    </div>

                    <div className="space-y-2.5">
                        {form.data.procedures.map((step, index) => (
                            <div key={index} className="flex items-start gap-2">
                                <span className="mt-2 inline-flex h-6 w-7 shrink-0 items-center justify-center rounded bg-[#EAF0FF] text-[11px] font-bold text-[#2750B4]">
                                    {String(index + 1).padStart(2, '0')}
                                </span>
                                <div className="min-w-0 flex-1 space-y-1">
                                    <Input
                                        type="text"
                                        maxLength={MAX_LIST_ITEM_LENGTH}
                                        value={step}
                                        onChange={(e) =>
                                            handleListChange(
                                                'procedures',
                                                index,
                                                e.target.value,
                                            )
                                        }
                                        placeholder={`Langkah prosedur ke-${index + 1}...`}
                                        aria-label={`Langkah prosedur ke-${index + 1}`}
                                        className="border-slate-200 bg-white text-sm text-[#1B2434]"
                                    />
                                    <InputError
                                        message={
                                            form.errors[
                                                `procedures.${index}` as keyof typeof form.errors
                                            ]
                                        }
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        handleRemoveListItem(
                                            'procedures',
                                            index,
                                        )
                                    }
                                    aria-label={`Hapus langkah prosedur ke-${index + 1}`}
                                    className="mt-0.5 h-8 shrink-0 border-rose-200 px-2.5 text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        ))}
                    </div>

                    <InputError
                        message={form.errors.procedures ?? procedureItemError}
                    />

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={form.data.procedures.length >= MAX_LIST_ITEMS}
                        onClick={() => handleAddListItem('procedures')}
                        className="border-slate-200 bg-white text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        Tambah Langkah
                    </Button>
                </div>
            </div>

            {/* Rincian Operasional & Pengaturan Tampilan */}
            <div className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div>
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        Ketentuan Waktu, Biaya &amp; Pengaturan Tampil
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Lengkapi informasi estimasi waktu, biaya, catatan
                        tambahan, urutan, serta status publikasi layanan.
                    </p>
                </div>

                <div className="grid gap-6 md:grid-cols-3">
                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-estimated-duration"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Estimasi Waktu (Opsional)
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.estimated_duration.length}/
                                {MAX_DURATION_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="service-estimated-duration"
                            name="estimated_duration"
                            type="text"
                            maxLength={MAX_DURATION_LENGTH}
                            value={form.data.estimated_duration}
                            onChange={(e) =>
                                form.setData(
                                    'estimated_duration',
                                    e.target.value,
                                )
                            }
                            placeholder="Contoh: 1 hari kerja"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.estimated_duration} />
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-fee-information"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Informasi Biaya (Opsional)
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.fee_information.length}/
                                {MAX_FEE_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="service-fee-information"
                            name="fee_information"
                            type="text"
                            maxLength={MAX_FEE_LENGTH}
                            value={form.data.fee_information}
                            onChange={(e) =>
                                form.setData('fee_information', e.target.value)
                            }
                            placeholder="Contoh: Gratis / Sesuai Perdes"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.fee_information} />
                    </div>

                    <div className="space-y-2">
                        <Label
                            htmlFor="service-sort-order"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Urutan Tampil
                        </Label>
                        <Input
                            id="service-sort-order"
                            name="sort_order"
                            type="number"
                            min={0}
                            max={65535}
                            value={form.data.sort_order}
                            onChange={(e) =>
                                form.setData('sort_order', e.target.value)
                            }
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Angka lebih kecil tampil lebih awal (0–65535).
                        </p>
                        <InputError message={form.errors.sort_order} />
                    </div>

                    <div className="space-y-2 md:col-span-3">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="service-additional-info"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Informasi Tambahan (Opsional)
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.additional_info.length}/
                                {MAX_ADDITIONAL_INFO_LENGTH}
                            </span>
                        </div>
                        <Textarea
                            id="service-additional-info"
                            name="additional_info"
                            maxLength={MAX_ADDITIONAL_INFO_LENGTH}
                            rows={3}
                            value={form.data.additional_info}
                            onChange={(e) =>
                                form.setData('additional_info', e.target.value)
                            }
                            placeholder="Catatan khusus atau keterangan tambahan untuk pemohon..."
                            className="min-h-20 border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.additional_info} />
                    </div>
                </div>

                <div className="grid gap-4 border-t border-slate-100 pt-5 md:grid-cols-2">
                    <div className="flex items-start gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4">
                        <Checkbox
                            id="service-is-featured"
                            checked={form.data.is_featured}
                            onCheckedChange={(checked) =>
                                form.setData('is_featured', checked === true)
                            }
                            className="mt-0.5 border-slate-300 data-[state=checked]:border-[#2750B4] data-[state=checked]:bg-[#2750B4]"
                        />
                        <div className="space-y-0.5">
                            <Label
                                htmlFor="service-is-featured"
                                className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                            >
                                Tandai sebagai layanan unggulan
                            </Label>
                            <p className="text-[11px] text-slate-500">
                                Ditampilkan pada bagian Sorotan Utama di katalog
                                layanan publik.
                            </p>
                            <InputError message={form.errors.is_featured} />
                        </div>
                    </div>

                    <div className="flex items-start gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4">
                        <Checkbox
                            id="service-is-active"
                            checked={form.data.is_active}
                            onCheckedChange={(checked) =>
                                form.setData('is_active', checked === true)
                            }
                            className="mt-0.5 border-slate-300 data-[state=checked]:border-[#2750B4] data-[state=checked]:bg-[#2750B4]"
                        />
                        <div className="space-y-0.5">
                            <Label
                                htmlFor="service-is-active"
                                className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                            >
                                Aktifkan layanan
                            </Label>
                            <p className="text-[11px] text-slate-500">
                                Layanan nonaktif tetap tersimpan namun tidak
                                muncul pada katalog warga.
                            </p>
                            <InputError message={form.errors.is_active} />
                        </div>
                    </div>
                </div>
            </div>

            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Button
                    asChild
                    type="button"
                    variant="outline"
                    className="border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                >
                    <Link href={cancelHref} prefetch>
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Kembali ke Daftar
                    </Link>
                </Button>

                <Button
                    type="submit"
                    disabled={form.processing}
                    className="h-10 bg-[#2750B4] px-5 text-xs font-semibold text-white hover:bg-[#1E4094]"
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
                                ? 'Simpan Layanan'
                                : 'Simpan Perubahan'}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
