import { useEffect, useRef, useState } from 'react';
import ClassTimetable from './ClassTimetable.jsx';
import TeacherTimetable from './TeacherTimetable.jsx';
import { apiRequest } from './api.js';

const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const newPeriod = { name: '', starts_at: '', ends_at: '', is_break: false };

function validate({ school_days, periods }) {
    const errors = {};
    if (!school_days.length) errors.school_days = 'Select at least one school day.';
    if (!periods.some(period => !period.is_break)) errors.periods = 'Add at least one teaching period.';
    const names = periods.map(period => period.name.trim().toLowerCase());
    periods.forEach((period, index) => {
        const key = `periods.${index}`;
        if (!names[index]) errors[`${key}.name`] = 'Enter a period name.';
        else if (names.indexOf(names[index]) !== names.lastIndexOf(names[index])) errors[`${key}.name`] = 'Use a unique name.';
        if (!period.starts_at) errors[`${key}.starts_at`] = 'Enter a start time.';
        if (!period.ends_at) errors[`${key}.ends_at`] = 'Enter an end time.';
        else if (period.starts_at && period.starts_at >= period.ends_at) errors[`${key}.ends_at`] = 'End time must be after start time.';
        const previousEnd = periods[index - 1]?.ends_at;
        if (previousEnd && period.starts_at && previousEnd > period.starts_at) {
            errors[`${key}.starts_at`] = 'Periods must be chronological and cannot overlap.';
        }
    });
    return errors;
}

function payload({ school_days, periods }) {
    return { school_days, periods: periods.map(({ id, name, starts_at, ends_at, is_break }) => ({
        ...(id == null ? {} : { id }), name: name.trim(), starts_at, ends_at, is_break,
    })) };
}

async function request(path, options) {
    const response = await apiRequest(path, options);
    const body = await response.json().catch(() => null);
    if (!response.ok || !body?.data) {
        const error = new Error(body?.message || `Request failed (${response.status}).`);
        error.fields = body?.errors ?? {};
        throw error;
    }
    return body.data;
}

export default function TimetableSetup({ schoolId, access, navigationGuard }) {
    const own = access === 'own';
    const [selectedTab, setTab] = useState('class');
    const tab = own ? 'own' : selectedTab;
    const tabs = own ? [['own', 'My timetable']]
        : [['class', 'Class timetable'], ['teacher', 'By teacher'], ['periods', 'Periods and days']];
    const guard = useRef(null);
    const activeGuard = navigationGuard ?? guard;
    function selectTab(next) {
        if (next === tab || activeGuard.current?.() === false) return false;
        setTab(next);
        return true;
    }

    return <section aria-label="Timetable" className="min-w-0">
        <div role="tablist" aria-label="Timetable views" className="mb-4 flex flex-wrap gap-2 border-b border-slate-200">
            {tabs.map(([id, label], index) => <button key={id} type="button" role="tab" id={`timetable-${id}-tab`}
                aria-controls="timetable-panel" aria-selected={tab === id} tabIndex={tab === id ? 0 : -1}
                className={tab === id ? 'border-b-2 border-emerald-700 font-semibold' : undefined}
                onClick={() => selectTab(id)} onKeyDown={event => {
                    if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                    event.preventDefault();
                    const offset = event.key === 'ArrowRight' ? 1 : -1;
                    const next = tabs[(index + offset + tabs.length) % tabs.length][0];
                    if (selectTab(next)) document.getElementById(`timetable-${next}-tab`)?.focus();
                }}>{label}</button>)}
        </div>
        <div role="tabpanel" id="timetable-panel" aria-labelledby={`timetable-${tab}-tab`}>
            {tab === 'class' && <ClassTimetable schoolId={schoolId} canManage={access === 'manage'} navigationGuard={activeGuard} />}
            {tab === 'periods' && <PeriodsAndDays schoolId={schoolId} canManage={access === 'manage'} navigationGuard={activeGuard} />}
            {(tab === 'teacher' || tab === 'own') && <TeacherTimetable key={tab} schoolId={schoolId} own={own} />}
        </div>
    </section>;
}

