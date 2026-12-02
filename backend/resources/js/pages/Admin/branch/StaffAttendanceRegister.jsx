import { useEffect, useState } from 'react';
import { api } from '../../../admin-api.js';

const statuses = [
    ['present', 'Present'],
    ['absent', 'Absent'],
    ['late', 'Late'],
    ['leave', 'Leave'],
];

function utcDay() {
    return new Date().toISOString().slice(0, 10);
}

function shiftDay(date, offset) {
    const day = new Date(`${date}T00:00:00Z`);
    day.setUTCDate(day.getUTCDate() + offset);
    return day.toISOString().slice(0, 10);
}

export default function StaffAttendanceRegister({ schoolId, canManage }) {
    const today = utcDay();
    const [date, setDate] = useState(utcDay);
    const [rows, setRows] = useState([]);
    const [savedRows, setSavedRows] = useState([]);
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');
    const [loadAttempt, setLoadAttempt] = useState(0);
    const endpoint = `schools/${schoolId}/staff-attendance`;
    const register = `${endpoint}?attendance_date=${encodeURIComponent(date)}`;

    useEffect(() => {
        const controller = new AbortController();
        api(register, 'GET', undefined, controller.signal)
            .then(({ data }) => {
                if (controller.signal.aborted) return;
                setRows(data);
                setSavedRows(data);
                setLoading(false);
            })
            .catch(failure => {
                if (controller.signal.aborted) return;
                setError(failure.message || 'Unable to load staff attendance.');
                setLoading(false);
            });
        return () => controller.abort();
    }, [register, loadAttempt]);

    const dirty = rows.some((row, index) => row.status !== savedRows[index]?.status
        || (row.note ?? '') !== (savedRows[index]?.note ?? ''));
    const totals = { present: 0, absent: 0, late: 0, leave: 0, unmarked: 0 };
    for (const row of rows) totals[row.status ?? 'unmarked']++;
    const term = search.trim().toLowerCase();
    const filtered = rows.filter(row =>
        `${row.first_name} ${row.last_name} ${row.staff_no}`.toLowerCase().includes(term));

    function changeDate(next) {
        if (!next || next === date || next > today || saving) return;
        if (dirty && !window.confirm('Discard unsaved attendance changes?')) return;
        setRows([]);
        setSavedRows([]);
        setError('');
        setSuccess('');
        setLoading(true);
        setDate(next);
    }

    function updateRow(staffId, change) {
        setSuccess('');
        setRows(current => current.map(row => row.staff_id === staffId ? { ...row, ...change } : row));
    }

    function markAllPresent() {
        setSuccess('');
        setRows(current => current.map(row => ({ ...row, status: 'present' })));
    }

    async function save(event) {
        event.preventDefault();
        if (!canManage || !dirty || totals.unmarked || loading || saving) return;
        setSaving(true);
        setError('');
        setSuccess('');
        let posted = false;
        try {
            await api(endpoint, 'PUT', {
                attendance_date: date,
                records: rows.map(({ staff_id, status, note }) => ({ staff_id, status, note: note || null })),
            });
            posted = true;
            const { data } = await api(register);
            setRows(data);
            setSavedRows(data);
            setSuccess('Staff attendance saved.');
        } catch (failure) {
            const message = failure.message || 'The request could not be completed.';
            setError(posted ? `Attendance was saved, but the register could not reload. ${message}` : message);
        } finally {
            setSaving(false);
        }
    }

    return <form className="overflow-hidden rounded-xl border border-slate-200 bg-white" onSubmit={save} aria-label="Staff attendance register">
        <div className="flex flex-wrap items-end gap-x-6 gap-y-4 border-b border-slate-200 bg-slate-50/70 p-4 sm:p-5">
            <div className="flex flex-wrap items-end gap-2">
                <label className="grid min-w-0 gap-1.5 text-sm font-medium">Attendance date
                    <input className="w-40" type="date" value={date} max={today} disabled={saving}
                        onChange={event => changeDate(event.target.value)} />
                </label>
                <div className="flex gap-1.5">
                    <button type="button" className="admin-link-button" disabled={saving || date <= '0001-01-01'}
                        onClick={() => changeDate(shiftDay(date, -1))}>Previous day</button>
                    <button type="button" className="admin-link-button" disabled={saving || date >= today}
                        onClick={() => changeDate(shiftDay(date, 1))}>Next day</button>
                </div>
            </div>
            <label className="grid w-full gap-1.5 text-sm font-medium sm:w-64 sm:grow lg:ml-auto lg:max-w-xs">Search staff
                <input type="search" placeholder="Name or staff number" value={search}
                    onChange={event => setSearch(event.target.value)} />
            </label>
        </div>
        <div className="space-y-4 p-4 sm:p-5">
            {loading && <p className="text-sm text-slate-600" role="status">Loading staff attendance…</p>}
            {error && <p className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{error}</p>}
            {success && <p className="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-900" role="status">{success}</p>}
            {!loading && error && !rows.length && <button type="button" className="admin-link-button"
                onClick={() => { setError(''); setLoading(true); setLoadAttempt(attempt => attempt + 1); }}>Retry loading</button>}
            {!loading && (!error || rows.length > 0) && <>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <dl className="flex flex-wrap gap-1.5 text-sm">
                        {[...statuses, ['unmarked', 'Unmarked']].map(([value, label]) =>
                            <div key={value} className={`flex items-center gap-2 rounded-md border px-2.5 py-1.5 ${value === 'unmarked' && totals.unmarked
                                ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-slate-200 bg-slate-50 text-slate-700'}`}>
                                <dt>{label}</dt><dd className="font-semibold tabular-nums">{totals[value]}</dd>
                            </div>)}
                    </dl>
                    {canManage && <div className="flex flex-wrap items-center gap-2">
                        {dirty && <span className="mr-1 text-sm font-medium text-amber-800" role="status">Unsaved changes</span>}
                        <button type="button" className="admin-link-button" disabled={saving || !rows.length}
                            onClick={markAllPresent}>Mark all present</button>
                        <button type="submit" className="admin-link-button" disabled={saving || !dirty || totals.unmarked > 0}>
                            {saving ? 'Saving…' : 'Save'}
                        </button>
                    </div>}
                </div>
                {filtered.length ? <div className="overflow-x-auto rounded-lg border border-slate-200">
                    <table className="admin-table w-full">
                        <thead className="bg-slate-50"><tr><th scope="col">Staff no.</th><th scope="col">Name</th><th scope="col">Status</th>
                            <th scope="col">Note</th><th scope="col">Last updated</th></tr></thead>
                        <tbody>{filtered.map(row => {
                            const name = `${row.first_name} ${row.last_name}`;
                            return <tr key={row.staff_id} className={row.status ? undefined : 'bg-amber-50/60'}>
                                <td className="whitespace-nowrap tabular-nums">{row.staff_no}</td>
                                <th scope="row" className="min-w-32">{name}</th>
                                <td>{canManage ? <div className="flex min-w-48 flex-wrap gap-1.5" role="group" aria-label={`Status for ${name}`}>
                                    {statuses.map(([value, label]) => <button key={value} type="button"
                                        className={`admin-link-button ${row.status === value ? 'bg-emerald-100 font-semibold' : ''}`}
                                        aria-pressed={row.status === value} disabled={saving}
                                        onClick={() => updateRow(row.staff_id, { status: value })}>{label}</button>)}
                                </div> : statuses.find(([value]) => value === row.status)?.[1] ?? 'Unmarked'}</td>
                                <td className="min-w-48">{canManage ? <div className="grid gap-1">
                                    <input className="w-full" aria-label={`Note for ${name}`} value={row.note ?? ''} maxLength={200} disabled={saving}
                                        onChange={event => updateRow(row.staff_id, { note: event.target.value })} />
                                    <small className="text-right tabular-nums text-slate-600">{(row.note ?? '').length}/200</small>
                                </div> : <span className="break-words">{row.note || '—'}</span>}</td>
                                <td className="whitespace-nowrap text-sm text-slate-600">{row.updated_at
                                    ? <time dateTime={row.updated_at}>{new Date(row.updated_at).toLocaleString()}</time> : '—'}</td>
                            </tr>;
                        })}</tbody>
                    </table>
                </div> : <p className="rounded-lg border border-dashed border-slate-200 px-4 py-8 text-center text-sm text-slate-600">
                    {rows.length ? 'No staff match your search.' : 'No active staff for this date.'}
                </p>}
            </>}
        </div>
    </form>;
}
