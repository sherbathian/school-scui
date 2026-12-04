import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { adminPath } from '../../../admin-path.js';
import { apiRequest } from './api.js';

const emptySelection = { grade_id: '', section_id: '', subject_id: '' };
const marksText = row => row.marks ?? '';
const changed = (row, edit) => Boolean(edit && (marksText(row) !== edit.marks || row.is_absent !== edit.is_absent));
const blank = row => !row.is_absent && marksText(row) === '';

function invalidMarks(value, maximum) {
    return value !== '' && (!/^\d+(?:\.\d{1,2})?$/.test(value) || Number(value) > maximum);
}

async function request(url, options) {
    const response = await apiRequest(url, options);
    if (response.status === 204) return null;
    const payload = await response.json().catch(() => null);
    if (!response.ok || !payload) {
        const error = new Error(payload?.message ?? `Request failed (${response.status}).`);
        error.fields = payload?.errors ?? {};
        throw error;
    }
    return payload.data;
}

export default function ExamMarks({ school, exam, session, grades, subjects, canManage, teacherAssignments, navigationGuard, onBack }) {
    const [selection, setSelection] = useState(emptySelection);
    const [register, setRegister] = useState(null);
    const [edits, setEdits] = useState({});
    const [rowErrors, setRowErrors] = useState({});
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [reloadNeeded, setReloadNeeded] = useState(false);
    const [loading, setLoading] = useState(false);
    const [saving, setSaving] = useState(false);
    const [release, setRelease] = useState(null);
    const [releaseError, setReleaseError] = useState('');
    const [reason, setReason] = useState('');
    const withdrawalDialog = useRef(null);
    const [revision, setRevision] = useState(0);
    const grade = grades.find(item => String(item.id) === selection.grade_id);
    const scoped = teacherAssignments != null;
    const assignmentsForGrade = teacherAssignments?.filter(row => row.grade_id === grade?.id);
    const eligibleGrades = grades.filter(item => scoped
        ? teacherAssignments.some(row => row.grade_id === item.id)
        : exam.subjects.some(subject => subject.grade_id === item.id));
    const eligibleSections = grade?.sections.filter(section => !scoped
        || assignmentsForGrade.some(row => row.section_id === section.id));
    const eligibleSubjects = exam.subjects.filter(subject => subject.grade_id === grade?.id && (!scoped
        || assignmentsForGrade.some(row => String(row.section_id) === selection.section_id && row.subject_id === subject.subject_id)));
    const endpoint = `/api/schools/${school.id}/exams/${exam.id}/marks`;
    const ready = Object.values(selection).every(Boolean);
    const url = ready ? `${endpoint}?${new URLSearchParams(selection)}` : null;
    const cardPath = adminPath(`/branches/${school.id}/exams/${exam.id}/report-cards`);
    const cardQuery = new URLSearchParams({ grade_id: selection.grade_id, section_id: selection.section_id });
    const releasePath = endpoint.replace(/\/marks$/, '/release');
    const releaseUrl = !scoped && selection.grade_id && selection.section_id ? `${releasePath}?${cardQuery}` : null;
    const locked = scoped ? register?.locked === true : release?.state === 'released';
    const maximum = register?.subject.max_marks;
    const students = register?.students ?? [];
    const rows = students.map(row => ({ ...row, ...edits[row.student_id], marks: edits[row.student_id]?.marks ?? marksText(row) }));
    const dirty = students.some(row => changed(row, edits[row.student_id]));
    const invalid = rows.some(row => invalidMarks(row.marks, maximum));
    const entered = rows.filter(row => !blank(row) && !row.is_absent && !invalidMarks(row.marks, maximum)).length;
    const absent = rows.filter(row => row.is_absent).length;
    const unentered = rows.filter(blank).length;

    useEffect(() => {
        if (!url) return;
        const controller = new AbortController();
        setLoading(true);
        request(url, { signal: controller.signal })
            .then(result => {
                if (!controller.signal.aborted) setRegister(result);
            })
            .catch(failure => {
                if (!controller.signal.aborted) {
                    setError(failure.message);
                    setReloadNeeded(true);
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [url, revision]);

    useEffect(() => {
        if (!releaseUrl) return;
        const controller = new AbortController();
        request(releaseUrl, { signal: controller.signal })
            .then(status => { if (!controller.signal.aborted) setRelease(status); })
            .catch(failure => { if (!controller.signal.aborted) setReleaseError(failure.message); });
        return () => controller.abort();
    }, [releaseUrl, revision]);

    async function updateRelease(withdraw) {
        if (saving || dirty) return;
        setSaving(true);
        setReleaseError('');
        setNotice('');
        try {
            const action = withdraw ? `${releasePath}/withdraw` : releasePath;
            const result = await request(action, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ grade_id: selection.grade_id, section_id: selection.section_id, ...(withdraw && { reason }) }),
            });
            withdrawalDialog.current?.close();
            setRelease(current => ({ ...current, state: withdraw ? 'ready' : 'released', active_release: withdraw ? null : result }));
            setRegister(null);
            setRevision(value => value + 1);
            setNotice(withdraw ? 'Release withdrawn.' : 'Results released.');
        } catch (failure) {
            setReleaseError(failure.message);
        } finally {
            setSaving(false);
        }
    }

    function confirmNavigation() {
        return !saving && (!dirty || window.confirm('Discard unsaved marks?'));
    }

    useEffect(() => {
        if (!dirty && !saving) return;
        const confirm = () => !saving && window.confirm('Discard unsaved marks?');
        navigationGuard.current = confirm;
        const unsubscribe = router.on('before', confirm);
        const beforeUnload = event => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', beforeUnload);
        return () => {
            navigationGuard.current = null;
            unsubscribe();
            window.removeEventListener('beforeunload', beforeUnload);
        };
    }, [dirty, saving, navigationGuard]);

    function resetRegister() {
        setRegister(null);
        setEdits({});
        setRowErrors({});
        setError('');
        setNotice('');
        setReloadNeeded(false);
        setLoading(false);
    }

    function select(field, value) {
        if (!confirmNavigation()) return;
        resetRegister();
        if (field !== 'subject_id') {
            setRelease(null);
            setReleaseError('');
        }
        setSelection(current => {
            if (field === 'grade_id') return { ...emptySelection, grade_id: value };
            if (scoped && field === 'section_id') return { ...current, section_id: value, subject_id: '' };
            return { ...current, [field]: value };
        });
    }

    function edit(row, values) {
        setEdits(current => ({ ...current, [row.student_id]: { marks: row.marks, is_absent: row.is_absent, ...values } }));
        setRowErrors(current => ({ ...current, [row.student_id]: undefined }));
        setNotice('');
    }

    async function save(event) {
        event.preventDefault();
        if (!dirty || invalid || saving || reloadNeeded || locked) return;
        setSaving(true);
        setError('');
        setNotice('');
        setRowErrors({});
        let saved = false;
        try {
            const records = rows.map(({ student_id, enrollment_id, marks, is_absent }) => ({
                student_id, enrollment_id, marks: marks === '' ? null : Number(marks), is_absent,
            }));
            await request(endpoint, {
                method: 'PUT', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...selection, records }),
            });
            saved = true;
            setRegister(current => ({
                ...current,
                students: rows.map((row, index) => changed(students[index], edits[row.student_id])
                    ? { ...row, state: null, percentage: null, grade: null }
                    : row),
            }));
            setEdits({});
            setRegister(await request(url));
            try {
                setRelease(await request(releaseUrl));
                setReleaseError('');
            } catch (failure) {
                setRelease(null);
                setReleaseError(failure.message);
            }
            setNotice('Marks saved.');
        } catch (failure) {
            const fields = failure.fields ?? {};
            const messages = {};
            let stale = saved || Boolean(fields.records);
            for (const [field, errors] of Object.entries(fields)) {
                const match = /^records\.(\d+)\.(.+)$/.exec(field);
                const row = match && rows[Number(match[1])];
                if (!row) continue;
                messages[row.student_id] = [...(messages[row.student_id] ?? []), ...errors];
                stale ||= ['student_id', 'enrollment_id'].includes(match[2]);
            }
            setRowErrors(messages);
            setReloadNeeded(stale);
            setError(saved ? 'Marks saved, but the register could not reload. Select Reload register.' : failure.message);
        } finally {
            setSaving(false);
        }
    }

    function focusNext(event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const inputs = Array.from(event.currentTarget.form.querySelectorAll('input[data-mark]:enabled'));
        inputs[inputs.indexOf(event.currentTarget) + 1]?.focus();
    }

    return <section aria-labelledby="marks-register-heading" className="grid min-w-0 grid-cols-1 gap-4">
        <div className="exam-list-toolbar">
            <div>
                <h2 id="marks-register-heading">{exam.name} · {canManage ? 'Enter marks' : 'View marks'}</h2>
                <p>{school.name} · {session}</p>
            </div>
            <button type="button" disabled={saving} onClick={() => { if (confirmNavigation()) onBack(); }}>Back to exam list</button>
        </div>
        <div className="grid gap-3 sm:grid-cols-3">
            <label>Grade<select disabled={saving} value={selection.grade_id} onChange={event => select('grade_id', event.target.value)}>
                <option value="">Select grade</option>
                {eligibleGrades.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}
            </select></label>
            <label>Section<select disabled={!grade || saving} value={selection.section_id} onChange={event => select('section_id', event.target.value)}>
                <option value="">Select section</option>
                {eligibleSections?.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}
            </select></label>
            <label>Subject<select disabled={!grade || saving || (scoped && !selection.section_id)} value={selection.subject_id} onChange={event => select('subject_id', event.target.value)}>
                <option value="">Select subject</option>
                {eligibleSubjects.map(item => <option key={item.id} value={item.subject_id}>
                    {subjects.find(subject => subject.id === item.subject_id)?.title}
                </option>)}
            </select></label>
        </div>
        <p>Shows students enrolled today in the selected grade and section for this exam’s academic session.</p>
        {loading && <p role="status">Loading register…</p>}
        {notice && <p role="status">{notice}</p>}
        {error && <p role="alert" data-error>{error}</p>}
        {reloadNeeded && <div>
            <button type="button" disabled={saving} onClick={() => {
                if (!confirmNavigation()) return;
                resetRegister();
                setRevision(value => value + 1);
            }}>Reload register</button>
        </div>}
        {releaseUrl && <div className="rounded-lg border border-emerald-900/15 bg-emerald-50/60 p-3">
            <div className="exam-list-toolbar">
                <strong aria-live="polite">{locked
                    ? `Released on ${new Date(release.active_release.released_at).toLocaleDateString()} by ${release.active_release.released_by} (version ${release.active_release.version})`
                    : release?.state === 'ready' ? 'Ready to release'
                    : release?.missing_entries ? `Incomplete (${release.missing_entries} missing entries)`
                    : release ? 'Not released' : releaseError ? 'Release status unavailable' : 'Checking release status…'}</strong>
                {release?.can_release && (locked
                    ? <button type="button" disabled={saving} onClick={() => {
                        setReason('');
                        setReleaseError('');
                        withdrawalDialog.current?.showModal();
                    }}>Withdraw release</button>
                    : <button type="button" disabled={saving || dirty || release.state !== 'ready'}
                        onClick={() => updateRelease(false)}>Release results</button>)}
            </div>
            {locked && <p>Released results are locked. Withdraw the release to correct marks.</p>}
            {release?.can_release && dirty && <p>Save your marks before releasing results.</p>}
            {releaseError && <p role="alert">{releaseError}</p>}
        </div>}
        <dialog ref={withdrawalDialog} aria-labelledby="withdraw-release-heading"
            className="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border bg-white p-5 backdrop:bg-black/40"
            onCancel={event => { if (saving) event.preventDefault(); }}>
            <form onSubmit={event => { event.preventDefault(); updateRelease(true); }}>
                <h3 id="withdraw-release-heading">Withdraw release</h3>
                <label>Reason<textarea required minLength={10} maxLength={500} value={reason}
                    onChange={event => setReason(event.target.value)} disabled={saving} /></label>
                <p>{reason.length} / 500 characters · Minimum 10</p>
                {releaseError && <p role="alert">{releaseError}</p>}
                <div className="flex flex-wrap gap-2">
                    <button type="button" disabled={saving} onClick={() => {
                        setReleaseError('');
                        withdrawalDialog.current?.close();
                    }}>Cancel</button>
                    <button type="submit" disabled={saving || reason.trim().length < 10}>Withdraw release</button>
                </div>
            </form>
        </dialog>
        {register && <form className="min-w-0" onSubmit={save}>
            <div className="exam-list-toolbar">
                <strong>Maximum marks: {maximum}</strong>
                {!scoped && <a className="admin-link-button" href={`${cardPath}?${cardQuery}`} target="_blank" rel="noopener noreferrer">Print section</a>}
                <p role="status">{entered} entered · {absent} absent · {unentered} not entered{dirty ? ' · Unsaved changes' : ''}</p>
            </div>
            {!scoped && <p>Report cards use saved marks only.</p>}
            {scoped && locked && <p>Released marks are locked. Ask a Branch Admin if a correction is needed.</p>}
            {register.preview && <div className="mt-3 grid gap-1">
                <strong>{locked ? 'Released grades' : 'Examiner preview, not released'}</strong>
                <p>Pass mark: {register.scale.pass_percent}% per subject</p>
                <ul aria-label="Grade scale" className="flex flex-wrap gap-x-4 gap-y-1">
                    {Object.entries(register.scale.bands).map(([grade, minimum]) =>
                        <li key={grade}>{grade} ≥ {minimum}%</li>)}
                </ul>
            </div>}
            {rows.length ? <div className="crud-table-wrap max-w-full" tabIndex={0} role="region" aria-label="Student marks">
                <table className="crud-table">
                    <thead><tr><th scope="col">Admission no.</th><th scope="col">Student</th>
                        <th scope="col">Marks</th>{canManage && <th scope="col">Absent</th>}<th scope="col">Status</th><th scope="col">Grade</th>{!scoped && <th scope="col">Report card</th>}</tr></thead>
                    <tbody>{rows.map((row, index) => {
                        const original = students[index];
                        const rowChanged = changed(original, edits[row.student_id]);
                        const messages = rowErrors[row.student_id] ?? [];
                        const invalid = invalidMarks(row.marks, maximum);
                        const status = row.is_absent ? 'Absent' : blank(row) ? 'Not entered' : 'Scored';
                        return <tr key={row.student_id}>
                            <td>{row.admission_number}</td><th scope="row">{row.name}</th>
                            <td>{canManage ? <input data-mark inputMode="decimal" className="min-h-10 min-w-24"
                                value={row.marks} disabled={row.is_absent || saving || locked}
                                aria-label={`Marks for ${row.name} (${row.admission_number})`}
                                aria-invalid={invalid || messages.length > 0}
                                aria-describedby={invalid || messages.length ? `marks-error-${row.student_id}` : undefined}
                                onKeyDown={focusNext} onChange={event => edit(row, { marks: event.target.value })} /> : row.marks || '—'}</td>
                            {canManage && <td><label className="flex min-h-10 min-w-10 items-center justify-center">
                                <input type="checkbox" aria-label={`Absent: ${row.name} (${row.admission_number})`}
                                    checked={row.is_absent} disabled={saving || locked}
                                    onChange={event => edit(row, { marks: '', is_absent: event.target.checked })} />
                            </label></td>}
                            <td>{invalid || messages.length ? <span id={`marks-error-${row.student_id}`} role="alert">
                                {[...(invalid ? [`Enter 0 to ${maximum} with up to 2 decimals.`] : []), ...messages].join(' ')}
                            </span> : rowChanged ? (blank(row) && !blank(original) ? 'Will be cleared' : `Changed · ${status}`) : status}</td>
                            <td>{rowChanged ? '—' : original.state === 'absent' ? 'Absent'
                                : original.grade ? `${original.percentage}% · ${original.grade}` : '—'}</td>
                            {!scoped && <td><a href={`${cardPath}?${cardQuery}&student_id=${row.student_id}`}
                                target="_blank" rel="noopener noreferrer" aria-label={`Report card for ${row.name}`}>Report card</a></td>}
                        </tr>;
                    })}</tbody>
                </table>
            </div> : <p>No students match this selection.</p>}
            {canManage && <div className="exam-list-toolbar">
                <p>Saving a blank row clears its saved entry.</p>
                <button type="submit" className="primary-button" disabled={!dirty || invalid || saving || reloadNeeded || locked}>
                    {saving ? 'Saving…' : 'Save marks'}
                </button>
            </div>}
        </form>}
    </section>;
}
