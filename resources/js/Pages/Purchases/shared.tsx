import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ReactNode } from 'react';

export interface ClassInfo {
    id: string;
    course_id: number;
    subject: string;
    level: number;
    type: 'trial' | 'private' | 'regular';
    teacher_name: string;
    schedule_at: string;
}

export interface Membership extends ClassInfo {
    trial_until: string | null;
    accessible: boolean;
}

export const statusLabels = {
    pending: 'Menunggu verifikasi',
    enrolled: 'Disetujui',
    rejected: 'Ditolak',
};

export const rupiah = (n: number) => 'Rp' + n.toLocaleString('id-ID');
export const dateLabel = (date: string) =>
    new Date(date + 'T00:00:00').toLocaleDateString('id-ID', { dateStyle: 'long' });
export const button =
    'inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 font-semibold text-sm text-white transition hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed';
export const panel = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6';
export const input =
    'mt-1 block w-full rounded-xl border-slate-300 bg-white text-slate-800 focus:border-emerald-600 focus:ring-emerald-600';
export const link = 'font-semibold text-emerald-600 hover:underline';

export function ContinueTrial({ item }: { item: ClassInfo }) {
    return (
        <Link href={'/purchases?course=' + item.course_id} className={link}>
            Lanjut ke Private atau Regular →
        </Link>
    );
}

export function Page({ title, children }: { title: string; children: ReactNode }) {
    const { flash } = usePage<PageProps>().props;
    return (
        <AuthenticatedLayout>
            <Head title={title} />
            <div className="mx-auto max-w-5xl space-y-6 text-sm text-slate-800">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{title}</h1>
                {flash?.success && (
                    <p role="status" className="rounded-xl bg-emerald-50 p-4 font-medium text-emerald-800">
                        {flash.success}
                    </p>
                )}
                {children}
            </div>
        </AuthenticatedLayout>
    );
}
