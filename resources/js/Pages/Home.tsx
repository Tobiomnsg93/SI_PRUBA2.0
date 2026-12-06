import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import GuestLayout from "@/Layouts/GuestLayout";
import { Head, Link, usePage } from "@inertiajs/react";
import { CalendarDays, ChevronDown, ChevronUp } from "lucide-react";
import { PageProps } from "@/types";

type AntrianItem = {
    id: number;
    nama: string;
    nim: string;
    tanggal: string;
    jam: string;
    objek: string | null;
};

type SurveiItem = {
    id: number;
    barang: string | null;
    kondisi: string;
    status: string;
};

type JadwalItem = {
    id: number;
    objek: string | null;
    jam: string;
    status: string;
    tanggal?: string;
};

type PeminjamanMahasiswa = {
    id: number;
    objek: string | null;
    tanggal: string;
    jam: string;
    status: string;
    antrian: number | null;
};

type DashboardProps = PageProps<{
    dashboardType?: "tu" | "mahasiswa";
    stats?: {
        menunggu: number;
        disetujuiHariIni: number;
        surveiBelumDicek: number;
        barangRusak: number;
    };
    antrian?: AntrianItem[];
    surveiTerbaru?: SurveiItem[];
    jadwalHariIni?: JadwalItem[];
    tanggalDashboard?: string;
    surveiBelumDiisi?: boolean;
    surveiBelumDiisiCount?: number;
    statsMahasiswa?: {
        menunggu: number;
        disetujui: number;
        perluPerbaikan: number;
        perluSurvei: number;
    };
    peminjamanTerbaru?: PeminjamanMahasiswa[];
    jadwalMendatang?: JadwalItem[];
}>;

function statusClass(status: string) {
    if (status === "Tindak lanjut") return "bg-sky-50 text-sky-700";
    if (status === "Belum") return "bg-red-50 text-red-700";
    return "bg-slate-50 text-slate-600";
}

function mahasiswaStatusClass(status: string) {
    if (status === "Disetujui" || status === "Selesai") return "bg-emerald-50 text-emerald-700";
    if (status === "Perlu perbaikan") return "bg-orange-50 text-orange-700";
    if (status === "Menunggu survei") return "bg-violet-50 text-violet-700";
    if (status === "Ditolak") return "bg-red-50 text-red-700";
    if (status === "Dibatalkan") return "bg-slate-100 text-slate-600";
    return "bg-amber-50 text-amber-700";
}

