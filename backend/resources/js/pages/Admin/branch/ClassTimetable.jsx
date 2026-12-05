import { adminPath } from '../../../admin-path.js';
import { useEffect, useState } from 'react';
import { apiRequest } from './api.js';

const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const cellKey = (day, period) => `${day}:${period}`;

function changedCells(original, edits) {
    return Object.entries(edits).flatMap(([key, value]) => {
        const subject_id = value === '' ? null : Number(value);
        if (subject_id === (original.get(key)?.subject_id ?? null)) return [];
        const [day, timetable_period_id] = key.split(':').map(Number);
        return [{ day, timetable_period_id, subject_id }];
    });
}

async function request(path, options) {
    const response = await apiRequest(path, options);
    const body = await response.json().catch(() => null);
    if (!response.ok || !body?.data) throw new Error(body?.message || `Request failed (${response.status}).`);
    return body.data;
}

export default function ClassTimetable({ schoolId, canManage, navigationGuard }) {
    const base = `/api/schools/${schoolId}`;
    const [choices, setChoices] = useState(null);
    const [selection, setSelection] = useState({ session_id: '', grade_id: '', section_id: '' });
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        const options = { signal: controller.signal };
        Promise.all([request(`${base}/sessions`, options), request(`${base}/grades`, options)])
            .then(([sessions, grades]) => {
                if (controller.signal.aborted) return;
                const active = sessions.filter(session => session.status === 'active');
                setChoices({ sessions: active, grades: grades.filter(grade => grade.status === 'active') });
                setSelection(current => ({ ...current, session_id: String(active.find(session => session.is_current)?.id ?? '') }));
            })
            .catch(failure => { if (!controller.signal.aborted) setError(failure.message); });
        return () => controller.abort();
    }, [base, revision]);

    function select(field, value) {
        if (navigationGuard?.current?.() === false) return;
        setSelection(current => ({ ...current, [field]: value, ...(field === 'grade_id' && { section_id: '' }) }));
    }

    if (!choices) return error ? <div>
        <p role="alert" data-error>{error}</p>
        <button type="button" onClick={() => { setError(''); setRevision(value => value + 1); }}>Retry</button>
    </div> : <p role="status">Loading academic setup…</p>;

    const grade = choices.grades.find(item => String(item.id) === selection.grade_id);
    const sections = (grade?.sections ?? []).filter(section => section.status === 'active');
    const ready = Object.values(selection).every(Boolean);
    const key = new URLSearchParams(selection).toString();
    return <div className="grid min-w-0 gap-4">
        <div className="grid gap-3 md:grid-cols-3">
            <Picker label="Academic session" options={choices.sessions} value={selection.session_id} onChange={value => select('session_id', value)} />
            <Picker label="Grade" options={choices.grades} value={selection.grade_id} onChange={value => select('grade_id', value)} />
            <Picker label="Section" options={sections} value={selection.section_id} onChange={value => select('section_id', value)} />
        </div>
        {ready && <div className="flex justify-end">
            <a className="admin-link-button" href={adminPath(`/branches/${schoolId}/timetable/print?${key}`)}
                target="_blank" rel="noopener noreferrer">Print</a>
        </div>}
        {ready ? <ClassGrid key={key} path={`${base}/timetable`} scope={selection} canManage={canManage} navigationGuard={navigationGuard} />
            : <p>{grade && !sections.length ? 'This grade has no active sections.' : 'Select an academic session, grade and section.'}</p>}
    </div>;
}

function Picker({ label, options, value, onChange }) {
    return <label className="grid min-w-0 gap-1 font-semibold">{label}
        <select value={value} disabled={options.length === 0} onChange={event => onChange(event.target.value)}>
            <option value="">Select {label.toLowerCase()}</option>
            {options.map(option => <option key={option.id} value={option.id}>{option.title}</option>)}
        </select>
    </label>;
}

