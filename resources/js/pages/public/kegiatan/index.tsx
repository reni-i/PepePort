import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Calendar as CalendarIcon,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    MapPin,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    EmptyState,
    FilterBar,
    SearchBar,
    SubpageHeader,
    type FilterOption,
} from '@/components/public';
import {
    activityCategories,
    type ActivityCategory,
    type VillageActivity,
} from '@/data/kegiatan';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { show as kegiatanShow } from '@/routes/kegiatan';

interface KegiatanIndexProps {
    activities?: VillageActivity[];
    categories?: Array<'Semua' | ActivityCategory>;
}

const MONTH_NAMES = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

function padTwo(value: number): string {
    return String(value).padStart(2, '0');
}

function toIsoDate(year: number, monthZeroBased: number, day: number): string {
    return `${year}-${padTwo(monthZeroBased + 1)}-${padTwo(day)}`;
}

function formatReadableDate(isoDate: string): string {
    const [yearStr, monthStr, dayStr] = isoDate.split('-');
    const year = Number(yearStr);
    const monthIndex = Number(monthStr) - 1;
    const day = Number(dayStr);

    return `${day} ${MONTH_NAMES[monthIndex] ?? ''} ${year}`;
}

function resolveDefaultDate(activities: VillageActivity[]): {
    iso: string;
    year: number;
    month: number;
    shortLabel: string;
} {
    const firstUpcoming = activities.find(
        (item) => item.status === 'akan_datang',
    );
    const firstAvailable = firstUpcoming ?? activities[0];
    const iso = firstAvailable?.date ?? new Date().toISOString().slice(0, 10);
    const [yearStr, monthStr] = iso.split('-');
    const year = Number(yearStr) || new Date().getFullYear();
    const month = Math.max(0, Math.min(11, (Number(monthStr) || 1) - 1));
    const shortMonth = MONTH_NAMES[month]?.slice(0, 3) ?? 'Des';

    return {
        iso,
        year,
        month,
        shortLabel: `${shortMonth} ${year}`,
    };
}