function PeriodsAndDays({ schoolId, canManage, navigationGuard }) {
    const path = `/api/schools/${schoolId}/timetable/setup`;
    const [saved, setSaved] = useState(null);
    const [draft, setDraft] = useState(null);
    const [busy, setBusy] = useState(false);
    const [failure, setFailure] = useState(null);
    const [notice, setNotice] = useState('');
    const [revision, setRevision] = useState(0);
    const nextKey = useRef(0);
    const dirty = draft && JSON.stringify(payload(draft)) !== JSON.stringify(payload(saved));
    const errors = canManage && draft ? validate(draft) : {};

    useEffect(() => {
        const controller = new AbortController();
        request(path, { signal: controller.signal }).then(data => {
            if (controller.signal.aborted) return;
            setSaved(data);
            setDraft(data);
        }).catch(error => {
            if (!controller.signal.aborted) setFailure(error);
        });
        return () => controller.abort();
    }, [path, revision]);

    useEffect(() => {
        if (!navigationGuard) return;
        navigationGuard.current = () => !busy && (!dirty || window.confirm('Leave without saving timetable changes?'));
        return () => { navigationGuard.current = null; };
    }, [busy, dirty, navigationGuard]);

    function edit(change) {
        setFailure(null);
        setNotice('');
        setDraft(change);
    }

    function editPeriod(index, change) {
        edit({ ...draft, periods: draft.periods.map((period, i) => i === index ? { ...period, ...change } : period) });
    }

    function move(index, offset) {
        const periods = [...draft.periods];
        const [period] = periods.splice(index, 1);
        periods.splice(index + offset, 0, period);
        edit({ ...draft, periods });
    }

    async function save(event) {
        event.preventDefault();
        if (!canManage || !dirty || busy || Object.keys(errors).length) return;
        setBusy(true);
        setFailure(null);
        setNotice('');
        try {
            const data = await request(path, {
                method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload(draft)),
            });
            setSaved(data);
            setDraft(data);
            setNotice('Timetable setup saved.');
        } catch (error) {
            setFailure(error);
        } finally {
            setBusy(false);
        }
    }

    if (!draft) {
        return failure ? <div>
            <p role="alert" data-error>{failure.message}</p>
            <button type="button" onClick={() => { setFailure(null); setRevision(value => value + 1); }}>Retry</button>
        </div> : <p role="status">Loading timetable setup…</p>;
    }

    const fieldErrors = Object.values(failure?.fields ?? {}).flat();
    const showErrors = dirty || draft.periods.length > 0;
    function input(period, i, field, label, type = 'text') {
        const error = showErrors && errors[`periods.${i}.${field}`];
        const errorId = `timetable-error-${i}-${field}`;
        return canManage ? <label className="grid min-w-0 gap-1">
            <span className="md:sr-only">{label}</span>
            <input type={type} value={period[field]} maxLength={field === 'name' ? 40 : undefined}
                aria-label={`Period ${i + 1} ${label.toLowerCase()}`} aria-invalid={Boolean(error)}
                aria-describedby={error ? errorId : undefined} onChange={event => editPeriod(i, { [field]: event.target.value })} />
            {error && <small id={errorId} className="text-red-800">{error}</small>}
        </label> : <span className="break-words"><span className="mr-1 text-slate-600 md:sr-only">{label}:</span>{period[field]}</span>;
    }

    return <form className="grid gap-5" onSubmit={save} aria-busy={busy}>
        {failure && <div role="alert" data-error>
            <p>{failure.message}</p>
            {fieldErrors.length > 0 && <ul className="list-disc pl-5">{fieldErrors.map((message, i) => <li key={i}>{message}</li>)}</ul>}
        </div>}
        <fieldset disabled={busy} className="min-w-0">
            <legend className="mb-2 font-semibold">School days</legend>
            {canManage ? <div className="flex flex-wrap gap-x-4 gap-y-2">
                {weekdays.map((day, i) => <label key={day} className="inline-flex items-center gap-2">
                    <input type="checkbox" checked={draft.school_days.includes(i + 1)} onChange={event => {
                        const school_days = event.target.checked ? [...draft.school_days, i + 1].sort((a, b) => a - b)
                            : draft.school_days.filter(item => item !== i + 1);
                        edit({ ...draft, school_days });
                    }} />{day}
                </label>)}
            </div> : <p>{draft.school_days.map(day => weekdays[day - 1]).join(', ')}</p>}
            {saved.uses_default_school_days && !dirty && <p className="mt-2 text-sm text-slate-600">Default school days</p>}
            {errors.school_days && <p className="text-red-800">{errors.school_days}</p>}
        </fieldset>
        <fieldset disabled={busy} className="min-w-0">
            <legend className="mb-1 font-semibold">Periods</legend>
            <p className="mb-3 text-sm text-slate-600">You can change period times. A period used by the timetable cannot be removed.</p>
            {draft.periods.length === 0 && <p>No periods have been set up.</p>}
            {draft.periods.length > 0 && <div role="table" aria-label="Periods" className="overflow-hidden rounded-lg border border-slate-200">
                <div role="row" className="hidden grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_5rem_12rem] gap-3 bg-slate-100 p-3 md:grid">
                    {['Name', 'Start', 'End', 'Break', ...(canManage ? ['Actions'] : [])].map(label =>
                        <span role="columnheader" key={label}>{label}</span>)}
                </div>
                {draft.periods.map((period, i) => <div role="row" key={period.id ?? period.key}
                    className="grid grid-cols-2 items-start gap-3 border-t border-slate-200 p-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_5rem_12rem]">
                    <div role="cell" className="col-span-2 min-w-0 md:col-span-1">{input(period, i, 'name', 'Name')}</div>
                    <div role="cell">{input(period, i, 'starts_at', 'Start', 'time')}</div>
                    <div role="cell">{input(period, i, 'ends_at', 'End', 'time')}</div>
                    <div role="cell">{canManage ? <label className="inline-flex items-center gap-2">
                        <input type="checkbox" checked={period.is_break} aria-label={`Period ${i + 1} break`}
                            onChange={event => editPeriod(i, { is_break: event.target.checked })} />Break
                    </label> : period.is_break ? 'Break' : 'Teaching period'}</div>
                    {canManage && <div role="cell" className="col-span-2 flex flex-wrap gap-1 md:col-span-1">
                        <button type="button" disabled={!i} aria-label={`Move period ${i + 1} up`} onClick={() => move(i, -1)}>↑</button>
                        <button type="button" disabled={i === draft.periods.length - 1} aria-label={`Move period ${i + 1} down`} onClick={() => move(i, 1)}>↓</button>
                        <button type="button" aria-label={`Remove period ${i + 1}`}
                            onClick={() => edit({ ...draft, periods: draft.periods.filter((_, index) => i !== index) })}>Remove</button>
                    </div>}
                </div>)}
            </div>}
            {showErrors && errors.periods && <p className="mt-2 text-red-800">{errors.periods}</p>}
            {canManage && <button type="button" className="mt-3" disabled={draft.periods.length >= 12}
                onClick={() => edit({ ...draft, periods: [...draft.periods, { ...newPeriod, key: `new-${nextKey.current++}` }] })}>Add period</button>}
        </fieldset>
        {canManage && <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3">
            <p role="status">{notice || (dirty ? 'Unsaved changes' : 'No changes to save')}</p>
            <button className="primary-button" type="submit" disabled={busy || !dirty || Object.keys(errors).length > 0}>
                {busy ? 'Saving…' : 'Save timetable setup'}
            </button>
        </div>}
    </form>;
}
