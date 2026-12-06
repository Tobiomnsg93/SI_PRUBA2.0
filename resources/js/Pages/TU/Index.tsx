import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import {
    Building2, CalendarDays, ChevronLeft, ChevronRight, ClipboardList,
    Package, Plus, Search, Tags, Trash2, Users, X,
} from "lucide-react";
import React, { FormEvent, useState } from "react";
import { PageProps } from "@/types";

type Booking = {
    id: number; nama: string | null; nim?: string | null; jenis: string; objek: string | null;
    tanggal: string; tanggal_iso?: string; mulai?: string; selesai?: string; jam?: string;
    status: string; status_raw?: string; jumlah?: number | null; keperluan?: string;
    nomor_surat?: string | null; surat_pengajuan?: string | null; catatan?: string | null;
    disposition?: { nomor: string; kode: string; penandatangan: string } | null;
    url?: string | null;
};
type Survey = { id: number; booking_id: number; nama: string; barang: string; kondisi: string; jumlah: number; catatan: string | null; ditindaklanjuti: boolean; tanggal: string };
type Room = { id: number; nama: string; kode: string; kapasitas: number; lokasi: string | null; fasilitas: string | null; aktif: boolean };
type Item = { id: number; nama: string; kode: string; kategori: string | null; stok_total: number; stok_rusak: number; kondisi: string; lokasi: string | null; aktif: boolean };
type Signer = { id: number; nama: string; jabatan: string; nip: string | null; aktif: boolean };
type UserRow = { id: number; name: string; nim: string | null; email: string; role: string; aktif: boolean };
type Disposition = { id: number; nomor: string; tanggal: string; pemohon: string; objek: string; penandatangan: string; kode: string };

type TUProps = PageProps<{
    section: string; title: string; calendarRole?: "tu" | "mahasiswa";
    bookings?: Booking[]; calendarMonth?: string; calendarLabel?: string;
    applications?: Booking[]; application?: Booking; logs?: Array<{status: string; catatan: string | null; pelaku: string | null; waktu: string | null}>;
    surveys?: Survey[]; rooms?: Room[]; items?: Item[]; signers?: Signer[]; users?: UserRow[]; dispositions?: Disposition[];
    filters?: { status: string; search: string };
    suggestedDispositionNumber?: string;
}>;

function StatusBadge({ status }: { status: string }) {
    const value = status.toLowerCase();
    const cls = value.includes("setuju") || value.includes("lengkap") ? "bg-emerald-50 text-emerald-700"
        : value.includes("tolak") || value.includes("rusak") || value.includes("hilang") ? "bg-red-50 text-red-700"
        : value.includes("perbaikan") ? "bg-orange-50 text-orange-700"
        : value.includes("survei") ? "bg-violet-50 text-violet-700"
        : "bg-amber-50 text-amber-700";
    return <span className={`rounded-full px-2.5 py-1 text-[10px] font-semibold ${cls}`}>{status}</span>;
}

function PageHeader({ title }: { title: string }) {
    return (
        <div className="mb-5">
            <h1 className="text-xl font-bold text-slate-900">{title}</h1>
        </div>
    );
}