function ClassGrid({ path, scope, canManage, navigationGuard }) {
    const [grid, setGrid] = useState(null);
    const [edits, setEdits] = useState({});
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [revision, setRevision] = useState(0);
    const url = `${path}?${new URLSearchParams(scope)}`;
    const original = new Map(grid?.slots.map(slot => [cellKey(slot.day, slot.timetable_period_id), slot]));
    const changes = changedCells(original, edits);
    const dirty = changes.length > 0;

    useEffect(() => {
        const controller = new AbortController();
        request(url, { signal: controller.signal }).then(data => {
            if (!controller.signal.aborted) setGrid(data);
        }).catch(failure => {
            if (!controller.signal.aborted) setError(failure.message);
        });
        return () => controller.abort();
    }, [url, revision]);

    useEffect(() => {
        if (!navigationGuard) return;
        navigationGuard.current = () => !saving && (!dirty || window.confirm('Leave without saving class timetable changes?'));
        return () => { navigationGuard.current = null; };
    }, [saving, dirty, navigationGuard]);

    async function save(event) {
        event.preventDefault();
        if (!canManage || !dirty || saving) return;
        setSaving(true);
        setError('');
        setNotice('');
        try {
            const data = await request(path, { method: 'PUT', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...scope, cells: changes }) });
            setGrid(data);
            setEdits({});
            setNotice('Class timetable saved.');
        } catch (failure) {
            setError(failure.message);
        } finally {
            setSaving(false);
        }
    }

    if (!grid) return error ? <div>
        <p role="alert" data-error>{error}</p>
        <button type="button" onClick={() => { setError(''); setRevision(value => value + 1); }}>Retry</button>
    </div> : <p role="status">Loading class timetable…</p>;

    if (!grid.periods.length) return <p>Set up teaching periods in the Periods and days tab first.</p>;

    return <form className="grid min-w-0 gap-4" onSubmit={save} aria-busy={saving}>
        {error && <p role="alert" data-error>{error}</p>}
        <div className="overflow-x-auto rounded-lg border border-slate-200" role="region" aria-label="Class timetable grid" tabIndex={0}>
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
                            const key = cellKey(day, period.id);
                            const slot = original.get(key);
                            const value = edits[key] ?? String(slot?.subject_id ?? '');
                            const subject = grid.subjects.find(item => String(item.id) === value);
                            const retained = value === String(slot?.subject_id ?? '');
                            const flag = (retained && slot?.conflict) ? 'Teacher conflict'
                                : ((subject && !subject.teacher) || (retained && slot?.no_teacher)) ? 'No teacher assigned' : '';
                            return <td key={day} className={`border-t border-slate-200 p-3 align-top ${flag ? 'bg-amber-50' : ''}`}>
                                {canManage ? <select className="w-full" value={value} disabled={saving}
                                    aria-label={`${weekdays[day - 1]}, ${period.name}`}
                                    onChange={event => {
                                        setEdits(current => ({ ...current, [key]: event.target.value }));
                                        setNotice('');
                                    }}>
                                    <option value="">Clear subject</option>
                                    {grid.subjects.map(item => <option key={item.id} value={item.id} disabled={!item.teacher}>
                                        {item.title} · {item.teacher?.name ?? 'No teacher assigned'}
                                    </option>)}
                                </select> : <strong>{slot?.subject_title ?? '—'}</strong>}
                                {(canManage ? subject?.teacher?.name : slot?.teacher?.name) &&
                                    <p className="text-sm text-slate-600">{canManage ? subject.teacher.name : slot.teacher.name}</p>}
                                {flag && <p className="text-sm font-semibold text-amber-900">{flag}</p>}
                            </td>;
                        })}
                </tr>)}</tbody>
            </table>
        </div>
        {canManage && <div className="flex flex-wrap items-center justify-between gap-3">
            <p role="status">{notice || (dirty ? 'Unsaved changes' : 'No changes to save')}</p>
            <button className="primary-button" type="submit" disabled={!dirty || saving}>{saving ? 'Saving…' : 'Save class timetable'}</button>
        </div>}
    </form>;
}
