import { Link, router, useForm, type InertiaLinkProps } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Loader2,
    Plus,
    Save,
    Tag,
    X,
} from 'lucide-react';
import {
    useEffect,
    useRef,
    useState,
    type FormEvent,
    type KeyboardEvent,
} from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { RouteDefinition } from '@/wayfinder';

export interface KnowledgeFormValues {
    title: string;
    slug: string;
    category: string;
    reference_url: string;
    keywords: string[];
    summary: string;
    content: string;
    is_active: boolean;
}

interface KnowledgeFormProps {
    mode: 'create' | 'edit';
    initialValues?: Partial<KnowledgeFormValues>;
    submitRoute: RouteDefinition<'post' | 'put'>;
    cancelHref: NonNullable<InertiaLinkProps['href']>;
}

const MAX_TITLE_LENGTH = 200;
const MAX_SLUG_LENGTH = 160;
const MAX_CATEGORY_LENGTH = 100;
const MAX_KEYWORDS_COUNT = 30;
const MAX_KEYWORD_LENGTH = 80;
const GEMINI_CONTENT_LIMIT = 1500;

const SUGGESTED_CATEGORIES = [
    'Profil Desa',
    'Layanan Desa',
    'Kegiatan Desa',
    'Katalog UMKM',
    'Berita & Pengumuman',
    'Administrasi Umum',
];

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

