import { Link, useForm, usePage } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Gift, Landmark, UserRound, UsersRound } from 'lucide-react';
import { useState } from 'react';
import { ClassInfo, Membership, Page, button, input, link, panel, rupiah, statusLabels } from './shared';

type Kind = ClassInfo['type'];
type Status = keyof typeof statusLabels;
interface Listing extends ClassInfo {
    capacity: number;
    remaining: number;
    sessions: number;
    price: number | null;
    status: Status | null;
}
interface Order extends Membership {
    status: Status;
    amount: number | null;
    reason: string | null;
}
interface Props {
    courses: { id: number; subject: string }[];
    classes: Listing[];
    orders: Order[];
    destination: { bank: string; account_number: string; account_name: string } | null;
}
const kinds = [
    { type: 'trial', label: 'Trial', icon: Gift, description: 'Sekali per mata pelajaran' },
    { type: 'private', label: 'Private', icon: UserRound, description: 'Maksimal 2 siswa' },
    { type: 'regular', label: 'Regular', icon: UsersRound, description: 'Maksimal 10 siswa' },
] as const;

function Checkout({ item, destination }: { item: Listing; destination: Props['destination'] }) {
    const form = useForm<{ proof?: File; amount?: number }>({ amount: item.price ?? undefined });
    const trial = item.type === 'trial';
    const disabled = !trial && (!destination || !item.price);
    const retry = item.status === 'rejected';
    return (
        <form
            id="checkout"
            className={panel + ' space-y-4'}
            onSubmit={(event) => {
                event.preventDefault();
                if (form.data.proof && form.data.proof.size > 2 * 1024 * 1024) {
                    form.setError('proof', 'Ukuran bukti transfer maksimal 2 MB.');
                    return;
                }
                form.post(route('purchases.store', item.id), { preserveState: 'errors' });
            }}
        >
            <h2 className="text-lg font-bold">{trial ? 'Konfirmasi trial gratis' : 'Pembayaran kelas'}</h2>
            <div className="rounded-xl bg-slate-50 p-4">
                <h3 className="font-bold capitalize">
                    {item.subject} · {item.type} {trial ? '' : '· Level ' + item.level}
                </h3>
                <p className="mt-1 text-slate-600">
                    {item.id} · {item.teacher_name} · {item.sessions} pertemuan
                </p>
                <p className="mt-2 flex items-center gap-2">
                    <CalendarDays size={16} /> Mulai {item.schedule_at}
                </p>
            </div>
            {trial ? (
                <p>
                    Kamu bisa mengikuti {item.sessions} pertemuan gratis. Trial hanya bisa diambil sekali
                    untuk {item.subject}.
                </p>
            ) : disabled ? (
                <p role="status" className="text-amber-700">
                    Pembayaran belum dibuka. Hubungi admin untuk informasi harga dan rekening.
                </p>
            ) : (
                destination &&
                item.price && (
                    <>
                        <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                            <p className="flex items-center gap-2 font-medium">
                                <Landmark size={18} /> {retry ? 'Nominal pembelian' : 'Total transfer'}
                            </p>
                            <p className="my-2 text-2xl font-bold">{rupiah(item.price)}</p>
                            <p className="break-words font-semibold">
                                {destination.bank} · {destination.account_number}
                            </p>
                            <p>a.n. {destination.account_name}</p>
                        </div>
                        <p>
                            {retry
                                ? 'Sudah transfer? Cukup unggah ulang bukti yang benar.'
                                : 'Transfer sesuai nominal di atas, lalu segera unggah bukti. Kursi ditahan setelah bukti terkirim.'}
                        </p>
                        <label className="block font-semibold">
                            Bukti transfer
                            <input
                                type="file"
                                required
                                accept="image/jpeg,image/png,application/pdf"
                                className="mt-2 block w-full rounded-xl border border-slate-200 p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-slate-800"
                                onChange={(e) => form.setData('proof', e.target.files?.[0])}
                            />
                            <span className="text-xs font-normal text-slate-500">
                                JPG, PNG, atau PDF hingga 2 MB
                            </span>
                        </label>
                    </>
                )
            )}
            {Object.values(form.errors).map((message) => (
                <p role="alert" key={message} className="text-rose-600">
                    {message}
                </p>
            ))}
            <button className={button + ' w-full'} disabled={form.processing || disabled}>
                {form.processing
                    ? 'Memproses…'
                    : trial
                      ? 'Mulai Trial Gratis'
                      : retry
                        ? 'Kirim Ulang Bukti'
                        : 'Kirim Bukti Transfer'}
            </button>
        </form>
    );
}

