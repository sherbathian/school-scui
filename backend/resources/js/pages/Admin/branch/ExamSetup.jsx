import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import ExamMarks from './ExamMarks.jsx';
import { apiRequest } from './api.js';

async function request(path, options) {
    const response = await apiRequest(path, options);
    if (response.status === 204) return null;

    const payload = await response.json().catch(() => null);
    if (!response.ok || !payload) {
        const error = new Error(payload?.message || `Request failed (${response.status}).`);
        error.fields = payload?.errors ?? {};
        throw error;
    }
    return payload.data;
}

const blank = { name: '', school_session_id: '', starts_on: '', ends_on: '' };
const subjectKey = (gradeId, subjectId) => `${gradeId}:${subjectId}`;
const examList = path => `${path}?include_archived=1`;

export default function ExamSetup({ school, canManage, examMarks, navigationGuard }) {
    const { teacherMarkAssignments = [], teacherMarksReadOnly = false } = usePage().props;
    const teacherMode = examMarks === 'teacher';
    const assignedRegisters = exam => teacherMarkAssignments.filter(row =>
        row.school_session_id === exam.school_session_id && exam.subjects.some(subject =>
            subject.grade_id === row.grade_id && subject.subject_id === row.subject_id));
    const canManageMarks = examMarks === 'manage' || (teacherMode && !teacherMarksReadOnly);
    const [marksExam, setMarksExam] = useState(null);
    const [data, setData] = useState(null);
    const [editing, setEditing] = useState(false);
    const [id, setId] = useState(null);
    const [draft, setDraft] = useState(() => ({ ...blank, school_session_id: school.active_session?.id ?? '' }));
    const [selectedGrades, setSelectedGrades] = useState([]);
    const [marks, setMarks] = useState({});
    const [showArchived, setShowArchived] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [fields, setFields] = useState({});
    const [notice, setNotice] = useState('');
    const base = `/api/schools/${school.id}`;
    const path = `${base}/exams`;

    useEffect(() => {
        const controller = new AbortController();
        const get = url => request(url, { signal: controller.signal });
        Promise.all([get(examList(path)), get(`${base}/sessions`), get(`${base}/grades`), get(`${base}/subjects`)])
            .then(([exams, sessions, grades, subjects]) => setData({ exams, sessions, grades, subjects }))
            .catch(failure => {
                if (!controller.signal.aborted) setError(failure.message);
            });
        return () => controller.abort();
    }, [base, path]);

    function open(exam) {
        const subjects = exam?.subjects ?? [];
        setId(exam?.id ?? null);
        setEditing(canManage);
        setDraft({
            name: exam?.name ?? '',
            school_session_id: exam?.school_session_id ?? school.active_session?.id ?? '',
            starts_on: exam?.starts_on ?? '',
            ends_on: exam?.ends_on ?? '',
        });
        setSelectedGrades([...new Set(subjects.map(row => row.grade_id))]);
        setMarks(Object.fromEntries(subjects.map(row => [subjectKey(row.grade_id, row.subject_id), String(row.max_marks)])));
        setFields({});
        setError('');
        setNotice('');
    }

    function closeEditor() {
        setEditing(false);
        setId(null);
        setFields({});
        setError('');
    }

    async function mutate(url, options, success, onSuccess, mapFields = fields => fields) {
        setBusy(true);
        setError('');
        setFields({});
        setNotice('');
        try {
            const exam = await request(url, options);
            onSuccess?.(exam);
            setNotice(success);
            const exams = await request(examList(path));
            setData(current => ({ ...current, exams }));
        } catch (failure) {
            setError(failure.message);
            setFields(mapFields(failure.fields ?? {}));
        } finally {
            setBusy(false);
        }
    }

    function save(event) {
        event.preventDefault();
        const subjects = [];
        const invalid = {};
        for (const gradeId of selectedGrades) {
            for (const subject of linkedSubjects(gradeId)) {
                const key = subjectKey(gradeId, subject.id);
                const value = marks[key] ?? '';
                if (!value) continue;
                if (!/^\d+$/.test(value) || Number(value) < 1 || Number(value) > 1000) {
                    invalid[key] = ['Enter a whole number from 1 to 1,000.'];
                    continue;
                }
                subjects.push({ grade_id: gradeId, subject_id: subject.id, max_marks: Number(value) });
            }
        }
        if (!subjects.length) invalid.subjects = ['Enter maximum marks for at least one subject.'];
        if (draft.starts_on && draft.ends_on && draft.ends_on < draft.starts_on) {
            invalid.ends_on = ['End date must be on or after the start date.'];
        }
        if (Object.keys(invalid).length) {
            setFields(invalid);
            setNotice('');
            setError('Check the highlighted exam fields.');
            return;
        }

        mutate(id ? `${path}/${id}` : path, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...draft, subjects }),
        }, 'Exam saved.', closeEditor, errors => Object.entries(errors).reduce((mapped, [field, messages]) => {
            const index = /^subjects\.(\d+)(?:\.|$)/.exec(field)?.[1];
            const row = subjects[index];
            const key = row ? subjectKey(row.grade_id, row.subject_id) : field;
            mapped[key] = [...(mapped[key] ?? []), ...messages];
            return mapped;
        }, {}));
    }

    const errorMessage = field => fields[field]?.length ? <small role="alert">{fields[field].join(' ')}</small> : null;
    const linkedSubjects = gradeId => data.subjects.filter(subject => subject.grades.some(grade => grade.id === gradeId));

    if (!data) return error ? <p role="alert">{error}</p> : <p role="status">Loading exams…</p>;

    const exams = data.exams.filter(exam => showArchived || !exam.archived_at);
    const selected = data.exams.find(exam => exam.id === id);
    const sessionName = sessionId => data.sessions.find(session => session.id === Number(sessionId))?.title ?? '—';
    if (marksExam && examMarks) {
        return <ExamMarks school={school} exam={marksExam} session={sessionName(marksExam.school_session_id)}
            grades={data.grades} subjects={data.subjects} canManage={canManageMarks}
            teacherAssignments={teacherMode ? assignedRegisters(marksExam) : null}
            navigationGuard={navigationGuard} onBack={() => setMarksExam(null)} />;
    }
    const details = exam => (
        <div className="crud-table-wrap">
            <table className="crud-table">
                <thead><tr><th scope="col">Grade</th><th scope="col">Subject</th><th scope="col">Maximum marks</th></tr></thead>
                <tbody>{exam.subjects.map(row => <tr key={row.id}>
                    <td>{data.grades.find(grade => grade.id === row.grade_id)?.title}</td>
                    <td>{data.subjects.find(subject => subject.id === row.subject_id)?.title}</td>
                    <td>{row.max_marks}</td>
                </tr>)}</tbody>
            </table>
        </div>
    );

    return <div aria-label="Exam setup" role="region" className="min-w-0">
        {error && <p role="alert" data-error>{error}</p>}
        {notice && <p role="status">{notice}</p>}
        {!editing && <div aria-labelledby="exam-list-heading" role="region">
            <div className="exam-list-toolbar">
                <h2 id="exam-list-heading">Exam list</h2>
                {canManage ? <div className="exam-list-controls exam-list-actions">
                    <label className="exam-archive-filter">
                        <input type="checkbox" checked={showArchived} onChange={event => setShowArchived(event.target.checked)} />
                        Show archived
                    </label>
                    <button className="primary-button" type="button" disabled={busy} onClick={() => open(null)}>New exam</button>
                </div> : <details onToggle={event => setShowArchived(event.currentTarget.open)}>
                    <summary>Include archived exams</summary>
                </details>}
            </div>
            {exams.length ? <div className="crud-table-wrap">
                <table className="crud-table">
                    <thead><tr><th scope="col">Exam</th><th scope="col">Academic session</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Grades</th><th scope="col">Subjects</th><th scope="col">Actions</th></tr></thead>
                    <tbody>{exams.map(exam => <tr key={exam.id}>
                        <th scope="row">{exam.name} {exam.archived_at && <small className="status-badge">Archived</small>}</th>
                        <td>{sessionName(exam.school_session_id)}</td><td>{exam.starts_on || '—'}</td><td>{exam.ends_on || '—'}</td>
                        <td>{new Set(exam.subjects.map(row => row.grade_id)).size}</td>
                        <td>{exam.subjects.length}</td>
                        <td><div className="flex flex-wrap gap-2"><button type="button" disabled={busy} onClick={() => open(exam)} aria-label={`${canManage ? 'Edit' : 'View'} ${exam.name}`}>
                            {canManage ? 'Edit' : 'View'}
                        </button>
                            {examMarks && !exam.archived_at && (!teacherMode || assignedRegisters(exam).length > 0) && <button type="button" disabled={busy} onClick={() => setMarksExam(exam)}>
                                {canManageMarks ? 'Enter marks' : 'View marks'}
                            </button>}
                        </div></td>
                    </tr>)}</tbody>
                </table>
            </div> : <p>No exams to display.</p>}
        </div>}

        {!canManage && selected && <section aria-label="Exam details">
            <h2>{selected.name}</h2>
            <p>{school.name} · {sessionName(selected.school_session_id)}</p>
            {details(selected)}
        </section>}

        {canManage && editing && <form className="exam-editor" onSubmit={save}>
            <div className="exam-list-toolbar">
                <div>
                    <h2>{id ? 'Edit exam' : 'New exam'}</h2>
                    <p>{school.name} · {sessionName(draft.school_session_id)}</p>
                </div>
                <button type="button" disabled={busy} onClick={closeEditor}>Back to exam list</button>
            </div>
            <fieldset disabled={busy}>
                <div className="user-form-grid">
                    <label>Exam name<input required maxLength={120} value={draft.name}
                        onChange={event => setDraft({ ...draft, name: event.target.value })} />{errorMessage('name')}</label>
                    <label>Academic session<select required value={draft.school_session_id}
                        onChange={event => setDraft({ ...draft, school_session_id: event.target.value })}>
                        <option value="">Select an academic session</option>
                        {data.sessions.map(session => <option key={session.id} value={session.id}>{session.title}</option>)}
                    </select>{errorMessage('school_session_id')}</label>
                    <label>Start date<input type="date" value={draft.starts_on}
                        onChange={event => setDraft({ ...draft, starts_on: event.target.value })} />{errorMessage('starts_on')}</label>
                    <label>End date<input type="date" value={draft.ends_on}
                        onChange={event => setDraft({ ...draft, ends_on: event.target.value })} />{errorMessage('ends_on')}</label>
                </div>
                <fieldset className="section-checklist">
                    <legend>Grades</legend>
                    {data.grades.map(grade => <label key={grade.id}>
                        <input type="checkbox" checked={selectedGrades.includes(grade.id)} onChange={event => setSelectedGrades(current =>
                            event.target.checked ? [...current, grade.id] : current.filter(value => value !== grade.id))} />
                        {grade.title}
                    </label>)}
                    {!data.grades.length && <p>Add a grade in Academic setup first.</p>}
                </fieldset>
                {errorMessage('subjects')}
                {data.grades.filter(grade => selectedGrades.includes(grade.id)).map(grade => <section key={grade.id}>
                    <h3>Grade {grade.title}</h3>
                    {linkedSubjects(grade.id).length ? <div className="crud-table-wrap">
                        <table className="crud-table">
                            <thead><tr><th scope="col">Subject</th><th scope="col">Maximum marks</th></tr></thead>
                            <tbody>{linkedSubjects(grade.id).map(subject => {
                                const key = subjectKey(grade.id, subject.id);
                                return <tr key={key}><th scope="row">{subject.title}</th><td>
                                    <input aria-label={`Maximum marks for ${grade.title} · ${subject.title}`}
                                        aria-invalid={Boolean(fields[key])} inputMode="numeric" value={marks[key] ?? ''}
                                        onChange={event => setMarks({ ...marks, [key]: event.target.value })} />
                                    {errorMessage(key)}
                                </td></tr>;
                            })}</tbody>
                        </table>
                    </div> : <p>No subjects linked to this grade.</p>}
                </section>)}
                <div className="exam-list-controls">
                    <button className="primary-button" type="submit">{busy ? 'Working…' : 'Save'}</button>
                    {selected && <>
                        <button type="button" onClick={() => mutate(`${path}/${id}/${selected.archived_at ? 'unarchive' : 'archive'}`, {
                            method: 'POST',
                        }, selected.archived_at ? 'Exam unarchived.' : 'Exam archived.')}>{selected.archived_at ? 'Unarchive' : 'Archive'}</button>
                        <button type="button" onClick={() => {
                            if (window.confirm(`Delete “${selected.name}”?`)) {
                                mutate(`${path}/${id}`, { method: 'DELETE' }, 'Exam deleted.', closeEditor);
                            }
                        }}>Delete</button>
                    </>}
                </div>
            </fieldset>
        </form>}
    </div>;
}