export function KnowledgeForm({
    mode,
    initialValues,
    submitRoute,
    cancelHref,
}: KnowledgeFormProps) {
    const form = useForm<KnowledgeFormValues>({
        title: initialValues?.title ?? '',
        slug: initialValues?.slug ?? '',
        category: initialValues?.category ?? '',
        reference_url: initialValues?.reference_url ?? '',
        keywords: initialValues?.keywords ?? [],
        summary: initialValues?.summary ?? '',
        content: initialValues?.content ?? '',
        is_active: initialValues?.is_active ?? true,
    });

    const [keywordDraft, setKeywordDraft] = useState('');
    const [keywordNotice, setKeywordNotice] = useState<string | null>(null);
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
                'Perubahan pada form basis pengetahuan belum disimpan. Tetap tinggalkan halaman ini?',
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

    const handleAddKeyword = () => {
        const trimmed = keywordDraft.trim();

        if (trimmed === '') {
            setKeywordNotice('Masukkan kata kunci sebelum menambahkan.');

            return;
        }

        if (trimmed.length > MAX_KEYWORD_LENGTH) {
            setKeywordNotice(
                `Setiap kata kunci maksimal ${MAX_KEYWORD_LENGTH} karakter.`,
            );

            return;
        }

        if (form.data.keywords.length >= MAX_KEYWORDS_COUNT) {
            setKeywordNotice(
                `Jumlah kata kunci maksimal ${MAX_KEYWORDS_COUNT} item.`,
            );

            return;
        }

        if (
            form.data.keywords.some(
                (existing) => existing.toLowerCase() === trimmed.toLowerCase(),
            )
        ) {
            setKeywordNotice('Kata kunci tersebut sudah ada di daftar.');

            return;
        }

        form.setData('keywords', [...form.data.keywords, trimmed]);
        setKeywordDraft('');
        setKeywordNotice(null);
    };

    const handleKeywordKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            handleAddKeyword();
        }
    };

    const handleRemoveKeyword = (keywordToRemove: string) => {
        form.setData(
            'keywords',
            form.data.keywords.filter((item) => item !== keywordToRemove),
        );
        setKeywordNotice(null);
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

    const keywordItemError = Object.entries(form.errors).find(([key]) =>
        key.startsWith('keywords.'),
    )?.[1];

    const isContentOverGeminiLimit =
        form.data.content.trim().length > GEMINI_CONTENT_LIMIT;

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

            <div className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div className="grid gap-6 md:grid-cols-2">
                    <div className="space-y-2 md:col-span-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="knowledge-title"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Judul Topik{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.title.length}/{MAX_TITLE_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="knowledge-title"
                            name="title"
                            type="text"
                            maxLength={MAX_TITLE_LENGTH}
                            required
                            value={form.data.title}
                            onChange={(e) => handleTitleChange(e.target.value)}
                            placeholder="Contoh: Layanan Pembuatan Surat Keterangan Domisili"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <InputError message={form.errors.title} />
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="knowledge-slug"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Slug <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.slug.length}/{MAX_SLUG_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="knowledge-slug"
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
                            placeholder="contoh: surat-keterangan-domisili"
                            className="border-slate-200 bg-white font-mono text-xs text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Gunakan huruf kecil, angka, dan tanda hubung (-).
                            Harus unik termasuk terhadap arsip terhapus.
                        </p>
                        <InputError message={form.errors.slug} />
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="knowledge-category"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Kategori{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.category.length}/
                                {MAX_CATEGORY_LENGTH}
                            </span>
                        </div>
                        <Input
                            id="knowledge-category"
                            name="category"
                            type="text"
                            list="knowledge-category-suggestions"
                            maxLength={MAX_CATEGORY_LENGTH}
                            required
                            value={form.data.category}
                            onChange={(e) =>
                                form.setData('category', e.target.value)
                            }
                            placeholder="Contoh: Layanan Desa"
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <datalist id="knowledge-category-suggestions">
                            {SUGGESTED_CATEGORIES.map((categoryOption) => (
                                <option
                                    key={categoryOption}
                                    value={categoryOption}
                                />
                            ))}
                        </datalist>
                        <InputError message={form.errors.category} />
                    </div>

                    <div className="space-y-2 md:col-span-2">
                        <Label
                            htmlFor="knowledge-reference-url"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            URL Referensi (Opsional)
                        </Label>
                        <Input
                            id="knowledge-reference-url"
                            name="reference_url"
                            type="text"
                            maxLength={255}
                            value={form.data.reference_url}
                            onChange={(e) =>
                                form.setData('reference_url', e.target.value)
                            }
                            placeholder="/layanan/surat-keterangan-domisili-warga atau https://..."
                            className="border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Path halaman portal diawali satu garis miring (
                            <code className="font-mono">/layanan</code>) atau
                            URL HTTP/HTTPS yang valid sebagai tautan sumber di
                            PepeBot.
                        </p>
                        <InputError message={form.errors.reference_url} />
                    </div>
                </div>

                <div className="space-y-3 border-t border-slate-100 pt-6">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <Label
                            htmlFor="knowledge-keyword-input"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Kata Kunci (Keywords)
                        </Label>
                        <span className="text-[11px] font-medium text-slate-500">
                            {form.data.keywords.length}/{MAX_KEYWORDS_COUNT}{' '}
                            item
                        </span>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row">
                        <div className="relative flex-1">
                            <Input
                                id="knowledge-keyword-input"
                                type="text"
                                maxLength={MAX_KEYWORD_LENGTH}
                                value={keywordDraft}
                                onChange={(e) => {
                                    setKeywordDraft(e.target.value);
                                    if (keywordNotice) {
                                        setKeywordNotice(null);
                                    }
                                }}
                                onKeyDown={handleKeywordKeyDown}
                                placeholder="Ketik kata kunci lalu tekan Enter atau Tambah (maks 80 karakter)"
                                className="border-slate-200 bg-[#F7F8FA] pr-14 text-sm text-[#1B2434] focus-visible:bg-white"
                            />
                            <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[10px] text-slate-400">
                                {keywordDraft.length}/{MAX_KEYWORD_LENGTH}
                            </span>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={handleAddKeyword}
                            disabled={
                                form.data.keywords.length >= MAX_KEYWORDS_COUNT
                            }
                            className="h-9 shrink-0 border-slate-200 bg-white px-4 text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            Tambah Kata Kunci
                        </Button>
                    </div>

                    {keywordNotice && (
                        <p className="text-xs text-amber-700">
                            {keywordNotice}
                        </p>
                    )}

                    <InputError
                        message={form.errors.keywords ?? keywordItemError}
                    />

                    {form.data.keywords.length === 0 ? (
                        <p className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs text-slate-500">
                            Belum ada kata kunci ditambahkan. Kata kunci
                            membantu PepeBot menemukan topik ini secara akurat.
                        </p>
                    ) : (
                        <div className="flex flex-wrap gap-2">
                            {form.data.keywords.map((keyword) => (
                                <Badge
                                    key={keyword}
                                    variant="secondary"
                                    className="gap-1.5 border border-[#2750B4]/20 bg-[#EAF0FF] py-1 pr-1.5 pl-2.5 text-xs font-medium text-[#2750B4]"
                                >
                                    <Tag className="h-3 w-3 shrink-0" />
                                    <span>{keyword}</span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            handleRemoveKeyword(keyword)
                                        }
                                        aria-label={`Hapus kata kunci ${keyword}`}
                                        className="rounded-full p-0.5 text-[#2750B4]/80 transition-colors hover:bg-[#2750B4]/15 hover:text-[#0F1D3D]"
                                    >
                                        <X className="h-3 w-3" />
                                    </button>
                                </Badge>
                            ))}
                        </div>
                    )}
                </div>

                <div className="space-y-6 border-t border-slate-100 pt-6">
                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="knowledge-summary"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Ringkasan (Summary){' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <span className="text-[11px] text-slate-400">
                                {form.data.summary.length} karakter
                            </span>
                        </div>
                        <Textarea
                            id="knowledge-summary"
                            name="summary"
                            required
                            rows={4}
                            value={form.data.summary}
                            onChange={(e) =>
                                form.setData('summary', e.target.value)
                            }
                            placeholder="Tuliskan ringkasan padat dan faktual mengenai topik ini..."
                            className="min-h-24 border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <p className="text-[11px] text-slate-500">
                            Ditampilkan sebagai jawaban langsung pada mode
                            retrieval lokal dan dikirim sebagai ringkasan sumber
                            ke Gemini.
                        </p>
                        <InputError message={form.errors.summary} />
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label
                                htmlFor="knowledge-content"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Konten Detail (Opsional)
                            </Label>
                            <span
                                className={
                                    isContentOverGeminiLimit
                                        ? 'text-[11px] font-medium text-amber-700'
                                        : 'text-[11px] text-slate-400'
                                }
                            >
                                {form.data.content.length} /{' '}
                                {GEMINI_CONTENT_LIMIT} karakter konteks AI
                            </span>
                        </div>
                        <Textarea
                            id="knowledge-content"
                            name="content"
                            rows={7}
                            value={form.data.content}
                            onChange={(e) =>
                                form.setData('content', e.target.value)
                            }
                            placeholder="Tuliskan rincian resmi seperti persyaratan berkas, jam pelayanan, alur prosedur, atau informasi lengkap..."
                            className="min-h-40 border-slate-200 bg-white text-sm text-[#1B2434]"
                        />
                        <p className="text-[11px] leading-relaxed text-slate-500">
                            Konteks Gemini membatasi pengiriman rincian konten
                            maksimal{' '}
                            <span className="font-semibold text-[#1B2434]">
                                1.500 karakter
                            </span>{' '}
                            per sumber. Letakkan informasi terpenting di bagian
                            awal agar terbaca utuh oleh AI.
                        </p>
                        {isContentOverGeminiLimit && (
                            <p className="text-xs text-amber-700">
                                Panjang konten melebihi 1.500 karakter. Bagian
                                setelah karakter ke-1.500 akan dipotong secara
                                otomatis saat dikirim ke konteks Gemini.
                            </p>
                        )}
                        <InputError message={form.errors.content} />
                    </div>

                    <div className="flex items-start gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4">
                        <Checkbox
                            id="knowledge-is-active"
                            checked={form.data.is_active}
                            onCheckedChange={(checked) =>
                                form.setData('is_active', checked === true)
                            }
                            className="mt-0.5 border-slate-300 data-[state=checked]:border-[#2750B4] data-[state=checked]:bg-[#2750B4]"
                        />
                        <div className="space-y-0.5">
                            <Label
                                htmlFor="knowledge-is-active"
                                className="cursor-pointer text-xs font-semibold text-[#1B2434]"
                            >
                                Aktifkan entri untuk retrieval PepeBot
                            </Label>
                            <p className="text-[11px] text-slate-500">
                                Jika dinonaktifkan, entri tetap tersimpan di
                                database namun tidak akan dipakai oleh PepeBot.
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
                                ? 'Simpan Basis Pengetahuan'
                                : 'Simpan Perubahan'}
                        </>
                    )}
                </Button>
            </div>
        </form>
    );
}