export default function Index({ classes, courses, orders, destination }: Props) {
    const { errors } = usePage().props;
    const params = new URLSearchParams(window.location.search);
    const subjects = new Map(courses.map((c) => [c.id, c.subject]));
    const [course, setCourse] = useState(
        Number(params.get('course')) || classes[0]?.course_id || courses[0]?.id,
    );
    const [kind, setKind] = useState<Kind | null>(null);
    const [level, setLevel] = useState<number | null>(null);
    const [selected, setSelected] = useState<string | null>(null);
    const listings = classes.filter((c) => c.course_id === course);
    const typed = listings.filter((c) => c.type === kind);
    const levels = [...new Set(typed.map((c) => c.level))].sort((a, b) => a - b);
    const choices = typed.filter((c) => kind === 'trial' || c.level === level);
    const chosen = choices.find(
        (c) => c.id === selected && c.remaining && (!c.status || c.status === 'rejected'),
    );
    const chooseKind = (type: Kind) => {
        setKind(type);
        setLevel(null);
        setSelected(null);
    };
    const retry = (item: Listing) => {
        setCourse(item.course_id);
        setKind(item.type);
        setLevel(item.level);
        setSelected(item.id);
        requestAnimationFrame(() =>
            document.getElementById('checkout')?.scrollIntoView({ behavior: 'smooth' }),
        );
    };

    return (
        <Page title="Pembelian Kelas">
            <section className={panel + ' space-y-5'} id="catalog">
                <div>
                    <h2 className="text-lg font-bold">Pilih mata pelajaran</h2>
                    <p className="mt-1 text-slate-500">
                        Coba kelas gratis atau langsung pilih kelas berbayar.
                    </p>
                </div>
                {courses.length === 0 ? (
                    <p className="rounded-xl bg-slate-50 p-5">
                        Belum ada jadwal kelas baru. Cek lagi nanti atau hubungi admin.
                    </p>
                ) : (
                    <>
                        <select
                            aria-label="Mata pelajaran"
                            className={input}
                            value={course}
                            onChange={(e) => {
                                setCourse(Number(e.target.value));
                                setKind(null);
                                setLevel(null);
                                setSelected(null);
                            }}
                        >
                            {!subjects.has(course) && (
                                <option value={course}>Pilih mata pelajaran lain</option>
                            )}
                            {[...subjects].map(([id, name]) => (
                                <option key={id} value={id}>
                                    {name}
                                    {classes.some((c) => c.course_id === id) ? ' · Tersedia' : ''}
                                </option>
                            ))}
                        </select>
                        {!listings.length && (
                            <p>
                                Belum ada jadwal baru untuk mata pelajaran ini. Cek lagi nanti atau hubungi
                                admin.
                            </p>
                        )}
                        <h2 className="font-bold">Tipe kelas</h2>
                        <div className="grid gap-3 lg:grid-cols-3">
                            {kinds.map(({ type, label, icon: Icon, description }) => {
                                const items = listings.filter((c) => c.type === type);
                                const sample = items[0];
                                const used =
                                    type === 'trial' &&
                                    orders.some((o) => o.type === 'trial' && o.course_id === course);
                                const active = kind === type;
                                return (
                                    <button
                                        key={type}
                                        disabled={!sample || used}
                                        aria-pressed={active}
                                        onClick={() => chooseKind(type)}
                                        className={
                                            'rounded-2xl border p-4 text-left transition disabled:opacity-60 ' +
                                            (active
                                                ? 'border-emerald-600 ring-1 ring-emerald-600'
                                                : 'border-slate-200 enabled:hover:border-emerald-500')
                                        }
                                    >
                                        <span className="flex items-center gap-2 text-base font-bold">
                                            <Icon size={20} className="text-emerald-600" />
                                            {label}
                                            {active && (
                                                <CheckCircle2
                                                    className="ml-auto text-emerald-600"
                                                    size={18}
                                                />
                                            )}
                                        </span>
                                        <span className="mt-2 block text-xs text-slate-500">
                                            {description}
                                        </span>
                                        <span className="mt-3 block font-bold text-emerald-600">
                                            {used
                                                ? 'Trial sudah diambil'
                                                : !sample
                                                  ? 'Belum ada jadwal'
                                                  : type === 'trial'
                                                    ? 'Gratis'
                                                    : sample.price
                                                      ? rupiah(sample.price)
                                                      : 'Harga belum tersedia'}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                        {kind && kind !== 'trial' && (
                            <div>
                                <h2 className="mb-3 font-bold">Pilih level</h2>
                                <div className="flex flex-wrap gap-2">
                                    {levels.map((n) => (
                                        <button
                                            key={n}
                                            aria-pressed={level === n}
                                            onClick={() => {
                                                setLevel(n);
                                                setSelected(null);
                                            }}
                                            className={
                                                level === n
                                                    ? button
                                                    : 'rounded-xl border border-slate-200 px-5 py-3 hover:border-emerald-500'
                                            }
                                        >
                                            Level {n}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}
                        {!!choices.length && (
                            <div>
                                <h2 className="mb-3 font-bold">Pilih jadwal</h2>
                                {choices.map((c) => {
                                    const info =
                                        c.status === 'enrolled'
                                            ? 'Sudah terdaftar'
                                            : c.status === 'pending'
                                              ? statusLabels.pending
                                              : !c.remaining
                                                ? 'Penuh'
                                                : '';
                                    return (
                                        <button
                                            key={c.id}
                                            disabled={!!info}
                                            aria-pressed={selected === c.id}
                                            onClick={() => setSelected(c.id)}
                                            className={
                                                'mb-2 flex w-full flex-wrap items-center justify-between gap-2 rounded-xl border p-4 text-left disabled:opacity-60 ' +
                                                (selected === c.id
                                                    ? 'border-emerald-600 ring-1 ring-emerald-600'
                                                    : 'border-slate-200 enabled:hover:border-emerald-500')
                                            }
                                        >
                                            <span>
                                                <strong>{c.schedule_at}</strong>
                                                <span className="mt-1 block text-slate-500">
                                                    {c.id} · {c.teacher_name} · {c.sessions} pertemuan
                                                </span>
                                            </span>
                                            <span className="font-semibold text-emerald-600">
                                                {info ||
                                                    'Sisa ' + c.remaining + ' dari ' + c.capacity + ' kursi'}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </>
                )}
            </section>
            {!chosen && errors.order && (
                <p role="alert" className="text-rose-600">
                    {errors.order} Jika sudah transfer, hubungi admin.
                </p>
            )}
            {chosen && <Checkout key={chosen.id} item={chosen} destination={destination} />}
            {!!orders.length && (
                <section className={panel}>
                    <h2 className="text-lg font-bold">Riwayat pembelian</h2>
                    {orders.map((o) => {
                        const available = classes.find((c) => c.id === o.id && c.remaining > 0);
                        return (
                            <div
                                key={o.id}
                                className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4"
                            >
                                <div className="min-w-0 break-words">
                                    <p className="font-semibold capitalize">
                                        {o.subject} · {o.type} {o.amount ? '· Level ' + o.level : ''}
                                    </p>
                                    <p className="text-slate-500">
                                        {o.id} · {o.amount ? rupiah(o.amount) : 'Gratis'}
                                    </p>
                                    <p className="mt-1 font-medium">
                                        {o.trial_until
                                            ? o.accessible
                                                ? 'Trial aktif'
                                                : 'Trial selesai'
                                            : statusLabels[o.status]}
                                    </p>
                                    {o.reason && (
                                        <p className="mt-1 text-rose-600">Alasan penolakan — {o.reason}</p>
                                    )}
                                </div>
                                {o.accessible && (
                                    <Link className={link} href={route('classmanagement.show', o.id)}>
                                        Buka kelas →
                                    </Link>
                                )}
                                {o.status === 'rejected' &&
                                    (available ? (
                                        <button className={link} onClick={() => retry(available)}>
                                            Unggah ulang bukti
                                        </button>
                                    ) : (
                                        <span>Kelas penuh atau ditutup. Hubungi admin.</span>
                                    ))}
                            </div>
                        );
                    })}
                </section>
            )}
        </Page>
    );
}