function MahasiswaDashboard({ props }: { props: DashboardProps }) {
    const stats = props.statsMahasiswa ?? {
        menunggu: 0,
        disetujui: 0,
        perluPerbaikan: 0,
        perluSurvei: 0,
    };
    const cards = [
        ["Menunggu", stats.menunggu, "Sedang menunggu validasi"],
        ["Disetujui", stats.disetujui, "Peminjaman disetujui"],
        ["Perlu perbaikan", stats.perluPerbaikan, "Perlu unggah ulang surat"],
        ["Perlu survei", stats.perluSurvei, "Isi survei setelah peminjaman"],
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard Mahasiswa" />
            <div className="min-h-[calc(100vh-4rem)] bg-[#eef2f7] p-5 md:p-8">
                <div className="mx-auto max-w-[1320px]">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h1 className="text-xl font-bold text-slate-900">Dashboard Mahasiswa</h1>
                            <p className="mt-1 text-xs text-slate-500">Ringkasan peminjaman dan jadwal Anda.</p>
                        </div>
                        <span className="text-xs text-slate-500">{props.tanggalDashboard}</span>
                    </div>

                    {props.surveiBelumDiisi && (
                        <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-900">
                            <div>
                                <div className="font-semibold">{props.surveiBelumDiisiCount ?? 1} survei kondisi barang belum diisi.</div>
                                <div className="mt-0.5 text-xs text-violet-700">Mohon isi survei sebelum mengajukan peminjaman baru.</div>
                            </div>
                            <Link href="/peminjaman" className="rounded-md bg-violet-700 px-3 py-2 text-xs font-semibold text-white hover:bg-violet-800">
                                Lihat peminjaman
                            </Link>
                        </div>
                    )}

                    <div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        {cards.map(([label, value, note]) => (
                            <div key={String(label)} className="rounded-lg border border-slate-200 bg-white px-5 py-4 shadow-sm">
                                <div className="text-xs text-slate-500">{label}</div>
                                <div className="mt-1 text-2xl font-bold text-slate-900">{String(value)}</div>
                                <div className="mt-1 text-[10px] text-slate-400">{String(note)}</div>
                            </div>
                        ))}
                    </div>

                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1.4fr_0.9fr]">
                        <section className="rounded-lg border border-slate-200 bg-white px-5 py-5 shadow-sm">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-bold text-slate-900">Peminjaman terbaru</h2>
                                    <p className="mt-1 text-[11px] text-slate-500">Pantau status pengajuan Anda.</p>
                                </div>
                                <Link href="/peminjaman" className="text-xs font-semibold text-sky-700 hover:text-sky-900">Lihat semua</Link>
                            </div>
                            <div className="mt-4 divide-y divide-slate-100">
                                {(props.peminjamanTerbaru ?? []).map((booking) => (
                                    <div key={booking.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <div className="text-xs font-semibold text-slate-800">{booking.objek}</div>
                                            <div className="mt-1 text-[10px] text-slate-400">{booking.tanggal ?? "Hari ini"} · {booking.jam}</div>
                                            {booking.antrian && (
                                                <div className="mt-1 text-[10px] text-slate-500">Antrian ke-{booking.antrian}</div>
                                            )}
                                        </div>
                                        <span className={`rounded px-2 py-1 text-[10px] font-medium ${mahasiswaStatusClass(booking.status)}`}>
                                            {booking.status}
                                        </span>
                                    </div>
                                ))}
                                {(props.peminjamanTerbaru ?? []).length === 0 && (
                                    <div className="py-8 text-center text-xs text-slate-400">Belum ada peminjaman.</div>
                                )}
                            </div>
                        </section>

                        <section className="rounded-lg border border-slate-200 bg-white px-5 py-5 shadow-sm">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h2 className="font-bold text-slate-900">Jadwal mendatang</h2>
                                    <p className="mt-1 text-[11px] text-slate-500">Jadwal peminjaman milik Anda.</p>
                                </div>
                                <CalendarDays className="h-4 w-4 text-slate-400" />
                            </div>
                            <div className="mt-4 space-y-2">
                                {(props.jadwalMendatang ?? []).map((booking) => (
                                    <div key={booking.id} className="rounded-md border border-slate-100 px-3 py-2.5">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-xs font-semibold text-slate-700">{booking.objek}</span>
                                            <span className={`rounded px-2 py-1 text-[9px] ${mahasiswaStatusClass(booking.status)}`}>{booking.status}</span>
                                        </div>
                                        <div className="mt-1 text-[10px] text-slate-400">{booking.tanggal} · {booking.jam}</div>
                                    </div>
                                ))}
                                {(props.jadwalMendatang ?? []).length === 0 && (
                                    <div className="py-8 text-center text-xs text-slate-400">Belum ada jadwal mendatang.</div>
                                )}
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

export default function Home() {
    const { props } = usePage<DashboardProps>();

    if (!props.dashboardType) {
        return (
            <GuestLayout>
                <Head title="SIPRUBA" />
                <div className="space-y-4 text-center">
                    <h1 className="text-2xl font-bold text-slate-900">SIPRUBA</h1>
                    <p className="text-sm text-slate-600">Sistem Peminjaman Ruangan dan Barang</p>
                    <div className="flex justify-center gap-3">
                        <Link href="/login" className="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Masuk</Link>
                        <Link href="/register" className="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Daftar mahasiswa</Link>
                    </div>
                </div>
            </GuestLayout>
        );
    }

    if (props.dashboardType !== "tu") {
        return <MahasiswaDashboard props={props} />;
    }

    const stats = props.stats!;
    const cards = [
        ["Menunggu validasi", stats.menunggu, "Terbaru mulai 25 Nov"],
        ["Disetujui hari ini", stats.disetujuiHariIni, "Surat disposisi terbit"],
        ["Survei belum dicek", stats.surveiBelumDicek, "Tanyakan rusak"],
        ["Barang rusak", stats.barangRusak, "Unit yang belum layak pakai"],
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard TU" />
            <div className="min-h-[calc(100vh-4rem)] bg-[#eef2f7] p-5 md:p-8">
                <div className="mx-auto max-w-[1320px]">
                    <div className="mb-5 flex items-center justify-between">
                        <h1 className="text-xl font-bold text-slate-900">Dashboard TU</h1>
                        <div className="flex items-center gap-2 text-xs text-slate-600">
                            <span>{props.tanggalDashboard}</span>
                            <ChevronUp className="h-4 w-4" />
                            <ChevronDown className="h-4 w-4" />
                        </div>
                    </div>

                    <div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        {cards.map(([label, value, note]) => (
                            <div key={String(label)} className="rounded-lg border border-slate-200 bg-white px-5 py-4 shadow-sm">
                                <div className="text-xs text-slate-500">{label}</div>
                                <div className="mt-1 text-2xl font-bold text-slate-900">{String(value)}</div>
                                <div className="mt-1 text-[10px] text-slate-400">{String(note)}</div>
                            </div>
                        ))}
                    </div>

                    <section className="mb-5 rounded-lg border border-slate-200 bg-white px-5 py-5 shadow-sm">
                        <h2 className="font-bold text-slate-900">Antrian pengajuan</h2>
                        <p className="mt-1 text-[11px] text-slate-500">
                            Data urut dari yang paling lama masuk dan butuh tindakan segera.
                        </p>
                        <div className="mt-4 divide-y divide-slate-100">
                            {(props.antrian ?? []).map((item) => (
                                <div key={item.id} className="grid grid-cols-[28px_1fr_150px_150px] items-center gap-2 py-3 text-xs max-md:grid-cols-[28px_1fr_auto]">
                                    <span className="text-slate-400">{item.id}</span>
                                    <div>
                                        <div className="font-semibold text-slate-800">{item.nama}</div>
                                        <div className="text-[10px] text-slate-400">{item.nim}</div>
                                    </div>
                                    <div className="max-md:hidden">
                                        <div className="text-slate-700">{item.objek}</div>
                                        <div className="mt-0.5 text-[10px] text-slate-400">{item.tanggal} {item.jam}</div>
                                    </div>
                                    <div className="flex items-center justify-end gap-2">
                                        <span className="rounded bg-emerald-50 px-2 py-1 text-[9px] text-emerald-600">Surat lengkap</span>
                                        <Link href={`/tu/pengajuan/${item.id}`} className="rounded-md bg-slate-800 px-3 py-2 text-[10px] font-semibold text-white hover:bg-slate-700">
                                            Periksa
                                        </Link>
                                    </div>
                                </div>
                            ))}
                            {(props.antrian ?? []).length === 0 && (
                                <div className="py-8 text-center text-xs text-slate-400">Tidak ada pengajuan menunggu.</div>
                            )}
                        </div>
                    </section>

                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <section className="rounded-lg border border-slate-200 bg-white px-5 py-5 shadow-sm">
                            <h2 className="font-bold text-slate-900">Hasil survei terbaru</h2>
                            <p className="mt-1 text-[11px] text-slate-500">Laporan kondisi barang dari mahasiswa.</p>
                            <div className="mt-4 space-y-2">
                                {(props.surveiTerbaru ?? []).map((item) => (
                                    <div key={item.id} className="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2.5">
                                        <div>
                                            <div className="text-xs font-semibold text-slate-700">{item.barang}</div>
                                            <div className="mt-0.5 text-[10px] text-slate-400">{item.kondisi}</div>
                                        </div>
                                        <span className={`rounded px-2 py-1 text-[9px] ${statusClass(item.status)}`}>{item.status}</span>
                                    </div>
                                ))}
                                {(props.surveiTerbaru ?? []).length === 0 && (
                                    <div className="py-5 text-center text-xs text-slate-400">Belum ada survei.</div>
                                )}
                            </div>
                        </section>

                        <section className="rounded-lg border border-slate-200 bg-white px-5 py-5 shadow-sm">
                            <h2 className="font-bold text-slate-900">Jadwal hari ini</h2>
                            <p className="mt-1 text-[11px] text-slate-500">Ringkasan jadwal yang sudah diproses.</p>
                            <div className="mt-4 space-y-2">
                                {(props.jadwalHariIni ?? []).map((item) => (
                                    <div key={item.id} className="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2.5">
                                        <div>
                                            <div className="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                                <CalendarDays className="h-3 w-3 text-slate-400" />
                                                {item.objek}
                                            </div>
                                            <div className="mt-1 text-[10px] text-slate-400">{item.jam}</div>
                                        </div>
                                        <span className="text-[9px] text-slate-500">{item.status}</span>
                                    </div>
                                ))}
                                {(props.jadwalHariIni ?? []).length === 0 && (
                                    <div className="py-5 text-center text-xs text-slate-400">Tidak ada jadwal hari ini.</div>
                                )}
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