function CalendarSection({ props }: { props: TUProps }) {
    const month = props.calendarMonth ?? new Date().toISOString().slice(0, 7);
    const [year, monthNo] = month.split("-").map(Number);
    const first = new Date(year, monthNo - 1, 1);
    const offset = (first.getDay() + 6) % 7;
    const days = new Date(year, monthNo, 0).getDate();
    const selectedDate = props.bookings?.[0]?.tanggal ?? "";
    const [selected, setSelected] = useState(selectedDate);
    const [jenis, setJenis] = useState<"semua" | "ruangan" | "barang">("semua");
    const visibleBookings = (props.bookings ?? []).filter((booking) => jenis === "semua" || booking.jenis === jenis);
    const dateBookings = visibleBookings.filter((b) => b.tanggal === selected);
    const changeMonth = (delta: number) => {
        const date = new Date(year, monthNo - 1 + delta, 1);
        router.visit(`/kalender?month=${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`);
    };

    return (
        <div>
            <div className="mb-5 flex items-center justify-between">
                <PageHeader title={props.title} />
                <div className="flex items-center gap-2">
                    <button type="button" onClick={() => changeMonth(-1)} className="rounded-md border bg-white p-2"><ChevronLeft className="h-4 w-4" /></button>
                    <span className="min-w-36 text-center text-sm font-semibold">{props.calendarLabel}</span>
                    <button type="button" onClick={() => changeMonth(1)} className="rounded-md border bg-white p-2"><ChevronRight className="h-4 w-4" /></button>
                </div>
            </div>
            <div className="mb-4 flex gap-2">
                {(["semua", "ruangan", "barang"] as const).map((value) => (
                    <button key={value} type="button" onClick={() => setJenis(value)}
                        className={`rounded-md px-4 py-2 text-xs font-semibold ${jenis === value ? "bg-slate-900 text-white" : "border border-slate-200 bg-white text-slate-600"}`}>
                        {value === "semua" ? "Semua" : value === "ruangan" ? "Ruangan" : "Barang"}
                    </button>
                ))}
            </div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_260px]">
                <section className="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                    <div className="grid grid-cols-7 border-b bg-slate-50 text-center text-[10px] font-semibold text-slate-500">
                        {["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"].map((d) => <div key={d} className="py-2">{d}</div>)}
                    </div>
                    <div className="grid grid-cols-7">
                        {Array.from({ length: offset }).map((_, i) => <div key={`blank-${i}`} className="min-h-24 border-b border-r bg-slate-50/40" />)}
                        {Array.from({ length: days }).map((_, i) => {
                            const day = i + 1;
                            const date = `${year}-${String(monthNo).padStart(2, "0")}-${String(day).padStart(2, "0")}`;
                            const dayBookings = visibleBookings.filter((b) => b.tanggal === date);
                            return (
                                <button type="button" key={date} onClick={() => setSelected(date)}
                                    className={`min-h-24 border-b border-r p-1.5 text-left transition hover:bg-slate-50 ${selected === date ? "bg-sky-50" : "bg-white"}`}>
                                    <span className={`inline-flex h-6 w-6 items-center justify-center rounded-full text-[11px] ${selected === date ? "bg-slate-900 text-white" : "text-slate-700"}`}>{day}</span>
                                    <div className="mt-1 space-y-1">
                                        {dayBookings.slice(0, 2).map((b) => (
                                            <div key={b.id} className={`truncate rounded px-1.5 py-1 text-[8px] ${b.jenis === "ruangan" ? "bg-sky-100 text-sky-800" : "bg-amber-100 text-amber-800"}`}>
                                                {b.mulai} {b.objek}
                                            </div>
                                        ))}
                                    </div>
                                </button>
                            );
                        })}
                    </div>
                </section>
                <aside className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 className="text-sm font-bold">Detail jadwal</h2>
                    <p className="mt-1 text-[10px] text-slate-400">{selected || "Pilih tanggal"}</p>
                    {props.calendarRole === "mahasiswa" && selected && (
                        <Link href={`/peminjaman/create?tanggal=${selected}`} className="mt-3 block rounded-md bg-slate-900 px-3 py-2 text-center text-[10px] font-semibold text-white">
                            Ajukan peminjaman pada tanggal ini
                        </Link>
                    )}
                    <div className="mt-4 space-y-2">
                        {dateBookings.map((b) => (
                            <div key={b.id} className="rounded-md border border-slate-100 p-3">
                                <div className="text-xs font-semibold">{b.objek}</div>
                                {props.calendarRole === "tu" && b.nama && <div className="mt-1 text-[10px] text-slate-600">{b.nama}{b.nim ? ` · ${b.nim}` : ""}</div>}
                                {props.calendarRole === "mahasiswa" && b.nama && <div className="mt-1 text-[10px] text-slate-600">{b.nama}</div>}
                                <div className="mt-1 text-[10px] text-slate-500">{b.mulai} - {b.selesai}</div>
                                <StatusBadge status={b.status} />
                                {props.calendarRole === "tu" && b.url && <Link href={b.url} className="mt-2 block text-[10px] font-semibold text-sky-700">Buka pengajuan</Link>}
                            </div>
                        ))}
                        {dateBookings.length === 0 && <div className="py-10 text-center text-xs text-slate-400">Tidak ada jadwal.</div>}
                    </div>
                </aside>
            </div>
        </div>
    );
}

