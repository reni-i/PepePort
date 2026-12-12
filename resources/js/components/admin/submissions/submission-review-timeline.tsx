import { History } from 'lucide-react';
import { formatSubmissionDateTime } from '@/components/resident/submission-status-badge';
import type { AdminSubmissionHistory } from '@/types';

interface SubmissionReviewTimelineProps {
    histories: AdminSubmissionHistory[];
}

function resolveActorRoleLabel(actorRole: string): string {
    switch (actorRole) {
        case 'admin':
            return 'Petugas Desa';
        case 'warga':
            return 'Pemohon';
        default:
            return 'Sistem';
    }
}

export function SubmissionReviewTimeline({
    histories,
}: SubmissionReviewTimelineProps) {
    return (
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                <History className="h-4 w-4 text-[#2750B4]" />
                <h2 className="text-sm font-bold text-[#0F1D3D]">
                    Riwayat Pengajuan (Tampil ke Warga)
                </h2>
            </div>

            {histories.length === 0 ? (
                <p className="mt-4 text-xs text-slate-500 italic">
                    Belum ada catatan riwayat perubahan status.
                </p>
            ) : (
                <ol className="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                    {histories.map((item) => (
                        <li key={item.id} className="relative space-y-1">
                            <span
                                aria-hidden="true"
                                className="absolute top-1.5 -left-[21px] h-2.5 w-2.5 rounded-full border-2 border-white bg-[#2750B4] ring-1 ring-[#2750B4]/30"
                            />
                            <div className="flex flex-wrap items-center justify-between gap-1">
                                <p className="text-xs font-bold text-[#0F1D3D]">
                                    {item.to_status_label}
                                </p>
                                <span className="text-[10px] font-medium text-slate-500">
                                    {item.actor_name
                                        ? `${item.actor_name} (${resolveActorRoleLabel(item.actor_role)})`
                                        : resolveActorRoleLabel(
                                              item.actor_role,
                                          )}
                                </span>
                            </div>

                            {item.from_status_label && (
                                <p className="text-[11px] text-slate-500">
                                    Dari: {item.from_status_label}
                                </p>
                            )}

                            {item.note && (
                                <p className="text-xs leading-relaxed whitespace-pre-line text-slate-700">
                                    {item.note}
                                </p>
                            )}

                            <p className="text-[11px] text-slate-400">
                                {formatSubmissionDateTime(item.created_at)}
                            </p>
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}
