import { useEffect, useState } from 'react';
import { api } from '../../../admin-api.js';

const active = items => items.filter(item => item.status === 'active');
const staffId = staff => staff ? String(staff.id) : '';
const staffName = staff => staff
    ? [staff.full_name, staff.staff_no, staff.staff_status !== 'active' ? 'Inactive' : null].filter(Boolean).join(' · ')
    : 'Unassigned';

export default function TeacherAssignments({ school, canManage }) {
    const base = `schools/${school.id}`;
    const [choices, setChoices] = useState(null);
    const [session, setSession] = useState(String(school.active_session?.id ?? ''));
    const [grade, setGrade] = useState('');
    const [section, setSection] = useState('');
    const [error, setError] = useState('');

    useEffect(() => {
        const controller = new AbortController();
        const get = resource => api(`${base}/${resource}`, 'GET', undefined, controller.signal);
        Promise.all([get('sessions'), get('grades')]).then(([sessions, grades]) => {
            const availableSessions = active(sessions.data);
            setChoices({ sessions: availableSessions, grades: active(grades.data) });
            setSession(current => availableSessions.some(item => String(item.id) === current) ? current : '');
        }).catch(failure => {
            if (!controller.signal.aborted) setError(failure.message);
        });
        return () => controller.abort();
    }, [base]);

    const sections = active(choices?.grades.find(item => String(item.id) === grade)?.sections ?? []);
    const scope = { session_id: session, grade_id: grade, section_id: section };
    const scopeKey = new URLSearchParams(scope).toString();

    return <section className="teacher-assignments min-w-0" aria-label="Teacher assignments">
        {error && <p role="alert">{error}</p>}
        {!choices && !error && <p role="status">Loading academic setup…</p>}
        {choices && <>
            <div className="user-form-grid teacher-assignment-filters">
                <ScopeSelect label="Academic session" value={session} onChange={setSession} options={choices.sessions} />
                <ScopeSelect label="Grade" value={grade} onChange={value => { setGrade(value); setSection(''); }} options={choices.grades} />
                <ScopeSelect label="Section" value={section} onChange={setSection} options={sections} disabled={!sections.length} />
            </div>
            {!choices.sessions.length || !choices.grades.length
                ? <p>Set up an active academic session and grade to view assignments.</p>
                : grade && !sections.length
                    ? <p>This grade has no active sections.</p>
                    : !(session && grade && section) && <p>Select a session, grade and section to view assignments.</p>}
            {session && grade && section && <AssignmentRegister key={scopeKey}
                path={`${base}/teaching-assignments`} scopeKey={scopeKey} canManage={canManage} />}
        </>}
    </section>;
}

function ScopeSelect({ label, value, onChange, options, disabled }) {
    return <label>{label}
        <select value={value} onChange={event => onChange(event.target.value)} disabled={disabled}>
            <option value="">Select {label.toLowerCase()}</option>
            {options.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}
        </select>
    </label>;
}

function AssignmentRegister({ path, scopeKey, canManage }) {
    const [register, setRegister] = useState(null);
    const [draft, setDraft] = useState({});
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    useEffect(() => {
        const controller = new AbortController();
        api(`${path}?${scopeKey}`, 'GET', undefined, controller.signal)
            .then(setRegister).catch(failure => {
                if (!controller.signal.aborted) setError(failure.message);
            });
        return () => controller.abort();
    }, [path, scopeKey]);

    const changed = register?.subjects.filter(row => row.id in draft && draft[row.id] !== staffId(row.staff)) ?? [];
    const classChanged = 'classTeacher' in draft && draft.classTeacher !== staffId(register?.class_teacher);
    const hasChanges = changed.length > 0 || classChanged;

    async function save(event) {
        event.preventDefault();
        if (!hasChanges || busy) return;
        setBusy(true);
        setError('');
        setNotice('');
        try {
            const payload = Object.fromEntries(new URLSearchParams(scopeKey));
            if (classChanged) payload.class_teacher_staff_id = draft.classTeacher ? Number(draft.classTeacher) : null;
            if (changed.length) payload.assignments = changed.map(row => ({
                subject_id: row.id, staff_id: draft[row.id] ? Number(draft[row.id]) : null,
            }));
            setRegister(await api(path, 'PUT', payload));
            setDraft({});
            setNotice('Teacher assignments saved.');
        } catch (failure) {
            setError(failure.message);
        } finally {
            setBusy(false);
        }
    }

    function teacherField(key, label, staff) {
        if (!canManage) return <span>{staffName(staff)}</span>;
        return <select aria-label={label} value={draft[key] ?? staffId(staff)} onChange={event => {
            setNotice('');
            setDraft(current => ({ ...current, [key]: event.target.value }));
        }}>
            <option value="">Unassigned</option>
            {staff && staff.staff_status !== 'active' && <option value={staff.id}>{staffName(staff)}</option>}
            {register.teachers.map(person => <option key={person.id} value={person.id}>{staffName(person)}</option>)}
        </select>;
    }

    if (!register) return error ? <p role="alert">{error}</p> : <p role="status">Loading assignments…</p>;
    return <form className="teacher-assignment-register" onSubmit={save} aria-busy={busy}>
        <fieldset disabled={busy}>
            <legend>Class teacher</legend>
            <div className="teacher-assignment-class">
                <p>Responsible for the whole section.</p>
                {teacherField('classTeacher', 'Class teacher', register.class_teacher)}
            </div>
        </fieldset>
        <fieldset disabled={busy}>
            <legend>Subject teachers</legend>
            {register.subjects.length ? <div className="crud-table-wrap"><table className="crud-table">
                <thead><tr><th scope="col">Subject</th><th scope="col">Teacher</th></tr></thead>
                <tbody>
                    {register.subjects.map(row => <tr key={row.id}>
                        <th scope="row">{row.title}</th><td>{teacherField(row.id, `Teacher for ${row.title}`, row.staff)}</td>
                    </tr>)}
                </tbody>
            </table></div> : <p>No subjects are linked to this grade.</p>}
        </fieldset>
        {error && <p role="alert" data-error>{error}</p>}
        {canManage ? <div className="teacher-assignment-actions">
            <p role="status">{notice || (hasChanges ? 'Unsaved changes' : 'No changes to save')}</p>
            <button className="primary-button" type="submit" disabled={!hasChanges || busy}>
                {busy ? 'Saving…' : 'Save assignments'}
            </button>
        </div> : <p>Read-only access</p>}
        {canManage && !register.teachers.length && <p>No active staff are available to assign.</p>}
    </form>;
}