function ApplicationsSection({ props }: { props: TUProps }) {
    const [status, setStatus] = useState(props.filters?.status ?? "");
    const [search, setSearch] = useState(props.filters?.search ?? "");
    const filter = () => router.get("/tu/pengajuan", { status, search }, { preserveState: true });

    return (
        <div>
            <PageHeader title={props.title} />
            <div className="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white p-3">
                <div className="relative flex-1 min-w-56">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari nama atau NIM"
                        className="w-full rounded-md border-slate-200 pl-9 text-xs" />
                </div>
                <select value={status} onChange={(e) => setStatus(e.target.value)} className="rounded-md border-slate-200 text-xs">
                    <option value="">Semua status</option>
                    <option value="menunggu">Menunggu</option><option value="perlu_perbaikan">Perlu perbaikan</option>
                    <option value="disetujui">Disetujui</option><option value="menunggu_survei">Menunggu survei</option><option value="ditolak">Ditolak</option>
                </select>
                <button type="button" onClick={filter} className="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Terapkan</button>
            </div>
            <section className="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                <div className="hidden grid-cols-[55px_1.4fr_1fr_130px_110px] gap-3 border-b bg-slate-50 px-4 py-3 text-[10px] font-semibold text-slate-500 md:grid">
                    <span>No.</span><span>Pemohon</span><span>Objek / jadwal</span><span>Status</span><span></span>
                </div>
                {(props.applications ?? []).map((b) => (
                    <div key={b.id} className="grid grid-cols-1 items-center gap-3 border-b px-4 py-3 last:border-0 md:grid-cols-[55px_1.4fr_1fr_130px_110px]">
                        <span className="text-xs text-slate-400">#{b.id}</span>
                        <div><div className="text-xs font-semibold">{b.nama}</div><div className="text-[10px] text-slate-400">{b.nim}</div></div>
                        <div><div className="text-xs">{b.objek}</div><div className="text-[10px] text-slate-400">{b.tanggal} · {b.jam}</div></div>
                        <StatusBadge status={b.status} />
                        <Link href={b.status_raw === "menunggu" ? `/tu/pengajuan/${b.id}` : `/tu/pengajuan/${b.id}`}
                            className="rounded-md bg-slate-800 px-3 py-2 text-center text-[10px] font-semibold text-white">
                            {b.status_raw === "menunggu" ? "Periksa" : "Lihat"}
                        </Link>
                    </div>
                ))}
                {(props.applications ?? []).length === 0 && <div className="py-12 text-center text-xs text-slate-400">Tidak ada pengajuan.</div>}
            </section>
        </div>
    );
}

