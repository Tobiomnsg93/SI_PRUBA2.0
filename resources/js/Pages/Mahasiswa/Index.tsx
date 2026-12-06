import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import {
    Building2, CalendarDays, CheckCircle2, ChevronRight, Package,
    Search, Upload, User as UserIcon,
} from "lucide-react";
import React, { useMemo, useState } from "react";
import { PageProps } from "@/types";

type CatalogItem = {
    id: number; jenis: "ruangan" | "barang"; nama: string; kode: string;
    meta: string; lokasi: string | null; detail: string | null; tersedia: boolean;
};
type Booking = {
    id: number; jenis: "ruangan" | "barang"; objek: string | null; tanggal: string;
    tanggal_iso: string; jam: string; jumlah: number | null; keperluan: string;
    nomor_surat: string | null; surat_pengajuan: string | null; status: string;
    status_raw: string; catatan: string | null;
    disposition: { nomor: string; tanggal: string; kode: string; penandatangan: string | null } | null;
};
type PendingSurvey = { id: number; barang: string | null; tanggal: string };
type SurveyResult = {
    id: number; booking_id: number; barang: string | null; kondisi: string; jumlah: number;
    fungsi_normal: boolean; kelengkapan_lengkap: boolean; catatan: string | null;
    ditindaklanjuti: boolean; tanggal: string;
};
type SurveyDetail = {
    id: number; barang: string | null; tanggal: string | null; kondisi: string; jumlah: number;
    fungsi_normal: boolean; kelengkapan_lengkap: boolean; catatan: string | null;
    foto: string | null; ditindaklanjuti: boolean; catatan_tu: string | null; dikirim: string | null;
};

type MahasiswaProps = PageProps<{
    section: string; title: string;
    catalog?: CatalogItem[]; filters?: { jenis?: string; status?: string };
    rooms?: Array<{ id: number; nama: string; kode: string }>;
    items?: Array<{ id: number; nama: string; kode: string }>;
    bookings?: Booking[]; booking?: Booking;
    logs?: Array<{ status: string; catatan: string | null; waktu: string | null }>;
    pendingSurveys?: PendingSurvey[]; surveyResults?: SurveyResult[];
    prefill?: { tanggal?: string; jenis?: string; room_id?: number | null; item_id?: number | null };
    bookingBlocked?: boolean; blockReason?: string | null;
    survey?: SurveyDetail;
}>;

function StatusBadge({ status }: { status: string }) {
    const value = status.toLowerCase();
    const cls = value.includes("setuju") || value.includes("selesai")
        ? "bg-emerald-50 text-emerald-700"
        : value.includes("tolak") || value.includes("dibatal")
            ? "bg-red-50 text-red-700"
            : value.includes("perbaikan")
                ? "bg-orange-50 text-orange-700"
                : value.includes("survei")
                    ? "bg-violet-50 text-violet-700"
                    : "bg-amber-50 text-amber-700";
    return <span className={`rounded-full px-2.5 py-1 text-[10px] font-semibold ${cls}`}>{status}</span>;
}

function PageTitle({ title }: { title: string }) {
    return <div className="mb-5"><h1 className="text-xl font-bold text-slate-900">{title}</h1></div>;
}

