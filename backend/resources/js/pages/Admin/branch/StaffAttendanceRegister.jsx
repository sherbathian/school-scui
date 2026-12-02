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

    return <form className="admin-panel" onSubmit={save} aria-label="Staff attendance register">
        <div className="form-grid">
            <label>Attendance date
                <input type="date" value={date} max={today} disabled={saving}
                    onChange={event => changeDate(event.target.value)} />
            </label>
            <div className="admin-actions">
                <button type="button" className="admin-link-button" disabled={saving || date <= '0001-01-01'}
                    onClick={() => changeDate(shiftDay(date, -1))}>Previous day</button>
                <button type="button" className="admin-link-button" disabled={saving || date >= today}
                    onClick={() => changeDate(shiftDay(date, 1))}>Next day</button>
            </div>
            <label>Search staff
                <input type="search" placeholder="Name or staff number" value={search}
                    onChange={event => setSearch(event.target.value)} />
            </label>
        </div>
        {loading && <p role="status">Loading staff attendance…</p>}
        {error && <p role="alert">{error}</p>}
        {success && <p role="status">{success}</p>}
        {!loading && error && !rows.length && <button type="button" className="admin-link-button"
            onClick={() => { setError(''); setLoading(true); setLoadAttempt(attempt => attempt + 1); }}>Retry loading</button>}
        {!loading && (!error || rows.length > 0) && <>
            <p>{statuses.map(([value, label]) => `${label} ${totals[value]}`).join(' · ')} · Unmarked {totals.unmarked}</p>
            {canManage && <div className="admin-actions">
                <button type="button" className="admin-link-button" disabled={saving || !rows.length} onClick={markAllPresent}>Mark all present</button>
                <button type="submit" className="admin-link-button" disabled={saving || !dirty || totals.unmarked > 0}>
                    {saving ? 'Saving…' : 'Save'}
                </button>
                {dirty && <span role="status">Unsaved changes</span>}
            </div>}
            {filtered.length ? <div className="table-scroll">
                <table className="admin-table">
                    <thead><tr><th scope="col">Staff no.</th><th scope="col">Name</th><th scope="col">Status</th>
                        <th scope="col">Note</th><th scope="col">Last updated</th></tr></thead>
                    <tbody>{filtered.map(row => {
                        const name = `${row.first_name} ${row.last_name}`;
                        return <tr key={row.staff_id} className={row.status ? undefined : 'bg-amber-50'}>
                            <td>{row.staff_no}</td>
                            <th scope="row">{name}</th>
                            <td>{canManage ? <div className="flex flex-wrap gap-1" role="group" aria-label={`Status for ${name}`}>
                                {statuses.map(([value, label]) => <button key={value} type="button"
                                    className={`admin-link-button ${row.status === value ? 'bg-emerald-100 font-semibold' : ''}`}
                                    aria-pressed={row.status === value} disabled={saving}
                                    onClick={() => updateRow(row.staff_id, { status: value })}>{label}</button>)}
                            </div> : statuses.find(([value]) => value === row.status)?.[1] ?? 'Unmarked'}</td>
                            <td>{canManage ? <>
                                <input aria-label={`Note for ${name}`} value={row.note ?? ''} maxLength={200} disabled={saving}
                                    onChange={event => updateRow(row.staff_id, { note: event.target.value })} />
                                <small>{(row.note ?? '').length}/200</small>
                            </> : row.note || '—'}</td>
                            <td>{row.updated_at ? <time dateTime={row.updated_at}>{new Date(row.updated_at).toLocaleString()}</time> : '—'}</td>
                        </tr>;
                    })}</tbody>
                </table>
            </div> : <p>{rows.length ? 'No staff match your search.' : 'No active staff for this date.'}</p>}
        </>}
    </form>;
}