function ApplicationDetail({ props }: { props: TUProps }) {
    const b = props.application!;
    const { data, setData, processing } = useForm({
        action: "disetujui",
        catatan: b.catatan ?? "",
    });
    const submit = (action: "perbaikan" | "ditolak") => {
        router.post(`/tu/pengajuan/${b.id}/aksi`, {
            action,
            catatan: data.catatan,
        });
    };
    return (
        <div>
            <div className="mb-5 flex items-center justify-between">
                <PageHeader title={props.title} />
                <Link href="/tu/pengajuan" className="text-xs font-semibold text-slate-600">← Kembali</Link>
            </div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_300px]">
                <section className="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex items-start justify-between">
                        <div><h2 className="font-bold">{b.nama}</h2><p className="text-xs text-slate-400">{b.nim}</p></div>
                        <StatusBadge status={b.status} />
                    </div>
                    <dl className="mt-5 grid grid-cols-2 gap-4 text-xs">
                        <div><dt className="text-slate-400">Objek</dt><dd className="mt-1 font-semibold">{b.objek}</dd></div>
                        <div><dt className="text-slate-400">Jenis</dt><dd className="mt-1 font-semibold capitalize">{b.jenis}</dd></div>
                        <div><dt className="text-slate-400">Tanggal</dt><dd className="mt-1 font-semibold">{b.tanggal}</dd></div>
                        <div><dt className="text-slate-400">Jam</dt><dd className="mt-1 font-semibold">{b.jam}</dd></div>
                        {b.jumlah && <div><dt className="text-slate-400">Jumlah</dt><dd className="mt-1 font-semibold">{b.jumlah}</dd></div>}
                        <div><dt className="text-slate-400">Nomor surat</dt><dd className="mt-1 font-semibold">{b.nomor_surat}</dd></div>
                    </dl>
                    <div className="mt-5"><div className="text-xs text-slate-400">Keperluan</div><p className="mt-1 text-xs">{b.keperluan}</p></div>
                    {b.surat_pengajuan && <a href={`/tu/pengajuan/${b.id}/surat`} target="_blank" rel="noreferrer" className="mt-5 inline-block rounded-md border px-3 py-2 text-xs font-semibold">Lihat surat pengajuan</a>}
                    {b.disposition && (
                        <div className="mt-5 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-xs">
                            <strong>Surat disposisi:</strong> {b.disposition.nomor}<br/>Kode verifikasi: {b.disposition.kode}<br/>Penandatangan: {b.disposition.penandatangan}
                            <a href={`/tu/pengajuan/${b.id}/disposisi`} className="mt-3 block rounded-md bg-emerald-700 px-3 py-2 text-center text-[10px] font-semibold text-white">Unduh PDF disposisi</a>
                        </div>
                    )}
                </section>
                <aside className="space-y-4">
                    <section className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-bold">Tindakan TU</h3>
                        <label className="mt-3 block text-[10px] font-semibold text-slate-500">Catatan</label>
                        <textarea value={data.catatan} onChange={(e) => setData("catatan", e.target.value)} rows={4} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                        {b.status_raw === "menunggu" && (
                            <>
                                <div className="mt-3 grid grid-cols-2 gap-2">
                                    <button disabled={processing} type="button" onClick={() => submit("perbaikan")} className="rounded-md bg-orange-600 px-3 py-2 text-xs font-semibold text-white">Perbaiki</button>
                                    <button disabled={processing} type="button" onClick={() => submit("ditolak")} className="rounded-md bg-red-600 px-3 py-2 text-xs font-semibold text-white">Tolak</button>
                                </div>
                                <Link href={`/tu/pengajuan/${b.id}/terbitkan`} className="mt-2 block rounded-md bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white">
                                    Setujui & terbitkan disposisi
                                </Link>
                            </>
                        )}
                    </section>
                    <section className="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-bold">Riwayat</h3>
                        <div className="mt-3 space-y-3">
                            {(props.logs ?? []).map((log, i) => (
                                <div key={i} className="border-l-2 border-slate-200 pl-3"><div className="text-xs font-semibold">{log.status}</div><div className="text-[10px] text-slate-400">{log.waktu} · {log.pelaku}</div>{log.catatan && <div className="mt-1 text-[10px]">{log.catatan}</div>}</div>
                            ))}
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    );
}

