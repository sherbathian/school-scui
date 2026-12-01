import { useEffect, useState } from 'react';
import { api } from '../../../admin-api.js';

const blank = { title: '', body: '', expires_at: '' };

export default function BranchNotices({ school }) {
    const [items, setItems] = useState(null);
    const [canManage, setCanManage] = useState(false);
    const [draft, setDraft] = useState(blank);
    const [editing, setEditing] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const path = `schools/${school.id}/notices`;
    useEffect(() => {
        const controller = new AbortController();
        api(path, 'GET', undefined, controller.signal)
            .then(result => {
                setItems(result.data);
                setCanManage(result.can_manage);
            })
            .catch(error => {
                if (!controller.signal.aborted) setError(error.message);
            });
        return () => controller.abort();
    }, [path]);

    function reset() {
        setDraft(blank);
        setEditing(null);
    }

    async function save(id, payload) {
        setBusy(true);
        setError('');
        try {
            await api(id ? `${path}/${id}` : path, id ? 'PATCH' : 'POST', payload);
            setItems((await api(path)).data);
            if (id === editing) reset();
        } catch (error) {
            setError(error.message);
        } finally {
            setBusy(false);
        }
    }

    function submit(event) {
        event.preventDefault();
        save(editing, { ...draft, expires_at: draft.expires_at || null });
    }

    return <section className="space-y-4">
        {error && <p role="alert">{error}</p>}
        {canManage && <form onSubmit={submit} className="space-y-2">
            <h2>{editing ? 'Edit notice' : 'Create notice'}</h2>
            <fieldset disabled={busy} className="grid gap-2">
                <label>Title <input required maxLength={150} value={draft.title} onChange={event => setDraft({ ...draft, title: event.target.value })} /></label>
                <label>Body <textarea required maxLength={5000} value={draft.body} onChange={event => setDraft({ ...draft, body: event.target.value })} /></label>
                <label>Expiry date <input type="date" value={draft.expires_at} onChange={event => setDraft({ ...draft, expires_at: event.target.value })} /></label>
                <div className="flex gap-2">
                    <button className="primary-button">{editing ? 'Save notice' : 'Create draft'}</button>
                    {editing && <button type="button" onClick={reset}>Cancel</button>}
                </div>
            </fieldset>
        </form>}
        {!items && !error && <p role="status">Loading notices…</p>}
        {items?.length === 0 && <p>No notices.</p>}
        {items?.map(item => <article key={item.id} className="rounded-md border p-4 space-y-2">
            <h2>{item.title}</h2>
            {canManage && <p>Status: {item.status}</p>}
            {item.expires_at && <p>Expires {item.expires_at}</p>}
            <p className="whitespace-pre-wrap break-words">{item.body}</p>
            {canManage && item.status !== 'archived' && <div className="flex flex-wrap gap-2">
                <button type="button" disabled={busy} onClick={() => {
                    setEditing(item.id);
                    setDraft({ title: item.title, body: item.body, expires_at: item.expires_at ?? '' });
                }}>Edit</button>
                <button type="button" disabled={busy} onClick={() => save(item.id, { status: item.status === 'published' ? 'draft' : 'published' })}>
                    {item.status === 'published' ? 'Unpublish' : 'Publish'}
                </button>
                <button type="button" disabled={busy} onClick={() => {
                    if (window.confirm('Archive this notice?')) save(item.id, { status: 'archived' });
                }}>Archive</button>
            </div>}
        </article>)}
    </section>;
}
