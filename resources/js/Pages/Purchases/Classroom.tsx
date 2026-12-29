import { Link } from '@inertiajs/react';
import { Video } from 'lucide-react';
import { ClassInfo, Page, button, dateLabel, link, panel } from './shared';

interface Room extends ClassInfo {
    meeting_url: string | null;
    trial_until: string | null;
    sessions: { number: number; date: string }[];
}

export default function Classroom({ classData: item }: { classData: Room }) {
    return (
        <Page title={item.subject + ' · ' + item.id}>
            <Link href="/classmanagement" className={link}>
                ← Kelas Saya
            </Link>
            <section className={panel + ' space-y-3'}>
                <h2 className="text-lg font-bold capitalize">
                    {item.type} {item.trial_until ? '· Gratis' : '· Level ' + item.level}
                </h2>
                <p>Guru pengajar · {item.teacher_name}</p>
                {item.trial_until && (
                    <p>Trial berlaku sampai akhir hari {dateLabel(item.trial_until)} WIB.</p>
                )}
                {item.meeting_url ? (
                    <a href={item.meeting_url} target="_blank" rel="noreferrer" className={button}>
                        <Video size={18} /> Masuk Ruang Kelas
                    </a>
                ) : (
                    <p className="rounded-xl bg-slate-50 p-4">
                        Tautan kelas belum tersedia. Hubungi admin sebelum pertemuan pertama.
                    </p>
                )}
            </section>
            <section className={panel}>
                <h2 className="mb-2 text-lg font-bold">Jadwal pertemuan</h2>
                {item.sessions.map((s) => (
                    <div
                        key={s.number}
                        className="flex flex-wrap justify-between gap-2 border-t border-slate-200 py-4"
                    >
                        <strong>Pertemuan {s.number}</strong>
                        <span>{s.date}</span>
                    </div>
                ))}
            </section>
        </Page>
    );
}
