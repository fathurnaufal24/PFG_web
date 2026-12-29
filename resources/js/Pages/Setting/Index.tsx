import React, { useState } from 'react';
import { CheckCircle, Clock, Plus, Users, X } from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { router, usePage, useForm } from '@inertiajs/react';

interface ClassTypeSetting {
    type: string;
    max_student: number;
}

<<<<<<< HEAD
const fields = {
    trial_sessions: 'Jumlah pertemuan trial',
    private_price: 'Harga Private (Rp)',
    regular_price: 'Harga Regular (Rp)',
    bank: 'Nama bank',
    account_number: 'Nomor rekening',
    account_name: 'Nama pemilik rekening',
};
type Field = keyof typeof fields;
=======
interface OfferingTimeSetting {
    period: string;
    times: string[];
}

>>>>>>> 2e9315733b12b6a1daef0c7493d7364617687664
interface Props {
    purchaseSettings: Record<Field, string | number | null>;
    classTypes: ClassTypeSetting[];
    offeringTimes: OfferingTimeSetting[];
}

const typeDescriptions: Record<string, string> = {
    trial: 'Trial class for prospective students',
    regular: 'Regular group class',
    private: 'Private class (max. 2 students)',
};

<<<<<<< HEAD
const SettingIndex = ({ classTypes, purchaseSettings }: Props) => {
    const form = useForm(purchaseSettings);
=======
const periodMeta: Record<string, { label: string; subtitle: string; defaultHour: string }> = {
    Morning: { label: 'Pagi', subtitle: 'Morning', defaultHour: '09' },
    Afternoon: { label: 'Siang', subtitle: 'Afternoon', defaultHour: '12' },
    Evening: { label: 'Sore', subtitle: 'Evening', defaultHour: '15' },
    Night: { label: 'Malam', subtitle: 'Night', defaultHour: '19' },
};

const hourChoices = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
const minuteChoices = ['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'];

const SettingIndex = ({ classTypes, offeringTimes }: Props) => {
>>>>>>> 2e9315733b12b6a1daef0c7493d7364617687664
    const pageProps = usePage().props as any;
    const flash = pageProps.flash;
    const errors = (pageProps.errors || {}) as Record<string, string>;
    const [values, setValues] = useState<Record<string, string>>(
        Object.fromEntries(classTypes.map((c) => [c.type, String(c.max_student)]))
    );
    const [isSaving, setIsSaving] = useState(false);

    const [timesByPeriod, setTimesByPeriod] = useState<Record<string, string[]>>(
        Object.fromEntries(offeringTimes.map((item) => [item.period, item.times]))
    );
    const [draftTime, setDraftTime] = useState<Record<string, { hour: string; minute: string }>>(
        Object.fromEntries(
            offeringTimes.map((item) => [
                item.period,
                { hour: periodMeta[item.period]?.defaultHour || '09', minute: '00' },
            ])
        )
    );
    const [isSavingTimes, setIsSavingTimes] = useState(false);

    const handleSave = (e: React.FormEvent) => {
        e.preventDefault();
        setIsSaving(true);
        router.put(
            '/settings/class-types',
            {
                settings: classTypes.map((c) => ({
                    type: c.type,
                    max_student: parseInt(values[c.type]) || 0,
                })),
            },
            { preserveScroll: true, onFinish: () => setIsSaving(false) }
        );
    };

    const handleAddTime = (period: string) => {
        const draft = draftTime[period] || { hour: '09', minute: '00' };
        const formatted = `${draft.hour}:${draft.minute}`;
        const existing = timesByPeriod[period] || [];
        if (existing.includes(formatted)) {
            return;
        }
        setTimesByPeriod({
            ...timesByPeriod,
            [period]: [...existing, formatted].sort(),
        });
    };

    const handleRemoveTime = (period: string, timeToRemove: string) => {
        setTimesByPeriod({
            ...timesByPeriod,
            [period]: (timesByPeriod[period] || []).filter((t) => t !== timeToRemove),
        });
    };

    const handleSaveTimes = (e: React.FormEvent) => {
        e.preventDefault();
        setIsSavingTimes(true);
        router.put(
            '/settings/offering-times',
            {
                periods: offeringTimes.map((item) => ({
                    period: item.period,
                    times: timesByPeriod[item.period] ?? [],
                })),
            },
            { preserveScroll: true, onFinish: () => setIsSavingTimes(false) }
        );
    };

    const periodErrorMessages = Object.entries(errors)
        .filter(([key]) => key.startsWith('periods'))
        .map(([, message]) => message);

    return (
        <AuthenticatedLayout>
            <div className="max-w-2xl space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-800 mb-1">Settings</h1>
                    <p className="text-sm text-slate-500">Manage system-wide configuration.</p>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl">
                        <CheckCircle size={18} />
                        <span className="text-sm font-semibold">{flash.success}</span>
                    </div>
                )}

                <form onSubmit={handleSave} className="bg-white border rounded-2xl shadow-sm p-6">
                    <div className="flex items-center gap-2 mb-1">
                        <Users size={18} className="text-emerald-600" />
                        <h2 className="font-bold text-slate-800">Max students per class type</h2>
                    </div>
                    <p className="text-xs text-slate-400 mb-5">
                        Applied automatically to new classes and class offerings. Existing classes are not changed.
                    </p>

                    <div className="space-y-4">
                        {classTypes.map((c) => (
                            <div key={c.type} className="flex items-center justify-between gap-4">
                                <div>
                                    <p className="font-semibold text-slate-700 capitalize">{c.type}</p>
                                    <p className="text-xs text-slate-400">{typeDescriptions[c.type]}</p>
                                </div>
                                <input
                                    type="number"
                                    min="1"
                                    max={c.type === 'private' ? 2 : c.type === 'regular' ? 10 : 100}
                                    required
                                    value={values[c.type]}
                                    onChange={(e) => setValues({ ...values, [c.type]: e.target.value })}
                                    className="w-24 px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                />
                            </div>
                        ))}
                    </div>

                    <div className="mt-6 flex justify-end">
                        <button
                            type="submit"
                            disabled={isSaving}
                            className="bg-emerald-500 text-white px-5 py-2 rounded-xl font-bold hover:bg-emerald-600 transition disabled:opacity-50"
                        >
                            {isSaving ? 'Saving...' : 'Save'}
                        </button>
                    </div>
                    {pageProps.errors?.settings && <p className="text-rose-600">{pageProps.errors.settings}</p>}
                </form>
                <form className="mt-6 rounded-2xl border bg-white p-6 text-slate-800 shadow-sm"
                    onSubmit={e => { e.preventDefault(); form.put('/settings/purchases', { preserveScroll: true }); }}>
                    <h2 className="font-bold">Pembelian kelas</h2>
                    <p className="mt-1 text-sm text-slate-500">Trial gratis. Isi harga per tipe dan rekening agar siswa bisa membayar. Kosongkan harga untuk menutup pembelian baru untuk tipe tersebut.</p>
                    <div className="mt-5 grid gap-4 sm:grid-cols-2">
                        {(Object.keys(fields) as Field[]).map(key => {
                            const numeric = key === 'trial_sessions' || key.endsWith('_price');
                            return <label className="text-sm font-medium" key={key}>{fields[key]}
                                <input className="mt-1 block w-full rounded-xl border-slate-200 bg-white" type={numeric ? 'number' : 'text'}
                                    required={key === 'trial_sessions'} min={numeric ? 1 : undefined} max={key === 'trial_sessions' ? 20 : undefined}
                                    inputMode={key === 'account_number' ? 'numeric' : undefined}
                                    value={form.data[key] ?? ''} onChange={e => form.setData(key, e.target.value)} />
                                <span className="text-xs text-rose-600">{form.errors[key]}</span>
                            </label>;
                        })}
                    </div>
                    <button disabled={form.processing} className="mt-5 rounded-xl bg-emerald-600 px-5 py-2 font-semibold text-white">Simpan pengaturan pembelian</button>
                    {form.recentlySuccessful && <span className="ml-3 text-emerald-600">Tersimpan</span>}
                </form>

                <form onSubmit={handleSaveTimes} className="bg-white border rounded-2xl shadow-sm p-6">
                    <div className="flex items-center gap-2 mb-1">
                        <Clock size={18} className="text-emerald-600" />
                        <h2 className="font-bold text-slate-800">Class offering time options</h2>
                    </div>
                    <p className="text-xs text-slate-400 mb-5">
                        Configure 24-hour time options available for each period (Pagi, Siang, Sore, Malam) when creating class offerings.
                    </p>

                    {periodErrorMessages.length > 0 && (
                        <div className="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                            {periodErrorMessages.map((msg, idx) => (
                                <p key={idx}>{msg}</p>
                            ))}
                        </div>
                    )}

                    <div className="space-y-5">
                        {offeringTimes.map((item) => {
                            const meta = periodMeta[item.period] || {
                                label: item.period,
                                subtitle: item.period,
                                defaultHour: '09',
                            };
                            const draft = draftTime[item.period] || { hour: meta.defaultHour, minute: '00' };
                            const times = timesByPeriod[item.period] || [];

                            return (
                                <div key={item.period} className="border-b border-gray-100 pb-4 last:border-b-0 last:pb-0">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-2.5">
                                        <div>
                                            <p className="font-semibold text-slate-700">{meta.label}</p>
                                            <p className="text-xs text-slate-400">{meta.subtitle}</p>
                                        </div>

                                        <div className="flex items-center gap-2">
                                            <select
                                                aria-label={`${meta.label} hour`}
                                                value={draft.hour}
                                                onChange={(e) =>
                                                    setDraftTime({
                                                        ...draftTime,
                                                        [item.period]: { ...draft, hour: e.target.value },
                                                    })
                                                }
                                                className="px-3 py-1.5 text-sm border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                            >
                                                {hourChoices.map((h) => (
                                                    <option key={h} value={h}>
                                                        {h}
                                                    </option>
                                                ))}
                                            </select>
                                            <span className="text-slate-500 font-semibold">:</span>
                                            <select
                                                aria-label={`${meta.label} minute`}
                                                value={draft.minute}
                                                onChange={(e) =>
                                                    setDraftTime({
                                                        ...draftTime,
                                                        [item.period]: { ...draft, minute: e.target.value },
                                                    })
                                                }
                                                className="px-3 py-1.5 text-sm border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                            >
                                                {minuteChoices.map((m) => (
                                                    <option key={m} value={m}>
                                                        {m}
                                                    </option>
                                                ))}
                                            </select>
                                            <button
                                                type="button"
                                                onClick={() => handleAddTime(item.period)}
                                                className="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition"
                                            >
                                                <Plus size={15} />
                                                Add
                                            </button>
                                        </div>
                                    </div>

                                    {times.length === 0 ? (
                                        <p className="text-xs text-slate-400 italic">No time options configured</p>
                                    ) : (
                                        <div className="flex flex-wrap gap-2">
                                            {times.map((t) => (
                                                <span
                                                    key={t}
                                                    className="bg-gray-100 border border-gray-200 text-slate-700 text-xs font-semibold px-2.5 py-1 rounded-lg inline-flex items-center gap-1.5"
                                                >
                                                    {t}
                                                    <button
                                                        type="button"
                                                        onClick={() => handleRemoveTime(item.period, t)}
                                                        className="text-slate-400 hover:text-red-500 transition"
                                                        title={`Remove ${t}`}
                                                    >
                                                        <X size={13} />
                                                    </button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    <div className="mt-6 flex justify-end">
                        <button
                            type="submit"
                            disabled={isSavingTimes}
                            className="bg-emerald-500 text-white px-5 py-2 rounded-xl font-bold hover:bg-emerald-600 transition disabled:opacity-50"
                        >
                            {isSavingTimes ? 'Saving...' : 'Save'}
                        </button>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
};

export default SettingIndex;
