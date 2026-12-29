import { Link } from '@inertiajs/react';
import { ContinueTrial, Membership, Page, button, dateLabel, panel } from './shared';

export default function MyClasses({ classes }: { classes: Membership[] }) {
    return (
        <Page title="Kelas Saya">
            <Link href="/purchases" className={button}>
                Beli Kelas
            </Link>
            {!classes.length && (
                <p className={panel}>
                    Kamu belum terdaftar di kelas. Coba trial gratis atau cek status pembayaran di Pembelian
                    Kelas.
                </p>
            )}
            <div className="grid gap-4 lg:grid-cols-2">
                {classes.map((item) => (
                    <article className={panel + ' space-y-3'} key={item.id}>
                        <p className="font-semibold capitalize text-emerald-600">
                            {item.type} {item.trial_until ? '· Gratis' : '· Level ' + item.level}
                        </p>
                        <h2 className="text-xl font-bold">
                            {item.subject} · {item.id}
                        </h2>
                        <p>
                            {item.teacher_name} · Mulai {item.schedule_at}
                        </p>
                        {item.trial_until && (
                            <p>
                                {item.accessible ? 'Trial sampai ' : 'Trial selesai pada '}
                                {dateLabel(item.trial_until)}
                            </p>
                        )}
                        {item.accessible ? (
                            <Link href={route('classmanagement.show', item.id)} className={button}>
                                Buka Kelas
                            </Link>
                        ) : item.trial_until ? (
                            <ContinueTrial item={item} />
                        ) : (
                            <p>Kelas tidak aktif</p>
                        )}
                    </article>
                ))}
            </div>
        </Page>
    );
}
