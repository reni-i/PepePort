import { router, useForm } from '@inertiajs/react';
import {
    Archive,
    CheckCircle2,
    Clock,
    Loader2,
    Pencil,
    Plus,
    Power,
    PowerOff,
    RotateCcw,
    ShieldCheck,
    ShieldOff,
    Trash2,
    User,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { ImageUploadField } from '@/components/admin/image-upload-field';
import {
    formatPortalDateTime,
    type OfficialCategoryOption,
    type OfficialItem,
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
    destroy as officialDestroy,
    restore as officialRestore,
    store as officialStore,
    toggleActive as officialToggleActive,
    unverify as officialUnverify,
    update as officialUpdate,
    verify as officialVerify,
} from '@/routes/admin/portal-settings/officials';

interface OfficialFormValues {
    name: string;
    role_title: string;
    category: string;
    scope: string;
    photo: File | null;
    remove_photo: boolean;
    sort_order: string;
    is_active: boolean;
}

type ActionType =
    | 'verify'
    | 'unverify'
    | 'toggle-active'
    | 'destroy'
    | 'restore';

export function OfficialsManager({
    officials,
    categories,
}: {
    officials: OfficialItem[];
    categories: OfficialCategoryOption[];
}) {
    const [showTrashed, setShowTrashed] = useState(false);
    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<OfficialItem | null>(null);
    const [pendingAction, setPendingAction] = useState<{
        type: ActionType;
        item: OfficialItem;
    } | null>(null);
    const [isActionProcessing, setIsActionProcessing] = useState(false);
    const [actionError, setActionError] = useState<string | null>(null);

    const form = useForm<OfficialFormValues>({
        name: '',
        role_title: '',
        category: categories[2]?.value ?? 'pelaksana',
        scope: '',
        photo: null,
        remove_photo: false,
        sort_order: '0',
        is_active: true,
    });

    const filteredOfficials = officials.filter((item) =>
        showTrashed ? item.deleted_at !== null : item.deleted_at === null,
    );

    const categoryLabel = (value: string): string =>
        categories.find((cat) => cat.value === value)?.label ?? value;

    const openCreateModal = () => {
        setEditingItem(null);
        form.setData({
            name: '',
            role_title: '',
            category: categories[2]?.value ?? 'pelaksana',
            scope: '',
            photo: null,
            remove_photo: false,
            sort_order: String(
                officials.filter((item) => item.deleted_at === null).length + 1,
            ),
            is_active: true,
        });
        form.clearErrors();
        setFormModalOpen(true);
    };

    const openEditModal = (item: OfficialItem) => {
        setEditingItem(item);
        form.setData({
            name: item.name ?? '',
            role_title: item.role_title,
            category: item.category,
            scope: item.scope ?? '',
            photo: null,
            remove_photo: false,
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
            form.post(officialStore.url(), {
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

        form.post(officialUpdate.url(editingItem.id), {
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
                        : 'Aksi perangkat desa gagal diproses.',
                );
            },
            onFinish: () => setIsActionProcessing(false),
        };

        switch (type) {
            case 'verify':
                router.patch(officialVerify.url(item.id), {}, options);
                break;
            case 'unverify':
                router.patch(officialUnverify.url(item.id), {}, options);
                break;
            case 'toggle-active':
                router.patch(officialToggleActive.url(item.id), {}, options);
                break;
            case 'destroy':
                router.delete(officialDestroy.url(item.id), options);
                break;
            case 'restore':
                router.post(officialRestore.url(item.id), {}, options);
                break;
        }
    };

    return (
        <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div className="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 className="text-sm font-semibold text-[#1B2434]">
                        Struktur Pemerintahan &amp; Perangkat Desa
                    </h2>
                    <p className="text-xs text-slate-500">
                        Kelola slot jabatan pemerintahan desa, foto pejabat,
                        urutan tampilan, dan status verifikasi resmi.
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
                        Tambah Perangkat
                    </Button>
                </div>
            </div>

            {filteredOfficials.length === 0 ? (
                <div className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-10 text-center text-xs text-slate-500">
                    {showTrashed
                        ? 'Tidak ada data perangkat desa di arsip terhapus.'
                        : 'Belum ada data perangkat desa yang tercatat.'}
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
                                        Pejabat &amp; Jabatan
                                    </TableHead>
                                    <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                        Kategori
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
                                {filteredOfficials.map((item) => (
                                    <TableRow
                                        key={item.id}
                                        className="border-slate-100 hover:bg-[#F7F8FA]/60"
                                    >
                                        <TableCell className="px-4 py-3 font-mono text-xs text-slate-600">
                                            #{item.sort_order}
                                        </TableCell>
                                        <TableCell className="max-w-xs px-4 py-3 whitespace-normal">
                                            <div className="flex items-center gap-3">
                                                {item.photo_url ? (
                                                    <img
                                                        src={item.photo_url}
                                                        alt={item.role_title}
                                                        className="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover"
                                                    />
                                                ) : (
                                                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                                        <User className="h-4 w-4" />
                                                    </div>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold text-[#1B2434]">
                                                        {item.role_title}
                                                    </p>
                                                    <p className="truncate text-xs text-slate-500">
                                                        {item.name ??
                                                            'Nama belum diisi'}
                                                    </p>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="px-4 py-3 text-xs text-slate-700">
                                            {categoryLabel(item.category)}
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
                        {filteredOfficials.map((item) => (
                            <div key={item.id} className="space-y-3 py-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-semibold text-[#1B2434]">
                                            {item.role_title}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {item.name ?? 'Nama belum diisi'} •{' '}
                                            {categoryLabel(item.category)}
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

            {/* Modal Tambah / Edit Perangkat */}
            <Dialog open={formModalOpen} onOpenChange={setFormModalOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            {editingItem
                                ? 'Edit Perangkat Desa'
                                : 'Tambah Perangkat Desa'}
                        </DialogTitle>
                        <DialogDescription className="text-xs text-slate-600">
                            Kosongkan nama jika jabatan masih menunggu pengisian
                            pejabat resmi.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleFormSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="official-role-title"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Nama Jabatan{' '}
                                <span className="text-rose-600">*</span>
                            </Label>
                            <Input
                                id="official-role-title"
                                required
                                maxLength={150}
                                value={form.data.role_title}
                                onChange={(e) =>
                                    form.setData('role_title', e.target.value)
                                }
                                className="border-slate-200 text-sm"
                            />
                            <InputError message={form.errors.role_title} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="official-category"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Kategori Unsur{' '}
                                    <span className="text-rose-600">*</span>
                                </Label>
                                <Select
                                    value={form.data.category}
                                    onValueChange={(value) =>
                                        form.setData('category', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="official-category"
                                        className="border-slate-200 text-xs"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {categories.map((cat) => (
                                            <SelectItem
                                                key={cat.value}
                                                value={cat.value}
                                            >
                                                {cat.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.category} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="official-sort-order"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Urutan Tampilan
                                </Label>
                                <Input
                                    id="official-sort-order"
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
                                htmlFor="official-name"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Nama Pejabat (Opsional)
                            </Label>
                            <Input
                                id="official-name"
                                maxLength={150}
                                placeholder="Kosongkan bila belum ada data resmi"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                className="border-slate-200 text-sm"
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="official-scope"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Uraian Tugas / Cakupan Wilayah
                            </Label>
                            <Textarea
                                id="official-scope"
                                rows={3}
                                maxLength={1000}
                                value={form.data.scope}
                                onChange={(e) =>
                                    form.setData('scope', e.target.value)
                                }
                                className="border-slate-200 text-sm"
                            />
                            <InputError message={form.errors.scope} />
                        </div>

                        <ImageUploadField
                            id="official-photo"
                            name="photo"
                            label="Foto Pejabat (Opsional)"
                            value={form.data.photo}
                            onChange={(file) => form.setData('photo', file)}
                            existingImageUrl={editingItem?.photo_url ?? null}
                            removeExisting={form.data.remove_photo}
                            onRemoveExistingChange={
                                editingItem
                                    ? (remove) =>
                                          form.setData('remove_photo', remove)
                                    : undefined
                            }
                            error={form.errors.photo}
                            loading={form.processing}
                            aspectRatioClass="aspect-[4/3]"
                        />

                        <div className="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3">
                            <Checkbox
                                id="official-is-active"
                                checked={form.data.is_active}
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', checked === true)
                                }
                            />
                            <Label
                                htmlFor="official-is-active"
                                className="cursor-pointer text-xs font-medium text-[#1B2434]"
                            >
                                Tampilkan pada struktur pemerintahan publik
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
                                    'Simpan Perangkat'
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
                            Konfirmasi Aksi Perangkat Desa
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {pendingAction?.type === 'destroy'
                                ? `Pindahkan "${pendingAction.item.role_title}" ke arsip terhapus? Foto terkait tetap dipertahankan.`
                                : pendingAction?.type === 'restore'
                                  ? `Pulihkan "${pendingAction.item.role_title}" dari arsip terhapus? Data akan dipulihkan sebagai nonaktif dan belum terverifikasi.`
                                  : `Lanjutkan pembaruan status untuk "${pendingAction?.item.role_title}"?`}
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