function CatalogSection({ props }: { props: MahasiswaProps }) {
    const [jenis, setJenis] = useState(props.filters?.jenis ?? "semua");
    const [search, setSearch] = useState("");
    const filtered = useMemo(() => (props.catalog ?? []).filter((item) => {
        const matchJenis = jenis === "semua" || item.jenis === jenis;
        const query = search.toLowerCase();
        return matchJenis && (!query || item.nama.toLowerCase().includes(query) || item.kode.toLowerCase().includes(query));
    }), [props.catalog, jenis, search]);

    const selectFilter = (value: string) => {
        setJenis(value);
        router.visit("/katalog" + (value === "semua" ? "" : `?jenis=${value}`), { preserveState: true });
    };

    return (
        <div>
            <PageTitle title={props.title} />
            <div className="mb-5 flex flex-wrap items-center gap-2">
                {["semua", "ruangan", "barang"].map((value) => (
                    <button key={value} type="button" onClick={() => selectFilter(value)}
                        className={`rounded-md px-4 py-2 text-xs font-semibold capitalize ${jenis === value ? "bg-slate-900 text-white" : "border border-slate-200 bg-white text-slate-600"}`}>
                        {value === "semua" ? "Semua" : value}
                    </button>
                ))}
                <div className="relative ml-auto min-w-56 flex-1 md:max-w-xs">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari ruangan atau barang"
                        className="w-full rounded-md border-slate-200 pl-9 text-xs" />
                </div>
            </div>
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                {filtered.map((item) => (
                    <article key={`${item.jenis}-${item.id}`} className="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                        <div className="flex h-28 items-center justify-center bg-slate-100">
                            {item.jenis === "ruangan" ? <Building2 className="h-12 w-12 text-slate-400" /> : <Package className="h-12 w-12 text-slate-400" />}
                        </div>
                        <div className="p-4">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <h2 className="text-sm font-bold text-slate-900">{item.nama}</h2>
                                    <p className="mt-1 text-[10px] text-slate-400">{item.kode}</p>
                                </div>
                                <span className={`rounded-full px-2 py-1 text-[9px] font-semibold ${item.tersedia ? "bg-emerald-50 text-emerald-700" : "bg-red-50 text-red-700"}`}>
                                    {item.tersedia ? "Tersedia" : "Tidak tersedia"}
                                </span>
                            </div>
                            <div className="mt-3 space-y-1 text-[10px] text-slate-500">
                                <div>{item.meta}</div>
                                {item.lokasi && <div>{item.lokasi}</div>}
                                {item.detail && <div className="truncate">{item.detail}</div>}
                            </div>
                            {item.tersedia && <Link href={`/peminjaman/create?jenis=${item.jenis}&${item.jenis === "ruangan" ? "room_id" : "item_id"}=${item.id}`}
                                className="mt-4 flex w-full items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white">
                                Ajukan peminjaman
                            </Link>}
                        </div>
                    </article>
                ))}
            </div>
            {filtered.length === 0 && <div className="rounded-lg border border-dashed border-slate-200 py-16 text-center text-xs text-slate-400">Tidak ada data katalog.</div>}
        </div>
    );
}

