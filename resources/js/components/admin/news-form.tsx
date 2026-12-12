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

export interface NewsFormValues {
    title: string;
    slug: string;
    category: string;
    excerpt: string;
    content: string;
    image: File | null;
    remove_image: boolean;
    published_at: string;
    status: 'draft' | 'published';
    author: string;
    source_name: string;
    source_url: string;
    is_featured: boolean;
}

interface NewsFormProps {
    mode: 'create' | 'edit';
    categories: string[];
    existingImageUrl?: string | null;
    initialValues?: Partial<NewsFormValues>;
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

export function NewsForm({
    mode,
    categories,
    existingImageUrl = null,
    initialValues,
    submitRoute,
    cancelHref,
}: NewsFormProps) {
    const form = useForm<NewsFormValues>({
        title: initialValues?.title ?? '',
        slug: initialValues?.slug ?? '',
        category: initialValues?.category ?? categories[0] ?? 'Pengumuman',
        excerpt: initialValues?.excerpt ?? '',
        content: initialValues?.content ?? '',
        image: null,
        remove_image: false,
        published_at: initialValues?.published_at ?? todayDateInput(),
        status: initialValues?.status ?? 'draft',
        author: initialValues?.author ?? 'Admin Desa Pepe',
        source_name: initialValues?.source_name ?? '',
        source_url: initialValues?.source_url ?? '',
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
                                Informasi Artikel
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Lengkapi judul, alamat URL, ringkasan, serta
                                naskah berita yang akan ditampilkan kepada
                                warga.
                            </p>
                        </div>

                        <div className="space-y-5">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-title"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Judul Berita{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="news-title"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        handleTitleChange(event.target.value)
                                    }
                                    maxLength={200}
                                    placeholder="Contoh: Pemdes Pepe Gelar Sosialisasi Layanan Kependudukan"
                                    className="border-slate-200 text-sm focus-visible:border-[#2750B4]"
                                />
                                <InputError message={form.errors.title} />
                            </div>

                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Label
                                        htmlFor="news-slug"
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
                                        /berita/
                                    </span>
                                    <input
                                        id="news-slug"
                                        type="text"
                                        value={form.data.slug}
                                        onChange={(event) =>
                                            handleSlugChange(event.target.value)
                                        }
                                        maxLength={MAX_SLUG_LENGTH}
                                        placeholder="judul-berita-desa-pepe"
                                        className="w-full bg-white px-3 py-2 text-xs font-medium text-[#1B2434] focus:outline-none sm:text-sm"
                                    />
                                </div>
                                <InputError message={form.errors.slug} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-excerpt"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Ringkasan Berita{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Textarea
                                    id="news-excerpt"
                                    rows={3}
                                    value={form.data.excerpt}
                                    onChange={(event) =>
                                        form.setData(
                                            'excerpt',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={1000}
                                    placeholder="Ringkasan singkat isi berita untuk ditampilkan pada kartu daftar berita..."
                                    className="border-slate-200 bg-white text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
                                />
                                <InputError message={form.errors.excerpt} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-content"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Isi Berita{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <RichTextEditor
                                    id="news-content"
                                    value={form.data.content}
                                    onChange={(html) =>
                                        form.setData('content', html)
                                    }
                                    disabled={form.processing}
                                    hasError={Boolean(form.errors.content)}
                                />
                                <p className="text-[11px] text-slate-500">
                                    Konten disanitasi otomatis di server sebelum
                                    disimpan dan dipublikasikan.
                                </p>
                                <InputError message={form.errors.content} />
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
                                    htmlFor="news-status"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Status Publikasi{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Select
                                    value={form.data.status}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'status',
                                            value as 'draft' | 'published',
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="news-status"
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
                                <InputError message={form.errors.status} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-category"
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
                                        id="news-category"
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

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-published-at"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Tanggal Publikasi{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="news-published-at"
                                    type="date"
                                    value={form.data.published_at}
                                    onChange={(event) =>
                                        form.setData(
                                            'published_at',
                                            event.target.value,
                                        )
                                    }
                                    className="border-slate-200 text-sm focus-visible:border-[#2750B4]"
                                />
                                <InputError
                                    message={form.errors.published_at}
                                />
                            </div>

                            <div className="flex items-start gap-2.5 rounded-lg border border-slate-200/80 bg-[#F7F8FA] p-3">
                                <Checkbox
                                    id="news-featured"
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
                                        htmlFor="news-featured"
                                        className="cursor-pointer text-xs font-semibold text-[#0F1D3D]"
                                    >
                                        Jadikan Sorotan Utama
                                    </Label>
                                    <p className="text-[11px] leading-snug text-slate-500">
                                        Ditampilkan sebagai berita utama pada
                                        halaman daftar berita publik.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <ImageUploadField
                            id="news-image"
                            name="image"
                            label="Gambar Utama"
                            value={form.data.image}
                            onChange={(file) => form.setData('image', file)}
                            existingImageUrl={existingImageUrl}
                            existingImageAlt={
                                form.data.title || 'Gambar utama berita'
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
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                        <h2 className="mb-4 border-b border-slate-100 pb-3 text-base font-semibold text-[#0F1D3D]">
                            Atribut Sumber (Opsional)
                        </h2>
                        <div className="space-y-4">
                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-author"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Penulis / Redaksi
                                </Label>
                                <Input
                                    id="news-author"
                                    value={form.data.author}
                                    onChange={(event) =>
                                        form.setData(
                                            'author',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={160}
                                    placeholder="Admin Desa Pepe"
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.author} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-source-name"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Nama Sumber Referensi
                                </Label>
                                <Input
                                    id="news-source-name"
                                    value={form.data.source_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'source_name',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={160}
                                    placeholder="Website Resmi Desa Pepe"
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.source_name} />
                            </div>

                            <div className="space-y-2">
                                <Label
                                    htmlFor="news-source-url"
                                    className="text-xs font-semibold text-[#0F1D3D]"
                                >
                                    URL Sumber Berita
                                </Label>
                                <Input
                                    id="news-source-url"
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
                                    className="border-slate-200 text-sm"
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
                    className="border-slate-200 bg-white text-xs font-semibold text-[#1B2434]"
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
                                ? 'Simpan Berita'
                                : 'Simpan Perubahan'}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
