import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Coins,
    FileText,
    Info,
    Loader2,
    Send,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    SubmissionDocumentsPicker,
    type StagedSubmissionDocument,
} from '@/components/resident/submission-documents-picker';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import { show as layananShow } from '@/routes/layanan';
import {
    create as submissionsCreate,
    index as submissionsIndex,
    store as submissionsStore,
} from '@/routes/resident/submissions';
import type {
    ResidentSubmissionApplicantDefaults,
    ResidentSubmissionCreateService,
    SubmissionUploadLimits,
} from '@/types';

interface SubmissionsCreateProps {
    service: ResidentSubmissionCreateService;
    applicantDefaults: ResidentSubmissionApplicantDefaults;
    uploadLimits: SubmissionUploadLimits;
}

interface CreateSubmissionFormValues {
    village_service_id: number;
    applicant_name: string;
    applicant_phone: string;
    applicant_address: string;
    purpose_notes: string;
    checked_requirements: string[];
    documents: Array<{
        document_label: string;
        requirement_key: string;
        file: File;
    }>;
}

export default function SubmissionsCreate({
    service,
    applicantDefaults,
    uploadLimits,
}: SubmissionsCreateProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Pengajuan Layanan',
                href: submissionsIndex(),
            },
            {
                title: service.title,
                href: submissionsCreate(service.slug),
            },
        ],
    });

    const [stagedDocuments, setStagedDocuments] = useState<
        StagedSubmissionDocument[]
    >([]);
    const [checkedRequirements, setCheckedRequirements] = useState<string[]>(
        [],
    );
    const [confirmOpen, setConfirmOpen] = useState(false);

    const form = useForm<CreateSubmissionFormValues>({
        village_service_id: service.id,
        applicant_name: applicantDefaults.applicant_name,
        applicant_phone: '',
        applicant_address: '',
        purpose_notes: '',
        checked_requirements: [],
        documents: [],
    });

    const errorBag = form.errors as Record<string, string | undefined>;
    const errorEntries = Object.entries(errorBag).filter(
        (entry): entry is [string, string] => Boolean(entry[1]),
    );

    const toggleCheckedRequirement = (label: string, checked: boolean) => {
        setCheckedRequirements((prev) =>
            checked
                ? Array.from(new Set([...prev, label]))
                : prev.filter((item) => item !== label),
        );
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        form.clearErrors();

        let hasLocalError = false;

        if (form.data.applicant_name.trim() === '') {
            form.setError('applicant_name', 'Nama pemohon wajib diisi.');
            hasLocalError = true;
        }

        if (form.data.applicant_phone.trim() === '') {
            form.setError(
                'applicant_phone',
                'Nomor telepon pemohon wajib diisi.',
            );
            hasLocalError = true;
        }

        if (form.data.applicant_address.trim() === '') {
            form.setError('applicant_address', 'Alamat pemohon wajib diisi.');
            hasLocalError = true;
        }

        stagedDocuments.forEach((doc, idx) => {
            if (doc.document_label.trim() === '') {
                form.setError(
                    `documents.${idx}.document_label` as keyof CreateSubmissionFormValues,
                    'Nama dokumen persyaratan wajib diisi.',
                );
                hasLocalError = true;
            }
        });

        if (hasLocalError) {
            return;
        }

        setConfirmOpen(true);
    };

    const handleConfirmedSubmit = () => {
        if (form.processing) {
            return;
        }

        form.transform((data) => ({
            village_service_id: data.village_service_id,
            applicant_name: data.applicant_name.trim(),
            applicant_phone: data.applicant_phone.trim(),
            applicant_address: data.applicant_address.trim(),
            purpose_notes: data.purpose_notes.trim(),
            ...(checkedRequirements.length > 0
                ? {
                      form_payload: {
                          checked_requirements: checkedRequirements,
                      },
                  }
                : {}),
            ...(stagedDocuments.length > 0
                ? {
                      documents: stagedDocuments.map((doc) => ({
                          document_label: doc.document_label.trim(),
                          ...(doc.requirement_key
                              ? { requirement_key: doc.requirement_key }
                              : {}),
                          file: doc.file,
                      })),
                  }
                : {}),
        }));

        form.post(submissionsStore.url(), {
            forceFormData: true,
            preserveScroll: true,
            onError: () => {
                setConfirmOpen(false);
            },
            onSuccess: () => {
                setConfirmOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={`Ajukan ${service.title}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 font-['Poppins',sans-serif] sm:p-6">
                {/* Header Halaman */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-md bg-[#EAF0FF] px-2.5 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <FileText className="h-3.5 w-3.5" />
                                {service.category}
                            </span>
                            <h1 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Formulir Pengajuan: {service.title}
                            </h1>
                            <p className="max-w-3xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                                {service.short_description}
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap gap-2">
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                            >
                                <Link href={layananShow(service.slug)}>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                    Info Layanan
                                </Link>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                            >
                                <Link href={submissionsIndex()}>
                                    Pengajuan Saya
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                {errorEntries.length > 0 && (
                    <Alert
                        variant="destructive"
                        className="border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle className="h-4 w-4 text-red-600" />
                        <AlertTitle className="text-xs font-bold text-red-900 sm:text-sm">
                            Periksa Kembali Isian Formulir
                        </AlertTitle>
                        <AlertDescription className="text-xs text-red-800">
                            <ul className="mt-1 list-disc space-y-0.5 pl-4">
                                {errorEntries.map(([key, msg]) => (
                                    <li key={key}>{msg}</li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Kolom Utama Formulir */}
                    <form
                        onSubmit={handleFormSubmit}
                        className="space-y-6 lg:col-span-8"
                    >
                        {/* Bagian 1: Identitas Pemohon */}
                        <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="border-b border-slate-100 pb-3">
                                <h2 className="text-base font-bold text-[#0F1D3D]">
                                    1. Data Pemohon
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    Isi identitas pemohon yang dapat dihubungi
                                    petugas desa.
                                </p>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="applicant_name"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Nama Lengkap Pemohon{' '}
                                        <span className="text-red-600">*</span>
                                    </Label>
                                    <Input
                                        id="applicant_name"
                                        type="text"
                                        required
                                        maxLength={150}
                                        value={form.data.applicant_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'applicant_name',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Masukkan nama lengkap sesuai KTP"
                                        className="h-10 text-sm"
                                    />
                                    <InputError
                                        message={errorBag.applicant_name}
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="applicant_phone"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Nomor Telepon / WhatsApp{' '}
                                        <span className="text-red-600">*</span>
                                    </Label>
                                    <Input
                                        id="applicant_phone"
                                        type="tel"
                                        required
                                        maxLength={30}
                                        value={form.data.applicant_phone}
                                        onChange={(e) =>
                                            form.setData(
                                                'applicant_phone',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Contoh: 081234567890"
                                        className="h-10 text-sm"
                                    />
                                    <InputError
                                        message={errorBag.applicant_phone}
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="applicant_address"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Alamat Lengkap (Dusun / RT / RW){' '}
                                    <span className="text-red-600">*</span>
                                </Label>
                                <Textarea
                                    id="applicant_address"
                                    required
                                    rows={3}
                                    maxLength={1000}
                                    value={form.data.applicant_address}
                                    onChange={(e) =>
                                        form.setData(
                                            'applicant_address',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Contoh: Dusun Krajan RT 02 RW 01, Desa Pepe"
                                    className="text-sm"
                                />
                                <InputError
                                    message={errorBag.applicant_address}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="purpose_notes"
                                    className="text-xs font-semibold text-[#1B2434]"
                                >
                                    Keperluan / Keterangan Tambahan (Opsional)
                                </Label>
                                <Textarea
                                    id="purpose_notes"
                                    rows={3}
                                    maxLength={2000}
                                    value={form.data.purpose_notes}
                                    onChange={(e) =>
                                        form.setData(
                                            'purpose_notes',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Tuliskan keperluan pengajuan atau keterangan tambahan untuk petugas..."
                                    className="text-sm"
                                />
                                <InputError message={errorBag.purpose_notes} />
                            </div>
                        </section>

                        {/* Bagian 2: Daftar Persyaratan (Checklist Kesiapan) */}
                        {service.requirements.length > 0 && (
                            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                                <div className="border-b border-slate-100 pb-3">
                                    <h2 className="text-base font-bold text-[#0F1D3D]">
                                        2. Kesiapan Persyaratan Layanan
                                    </h2>
                                    <p className="mt-0.5 text-xs text-slate-600">
                                        Tandai syarat yang sudah Anda siapkan
                                        (opsional). Sebagian persyaratan bisa
                                        dibawa saat verifikasi di kantor desa.
                                    </p>
                                </div>

                                <ul className="space-y-2.5">
                                    {service.requirements.map((req, index) => {
                                        const isChecked =
                                            checkedRequirements.includes(req);
                                        const checkboxId = `req-check-${index}`;

                                        return (
                                            <li
                                                key={index}
                                                className="flex items-start gap-3 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3"
                                            >
                                                <Checkbox
                                                    id={checkboxId}
                                                    checked={isChecked}
                                                    onCheckedChange={(state) =>
                                                        toggleCheckedRequirement(
                                                            req,
                                                            state === true,
                                                        )
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <Label
                                                    htmlFor={checkboxId}
                                                    className="cursor-pointer text-xs leading-relaxed font-normal text-[#1B2434]"
                                                >
                                                    {req}
                                                </Label>
                                            </li>
                                        );
                                    })}
                                </ul>
                                <InputError message={errorBag.form_payload} />
                            </section>
                        )}

                        {/* Bagian 3: Upload Dokumen */}
                        <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="border-b border-slate-100 pb-3">
                                <h2 className="text-base font-bold text-[#0F1D3D]">
                                    {service.requirements.length > 0
                                        ? '3. Dokumen Persyaratan'
                                        : '2. Dokumen Persyaratan'}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    Dokumen disimpan secara privat dan hanya
                                    dapat diakses oleh Anda serta petugas desa
                                    yang berwenang.
                                </p>
                            </div>

                            <SubmissionDocumentsPicker
                                documents={stagedDocuments}
                                onChange={setStagedDocuments}
                                uploadLimits={uploadLimits}
                                requirements={service.requirements}
                                errors={errorBag as Record<string, string>}
                                disabled={form.processing}
                            />
                        </section>

                        {/* Tombol Kirim */}
                        <div className="flex flex-col-reverse gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                            <Button
                                asChild
                                type="button"
                                variant="outline"
                                className="border-slate-200 bg-white text-xs font-semibold text-[#1B2434]"
                            >
                                <Link href={submissionsIndex()}>Batal</Link>
                            </Button>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                            >
                                {form.processing ? (
                                    <>
                                        <Loader2 className="h-4 w-4 animate-spin" />
                                        Mengirim Pengajuan...
                                    </>
                                ) : (
                                    <>
                                        <Send className="h-4 w-4" />
                                        Kirim Pengajuan Layanan
                                    </>
                                )}
                            </Button>
                        </div>
                    </form>

                    {/* Kolom Samping: Ringkasan & Prosedur Layanan */}
                    <aside className="space-y-5 lg:col-span-4">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:sticky lg:top-6">
                            <h2 className="border-b border-slate-200 pb-3 text-sm font-bold text-[#0F1D3D]">
                                Ringkasan Layanan
                            </h2>

                            <div className="mt-4 space-y-4 text-xs">
                                <div className="flex items-start gap-2.5">
                                    <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="font-semibold text-slate-500 uppercase">
                                            Estimasi Waktu
                                        </p>
                                        <p className="mt-0.5 text-slate-700">
                                            {service.estimated_duration ??
                                                'Mengikuti antrean pelayanan desa'}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-start gap-2.5">
                                    <Coins className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="font-semibold text-slate-500 uppercase">
                                            Informasi Biaya
                                        </p>
                                        <p className="mt-0.5 text-slate-700">
                                            {service.fee_information ??
                                                'Sesuai ketentuan resmi desa'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {service.procedures.length > 0 && (
                                <div className="mt-5 border-t border-slate-200 pt-4">
                                    <h3 className="text-xs font-bold text-[#0F1D3D] uppercase">
                                        Alur &amp; Prosedur
                                    </h3>
                                    <ol className="mt-3 space-y-2.5">
                                        {service.procedures.map((step, idx) => (
                                            <li
                                                key={idx}
                                                className="flex items-start gap-2.5 text-xs text-slate-700"
                                            >
                                                <span className="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-[#EAF0FF] text-[10px] font-bold text-[#2750B4]">
                                                    {idx + 1}
                                                </span>
                                                <span className="leading-relaxed">
                                                    {step}
                                                </span>
                                            </li>
                                        ))}
                                    </ol>
                                </div>
                            )}

                            {service.additional_info && (
                                <div className="mt-5 rounded-lg border border-[#2750B4]/20 bg-[#EAF0FF]/60 p-3.5">
                                    <div className="flex items-start gap-2">
                                        <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                        <p className="text-xs leading-relaxed text-slate-700">
                                            {service.additional_info}
                                        </p>
                                    </div>
                                </div>
                            )}
                        </div>
                    </aside>
                </div>
            </div>

            {/* Dialog Konfirmasi Pengiriman */}
            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                            <CheckCircle2 className="h-5 w-5 text-[#2750B4]" />
                            Konfirmasi Kirim Pengajuan
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Pastikan identitas pemohon dan berkas persyaratan
                            yang akan dikirim sudah benar.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-2 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5 text-xs">
                        <div>
                            <span className="text-slate-500">Layanan:</span>
                            <p className="font-semibold text-[#0F1D3D]">
                                {service.title}
                            </p>
                        </div>
                        <div>
                            <span className="text-slate-500">Pemohon:</span>
                            <p className="font-medium text-[#1B2434]">
                                {form.data.applicant_name} (
                                {form.data.applicant_phone})
                            </p>
                        </div>
                        <div>
                            <span className="text-slate-500">Alamat:</span>
                            <p className="text-[#1B2434]">
                                {form.data.applicant_address}
                            </p>
                        </div>
                        <div>
                            <span className="text-slate-500">
                                Dokumen Diunggah:
                            </span>
                            <p className="font-semibold text-[#2750B4]">
                                {stagedDocuments.length} berkas
                            </p>
                        </div>
                    </div>

                    {form.progress && (
                        <div className="space-y-1">
                            <div className="flex justify-between text-[11px] font-medium text-[#2750B4]">
                                <span>Mengunggah berkas...</span>
                                <span>{form.progress.percentage}%</span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                <div
                                    className="h-full bg-[#2750B4] transition-all"
                                    style={{
                                        width: `${form.progress.percentage}%`,
                                    }}
                                />
                            </div>
                        </div>
                    )}

                    <DialogFooter className="gap-2 sm:gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => setConfirmOpen(false)}
                            className="text-xs"
                        >
                            Periksa Lagi
                        </Button>
                        <Button
                            type="button"
                            disabled={form.processing}
                            onClick={handleConfirmedSubmit}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                        >
                            {form.processing ? (
                                <>
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    Mengirim...
                                </>
                            ) : (
                                'Ya, Kirim Pengajuan'
                            )}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