function CreateSection({ props }: { props: MahasiswaProps }) {
    const { auth } = props;
    const prefillJenis = props.prefill?.jenis === "barang" ? "barang" : "ruangan";
    const [jenis, setJenis] = useState<"ruangan" | "barang">(prefillJenis);
    const [selected, setSelected] = useState(
        prefillJenis === "barang"
            ? String(props.prefill?.item_id ?? "")
            : String(props.prefill?.room_id ?? "")
    );
    const { data, setData, post, processing, errors } = useForm<{
        jenis: "ruangan" | "barang";
        room_id: string;
        item_id: string;
        jumlah: string;
        tanggal: string;
        jam_mulai: string;
        jam_selesai: string;
        keperluan: string;
        nomor_surat_pengajuan: string;
        surat_pengajuan: File | null;
    }>({
        jenis: prefillJenis,
        room_id: props.prefill?.room_id ? String(props.prefill.room_id) : "",
        item_id: props.prefill?.item_id ? String(props.prefill.item_id) : "",
        jumlah: "1",
        tanggal: props.prefill?.tanggal ?? "",
        jam_mulai: "",
        jam_selesai: "",
        keperluan: "",
        nomor_surat_pengajuan: "",
        surat_pengajuan: null as File | null,
    });
    const options = jenis === "ruangan" ? props.rooms ?? [] : props.items ?? [];
    const blocked = props.bookingBlocked === true;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        if (blocked) return;
        post("/peminjaman");
    };

    return (
        <div>
            <PageTitle title={props.title} />
            {props.blockReason && (
                <div className="mb-4 rounded-lg border border-violet-200 bg-violet-50 px-4 py-3 text-xs text-violet-800">
                    {props.blockReason}
                </div>
            )}
            <form onSubmit={submit} className="mx-auto max-w-[920px] rounded-lg border border-slate-200 bg-white p-7 shadow-sm">
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Nama peminjam</label>
                        <input value={auth.user.name} readOnly className="mt-1 w-full rounded-md border-slate-200 bg-slate-50 text-xs" />
                    </div>
                    <div>
                        <label className="text-xs font-semibold text-slate-600">NIM</label>
                        <input value={auth.user.nim ?? ""} readOnly className="mt-1 w-full rounded-md border-slate-200 bg-slate-50 text-xs" />
                    </div>
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Jenis peminjaman</label>
                        <select value={jenis} onChange={(e) => {
                            const value = e.target.value as "ruangan" | "barang";
                            setJenis(value);
                            setSelected("");
                            setData("jenis", value);
                        }} className="mt-1 w-full rounded-md border-slate-200 text-xs">
                            <option value="ruangan">Ruangan</option><option value="barang">Barang</option>
                        </select>
                    </div>
                    <div>
                        <label className="text-xs font-semibold text-slate-600">{jenis === "ruangan" ? "Ruangan" : "Barang"}</label>
                        <select value={selected} onChange={(e) => {
                            setSelected(e.target.value);
                            setData(jenis === "ruangan" ? "room_id" : "item_id", e.target.value);
                        }} className="mt-1 w-full rounded-md border-slate-200 text-xs">
                            <option value="">Pilih {jenis}</option>
                            {options.map((option) => <option key={option.id} value={option.id}>{option.nama}</option>)}
                        </select>
                        {errors[jenis === "ruangan" ? "room_id" : "item_id"] && <p className="mt-1 text-[10px] text-red-600">{errors[jenis === "ruangan" ? "room_id" : "item_id"]}</p>}
                    </div>
                    {jenis === "barang" && (
                        <div>
                            <label className="text-xs font-semibold text-slate-600">Jumlah unit</label>
                            <input type="number" min="1" value={data.jumlah} onChange={(e) => setData("jumlah", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                            {errors.jumlah && <p className="mt-1 text-[10px] text-red-600">{errors.jumlah}</p>}
                        </div>
                    )}
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Tanggal</label>
                        <input type="date" min={new Date().toISOString().slice(0, 10)} value={data.tanggal} onChange={(e) => setData("tanggal", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                        {errors.tanggal && <p className="mt-1 text-[10px] text-red-600">{errors.tanggal}</p>}
                    </div>
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Jam mulai</label>
                        <input type="time" value={data.jam_mulai} onChange={(e) => setData("jam_mulai", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                    </div>
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Jam selesai</label>
                        <input type="time" value={data.jam_selesai} onChange={(e) => setData("jam_selesai", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                        {errors.jam_selesai && <p className="mt-1 text-[10px] text-red-600">{errors.jam_selesai}</p>}
                    </div>
                    <div className="md:col-span-2">
                        <label className="text-xs font-semibold text-slate-600">Keperluan</label>
                        <textarea rows={4} value={data.keperluan} onChange={(e) => setData("keperluan", e.target.value)} placeholder="Tuliskan keperluan peminjaman" className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                        {errors.keperluan && <p className="mt-1 text-[10px] text-red-600">{errors.keperluan}</p>}
                    </div>
                    <div className="md:col-span-2">
                        <label className="text-xs font-semibold text-slate-600">Surat pengajuan</label>
                        <input type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={(e) => setData("surat_pengajuan", e.target.files?.[0] ?? null)} className="mt-1 block w-full text-xs" />
                        {errors.surat_pengajuan && <p className="mt-1 text-[10px] text-red-600">{errors.surat_pengajuan}</p>}
                        <div className="mt-2 flex items-center gap-3 rounded-md border border-dashed border-slate-300 px-4 py-3">
                            <Upload className="h-5 w-5 text-slate-400" />
                            <div className="text-[10px] text-slate-500"><strong className="text-slate-700">Unggah dokumen</strong><br />PDF, JPG, atau PNG, maksimal 2 MB</div>
                        </div>
                    </div>
                </div>
                <div className="mt-5 flex justify-end gap-2">
                    <Link href="/katalog" className="rounded-md border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</Link>
                    <button type="submit" disabled={processing || blocked} className="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Kirim pengajuan</button>
                </div>
            </form>
        </div>
    );
}

function BookingsSection({ props }: { props: MahasiswaProps }) {
    const [status, setStatus] = useState(props.filters?.status ?? "");
    const filter = () => router.get("/peminjaman", { status }, { preserveState: true });

    return (
        <div>
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <PageTitle title={props.title} />
                <Link href="/peminjaman/create" className="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Ajukan peminjaman</Link>
            </div>
            <div className="mb-4 flex gap-2 rounded-lg border border-slate-200 bg-white p-3">
                <select value={status} onChange={(e) => setStatus(e.target.value)} className="rounded-md border-slate-200 text-xs">
                    <option value="">Semua status</option><option value="menunggu">Menunggu</option>
                    <option value="disetujui">Disetujui</option><option value="perlu_perbaikan">Perlu perbaikan</option>
                    <option value="menunggu_survei">Menunggu survei</option><option value="selesai">Selesai</option>
                </select>
                <button type="button" onClick={filter} className="rounded-md border border-slate-200 px-3 py-2 text-xs font-semibold">Terapkan</button>
            </div>
            <section className="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                <div className="hidden grid-cols-[1.2fr_1fr_150px_120px] gap-3 border-b bg-slate-50 px-4 py-3 text-[10px] font-semibold text-slate-500 md:grid">
                    <span>Objek</span><span>Jadwal</span><span>Status</span><span></span>
                </div>
                {(props.bookings ?? []).map((booking) => (
                    <div key={booking.id} className="grid grid-cols-1 items-center gap-3 border-b px-4 py-3 last:border-0 md:grid-cols-[1.2fr_1fr_150px_120px]">
                        <div><div className="text-xs font-semibold">{booking.objek}</div><div className="mt-1 text-[10px] capitalize text-slate-400">{booking.jenis}{booking.jumlah ? ` · ${booking.jumlah} unit` : ""}</div></div>
                        <div className="text-xs text-slate-600">{booking.tanggal}<div className="mt-1 text-[10px] text-slate-400">{booking.jam}</div></div>
                        <StatusBadge status={booking.status} />
                        <div className="flex flex-wrap justify-end gap-2">
                            {booking.status_raw === "menunggu" && (
                                <button type="button" onClick={() => {
                                    if (confirm("Batalkan pengajuan ini?")) router.post(`/peminjaman/${booking.id}/batalkan`);
                                }} className="rounded-md border border-red-200 px-2 py-1.5 text-[10px] font-semibold text-red-700">Batalkan</button>
                            )}
                            {booking.status_raw === "perlu_perbaikan" && (
                                <Link href={`/peminjaman/${booking.id}/perbaiki`} className="rounded-md border border-orange-200 px-2 py-1.5 text-[10px] font-semibold text-orange-700">Unggah ulang</Link>
                            )}
                            {booking.status_raw === "disetujui" && (
                                <a href={`/berkas/surat-disposisi/${booking.id}`} className="rounded-md border border-emerald-200 px-2 py-1.5 text-[10px] font-semibold text-emerald-700">Unduh disposisi</a>
                            )}
                            {booking.status_raw === "menunggu_survei" && (
                                <Link href={`/survei/${booking.id}/isi`} className="rounded-md border border-violet-200 px-2 py-1.5 text-[10px] font-semibold text-violet-700">Isi survei</Link>
                            )}
                            <Link href={`/peminjaman/${booking.id}`} className="flex items-center gap-1 text-xs font-semibold text-slate-700">Detail <ChevronRight className="h-3 w-3" /></Link>
                        </div>
                    </div>
                ))}
                {(props.bookings ?? []).length === 0 && <div className="py-12 text-center text-xs text-slate-400">Belum ada peminjaman.</div>}
            </section>
        </div>
    );
}

function BookingDetail({ props }: { props: MahasiswaProps }) {
    const booking = props.booking!;
    return (
        <div>
            <div className="mb-5 flex items-center justify-between"><PageTitle title={props.title} /><Link href="/peminjaman" className="text-xs font-semibold text-slate-600">← Kembali</Link></div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_300px]">
                <section className="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex items-start justify-between"><div><h2 className="font-bold text-slate-900">{booking.objek}</h2><p className="mt-1 text-[10px] capitalize text-slate-400">{booking.jenis}</p></div><StatusBadge status={booking.status} /></div>
                    <dl className="mt-5 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div><dt className="text-slate-400">Tanggal</dt><dd className="mt-1 font-semibold">{booking.tanggal}</dd></div>
                        <div><dt className="text-slate-400">Jam</dt><dd className="mt-1 font-semibold">{booking.jam}</dd></div>
                        {booking.jumlah && <div><dt className="text-slate-400">Jumlah</dt><dd className="mt-1 font-semibold">{booking.jumlah} unit</dd></div>}
                        <div><dt className="text-slate-400">Nomor surat pengajuan</dt><dd className="mt-1 font-semibold">{booking.nomor_surat ?? "-"}</dd></div>
                    </dl>
                    <div className="mt-5"><div className="text-xs text-slate-400">Keperluan</div><p className="mt-1 text-xs text-slate-700">{booking.keperluan}</p></div>
                    {booking.status_raw === "perlu_perbaikan" && (
                        <div className="mt-5 rounded-md border border-orange-200 bg-orange-50 p-4">
                            <div className="text-xs font-bold text-orange-800">Pengajuan perlu diperbaiki</div>
                            <p className="mt-1 text-[10px] text-orange-700">{booking.catatan ?? "Unggah surat pengajuan yang telah diperbaiki."}</p>
                            <Link href={`/peminjaman/${booking.id}/perbaiki`} className="mt-3 inline-block rounded-md border border-orange-300 bg-white px-3 py-2 text-[10px] font-semibold text-orange-800">Unggah surat baru</Link>
                        </div>
                    )}
                    {booking.disposition && (
                        <div className="mt-5 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-xs">
                            <div className="font-bold text-emerald-800">Surat disposisi tersedia</div>
                            <div className="mt-2 text-emerald-700">Nomor: {booking.disposition.nomor}</div>
                            <div className="mt-1 text-emerald-700">Tanggal: {booking.disposition.tanggal}</div>
                            <div className="mt-1 text-emerald-700">Penandatangan: {booking.disposition.penandatangan}</div>
                            <a href={`/berkas/surat-disposisi/${booking.id}`} className="mt-3 inline-block rounded-md bg-emerald-700 px-3 py-2 text-[10px] font-semibold text-white">Unduh surat disposisi</a>
                        </div>
                    )}
                    {booking.surat_pengajuan && (
                        <a href={`/berkas/surat-pengajuan/${booking.id}`} className="mt-4 inline-block rounded-md border border-slate-200 px-3 py-2 text-[10px] font-semibold text-slate-700">
                            Buka surat pengajuan
                        </a>
                    )}
                </section>
                <aside className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <h3 className="text-sm font-bold">Riwayat status</h3>
                    <div className="mt-4 space-y-4">
                        {(props.logs ?? []).map((log, index) => (
                            <div key={index} className="border-l-2 border-slate-200 pl-3">
                                <div className="text-xs font-semibold">{log.status}</div>
                                <div className="mt-1 text-[10px] text-slate-400">{log.waktu}</div>
                                {log.catatan && <div className="mt-1 text-[10px] text-slate-600">{log.catatan}</div>}
                            </div>
                        ))}
                        {(props.logs ?? []).length === 0 && <div className="text-xs text-slate-400">Belum ada riwayat.</div>}
                    </div>
                </aside>
            </div>
        </div>
    );
}

function RepairSection({ props }: { props: MahasiswaProps }) {
    const booking = props.booking!;
    const { setData, post, processing, errors } = useForm<{ surat_pengajuan: File | null }>({ surat_pengajuan: null });
    return (
        <div>
            <div className="mb-5 flex items-center justify-between"><PageTitle title={props.title} /><Link href="/peminjaman" className="text-xs font-semibold text-slate-600">← Kembali</Link></div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_300px]">
                <section className="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="rounded-md border border-orange-200 bg-orange-50 p-4 text-xs text-orange-800">
                        <strong>Catatan TU:</strong> {booking.catatan ?? "Silakan perbaiki surat pengajuan."}
                    </div>
                    <dl className="mt-5 grid grid-cols-2 gap-4 text-xs">
                        <div><dt className="text-slate-400">Objek</dt><dd className="mt-1 font-semibold">{booking.objek}</dd></div>
                        <div><dt className="text-slate-400">Tanggal</dt><dd className="mt-1 font-semibold">{booking.tanggal}</dd></div>
                        <div><dt className="text-slate-400">Jam</dt><dd className="mt-1 font-semibold">{booking.jam}</dd></div>
                        {booking.jumlah && <div><dt className="text-slate-400">Jumlah</dt><dd className="mt-1 font-semibold">{booking.jumlah} unit</dd></div>}
                    </dl>
                    <div className="mt-5 text-xs"><span className="text-slate-400">Keperluan:</span> <span>{booking.keperluan}</span></div>
                    {booking.surat_pengajuan && <a href={`/berkas/surat-pengajuan/${booking.id}`} className="mt-4 inline-block rounded-md border px-3 py-2 text-[10px] font-semibold">Lihat surat sebelumnya</a>}
                </section>
                <aside className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <h3 className="text-sm font-bold">Unggah surat baru</h3>
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={(e) => setData("surat_pengajuan", e.target.files?.[0] ?? null)} className="mt-3 block w-full text-xs" />
                    {errors.surat_pengajuan && <p className="mt-2 text-[10px] text-red-600">{errors.surat_pengajuan}</p>}
                    <button type="button" disabled={processing} onClick={() => post(`/peminjaman/${booking.id}/perbaiki`)} className="mt-4 w-full rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">
                        Kirim ulang pengajuan
                    </button>
                </aside>
            </div>
        </div>
    );
}

function SurveyFormSection({ props }: { props: MahasiswaProps }) {
    const booking = props.booking!;
    const [kondisi, setKondisi] = useState("baik");
    const { data, setData, post, processing, errors } = useForm<{
        kondisi_setelah: string;
        jumlah_bermasalah: string;
        fungsi_normal: boolean;
        kelengkapan_lengkap: boolean;
        catatan: string;
        foto: File | null;
    }>({
        kondisi_setelah: "baik",
        jumlah_bermasalah: "0",
        fungsi_normal: true,
        kelengkapan_lengkap: true,
        catatan: "",
        foto: null as File | null,
    });
    return (
        <div>
            <div className="mb-5 flex items-center justify-between"><PageTitle title={props.title} /><Link href="/survei" className="text-xs font-semibold text-slate-600">← Kembali</Link></div>
            <div className="mx-auto max-w-[920px] rounded-lg border border-slate-200 bg-white p-7 shadow-sm">
                <h2 className="text-sm font-bold">{booking.objek}</h2>
                <p className="mt-1 text-[10px] text-slate-400">{booking.tanggal} · {booking.jam}</p>
                <form onSubmit={(event) => { event.preventDefault(); post(`/survei/${booking.id}/isi`); }} className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label className="text-xs font-semibold text-slate-600">Kondisi barang</label>
                        <select value={kondisi} onChange={(e) => { setKondisi(e.target.value); setData("kondisi_setelah", e.target.value); if (e.target.value === "baik") setData("jumlah_bermasalah", "0"); }} className="mt-1 w-full rounded-md border-slate-200 text-xs">
                            <option value="baik">Baik</option><option value="rusak_ringan">Rusak ringan</option><option value="rusak_berat">Rusak berat</option><option value="hilang">Hilang</option>
                        </select>
                    </div>
                    {kondisi !== "baik" && (
                        <div>
                            <label className="text-xs font-semibold text-slate-600">Jumlah unit bermasalah</label>
                            <input type="number" min="1" max={booking.jumlah ?? 1} value={data.jumlah_bermasalah} onChange={(e) => setData("jumlah_bermasalah", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                        </div>
                    )}
                    <label className="flex items-center gap-2 text-xs"><input type="checkbox" checked={data.fungsi_normal} onChange={(e) => setData("fungsi_normal", e.target.checked)} /> Fungsi normal</label>
                    <label className="flex items-center gap-2 text-xs"><input type="checkbox" checked={data.kelengkapan_lengkap} onChange={(e) => setData("kelengkapan_lengkap", e.target.checked)} /> Kelengkapan lengkap</label>
                    <div className="md:col-span-2"><label className="text-xs font-semibold text-slate-600">Catatan</label><textarea rows={4} value={data.catatan} onChange={(e) => setData("catatan", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" /></div>
                    {kondisi !== "baik" && (
                        <div className="md:col-span-2"><label className="text-xs font-semibold text-slate-600">Foto bukti</label><input type="file" accept=".jpg,.jpeg,.png" onChange={(e) => setData("foto", e.target.files?.[0] ?? null)} className="mt-1 block w-full text-xs" />{errors.foto && <p className="mt-1 text-[10px] text-red-600">{errors.foto}</p>}</div>
                    )}
                    {errors.jumlah_bermasalah && <p className="text-[10px] text-red-600 md:col-span-2">{errors.jumlah_bermasalah}</p>}
                    <div className="flex justify-end md:col-span-2"><button type="submit" disabled={processing} className="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Kirim survei</button></div>
                </form>
            </div>
        </div>
    );
}

function SurveyResultSection({ props }: { props: MahasiswaProps }) {
    const survey = props.survey!;
    return (
        <div>
            <div className="mb-5 flex items-center justify-between"><PageTitle title={props.title} /><Link href="/survei" className="text-xs font-semibold text-slate-600">← Kembali</Link></div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_300px]">
                <section className="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 className="font-bold">{survey.barang}</h2>
                    <dl className="mt-4 grid grid-cols-2 gap-4 text-xs"><div><dt className="text-slate-400">Tanggal pinjam</dt><dd className="mt-1 font-semibold">{survey.tanggal}</dd></div><div><dt className="text-slate-400">Kondisi</dt><dd className="mt-1 font-semibold">{survey.kondisi}</dd></div><div><dt className="text-slate-400">Unit bermasalah</dt><dd className="mt-1 font-semibold">{survey.jumlah}</dd></div><div><dt className="text-slate-400">Waktu kirim</dt><dd className="mt-1 font-semibold">{survey.dikirim}</dd></div></dl>
                    {survey.catatan && <p className="mt-4 text-xs"><span className="text-slate-400">Catatan:</span> {survey.catatan}</p>}
                    {survey.foto && <a href={survey.foto} className="mt-4 inline-block rounded-md border px-3 py-2 text-[10px] font-semibold">Lihat foto bukti</a>}
                </section>
                <aside className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><h3 className="text-sm font-bold">Tanggapan TU</h3>{survey.ditindaklanjuti ? <p className="mt-3 text-xs text-slate-600">{survey.catatan_tu ?? "Survei sudah dicek oleh TU."}</p> : <p className="mt-3 text-xs text-violet-700">Belum dicek oleh TU, tidak perlu melakukan apa pun.</p>}</aside>
            </div>
        </div>
    );
}

function SurveysSection({ props }: { props: MahasiswaProps }) {
    const [tab, setTab] = useState<"perlu" | "hasil">("perlu");
    const [selected, setSelected] = useState<number | null>((props.pendingSurveys ?? [])[0]?.id ?? null);
    return (
        <div>
            <PageTitle title={props.title} />
            <div className="mb-5 flex gap-2">
                <button type="button" onClick={() => setTab("perlu")} className={`rounded-md px-4 py-2 text-xs font-semibold ${tab === "perlu" ? "bg-slate-900 text-white" : "border border-slate-200 bg-white"}`}>Perlu diisi</button>
                <button type="button" onClick={() => setTab("hasil")} className={`rounded-md px-4 py-2 text-xs font-semibold ${tab === "hasil" ? "bg-slate-900 text-white" : "border border-slate-200 bg-white"}`}>Hasil survei</button>
            </div>
            {tab === "perlu" ? (
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-[260px_1fr]">
                    <aside className="space-y-2">
                        {(props.pendingSurveys ?? []).map((survey) => (
                            <button key={survey.id} type="button" onClick={() => setSelected(survey.id)}
                                className={`w-full rounded-lg border p-3 text-left ${selected === survey.id ? "border-slate-900 bg-slate-50" : "border-slate-200 bg-white"}`}>
                                <div className="text-xs font-semibold">{survey.barang}</div><div className="mt-1 text-[10px] text-slate-400">{survey.tanggal}</div>
                                <Link href={`/survei/${survey.id}/isi`} className="mt-3 inline-block rounded-md bg-slate-900 px-3 py-1.5 text-[10px] font-semibold text-white">Isi survei</Link>
                            </button>
                        ))}
                        {(props.pendingSurveys ?? []).length === 0 && <div className="rounded-lg border border-slate-200 bg-white py-8 text-center text-xs text-slate-400">Tidak ada survei yang perlu diisi.</div>}
                    </aside>
                    {(props.pendingSurveys ?? []).length > 0 && (
                        <section className="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 className="font-bold">Form survei kondisi</h2>
                            <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div><label className="text-xs font-semibold text-slate-600">Kondisi barang</label><select className="mt-1 w-full rounded-md border-slate-200 text-xs"><option value="baik">Baik</option><option value="rusak_ringan">Rusak ringan</option><option value="rusak_berat">Rusak berat</option><option value="hilang">Hilang</option></select></div>
                                <div><label className="text-xs font-semibold text-slate-600">Jumlah unit bermasalah</label><input type="number" min="0" defaultValue="0" className="mt-1 w-full rounded-md border-slate-200 text-xs" /></div>
                                <label className="flex items-center gap-2 text-xs"><input type="checkbox" defaultChecked className="rounded" /> Fungsi normal</label>
                                <label className="flex items-center gap-2 text-xs"><input type="checkbox" defaultChecked className="rounded" /> Kelengkapan lengkap</label>
                                <div className="md:col-span-2"><label className="text-xs font-semibold text-slate-600">Catatan</label><textarea rows={4} className="mt-1 w-full rounded-md border-slate-200 text-xs" /></div>
                                <div className="md:col-span-2"><label className="text-xs font-semibold text-slate-600">Foto bukti</label><div className="mt-1 flex items-center gap-3 rounded-md border border-dashed border-slate-300 px-4 py-4 text-[10px] text-slate-500"><Upload className="h-4 w-4" /> Unggah foto jika barang rusak atau hilang</div></div>
                            </div>
                            <div className="mt-5 flex justify-end"><button type="button" className="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Kirim survei</button></div>
                        </section>
                    )}
                </div>
            ) : (
                <section className="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                    {(props.surveyResults ?? []).map((survey) => (
                        <div key={survey.id} className="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-4 last:border-0">
                            <div><div className="text-xs font-semibold">{survey.barang}</div><div className="mt-1 text-[10px] text-slate-400">{survey.tanggal} · {survey.kondisi}</div></div>
                            <span className={`rounded-full px-2.5 py-1 text-[10px] font-semibold ${survey.ditindaklanjuti ? "bg-emerald-50 text-emerald-700" : "bg-amber-50 text-amber-700"}`}>{survey.ditindaklanjuti ? "Selesai dicek TU" : "Menunggu pemeriksaan TU"}</span>
                            <Link href={`/survei-hasil/${survey.id}`} className="text-xs font-semibold text-slate-700">Lihat</Link>
                        </div>
                    ))}
                    {(props.surveyResults ?? []).length === 0 && <div className="py-12 text-center text-xs text-slate-400">Belum ada hasil survei.</div>}
                </section>
            )}
        </div>
    );
}

export default function MahasiswaIndex() {
    const page = usePage<MahasiswaProps>();
    const props = page.props;

    let content: React.ReactNode;
    if (props.section === "catalog") content = <CatalogSection props={props} />;
    else if (props.section === "create") content = <CreateSection props={props} />;
    else if (props.section === "bookings") content = <BookingsSection props={props} />;
    else if (props.section === "booking-detail") content = <BookingDetail props={props} />;
    else if (props.section === "repair") content = <RepairSection props={props} />;
    else if (props.section === "survey-form") content = <SurveyFormSection props={props} />;
    else if (props.section === "survey-result") content = <SurveyResultSection props={props} />;
    else content = <SurveysSection props={props} />;

    return (
        <AuthenticatedLayout>
            <Head title={props.title} />
            <div className="min-h-[calc(100vh-4rem)] bg-[#eef2f7] p-5 md:p-8">
                <div className="mx-auto max-w-[1320px]">{content}</div>
            </div>
        </AuthenticatedLayout>
    );
}