export default function KegiatanIndex({
    activities = [],
    categories = activityCategories,
}: KegiatanIndexProps) {
    const defaultFocus = useMemo(
        () => resolveDefaultDate(activities),
        [activities],
    );

    const [calendarYear, setCalendarYear] = useState(defaultFocus.year);
    const [calendarMonth, setCalendarMonth] = useState(defaultFocus.month);
    const [selectedDate, setSelectedDate] = useState(defaultFocus.iso);

    // State filter riwayat kegiatan
    const [historySearch, setHistorySearch] = useState('');
    const [historyCategory, setHistoryCategory] = useState('Semua');

    const upcomingActivities = useMemo(
        () =>
            activities
                .filter((item) => item.status === 'akan_datang')
                .sort((a, b) => {
                    if (Boolean(a.featured) !== Boolean(b.featured)) {
                        return a.featured ? -1 : 1;
                    }

                    return a.date.localeCompare(b.date);
                }),
        [activities],
    );

    const completedActivities = useMemo(
        () => activities.filter((item) => item.status === 'selesai'),
        [activities],
    );

    const activitiesByDate = useMemo(() => {
        const map: Record<string, VillageActivity[]> = {};
        for (const activity of activities) {
            if (!map[activity.date]) {
                map[activity.date] = [];
            }
            map[activity.date].push(activity);
        }
        return map;
    }, [activities]);

    const daysInMonth = new Date(calendarYear, calendarMonth + 1, 0).getDate();
    const startOffset =
        (new Date(calendarYear, calendarMonth, 1).getDay() + 6) % 7;

    const currentMonthPrefix = `${calendarYear}-${padTwo(calendarMonth + 1)}-`;
    const activeDatesInMonth = useMemo(
        () =>
            activities
                .filter((item) => item.date.startsWith(currentMonthPrefix))
                .map((item) => ({
                    date: item.date,
                    day: item.dayNumber,
                    title: item.title,
                })),
        [activities, currentMonthPrefix],
    );

    const selectedDateActivities = activitiesByDate[selectedDate] ?? [];

    const switchMonth = (nextYear: number, nextMonth: number) => {
        setCalendarYear(nextYear);
        setCalendarMonth(nextMonth);

        const nextPrefix = `${nextYear}-${padTwo(nextMonth + 1)}-`;
        const firstActivityInMonth = activities.find((item) =>
            item.date.startsWith(nextPrefix),
        );

        setSelectedDate(
            firstActivityInMonth
                ? firstActivityInMonth.date
                : toIsoDate(nextYear, nextMonth, 1),
        );
    };

    const handlePrevMonth = () => {
        if (calendarMonth === 0) {
            switchMonth(calendarYear - 1, 11);
            return;
        }
        switchMonth(calendarYear, calendarMonth - 1);
    };

    const handleNextMonth = () => {
        if (calendarMonth === 11) {
            switchMonth(calendarYear + 1, 0);
            return;
        }
        switchMonth(calendarYear, calendarMonth + 1);
    };

    const historyFilterOptions: FilterOption[] = useMemo(
        () =>
            categories.map((category) => ({
                value: category,
                label: category,
                count:
                    category === 'Semua'
                        ? completedActivities.length
                        : completedActivities.filter(
                              (item) => item.category === category,
                          ).length,
            })),
        [categories, completedActivities],
    );

    const filteredHistory = useMemo(() => {
        const query = historySearch.trim().toLowerCase();

        return completedActivities.filter((item) => {
            const matchesCategory =
                historyCategory === 'Semua' ||
                item.category === historyCategory;
            const matchesQuery =
                query === '' ||
                item.title.toLowerCase().includes(query) ||
                item.summary.toLowerCase().includes(query) ||
                item.location.toLowerCase().includes(query);

            return matchesCategory && matchesQuery;
        });
    }, [completedActivities, historyCategory, historySearch]);

    const [featuredUpcoming, ...otherUpcoming] = upcomingActivities;

    return (
        <>
            <Head title="Kegiatan dan Agenda Desa" />

            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Kegiatan' },
                ]}
                variant="agenda"
                label="AGENDA & PROGRAM MASYARAKAT"
                title="Kegiatan dan Agenda Desa"
                description="Jadwal kegiatan masyarakat, musyawarah warga, kalender agenda bulanan, serta dokumentasi program desa dalam satu halaman terpadu."
            >
                <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                    <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                    <span>{activities.length} Kegiatan Terverifikasi</span>
                </span>
            </SubpageHeader>

            {/* 1. Agenda Mendatang (Hanya menampilkan jadwal yang terkonfirmasi resmi) */}
            <PublicSection tone="white">
                <div className="mb-8 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Jadwal Terdekat
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                            Agenda Kegiatan Mendatang
                        </h2>
                    </div>
                    <span className="text-xs text-slate-500">
                        {upcomingActivities.length} agenda mendatang terjadwal
                    </span>
                </div>

                {upcomingActivities.length === 0 && (
                    <EmptyState
                        title="Belum ada agenda kegiatan mendatang yang terjadwal"
                        description="Website resmi Pemerintah Desa Pepe (pepe-sedati.desa.id) saat ini berstatus belum ada agenda untuk jadwal mendatang. Gunakan kalender atau arsip di bawah untuk menelusuri kegiatan Desa Pepe yang telah terlaksana."
                    />
                )}

                {featuredUpcoming && (
                    <article className="mb-6 grid grid-cols-1 overflow-hidden rounded-xl border border-[#2750B4]/20 bg-[#EAF0FF]/45 lg:grid-cols-12">
                        <div className="flex flex-col justify-between bg-[#0F1D3D] p-6 text-white sm:p-8 lg:col-span-4">
                            <div>
                                <span className="inline-block rounded-md bg-white/15 px-3 py-1 text-[11px] font-semibold text-[#EAF0FF]">
                                    Agenda Sorotan • Akan Datang
                                </span>
                                <div className="mt-6 flex items-baseline gap-3">
                                    <span className="text-5xl font-bold tracking-tight text-white">
                                        {featuredUpcoming.dayNumber}
                                    </span>
                                    <div>
                                        <p className="text-sm font-bold tracking-wider text-[#AFC8FF] uppercase">
                                            {featuredUpcoming.monthShort}{' '}
                                            {featuredUpcoming.yearNumber ??
                                                featuredUpcoming.date.slice(
                                                    0,
                                                    4,
                                                )}
                                        </p>
                                        <p className="text-xs text-slate-300">
                                            {featuredUpcoming.category}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-6 space-y-2 border-t border-white/15 pt-4 text-xs text-slate-300">
                                <p className="flex items-center gap-2">
                                    <Clock className="h-3.5 w-3.5 shrink-0 text-[#AFC8FF]" />
                                    {featuredUpcoming.time}
                                </p>
                                <p className="flex items-center gap-2">
                                    <MapPin className="h-3.5 w-3.5 shrink-0 text-[#AFC8FF]" />
                                    {featuredUpcoming.location}
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-col justify-between p-6 sm:p-8 lg:col-span-8">
                            <div>
                                <h3 className="text-xl leading-snug font-bold text-[#1B2434] sm:text-2xl">
                                    <Link
                                        href={kegiatanShow(
                                            featuredUpcoming.slug,
                                        )}
                                        className="transition-colors hover:text-[#2750B4]"
                                    >
                                        {featuredUpcoming.title}
                                    </Link>
                                </h3>
                                <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                                    {featuredUpcoming.summary}
                                </p>
                            </div>

                            <div className="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200/80 pt-5">
                                <span className="text-xs font-medium text-slate-500">
                                    Penyelenggara: {featuredUpcoming.organizer}
                                </span>
                                <Link
                                    href={kegiatanShow(featuredUpcoming.slug)}
                                    className="inline-flex items-center gap-1.5 rounded-md bg-[#2750B4] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                                >
                                    Lihat Detail Agenda
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>
                    </article>
                )}

                <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    {otherUpcoming.map((item) => (
                        <article
                            key={item.id}
                            className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md"
                        >
                            <div>
                                <div className="flex items-start gap-4">
                                    <div className="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                        <span className="text-xl leading-none font-bold">
                                            {item.dayNumber}
                                        </span>
                                        <span className="mt-1 text-[10px] font-bold tracking-wider uppercase">
                                            {item.monthShort}
                                        </span>
                                    </div>

                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded bg-[#EAF0FF] px-2 py-0.5 text-[10px] font-semibold text-[#2750B4]">
                                                Akan Datang
                                            </span>
                                            <span className="text-[11px] font-medium text-slate-500">
                                                {item.category}
                                            </span>
                                        </div>
                                        <h3 className="mt-1.5 text-sm leading-snug font-bold text-[#1B2434] sm:text-base">
                                            <Link
                                                href={kegiatanShow(item.slug)}
                                                className="transition-colors hover:text-[#2750B4]"
                                            >
                                                {item.title}
                                            </Link>
                                        </h3>
                                    </div>
                                </div>

                                <div className="mt-4 space-y-1.5 border-t border-slate-100 pt-3.5 text-xs text-slate-600">
                                    <p className="flex items-center gap-2">
                                        <Clock className="h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                        {item.time}
                                    </p>
                                    <p className="flex items-center gap-2">
                                        <MapPin className="h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                        {item.location}
                                    </p>
                                </div>
                            </div>

                            <div className="mt-4 pt-2">
                                <Link
                                    href={kegiatanShow(item.slug)}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                >
                                    Detail Kegiatan
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            </PublicSection>

            {/* 2. Kalender Kegiatan Bulanan Interaktif */}
            <PublicSection tone="offWhite">
                <div className="mb-5 max-w-2xl">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Kalender Interaktif
                    </p>
                    <h2 className="mt-1.5 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                        Kalender Kegiatan Bulanan
                    </h2>
                    <p className="mt-1.5 text-sm text-slate-600">
                        Pilih tanggal bertanda biru untuk melihat arsip kegiatan
                        terverifikasi pada hari tersebut atau berpindah bulan
                        untuk menelusuri kegiatan lainnya.
                    </p>
                </div>

                <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                    {/* Compact Calendar Grid */}
                    <div className="mx-auto w-full max-w-[360px] rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs sm:p-4 lg:col-span-4 lg:mx-0 lg:max-w-none">
                        <div className="flex items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div className="flex min-w-0 items-center gap-2">
                                <CalendarIcon className="h-4 w-4 shrink-0 text-[#2750B4]" />
                                <h3 className="truncate text-sm font-bold text-[#1B2434] sm:text-base">
                                    {MONTH_NAMES[calendarMonth]} {calendarYear}
                                </h3>
                            </div>

                            <div className="flex shrink-0 items-center gap-1">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setCalendarYear(defaultFocus.year);
                                        setCalendarMonth(defaultFocus.month);
                                        setSelectedDate(defaultFocus.iso);
                                    }}
                                    className="rounded-md border border-slate-200 bg-[#F7F8FA] px-2 py-1 text-[11px] font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                                >
                                    {defaultFocus.shortLabel}
                                </button>
                                <button
                                    type="button"
                                    onClick={handlePrevMonth}
                                    aria-label="Bulan sebelumnya"
                                    className="rounded-md border border-slate-200 p-1 text-[#1B2434] transition-colors hover:border-[#2750B4] hover:bg-[#EAF0FF] hover:text-[#2750B4]"
                                >
                                    <ChevronLeft className="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    onClick={handleNextMonth}
                                    aria-label="Bulan berikutnya"
                                    className="rounded-md border border-slate-200 p-1 text-[#1B2434] transition-colors hover:border-[#2750B4] hover:bg-[#EAF0FF] hover:text-[#2750B4]"
                                >
                                    <ChevronRight className="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>

                        <div className="mt-2.5 grid grid-cols-7 gap-0.5 text-center">
                            {WEEKDAYS.map((day) => (
                                <div
                                    key={day}
                                    className="py-1 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"
                                >
                                    {day}
                                </div>
                            ))}

                            {Array.from({ length: startOffset }).map(
                                (_, index) => (
                                    <div key={`empty-${index}`} />
                                ),
                            )}

                            {Array.from({ length: daysInMonth }).map(
                                (_, index) => {
                                    const dayNumber = index + 1;
                                    const isoDate = toIsoDate(
                                        calendarYear,
                                        calendarMonth,
                                        dayNumber,
                                    );
                                    const hasEvents = Boolean(
                                        activitiesByDate[isoDate]?.length,
                                    );
                                    const isSelected = selectedDate === isoDate;

                                    return (
                                        <button
                                            key={isoDate}
                                            type="button"
                                            onClick={() =>
                                                setSelectedDate(isoDate)
                                            }
                                            className={`relative flex h-8 flex-col items-center justify-center rounded-md text-xs font-semibold transition-colors sm:h-8.5 ${
                                                isSelected
                                                    ? 'bg-[#2750B4] text-white'
                                                    : hasEvents
                                                      ? 'bg-[#EAF0FF] text-[#2750B4] hover:bg-[#2750B4]/15'
                                                      : 'text-[#1B2434] hover:bg-[#F7F8FA]'
                                            }`}
                                        >
                                            <span className="leading-none">
                                                {dayNumber}
                                            </span>
                                            {hasEvents && (
                                                <span
                                                    aria-hidden="true"
                                                    className={`mt-0.5 h-1 w-1 rounded-full ${
                                                        isSelected
                                                            ? 'bg-white'
                                                            : 'bg-[#2750B4]'
                                                    }`}
                                                />
                                            )}
                                        </button>
                                    );
                                },
                            )}
                        </div>

                        {activeDatesInMonth.length > 0 && (
                            <div className="mt-3 flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-2.5">
                                <span className="text-[10px] font-medium text-slate-500">
                                    Beragenda:
                                </span>
                                {activeDatesInMonth.map((entry) => (
                                    <button
                                        key={entry.date}
                                        type="button"
                                        onClick={() =>
                                            setSelectedDate(entry.date)
                                        }
                                        className={`rounded px-2 py-0.5 text-[10px] font-semibold transition-colors ${
                                            selectedDate === entry.date
                                                ? 'bg-[#2750B4] text-white'
                                                : 'bg-[#EAF0FF] text-[#2750B4] hover:bg-[#2750B4]/15'
                                        }`}
                                    >
                                        Tgl {entry.day}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Selected Date Agenda Panel */}
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5 lg:col-span-8">
                        <div>
                            <div className="border-b border-slate-200 pb-4">
                                <p className="text-[11px] font-semibold tracking-wider text-[#2750B4] uppercase">
                                    Agenda Tanggal Terpilih
                                </p>
                                <h3 className="mt-1 text-lg font-bold text-[#1B2434]">
                                    {formatReadableDate(selectedDate)}
                                </h3>
                            </div>

                            {selectedDateActivities.length === 0 ? (
                                <div className="mt-6">
                                    <EmptyState
                                        title="Tidak ada kegiatan pada tanggal ini"
                                        description="Pilih tanggal yang memiliki penanda titik biru pada kalender di samping untuk melihat kegiatan terverifikasi pada hari tersebut."
                                    />
                                </div>
                            ) : (
                                <div className="mt-5 space-y-4">
                                    {selectedDateActivities.map((activity) => (
                                        <div
                                            key={activity.id}
                                            className="rounded-lg border border-slate-200 bg-[#F7F8FA] p-4"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                <span
                                                    className={`rounded px-2 py-0.5 font-semibold ${
                                                        activity.status ===
                                                        'akan_datang'
                                                            ? 'bg-[#EAF0FF] text-[#2750B4]'
                                                            : 'bg-slate-200 text-slate-700'
                                                    }`}
                                                >
                                                    {activity.status ===
                                                    'akan_datang'
                                                        ? 'Akan Datang'
                                                        : 'Selesai'}
                                                </span>
                                                <span className="text-slate-500">
                                                    {activity.category}
                                                </span>
                                            </div>

                                            <h4 className="mt-2.5 text-sm font-bold text-[#1B2434]">
                                                {activity.title}
                                            </h4>

                                            <div className="mt-2.5 space-y-1 text-xs text-slate-600">
                                                <p className="flex items-center gap-1.5">
                                                    <Clock className="h-3.5 w-3.5 text-[#2750B4]" />
                                                    {activity.time}
                                                </p>
                                                <p className="flex items-center gap-1.5">
                                                    <MapPin className="h-3.5 w-3.5 text-[#2750B4]" />
                                                    {activity.location}
                                                </p>
                                            </div>

                                            <Link
                                                href={kegiatanShow(
                                                    activity.slug,
                                                )}
                                                className="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                            >
                                                Lihat Detail Kegiatan
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="mt-6 rounded-lg border border-slate-200 bg-[#F7F8FA] p-4 text-xs leading-relaxed text-slate-600">
                            Kalender menampilkan arsip kegiatan terverifikasi
                            Desa Pepe. Jadwal mendatang belum ditampilkan hingga
                            dikonfirmasi resmi oleh Pemerintah Desa Pepe.
                        </div>
                    </div>
                </div>
            </PublicSection>

            {/* 3. Riwayat Kegiatan (Kegiatan Selesai + SearchBar + FilterBar) */}
            <PublicSection tone="white" bordered={false}>
                <div className="flex flex-col gap-5 border-b border-slate-200 pb-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Arsip Kegiatan
                        </p>
                        <h2 className="mt-1.5 text-2xl font-bold tracking-tight text-[#1B2434]">
                            Riwayat Kegiatan Selesai
                        </h2>
                    </div>

                    <div className="w-full lg:max-w-md">
                        <SearchBar
                            value={historySearch}
                            onChange={setHistorySearch}
                            placeholder="Cari riwayat kegiatan atau lokasi..."
                            ariaLabel="Cari riwayat kegiatan"
                        />
                    </div>
                </div>

                <div className="mt-6">
                    <FilterBar
                        options={historyFilterOptions}
                        activeValue={historyCategory}
                        onChange={setHistoryCategory}
                        ariaLabel="Filter kategori riwayat kegiatan"
                    />
                </div>

                {filteredHistory.length === 0 ? (
                    <div className="mt-8">
                        <EmptyState
                            title="Riwayat kegiatan tidak ditemukan"
                            description="Tidak ada kegiatan selesai yang cocok dengan kata kunci atau kategori yang dipilih."
                            actionLabel="Reset Pencarian & Filter"
                            onAction={() => {
                                setHistorySearch('');
                                setHistoryCategory('Semua');
                            }}
                        />
                    </div>
                ) : (
                    <div className="mt-8 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                        {filteredHistory.map((item) => (
                            <article
                                key={item.id}
                                className="flex flex-col gap-5 p-5 transition-colors hover:bg-[#F7F8FA]/60 sm:flex-row sm:items-center sm:p-6"
                            >
                                {item.image ? (
                                    <Link
                                        href={kegiatanShow(item.slug)}
                                        className="relative block w-full shrink-0 overflow-hidden rounded-lg bg-slate-100 sm:w-44"
                                    >
                                        <img
                                            src={item.image}
                                            alt={item.title}
                                            className="aspect-[16/10] w-full object-cover"
                                        />
                                        {item.imageAttribution && (
                                            <span className="pointer-events-none absolute bottom-1.5 left-1.5 rounded bg-slate-900/75 px-1.5 py-0.5 text-[9px] font-medium text-white/95 backdrop-blur-xs">
                                                Ilustrasi kegiatan sejenis
                                            </span>
                                        )}
                                    </Link>
                                ) : (
                                    <div className="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-xl border border-slate-200 bg-[#F7F8FA] text-[#1B2434] sm:h-20 sm:w-20">
                                        <span className="text-xl leading-none font-bold sm:text-2xl">
                                            {item.dayNumber}
                                        </span>
                                        <span className="mt-1 text-[10px] font-bold tracking-wider text-[#2750B4] uppercase">
                                            {item.monthShort}
                                        </span>
                                    </div>
                                )}

                                <div className="flex-1">
                                    <div className="flex flex-wrap items-center gap-2 text-[11px]">
                                        <span className="rounded bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700">
                                            Selesai
                                        </span>
                                        <span className="rounded bg-[#EAF0FF] px-2.5 py-0.5 font-semibold text-[#2750B4]">
                                            {item.category}
                                        </span>
                                        <span className="text-slate-500">
                                            {item.dateLabel}
                                        </span>
                                    </div>

                                    <h3 className="mt-2 text-base font-bold text-[#1B2434] sm:text-lg">
                                        <Link
                                            href={kegiatanShow(item.slug)}
                                            className="transition-colors hover:text-[#2750B4]"
                                        >
                                            {item.title}
                                        </Link>
                                    </h3>

                                    <p className="mt-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                        {item.summary}
                                    </p>

                                    <p className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span className="inline-flex items-center gap-1.5">
                                            <MapPin className="h-3.5 w-3.5 text-[#2750B4]" />
                                            {item.location}
                                        </span>
                                        <span className="font-medium text-[#2750B4]">
                                            Sumber: {item.sourceName}
                                        </span>
                                    </p>
                                </div>

                                <div className="shrink-0">
                                    <Link
                                        href={kegiatanShow(item.slug)}
                                        className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 px-4 py-2 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                                    >
                                        Lihat Detail
                                        <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                <div className="mt-10 rounded-xl border border-slate-200 bg-[#F7F8FA] p-5 text-xs leading-relaxed text-slate-600 sm:p-6">
                    <p className="font-semibold text-[#1B2434]">
                        Keterangan Sumber Kegiatan
                    </p>
                    <p className="mt-1">
                        Daftar kegiatan di halaman ini bersumber dari publikasi
                        resmi Pemerintah Desa Pepe (
                        <a
                            href="https://pepe-sedati.desa.id/"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-semibold text-[#2750B4] hover:underline"
                        >
                            pepe-sedati.desa.id
                        </a>
                        ) serta liputan media terverifikasi. Foto pada beberapa
                        agenda merupakan foto ilustrasi kegiatan sejenis
                        berlisensi CC BY-SA 4.0 (Wikimedia Commons); kredit
                        fotografer dan tautan sumber publikasi asli tercantum
                        pada halaman detail kegiatan.
                    </p>
                </div>
            </PublicSection>
        </>
    );
}