function PublicationSection({ props }: { props: TUProps }) {
    const booking = props.application!;
    const { data, setData, post, processing, errors } = useForm({
        nomor_surat: props.suggestedDispositionNumber ?? "",
        tanggal_surat: new Date().toISOString().slice(0, 10),
        signer_id: "",
        catatan: "",
    });

    return (
        <div>
            <div className="mb-5 flex items-center justify-between">
                <PageHeader title={props.title} />
                <Link href={`/tu/pengajuan/${booking.id}`} className="text-xs font-semibold text-slate-600">← Kembali</Link>
            </div>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_380px]">
                <div className="space-y-4">
                    <section className="rounded-lg border border-slate-200 bg-slate-50 p-5">
                        <h2 className="text-sm font-bold text-slate-700">Data dari formulir</h2>
                        <dl className="mt-4 grid grid-cols-2 gap-4 text-xs">
                            <div><dt className="text-slate-400">Nama</dt><dd className="mt-1 font-semibold">{booking.nama}</dd></div>
                            <div><dt className="text-slate-400">NIM</dt><dd className="mt-1 font-semibold">{booking.nim}</dd></div>
                            <div><dt className="text-slate-400">Objek</dt><dd className="mt-1 font-semibold">{booking.objek}</dd></div>
                            <div><dt className="text-slate-400">Jenis</dt><dd className="mt-1 font-semibold capitalize">{booking.jenis}</dd></div>
                            <div><dt className="text-slate-400">Tanggal</dt><dd className="mt-1 font-semibold">{booking.tanggal}</dd></div>
                            <div><dt className="text-slate-400">Waktu</dt><dd className="mt-1 font-semibold">{booking.jam} WITA</dd></div>
                        </dl>
                        <div className="mt-4 text-xs"><span className="text-slate-400">Keperluan:</span> {booking.keperluan}</div>
                    </section>
                    <form onSubmit={(event) => { event.preventDefault(); post(`/tu/pengajuan/${booking.id}/terbitkan`); }} className="rounded-lg border border-slate-200 bg-white p-5">
                        <h2 className="text-sm font-bold">Diisi oleh TU</h2>
                        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label className="text-xs font-semibold text-slate-600">Nomor surat</label>
                                <input value={data.nomor_surat} onChange={(e) => setData("nomor_surat", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                                {errors.nomor_surat && <p className="mt-1 text-[10px] text-red-600">{errors.nomor_surat}</p>}
                            </div>
                            <div>
                                <label className="text-xs font-semibold text-slate-600">Tanggal surat</label>
                                <input type="date" value={data.tanggal_surat} onChange={(e) => setData("tanggal_surat", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                            </div>
                            <div className="md:col-span-2">
                                <label className="text-xs font-semibold text-slate-600">Penandatangan</label>
                                <select value={data.signer_id} onChange={(e) => setData("signer_id", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs">
                                    <option value="">Pilih penandatangan</option>
                                    {(props.signers ?? []).map((signer) => <option key={signer.id} value={signer.id}>{signer.nama} - {signer.jabatan}</option>)}
                                </select>
                                {errors.signer_id && <p className="mt-1 text-[10px] text-red-600">{errors.signer_id}</p>}
                            </div>
                            <div className="md:col-span-2">
                                <label className="text-xs font-semibold text-slate-600">Catatan</label>
                                <textarea rows={3} value={data.catatan} onChange={(e) => setData("catatan", e.target.value)} className="mt-1 w-full rounded-md border-slate-200 text-xs" />
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end">
                            <button type="submit" disabled={processing} className="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Setujui & terbitkan</button>
                        </div>
                    </form>
                </div>
                <aside className="rounded-lg border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-bold">Pratinjau surat</h2>
                    <div className="mt-4 rounded-md border bg-slate-50 p-4 text-xs text-slate-700">
                        <div className="text-center font-bold">SURAT DISPOSISI PEMINJAMAN</div>
                        <div className="mt-2 text-center text-[10px]">{data.nomor_surat || "-"}</div>
                        <div className="mt-5">Nama: {booking.nama}</div>
                        <div>NIM: {booking.nim}</div>
                        <div>Objek: {booking.objek}</div>
                        <div>Tanggal: {booking.tanggal}</div>
                        <div>Waktu: {booking.jam} WITA</div>
                        {data.catatan && <div className="mt-3">Catatan: {data.catatan}</div>}
                    </div>
                </aside>
            </div>
        </div>
    );
}

function SimpleTable({ headers, rows }: { headers: string[]; rows: React.ReactNode[] }) {
    return <div className="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table className="w-full text-left text-xs"><thead className="border-b bg-slate-50 text-[10px] uppercase text-slate-500"><tr>{headers.map((h) => <th key={h} className="px-4 py-3">{h}</th>)}</tr></thead><tbody>{rows}</tbody></table>
    </div>;
}

function SurveysSection({ props }: { props: TUProps }) {
    const [catatan, setCatatan] = useState<Record<number, string>>({});
    return (
        <div><PageHeader title={props.title} />
            <SimpleTable headers={["Tanggal", "Mahasiswa", "Barang", "Kondisi", "Jumlah", "Status", "Tindakan"]} rows={(props.surveys ?? []).map((s) => (
                <tr key={s.id} className="border-b last:border-0">
                    <td className="px-4 py-3 text-slate-500">{s.tanggal}</td><td className="px-4 py-3 font-semibold">{s.nama}</td><td className="px-4 py-3">{s.barang}</td>
                    <td className="px-4 py-3"><StatusBadge status={s.kondisi} /></td><td className="px-4 py-3">{s.jumlah}</td>
                    <td className="px-4 py-3">{s.ditindaklanjuti ? "Ditindaklanjuti" : "Belum"}</td>
                    <td className="px-4 py-3">{!s.ditindaklanjuti && <div className="flex flex-col gap-2"><input
                        value={catatan[s.id] ?? ""}
                        onChange={(e) => setCatatan((current) => ({ ...current, [s.id]: e.target.value }))}
                        placeholder="Catatan tindak lanjut"
                        className="w-36 rounded-md border-slate-200 text-[10px]"
                    /><button type="button" onClick={() => {
                        const note = catatan[s.id] ?? "";
                        router.post(`/tu/survei/${s.id}/tindak-lanjut`, { catatan_tu: note });
                    }} className="rounded-md bg-slate-800 px-3 py-2 text-[10px] font-semibold text-white">Tindak lanjut</button></div>}</td>
                </tr>
            ))} />
        </div>
    );
}

function RoomSection({ props }: { props: TUProps }) {
    const [show, setShow] = useState(false);
    const { data, setData, post, put, reset, processing } = useForm<{ id: number; nama: string; kode: string; kapasitas: number; lokasi: string; fasilitas: string; aktif: boolean }>({ id: 0, nama: "", kode: "", kapasitas: 1, lokasi: "", fasilitas: "", aktif: true });
    const submit = (e: FormEvent) => { e.preventDefault(); if (data.id) put(`/tu/ruangan/${data.id}`, { onSuccess: () => { reset(); setShow(false); } }); else post("/tu/ruangan", { onSuccess: () => { reset(); setShow(false); } }); };
    return (
        <div><div className="mb-5 flex items-center justify-between"><PageHeader title={props.title} /><button type="button" onClick={() => setShow(true)} className="flex items-center gap-1 rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white"><Plus className="h-3 w-3"/>Tambah</button></div>
            {show && <form onSubmit={submit} className="mb-4 grid grid-cols-2 gap-3 rounded-lg border bg-white p-4 md:grid-cols-6">
                <input value={data.nama} onChange={(e) => setData("nama", e.target.value)} placeholder="Nama" className="rounded-md border-slate-200 text-xs" /><input value={data.kode} onChange={(e) => setData("kode", e.target.value)} placeholder="Kode" className="rounded-md border-slate-200 text-xs" />
                <input type="number" value={data.kapasitas} onChange={(e) => setData("kapasitas", Number(e.target.value))} placeholder="Kapasitas" className="rounded-md border-slate-200 text-xs" /><input value={data.lokasi} onChange={(e) => setData("lokasi", e.target.value)} placeholder="Lokasi" className="rounded-md border-slate-200 text-xs" />
                <input value={data.fasilitas} onChange={(e) => setData("fasilitas", e.target.value)} placeholder="Fasilitas" className="rounded-md border-slate-200 text-xs" />
                <div className="flex gap-2"><button disabled={processing} className="rounded-md bg-slate-900 px-3 text-xs font-semibold text-white">Simpan</button><button type="button" onClick={() => { reset(); setShow(false); }} className="rounded-md border px-3 text-xs"><X className="h-3 w-3"/></button></div>
            </form>}
            <SimpleTable headers={["Nama", "Kode", "Kapasitas", "Lokasi", "Fasilitas", "Status", "Aksi"]} rows={(props.rooms ?? []).map((r) => (
                <tr key={r.id} className="border-b last:border-0"><td className="px-4 py-3 font-semibold">{r.nama}</td><td className="px-4 py-3">{r.kode}</td><td className="px-4 py-3">{r.kapasitas}</td><td className="px-4 py-3">{r.lokasi}</td><td className="px-4 py-3">{r.fasilitas}</td><td className="px-4 py-3">{r.aktif ? "Aktif" : "Nonaktif"}</td><td className="px-4 py-3"><div className="flex gap-2"><button type="button" onClick={() => { setData({ id: r.id, nama: r.nama, kode: r.kode, kapasitas: r.kapasitas, lokasi: r.lokasi ?? "", fasilitas: r.fasilitas ?? "", aktif: r.aktif }); setShow(true); }} className="text-sky-700">Edit</button><button type="button" onClick={() => { if (confirm("Hapus ruangan ini?")) router.delete(`/tu/ruangan/${r.id}`); }} className="text-red-600"><Trash2 className="h-3 w-3"/></button></div></td></tr>
            ))} />
        </div>
    );
}

function ItemSection({ props }: { props: TUProps }) {
    const [show, setShow] = useState(false);
    const { data, setData, post, put, reset, processing } = useForm<{ id: number; nama: string; kode: string; kategori: string; stok_total: number; stok_rusak: number; kondisi: string; lokasi: string; aktif: boolean }>({ id: 0, nama: "", kode: "", kategori: "", stok_total: 1, stok_rusak: 0, kondisi: "baik", lokasi: "", aktif: true });
    const submit = (e: FormEvent) => { e.preventDefault(); if (data.id) put(`/tu/barang/${data.id}`, { onSuccess: () => { reset(); setShow(false); } }); else post("/tu/barang", { onSuccess: () => { reset(); setShow(false); } }); };
    return <div><div className="mb-5 flex items-center justify-between"><PageHeader title={props.title}/><button type="button" onClick={() => setShow(true)} className="flex items-center gap-1 rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white"><Plus className="h-3 w-3"/>Tambah</button></div>
        {show && <form onSubmit={submit} className="mb-4 grid grid-cols-2 gap-3 rounded-lg border bg-white p-4 md:grid-cols-8">
            <input value={data.nama} onChange={(e)=>setData("nama",e.target.value)} placeholder="Nama" className="rounded-md border-slate-200 text-xs"/><input value={data.kode} onChange={(e)=>setData("kode",e.target.value)} placeholder="Kode" className="rounded-md border-slate-200 text-xs"/>
            <input value={data.kategori} onChange={(e)=>setData("kategori",e.target.value)} placeholder="Kategori" className="rounded-md border-slate-200 text-xs"/><input type="number" value={data.stok_total} onChange={(e)=>setData("stok_total",Number(e.target.value))} className="rounded-md border-slate-200 text-xs"/>
            <input type="number" value={data.stok_rusak} onChange={(e)=>setData("stok_rusak",Number(e.target.value))} className="rounded-md border-slate-200 text-xs"/><select value={data.kondisi} onChange={(e)=>setData("kondisi",e.target.value)} className="rounded-md border-slate-200 text-xs"><option value="baik">Baik</option><option value="rusak">Rusak</option></select>
            <input value={data.lokasi} onChange={(e)=>setData("lokasi",e.target.value)} placeholder="Lokasi" className="rounded-md border-slate-200 text-xs"/><div className="flex gap-2"><button disabled={processing} className="rounded-md bg-slate-900 px-3 text-xs font-semibold text-white">Simpan</button><button type="button" onClick={()=>{reset();setShow(false)}} className="rounded-md border px-3"><X className="h-3 w-3"/></button></div>
        </form>}
        <SimpleTable headers={["Nama","Kode","Kategori","Stok","Rusak","Layak","Lokasi","Aksi"]} rows={(props.items ?? []).map((i)=><tr key={i.id} className="border-b last:border-0"><td className="px-4 py-3 font-semibold">{i.nama}</td><td className="px-4 py-3">{i.kode}</td><td className="px-4 py-3">{i.kategori}</td><td className="px-4 py-3">{i.stok_total}</td><td className="px-4 py-3">{i.stok_rusak}</td><td className="px-4 py-3">{Math.max(0,i.stok_total-i.stok_rusak)}</td><td className="px-4 py-3">{i.lokasi}</td><td className="px-4 py-3"><div className="flex gap-2"><button type="button" onClick={()=>{setData({id:i.id,nama:i.nama,kode:i.kode,kategori:i.kategori??"",stok_total:i.stok_total,stok_rusak:i.stok_rusak,kondisi:i.kondisi,lokasi:i.lokasi??"",aktif:i.aktif});setShow(true)}} className="text-sky-700">Edit</button><button type="button" onClick={()=>{if(confirm("Hapus barang ini?"))router.delete(`/tu/barang/${i.id}`)}} className="text-red-600"><Trash2 className="h-3 w-3"/></button></div></td></tr>)}/>
    </div>;
}

function SignerSection({ props }: { props: TUProps }) {
    const [show,setShow]=useState(false);
    const {data,setData,post,put,reset,processing}=useForm<{id:number;nama:string;jabatan:string;nip:string;aktif:boolean}>({id:0,nama:"",jabatan:"",nip:"",aktif:true});
    const submit=(e:FormEvent)=>{e.preventDefault();if(data.id)put(`/tu/penandatangan/${data.id}`,{onSuccess:()=>{reset();setShow(false)}});else post("/tu/penandatangan",{onSuccess:()=>{reset();setShow(false)}})};
    return <div><div className="mb-5 flex items-center justify-between"><PageHeader title={props.title}/><button type="button" onClick={()=>setShow(true)} className="flex items-center gap-1 rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white"><Plus className="h-3 w-3"/>Tambah</button></div>
        {show&&<form onSubmit={submit} className="mb-4 grid grid-cols-2 gap-3 rounded-lg border bg-white p-4 md:grid-cols-5"><input value={data.nama} onChange={e=>setData("nama",e.target.value)} placeholder="Nama" className="rounded-md border-slate-200 text-xs"/><input value={data.jabatan} onChange={e=>setData("jabatan",e.target.value)} placeholder="Jabatan" className="rounded-md border-slate-200 text-xs"/><input value={data.nip} onChange={e=>setData("nip",e.target.value)} placeholder="NIP" className="rounded-md border-slate-200 text-xs"/><label className="flex items-center gap-2 text-xs"><input type="checkbox" checked={data.aktif} onChange={e=>setData("aktif",e.target.checked)}/>Aktif</label><div className="flex gap-2"><button disabled={processing} className="rounded-md bg-slate-900 px-3 text-xs font-semibold text-white">Simpan</button><button type="button" onClick={()=>{reset();setShow(false)}} className="rounded-md border px-3"><X className="h-3 w-3"/></button></div></form>}
        <SimpleTable headers={["Nama","Jabatan","NIP","Status","Aksi"]} rows={(props.signers??[]).map(s=><tr key={s.id} className="border-b last:border-0"><td className="px-4 py-3 font-semibold">{s.nama}</td><td className="px-4 py-3">{s.jabatan}</td><td className="px-4 py-3">{s.nip}</td><td className="px-4 py-3">{s.aktif?"Aktif":"Nonaktif"}</td><td className="px-4 py-3"><div className="flex gap-2"><button type="button" onClick={()=>{setData({id:s.id,nama:s.nama,jabatan:s.jabatan,nip:s.nip??"",aktif:s.aktif});setShow(true)}} className="text-sky-700">Edit</button><button type="button" onClick={()=>{if(confirm("Hapus penandatangan ini?"))router.delete(`/tu/penandatangan/${s.id}`)}} className="text-red-600"><Trash2 className="h-3 w-3"/></button></div></td></tr>)}/>
    </div>;
}

function UsersSection({ props }: { props: TUProps }) {
    return <div><PageHeader title={props.title}/><SimpleTable headers={["Nama","NIM","Email","Peran","Status","Aksi"]} rows={(props.users??[]).map(u=><tr key={u.id} className="border-b last:border-0"><td className="px-4 py-3 font-semibold">{u.name}</td><td className="px-4 py-3">{u.nim??"-"}</td><td className="px-4 py-3">{u.email}</td><td className="px-4 py-3 capitalize">{u.role}</td><td className="px-4 py-3"><span className={u.aktif?"text-emerald-700":"text-red-700"}>{u.aktif?"Aktif":"Nonaktif"}</span></td><td className="px-4 py-3"><button type="button" onClick={()=>router.post(`/tu/pengguna/${u.id}/status`)} className="rounded-md border px-3 py-1.5 text-[10px] font-semibold">{u.aktif?"Nonaktifkan":"Aktifkan"}</button></td></tr>)}/></div>;
}

function ReportsSection({ props }: { props: TUProps }) {
    return <div><PageHeader title={props.title}/><SimpleTable headers={["Nomor Surat","Tanggal","Pemohon","Objek","Penandatangan","Verifikasi"]} rows={(props.dispositions??[]).map(d=><tr key={d.id} className="border-b last:border-0"><td className="px-4 py-3 font-semibold">{d.nomor}</td><td className="px-4 py-3">{d.tanggal}</td><td className="px-4 py-3">{d.pemohon}</td><td className="px-4 py-3">{d.objek}</td><td className="px-4 py-3">{d.penandatangan}</td><td className="px-4 py-3 font-mono text-[10px]">{d.kode}</td></tr>)}/></div>;
}

export default function TUIndex() {
    const { props } = usePage<TUProps>();
    const content = props.section === "calendar" ? <CalendarSection props={props}/>
        : props.section === "applications" ? <ApplicationsSection props={props}/>
        : props.section === "application-detail" ? <ApplicationDetail props={props}/>
        : props.section === "publication" ? <PublicationSection props={props}/>
        : props.section === "surveys" ? <SurveysSection props={props}/>
        : props.section === "rooms" ? <RoomSection props={props}/>
        : props.section === "items" ? <ItemSection props={props}/>
        : props.section === "signers" ? <SignerSection props={props}/>
        : props.section === "users" ? <UsersSection props={props}/>
        : <ReportsSection props={props}/>;
    return <AuthenticatedLayout><Head title={props.title}/><div className="min-h-[calc(100vh-4rem)] bg-[#eef2f7] p-5 md:p-8"><div className="mx-auto max-w-[1320px]">{content}</div></div></AuthenticatedLayout>;
}
