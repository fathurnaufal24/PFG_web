import { useForm } from '@inertiajs/react';
import { FileCheck2 } from 'lucide-react';
import { useState } from 'react';
import { Page, button, input, link, panel, rupiah, statusLabels } from './shared';

interface Payment {
    id: number;
    classId: string;
    subject: string;
    type: string;
    name: string;
    email: string;
    level: number;
    amount: number;
    status: keyof typeof statusLabels;
    reason: string | null;
    submitted: string;
    attempt: number;
}

function PaymentRow({ payment: p }: { payment: Payment }) {
    const [action, setAction] = useState<'approve' | 'reject' | null>(null);
    const form = useForm({ reason: '', attempt: p.attempt });
    return (
        <article className={panel + ' space-y-4'}>
            <div className="flex flex-wrap justify-between gap-3">
                <div className="min-w-0 break-words">
                    <h2 className="text-lg font-bold">{p.name}</h2>
                    <p className="text-slate-500">{p.email}</p>
                </div>
                <div>
                    <p className="text-lg font-bold">{rupiah(p.amount)}</p>
                    <p className="text-slate-500">
                        {p.submitted} WIB · Unggahan ke-{p.attempt}
                    </p>
                </div>
            </div>
            <p className="font-semibold capitalize">
                {p.subject} · {p.classId} · {p.type} · Level {p.level}
            </p>
            <div className="flex flex-wrap items-center gap-4">
                <a
                    target="_blank"
                    rel="noreferrer"
                    className={link + ' inline-flex items-center gap-2'}
                    href={route('payments.proof', p.id)}
                >
                    <FileCheck2 size={18} /> Lihat bukti transfer ↗
                </a>
                <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold">
                    {statusLabels[p.status]}
                </span>
            </div>
            {p.reason && <p className="break-words text-rose-600">{p.reason}</p>}
            {p.status === 'pending' &&
                (!action ? (
                    <div className="flex gap-3">
                        <button className={button} onClick={() => setAction('approve')}>
                            Setujui
                        </button>
                        <button
                            className="rounded-xl border border-rose-300 px-5 font-semibold text-rose-600"
                            onClick={() => setAction('reject')}
                        >
                            Tolak
                        </button>
                    </div>
                ) : (
                    <form
                        className="space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.transform((data) => ({ ...data, decision: action }));
                            form.post(route('payments.review', p.id), { preserveScroll: true });
                        }}
                    >
                        {action === 'approve' ? (
                            <p>
                                Sudah memeriksa bahwa dana masuk sesuai nominal? Konfirmasi akan membuka akses
                                kelas untuk {p.name}.
                            </p>
                        ) : (
                            <label className="block">
                                Alasan penolakan untuk siswa
                                <textarea
                                    required
                                    maxLength={500}
                                    className={input}
                                    value={form.data.reason}
                                    onChange={(e) => form.setData('reason', e.target.value)}
                                />
                            </label>
                        )}
                        {Object.values(form.errors).map((error) => (
                            <p key={error} role="alert" className="text-rose-600">
                                {error}
                            </p>
                        ))}
                        <div className="flex gap-4">
                            <button className={button} disabled={form.processing}>
                                {action === 'approve' ? 'Konfirmasi persetujuan' : 'Konfirmasi penolakan'}
                            </button>
                            <button type="button" disabled={form.processing} onClick={() => setAction(null)}>
                                Batal
                            </button>
                        </div>
                    </form>
                ))}
        </article>
    );
}

export default function Payments({ payments }: { payments: Payment[] }) {
    const [filter, setFilter] = useState('');
    const rows = payments.filter((p) => !filter || p.status === filter);
    return (
        <Page title="Verifikasi Pembayaran">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p>{payments.filter((p) => p.status === 'pending').length} pembayaran menunggu verifikasi</p>
                <select
                    className={input + ' sm:w-auto'}
                    aria-label="Status pembayaran"
                    value={filter}
                    onChange={(e) => setFilter(e.target.value)}
                >
                    <option value="">Semua pembayaran</option>
                    {Object.entries(statusLabels).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
            </div>
            {!rows.length && <p className={panel}>Belum ada pembayaran dengan status ini.</p>}
            {rows.map((p) => (
                <PaymentRow key={p.id + '-' + p.attempt} payment={p} />
            ))}
        </Page>
    );
}
