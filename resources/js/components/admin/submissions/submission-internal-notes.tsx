import { useForm } from '@inertiajs/react';
import { Lock, Loader2, Save } from 'lucide-react';
import { useEffect, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { updateNotes as updateSubmissionNotes } from '@/routes/admin/submissions';

interface SubmissionInternalNotesProps {
    submissionId: number;
    initialNotes: string | null;
}

const MAX_INTERNAL_NOTES_LENGTH = 4000;

export function SubmissionInternalNotes({
    submissionId,
    initialNotes,
}: SubmissionInternalNotesProps) {
    const form = useForm({
        admin_notes: initialNotes ?? '',
    });

    useEffect(() => {
        form.setData('admin_notes', initialNotes ?? '');
        form.clearErrors();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [initialNotes, submissionId]);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.processing) {
            return;
        }

        form.patch(updateSubmissionNotes.url(submissionId), {
            preserveScroll: true,
        });
    };

    const errorBag = form.errors as Record<string, string | undefined>;

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div className="flex items-center gap-2">
                    <Lock className="h-4 w-4 text-[#0F1D3D]" />
                    <h2 className="text-sm font-bold text-[#0F1D3D]">
                        Catatan Internal Admin — Rahasia Petugas
                    </h2>
                </div>
                <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                    Tidak Terlihat Warga
                </span>
            </div>

            <p className="mt-2.5 text-xs leading-relaxed text-slate-600">
                Gunakan kolom ini untuk koordinasi atau pertimbangan internal
                perangkat desa. Isi catatan ini tidak pernah masuk ke riwayat
                maupun tampilan warga.
            </p>

            <form onSubmit={handleSubmit} className="mt-3 space-y-3">
                <div className="space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <Label
                            htmlFor="admin_notes"
                            className="text-xs font-semibold text-[#1B2434]"
                        >
                            Isi Catatan Internal
                        </Label>
                        <span className="text-[11px] text-slate-400">
                            {form.data.admin_notes.length} /{' '}
                            {MAX_INTERNAL_NOTES_LENGTH}
                        </span>
                    </div>

                    <Textarea
                        id="admin_notes"
                        rows={4}
                        maxLength={MAX_INTERNAL_NOTES_LENGTH}
                        disabled={form.processing}
                        value={form.data.admin_notes}
                        onChange={(e) =>
                            form.setData('admin_notes', e.target.value)
                        }
                        placeholder="Tulis catatan internal petugas (kosongkan lalu simpan untuk menghapus catatan)..."
                        className="text-xs"
                    />
                    <InputError
                        message={errorBag.admin_notes ?? errorBag.submission}
                    />
                </div>

                <div className="flex items-center justify-between gap-2">
                    <button
                        type="button"
                        disabled={
                            form.processing || form.data.admin_notes === ''
                        }
                        onClick={() => form.setData('admin_notes', '')}
                        className="text-xs font-medium text-slate-500 underline-offset-2 hover:text-[#1B2434] hover:underline disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Kosongkan teks
                    </button>

                    <Button
                        type="submit"
                        size="sm"
                        disabled={form.processing}
                        className="bg-[#0F1D3D] text-xs font-semibold text-white hover:bg-[#1B2D59]"
                    >
                        {form.processing ? (
                            <>
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                Menyimpan...
                            </>
                        ) : (
                            <>
                                <Save className="h-3.5 w-3.5" />
                                Simpan Catatan Internal
                            </>
                        )}
                    </Button>
                </div>
            </form>
        </section>
    );
}
