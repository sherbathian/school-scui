import { useEffect, useState } from 'react';
import { adminPath } from '../../../admin-path.js';
import { apiRequest } from './api.js';

const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

function teacherQuery(session, staff, own) {
    return new URLSearchParams({ session_id: session, ...(own ? {} : { staff_id: staff }) }).toString();
}

function preferredSession(sessions) {
    return String((sessions.find(session => session.is_current) ?? sessions[0])?.id ?? '');
}

async function request(path, signal) {
    const response = await apiRequest(path, { signal });
    const body = await response.json().catch(() => null);
    if (!response.ok || !body?.data) throw new Error(body?.message || `Request failed (${response.status}).`);
    return body.data;
}

export default function TeacherTimetable({ schoolId, own = false }) {
    const base = `/api/schools/${schoolId}`;
    const path = `${base}/timetable`;
    const [sessions, setSessions] = useState(null);
    const [session, setSession] = useState('');
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        const signal = controller.signal;
        async function loadSessions() {
            const all = await request(`${base}/sessions`, signal);
            const active = all.filter(item => item.status === 'active');
            const probe = preferredSession(active);
            // Own-timetable responses supply the authoritative picker choices.
            const available = own && probe ? (await request(`${path}?session_id=${probe}`, signal)).sessions : active;
            if (signal.aborted) return;
            setSessions(available);
            setSession(preferredSession(available));
        }
        loadSessions().catch(failure => { if (!signal.aborted) setError(failure.message); });
        return () => controller.abort();
    }, [base, path, own, retry]);

    if (!sessions) return error ? <LoadError message={error} onRetry={() => {
        setError('');
        setRetry(value => value + 1);
    }} /> : <p role="status">Loading academic sessions…</p>;

    if (!sessions.length) {
        return <p>{own ? 'You have no teaching assignments in an active academic session.' : 'No active academic sessions are available.'}</p>;
    }

    return <div className="grid min-w-0 gap-4">
        <label className="grid max-w-sm gap-1 font-semibold">Academic session
            <select value={session} onChange={event => setSession(event.target.value)}>
                {sessions.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}
            </select>
        </label>
        {own ? <TeacherGrid key={session} path={path} schoolId={schoolId} query={teacherQuery(session, '', true)} />
            : <TeacherPicker key={session} path={path} schoolId={schoolId} session={session} />}
    </div>;
}

function TeacherPicker({ path, schoolId, session }) {
    const [choices, setChoices] = useState(null);
    const [staff, setStaff] = useState('');
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        request(`${path}?session_id=${session}`, controller.signal).then(data => {
            if (!controller.signal.aborted) setChoices(data.staff_choices);
        }).catch(failure => { if (!controller.signal.aborted) setError(failure.message); });
        return () => controller.abort();
    }, [path, session, retry]);

    if (!choices) return error ? <LoadError message={error} onRetry={() => {
        setError('');
        setRetry(value => value + 1);
    }} /> : <p role="status">Loading assigned teachers…</p>;

    if (!choices.length) return <p>No active teachers have assignments in this session.</p>;

    return <>
        <label className="grid max-w-sm gap-1 font-semibold">Teacher
            <select value={staff} onChange={event => setStaff(event.target.value)}>
                <option value="">Select a teacher</option>
                {choices.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}
            </select>
        </label>
        {staff && <TeacherGrid key={staff} path={path} schoolId={schoolId} query={teacherQuery(session, staff, false)} />}
    </>;
}

function TeacherGrid({ path, schoolId, query }) {
    const [grid, setGrid] = useState(null);
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        request(`${path}?${query}`, controller.signal).then(data => {
            if (!controller.signal.aborted) setGrid(data);
        }).catch(failure => { if (!controller.signal.aborted) setError(failure.message); });
        return () => controller.abort();
    }, [path, query, retry]);

    if (!grid) return error ? <LoadError message={error} onRetry={() => {
        setError('');
        setRetry(value => value + 1);
    }} /> : <p role="status">Loading teacher timetable…</p>;

    const cells = new Map();
    for (const slot of grid.slots) {
        const key = `${slot.day}:${slot.timetable_period_id}`;
        if (!cells.has(key)) cells.set(key, []);
        cells.get(key).push(slot);
    }

    return <>
        <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="font-semibold">Weekly timetable</h2>
            <a className="admin-link-button" href={adminPath(`/branches/${schoolId}/timetable/print-teacher?${query}`)}
                target="_blank" rel="noopener noreferrer">Print</a>
        </div>
        {!grid.slots.length && <p>No lessons are scheduled for this teacher.</p>}
        {!!grid.periods.length && <div className="overflow-x-auto rounded-lg border border-slate-200"
            role="region" aria-label="Teacher timetable grid" tabIndex={0}>
            <table className="w-full border-separate border-spacing-0 text-left">
                <thead className="bg-slate-100"><tr>
                    <th scope="col" className="sticky left-0 z-10 min-w-32 bg-slate-100 p-3">Period</th>
                    {grid.school_days.map(day => <th key={day} scope="col" className="min-w-44 p-3">{weekdays[day - 1]}</th>)}
                </tr></thead>
                <tbody>{grid.periods.map(period => <tr key={period.id} className={period.is_break ? 'bg-slate-100' : 'bg-white'}>
                    <th scope="row" className={`sticky left-0 z-10 border-t border-r border-slate-200 p-3 align-top ${period.is_break ? 'bg-slate-100' : 'bg-white'}`}>
                        {period.name}
                        <span className="block whitespace-nowrap text-sm font-normal text-slate-600">{period.starts_at}–{period.ends_at}</span>
                    </th>
                    {period.is_break ? <td colSpan={grid.school_days.length} className="border-t border-slate-200 p-3 text-slate-600">Break</td>
                        : grid.school_days.map(day => {
                            const slots = cells.get(`${day}:${period.id}`) ?? [];
                            return <td key={day} className={`border-t border-slate-200 p-3 align-top ${slots.some(slot => slot.conflict) ? 'bg-amber-50' : ''}`}>
                                {slots.length ? <ul className="grid gap-2">{slots.map(slot => <li key={slot.id}>
                                    <strong>{slot.class_title}</strong>
                                    <p>{slot.subject_title}</p>
                                    {slot.conflict && <p className="text-sm font-semibold text-amber-900">Teacher conflict</p>}
                                </li>)}</ul> : '—'}
                            </td>;
                        })}
                </tr>)}</tbody>
            </table>
        </div>}
    </>;
}

function LoadError({ message, onRetry }) {
    return <div>
        <p role="alert" data-error>{message}</p>
        <button type="button" onClick={onRetry}>Retry</button>
    </div>;
}
