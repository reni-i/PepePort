import { router, useForm } from '@inertiajs/react';
import {
    Archive,
    CheckCircle2,
    Clock,
    Image as ImageIcon,
    Loader2,
    Pencil,
    Plus,
    Power,
    PowerOff,
    RotateCcw,
    ShieldCheck,
    ShieldOff,
    Trash2,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { ImageUploadField } from '@/components/admin/image-upload-field';
import {
    formatPortalDateTime,
    type PotentialItem,
    type SelectOptionItem,
} from '@/components/admin/portal-settings/types';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import {
    destroy as potentialDestroy,
    restore as potentialRestore,
    store as potentialStore,
    toggleActive as potentialToggleActive,
    unverify as potentialUnverify,
    update as potentialUpdate,
    verify as potentialVerify,
} from '@/routes/admin/portal-settings/potentials';

interface PotentialFormValues {
    title: string;
    tag: string;
    description: string;
    image: File | null;
    remove_image: boolean;
    link_url: string;
    link_label: string;
    data_year: string;
    publication_year: string;
    source_name: string;
    source_type: string;
    source_url: string;
    activity_status: string;
    confirmation_note: string;
    sort_order: string;
    is_active: boolean;
}

const DEFAULT_SOURCE_TYPES: SelectOptionItem[] = [
    { value: 'official_statistics', label: 'Statistik Resmi Pemerintah' },
    { value: 'academic_research', label: 'Penelitian Akademik' },
    {
        value: 'community_service_publication',
        label: 'Publikasi Pengabdian Masyarakat',
    },
    { value: 'official_village_profile', label: 'Profil / Website Resmi Desa' },
    {
        value: 'direct_village_confirmation',
        label: 'Konfirmasi Langsung Pemerintah Desa',
    },
    { value: 'other', label: 'Sumber Lainnya' },
];

const DEFAULT_ACTIVITY_STATUSES: SelectOptionItem[] = [
    { value: 'active_confirmed', label: 'Aktif Terkonfirmasi' },
    { value: 'historical', label: 'Data Historis' },
    { value: 'pending_confirmation', label: 'Menunggu Konfirmasi' },
    { value: 'inactive', label: 'Tidak Aktif' },
    { value: 'not_applicable', label: 'Tidak Berlaku / Umum' },
];

type ActionType =
    | 'verify'
    | 'unverify'
    | 'toggle-active'
    | 'destroy'
    | 'restore';

export function PotentialsManager({
    potentials,
    sourceTypes = DEFAULT_SOURCE_TYPES,
    activityStatuses = DEFAULT_ACTIVITY_STATUSES,
}: {
    potentials: PotentialItem[];
    sourceTypes?: SelectOptionItem[];
    activityStatuses?: SelectOptionItem[];
}) {
    const resolvedSourceTypes =
        sourceTypes.length > 0 ? sourceTypes : DEFAULT_SOURCE_TYPES;
    const resolvedActivityStatuses =
        activityStatuses.length > 0
            ? activityStatuses
            : DEFAULT_ACTIVITY_STATUSES;
    const [showTrashed, setShowTrashed] = useState(false);
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<PotentialItem | null>(null);
    const [pendingAction, setPendingAction] = useState<{
        type: ActionType;
        item: PotentialItem;
    } | null>(null);
    const [isActionProcessing, setIsActionProcessing] = useState(false);
    const [actionError, setActionError] = useState<string | null>(null);

    const form = useForm<PotentialFormValues>({
        title: '',
        tag: '',
        description: '',
        image: null,
        remove_image: false,
        link_url: '',
        link_label: '',
        data_year: '',
        publication_year: '',
        source_name: '',
        source_type: '',
        source_url: '',
        activity_status: 'pending_confirmation',
        confirmation_note: '',
        sort_order: '0',
        is_active: true,
    });

    const filteredPotentials = potentials.filter((item) =>
        showTrashed ? item.deleted_at !== null : item.deleted_at === null,
    );

    const openCreateModal = () => {
        setEditingItem(null);
        form.setData({
            title: '',
            tag: '',
            description: '',
            image: null,
            remove_image: false,
            link_url: '',
            link_label: '',
            data_year: '',
            publication_year: '',
            source_name: '',
            source_type: '',
            source_url: '',
            activity_status: 'pending_confirmation',
            confirmation_note: '',
            sort_order: String(
                potentials.filter((item) => item.deleted_at === null).length +
                    1,
            ),
            is_active: true,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (item: PotentialItem) => {
        setEditingItem(item);
        form.setData({
            title: item.title,
            tag: item.tag,
            description: item.description,
            image: null,
            remove_image: false,
            link_url: item.link_url ?? '',
            link_label: item.link_label ?? '',
            data_year: item.data_year !== null ? String(item.data_year) : '',
            publication_year:
                item.publication_year !== null
                    ? String(item.publication_year)
                    : '',
            source_name: item.source_name ?? '',
            source_type: item.source_type ?? '',
            source_url: item.source_url ?? '',
            activity_status: item.activity_status || 'pending_confirmation',
            confirmation_note: item.confirmation_note ?? '',
            sort_order: String(item.sort_order),
            is_active: item.is_active,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        if (editingItem === null) {
            form.post(potentialStore.url(), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setFormModalOpen(false);
                },
            });

            return;
        }

        form.transform((data) => ({
            ...data,
            _method: 'put',
        }));

        form.post(potentialUpdate.url(editingItem.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFormModalOpen(false);
                setEditingItem(null);
            },
        });
    };

    const handleConfirmAction = () => {
        if (!pendingAction || isActionProcessing) {
            return;
        }

        const { type, item } = pendingAction;
        const options = {
            preserveScroll: true,
            onStart: () => {
                setIsActionProcessing(true);
                setActionError(null);
            },
            onSuccess: () => {
                setPendingAction(null);
                setActionError(null);
            },
            onError: (errors: Record<string, string>) => {
                const messages = Object.values(errors).filter(
                    (message): message is string =>
                        typeof message === 'string' && message.trim() !== '',
                );
                setActionError(
                    messages.length > 0
                        ? messages.join(' ')
                        : 'Aksi potensi desa gagal diproses.',
                );
            },
            onFinish: () => setIsActionProcessing(false),
        };

        switch (type) {
            case 'verify':
                router.patch(potentialVerify.url(item.id), {}, options);
                break;
            case 'unverify':
                router.patch(potentialUnverify.url(item.id), {}, options);
                break;
            case 'toggle-active':
                router.patch(potentialToggleActive.url(item.id), {}, options);
                break;
            case 'destroy':
                router.delete(potentialDestroy.url(item.id), options);
                break;
            case 'restore':
                router.post(potentialRestore.url(item.id), {}, options);
                break;
        }
    };

    return (
        <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div className="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        Potensi Wilayah &amp; Sumber Daya Desa
                    </h2>
                    <p className="text-xs text-slate-500">
                        Kelola daftar potensi unggulan desa, gambar pendukung,
                        tautan rujukan, dan urutan tampil.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setShowTrashed((prev) => !prev)}
                        className="h-9 border-slate-200 text-xs font-medium text-[#1B2434]"
                    >
                        <Archive className="h-3.5 w-3.5" />
                        {showTrashed
                            ? 'Lihat Data Aktif'
                            : 'Lihat Arsip Terhapus'}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        onClick={openCreateModal}
                        className="h-9 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        Tambah Potensi
                    </Button>
                </div>
            </div>

            {filteredPotentials.length === 0 ? (
                <div className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-10 text-center text-xs text-slate-500">
                    {showTrashed
                        ? 'Tidak ada data potensi desa di arsip terhapus.'
                        : 'Belum ada data potensi desa yang tercatat.'}
                </div>
            ) : (
                <>
                    <div className="hidden md:block">
                        <Table>
                            <TableHeader className="bg-[#F7F8FA]">
                                <TableRow className="border-slate-200 hover:bg-[#F7F8FA]">
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Urut
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Potensi &amp; Tautan
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Tag
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Verifikasi
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Status
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-right text-xs font-semibold text-slate-600">
                                        Aksi
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredPotentials.map((item) => (
                                    <TableRow
                                        key={item.id}
                                        className="border-slate-100 hover:bg-[#F7F8FA]/60"
                                    >
                                        <TableCell className="px-4 py-3 font-mono text-xs text-slate-600">
                                            #{item.sort_order}
                                        </TableCell>
                                        <TableCell className="max-w-xs px-4 py-3 whitespace-normal">
                                            <div className="flex items-center gap-3">
                                                {item.image_url ? (
                                                    <img
                                                        src={item.image_url}
                                                        alt={item.title}
                                                        className="h-10 w-12 shrink-0 rounded-lg border border-slate-200 object-cover"
                                                    />
                                                ) : (
                                                    <div className="flex h-10 w-12 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                                        <ImageIcon className="h-4 w-4" />
                                                    </div>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold text-[#1B2434]">
                                                        {item.title}
                                                    </p>
                                                    {(item.source_type_label ||
                                                        item.data_year !==
                                                            null) && (
                                                        <p className="mt-0.5 text-[11px] text-slate-500">
                                                            {item.source_type_label ??
                                                                'Sumber belum dipilih'}
                                                            {item.data_year !==
                                                            null
                                                                ? ` • Data ${item.data_year}`
                                                                : ''}
                                                            {item.publication_year !==
                                                            null
                                                                ? ` (Pub. ${item.publication_year})`
                                                                : ''}
                                                        </p>
                                                    )}
                                                    {item.link_url && (
                                                        <p className="truncate text-[11px] text-slate-500">
                                                            {item.link_url}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="px-4 py-3 text-xs text-slate-700">
                                            <div>{item.tag}</div>
                                            <div className="mt-1 text-[11px] text-slate-500">
                                                {item.activity_status_label ??
                                                    item.activity_status}
                                            </div>
                                        </TableCell>
                                        <TableCell className="px-4 py-3">
                                            {item.is_verified ? (
                                                <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                                    <CheckCircle2 className="h-3 w-3" />
                                                    Terverifikasi
                                                </Badge>
                                            ) : (
                                                <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                                    <Clock className="h-3 w-3" />
                                                    Placeholder
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4 py-3">
                                            {item.deleted_at !== null ? (
                                                <Badge className="border-rose-200 bg-rose-50 text-rose-700">
                                                    Terhapus
                                                </Badge>
                                            ) : item.is_active ? (
                                                <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]">
                                                    Aktif
                                                </Badge>
                                            ) : (
                                                <Badge className="border-slate-200 bg-slate-100 text-slate-600">
                                                    Nonaktif
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="px-4 py-3 text-right">
                                            {item.deleted_at !== null ? (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setPendingAction({
                                                            type: 'restore',
                                                            item,
                                                        })
                                                    }
                                                    className="h-8 border-slate-200 text-xs text-[#2750B4]"
                                                >
                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                    Pulihkan
                                                </Button>
                                            ) : (
                                                <div className="flex flex-wrap justify-end gap-1.5">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            openEditModal(item)
                                                        }
                                                        className="h-8 border-slate-200 text-xs text-[#2750B4]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Edit
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: item.is_verified
                                                                    ? 'unverify'
                                                                    : 'verify',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-slate-200 text-xs"
                                                    >
                                                        {item.is_verified ? (
                                                            <>
                                                                <ShieldOff className="h-3.5 w-3.5 text-amber-600" />
                                                                Batal
                                                            </>
                                                        ) : (
                                                            <>
                                                                <ShieldCheck className="h-3.5 w-3.5 text-emerald-600" />
                                                                Verifikasi
                                                            </>
                                                        )}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'toggle-active',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-slate-200 text-xs"
                                                    >
                                                        {item.is_active ? (
                                                            <PowerOff className="h-3.5 w-3.5 text-slate-500" />
                                                        ) : (
                                                            <Power className="h-3.5 w-3.5 text-[#2750B4]" />
                                                        )}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'destroy',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-rose-200 text-xs text-rose-700 hover:bg-rose-50"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </Button>
                                                </div>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>

                    <div className="divide-y divide-slate-100 md:hidden">
                        {filteredPotentials.map((item) => (
                            <div key={item.id} className="space-y-3 py-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-semibold text-[#1B2434]">
                                            {item.title}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {item.tag} • Urut #{item.sort_order}
                                        </p>
                                        <p className="text-[11px] text-slate-400">
                                            Diperbarui{' '}
                                            {formatPortalDateTime(
                                                item.updated_at,
                                            )}
                                        </p>
                                    </div>
                                    <Badge
                                        className={
                                            item.is_verified
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : 'border-amber-200 bg-amber-50 text-amber-700'
                                        }
                                    >
                                        {item.is_verified
                                            ? 'Terverifikasi'
                                            : 'Placeholder'}
                                    </Badge>
                                </div>

                                <div className="flex flex-wrap justify-end gap-1.5">
                                    {item.deleted_at !== null ? (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setPendingAction({
                                                    type: 'restore',
                                                    item,
                                                })
                                            }
                                            className="h-8 text-xs text-[#2750B4]"
                                        >
                                            <RotateCcw className="h-3.5 w-3.5" />
                                            Pulihkan
                                        </Button>
                                    ) : (
                                        <>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    openEditModal(item)
                                                }
                                                className="h-8 text-xs text-[#2750B4]"
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                                Edit
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setPendingAction({
                                                        type: item.is_verified
                                                            ? 'unverify'
                                                            : 'verify',
                                                        item,
                                                    })
                                                }
                                                className="h-8 text-xs"
                                            >
                                                {item.is_verified
                                                    ? 'Batal Verifikasi'
                                                    : 'Verifikasi'}
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setPendingAction({
                                                        type: 'destroy',
                                                        item,
                                                    })
                                                }
                                                className="h-8 border-rose-200 text-xs text-rose-700"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </>
            )}

            {/* Modal Tambah / Edit Potensi */}
            <Dialog open={formModalOpen} onOpenChange={setFormModalOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            {editingItem
                                ? 'Edit Potensi Desa'
                                : 'Tambah Potensi Desa'}
                        </DialogTitle>
                        <DialogDescription className="text-xs text-slate-600">
                            Lengkapi ringkasan potensi desa serta foto ilustrasi
                            atau dokumentasi resmi.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="potential-title"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Judul Potensi{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <Input
                                id="potential-title"
                                required
                                maxLength={160}
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                className="border-slate-200 text-sm"
                            />
                            <InputError message={form.errors.title} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-tag"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Tag Kategori{' '}
                                    <span className="text-rose-600">*</span>
                                </Label>
                                <Input
                                    id="potential-tag"
                                    required
                                    maxLength={100}
                                    placeholder="Contoh: Potensi Ekonomi"
                                    value={form.data.tag}
                                    onChange={(e) =>
                                        form.setData('tag', e.target.value)
                                    }
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.tag} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-sort-order"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Urutan Tampilan
                                </Label>
                                <Input
                                    id="potential-sort-order"
                                    type="number"
                                    min={0}
                                    max={999}
                                    value={form.data.sort_order}
                                    onChange={(e) =>
                                        form.setData(
                                            'sort_order',
                                            e.target.value,
                                        )
                                    }
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.sort_order} />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="potential-description"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Deskripsi{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <Textarea
                                id="potential-description"
                                required
                                rows={3}
                                maxLength={2000}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                className="border-slate-200 text-sm"
                            />
                            <InputError message={form.errors.description} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-link-url"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Tautan (Opsional)
                                </Label>
                                <Input
                                    id="potential-link-url"
                                    maxLength={255}
                                    placeholder="/umkm atau https://..."
                                    value={form.data.link_url}
                                    onChange={(e) =>
                                        form.setData('link_url', e.target.value)
                                    }
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.link_url} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-link-label"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Label Tautan (Opsional)
                                </Label>
                                <Input
                                    id="potential-link-label"
                                    maxLength={100}
                                    placeholder="Contoh: Lihat Direktori UMKM"
                                    value={form.data.link_label}
                                    onChange={(e) =>
                                        form.setData(
                                            'link_label',
                                            e.target.value,
                                        )
                                    }
                                    className="border-slate-200 text-sm"
                                />
                                <InputError message={form.errors.link_label} />
                            </div>
                        </div>

                        <ImageUploadField
                            id="potential-image"
                            name="image"
                            label="Gambar Potensi (Opsional)"
                            value={form.data.image}
                            onChange={(file) => form.setData('image', file)}
                            existingImageUrl={editingItem?.image_url ?? null}
                            removeExisting={form.data.remove_image}
                            onRemoveExistingChange={
                                editingItem
                                    ? (remove) =>
                                          form.setData('remove_image', remove)
                                    : undefined
                            }
                            error={form.errors.image}
                            loading={form.processing}
                        />

                        <div className="space-y-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4">
                            <p className="text-xs font-semibold text-[#1B2434]">
                                Metadata Sumber, Periode, &amp; Status Aktivitas
                            </p>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="potential-source-type"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Jenis Sumber
                                    </Label>
                                    <Select
                                        value={
                                            form.data.source_type || '__none__'
                                        }
                                        onValueChange={(value) =>
                                            form.setData(
                                                'source_type',
                                                value === '__none__'
                                                    ? ''
                                                    : value,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="potential-source-type"
                                            className="border-slate-200 bg-white text-xs"
                                        >
                                            <SelectValue placeholder="Pilih jenis sumber" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__none__">
                                                Belum ditentukan
                                            </SelectItem>
                                            {resolvedSourceTypes.map((opt) => (
                                                <SelectItem
                                                    key={opt.value}
                                                    value={opt.value}
                                                >
                                                    {opt.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={form.errors.source_type}
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="potential-activity-status"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Status Aktivitas Terkini
                                    </Label>
                                    <Select
                                        value={form.data.activity_status}
                                        onValueChange={(value) =>
                                            form.setData(
                                                'activity_status',
                                                value,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="potential-activity-status"
                                            className="border-slate-200 bg-white text-xs"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {resolvedActivityStatuses.map(
                                                (opt) => (
                                                    <SelectItem
                                                        key={opt.value}
                                                        value={opt.value}
                                                    >
                                                        {opt.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={form.errors.activity_status}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="potential-data-year"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Tahun Data / Pengamatan
                                    </Label>
                                    <Input
                                        id="potential-data-year"
                                        type="number"
                                        min={1990}
                                        max={2100}
                                        placeholder="Contoh: 2024"
                                        value={form.data.data_year}
                                        onChange={(e) =>
                                            form.setData(
                                                'data_year',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                    <InputError
                                        message={form.errors.data_year}
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="potential-publication-year"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Tahun Publikasi Sumber
                                    </Label>
                                    <Input
                                        id="potential-publication-year"
                                        type="number"
                                        min={1990}
                                        max={2100}
                                        placeholder="Contoh: 2025"
                                        value={form.data.publication_year}
                                        onChange={(e) =>
                                            form.setData(
                                                'publication_year',
                                                e.target.value,
                                            )
                                        }
                                        className="border-slate-200 bg-white text-xs"
                                    />
                                    <InputError
                                        message={form.errors.publication_year}
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-source-name"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Nama Sumber / Lembaga / Penulis
                                </Label>
                                <Input
                                    id="potential-source-name"
                                    maxLength={255}
                                    placeholder="Contoh: BPS Kab. Sidoarjo / FEBI UINSA"
                                    value={form.data.source_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'source_name',
                                            e.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-xs"
                                />
                                <InputError message={form.errors.source_name} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-source-url"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    URL Sumber Referensi (Opsional)
                                </Label>
                                <Input
                                    id="potential-source-url"
                                    type="url"
                                    maxLength={500}
                                    placeholder="https://..."
                                    value={form.data.source_url}
                                    onChange={(e) =>
                                        form.setData(
                                            'source_url',
                                            e.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-xs"
                                />
                                <InputError message={form.errors.source_url} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="potential-confirmation-note"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Catatan Konfirmasi / Keterbatasan Sumber
                                </Label>
                                <Textarea
                                    id="potential-confirmation-note"
                                    rows={2}
                                    maxLength={2000}
                                    placeholder="Catatan kontekstual (mis. data historis pandemi 2021, perlu konfirmasi perangkat desa)."
                                    value={form.data.confirmation_note}
                                    onChange={(e) =>
                                        form.setData(
                                            'confirmation_note',
                                            e.target.value,
                                        )
                                    }
                                    className="border-slate-200 bg-white text-xs"
                                />
                                <InputError
                                    message={form.errors.confirmation_note}
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3">
                            <Checkbox
                                id="potential-is-active"
                                checked={form.data.is_active}
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', checked === true)
                                }
                            />
                            <Label
                                htmlFor="potential-is-active"
                                className="cursor-pointer text-xs font-medium text-[#1B2434]"
                            >
                                Tampilkan pada halaman profil desa publik
                            </Label>
                        </div>

                        <DialogFooter className="gap-2 sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => setFormModalOpen(false)}
                                className="border-slate-200 text-xs"
                            >
                                Batal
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
                                    'Simpan Potensi'
                                )}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Konfirmasi Aksi */}
            <Dialog
                open={pendingAction !== null}
                onOpenChange={(open) => {
                    if (!open && !isActionProcessing) {
                        setPendingAction(null);
                        setActionError(null);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            Konfirmasi Aksi Potensi Desa
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {pendingAction?.type === 'destroy'
                                ? `Pindahkan "${pendingAction.item.title}" ke arsip terhapus? Gambar terkait tetap dipertahankan.`
                                : pendingAction?.type === 'restore'
                                  ? `Pulihkan "${pendingAction.item.title}" dari arsip terhapus? Data akan dipulihkan sebagai nonaktif dan belum terverifikasi.`
                                  : `Lanjutkan pembaruan status untuk "${pendingAction?.item.title}"?`}
                        </DialogDescription>
                    </DialogHeader>
                    {actionError && (
                        <div className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                            {actionError}
                        </div>
                    )}
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isActionProcessing}
                            onClick={() => {
                                setPendingAction(null);
                                setActionError(null);
                            }}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isActionProcessing}
                            variant={
                                pendingAction?.type === 'destroy'
                                    ? 'destructive'
                                    : 'default'
                            }
                            onClick={handleConfirmAction}
                            className={
                                pendingAction?.type === 'destroy'
                                    ? 'text-xs font-semibold'
                                    : 'bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]'
                            }
                        >
                            {isActionProcessing ? 'Memproses...' : 'Lanjutkan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </section>
    );
}
