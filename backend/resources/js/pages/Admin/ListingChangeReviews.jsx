import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { adminPath } from '../../admin-path.js';
import { api } from '../../admin-api.js';
import { AdminLayout } from '../../components/admin-layout.jsx';
import { Detail, ListingSection } from '../../components/admin-record.jsx';
import { Button } from '../../components/ui/button.jsx';

const details = {
    description: 'School overview', website_url: 'Website',
    monthly_fee: 'Monthly fee (PKR)', admission_fee: 'Admission fee (PKR)', annual_charges: 'Annual charges (PKR)',
};

function ReviewCard({ record, levels, facilities, oldNote }) {
    const [decision, setDecision] = useState('');
    const [busy, setBusy] = useState(false);
    const changes = record.changes;
    const proposed = Object.entries(details).filter(([key]) => changes[key] != null);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    return <article className="listing-full-form mb-6">
        <div className="page-heading listing-page-heading">
            <div><h2>{record.name}</h2><p>Submitted {record.submittedAt}</p></div>
            <a href={record.profileUrl} target="_blank" rel="noreferrer">View public listing</a>
        </div>
        {(proposed.length > 0 || changes.fee_level || changes.levels || changes.facilities) &&
            <ListingSection icon="directory" title="Proposed listing details" readOnly>
                {proposed.map(([key, label]) => <Detail key={key} label={label} value={changes[key]} wide={key === 'description'} />)}
                {changes.fee_level && <Detail label="Fee level" value={levels[changes.fee_level]} />}
                {changes.levels && <Detail label="Education levels to add" value={changes.levels.map(id => levels[id] || 'Unavailable').join(', ')} />}
                {changes.facilities && <Detail label="Facilities to add" value={changes.facilities.map(id => facilities[id] || 'Unavailable').join(', ')} />}
            </ListingSection>}
        {record.images.length > 0 && <ListingSection icon="listings" title="Proposed images">
            <div className="col-span-full grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {record.images.map(({ url, kind }, index) => <a key={url} href={url} target="_blank" rel="noreferrer" className="grid gap-2 rounded-lg border p-3">
                    <img src={url} alt={kind === 'logo' ? 'Proposed school logo' : 'Proposed campus photo'} loading="lazy" className="h-40 w-full rounded bg-slate-50 object-contain" />
                    <span>{kind === 'logo' ? 'View proposed logo' : `View photo ${index + 1}`}</span>
                </a>)}
            </div>
        </ListingSection>}
        <form method="post" action={adminPath(`/listing-changes/${record.id}`)} onSubmit={event => {
            if (busy) event.preventDefault();
            else setBusy(true);
        }}>
            <input type="hidden" name="_token" value={csrf ?? ''} />
            <ListingSection icon="shield" title="Review decision">
                <label>Decision<select name="decision" value={decision} onChange={event => setDecision(event.target.value)} required>
                    <option value="">Select a decision</option>
                    <option value="approved">Approve and publish</option>
                    <option value="rejected">Decline</option>
                </select></label>
                <label>Review note{decision === 'rejected' && ' (required)'}
                    <textarea name="review_note" defaultValue={oldNote ?? ''} rows={3} maxLength={500} required={decision === 'rejected'} />
                </label>
            </ListingSection>
            <div className="listing-save-bar">
                <Button type="submit" disabled={!decision || busy}>{busy ? 'Saving…' : decision === 'approved' ? 'Approve and publish' : decision === 'rejected' ? 'Decline changes' : 'Save decision'}</Button>
            </div>
        </form>
    </article>;
}

export default function ListingChangeReviews({ records, adminName, message, reviewErrors, reviewId, oldNote, levels, facilities }) {
    const [signOutError, setSignOutError] = useState('');
    async function signOut() {
        try {
            await api('logout', 'POST');
            window.location.assign(adminPath('/login'));
        } catch (error) {
            setSignOutError(error.message);
        }
    }

    return <AdminLayout screen="listing-changes" title="Listing change reviews" adminName={adminName} signOut={signOut}>
        <Head title="Listing change reviews · Schoolhouse" />
        <div className="page-heading listing-page-heading">
            <div><h1>Listing change reviews</h1><p>Review proposed changes before they appear on public listings.</p></div>
            <Button asChild variant="outline"><Link href={adminPath('/listings')}>All listings</Link></Button>
        </div>
        {message && <p id="feedback" role="status">{message}</p>}
        {(signOutError || reviewErrors.length > 0) && <div id={message ? undefined : 'feedback'} data-error role="alert">
            {signOutError && <p>{signOutError}</p>}
            {reviewErrors.map(error => <p key={error}>{error}</p>)}
        </div>}
        {records.data.length === 0 ? <ListingSection icon="claims" title="Review queue">
            <p>No listing changes awaiting review.</p>
            {records.current_page > 1 && <Link href={adminPath('/listing-changes')}>Return to the first page</Link>}
        </ListingSection> : records.data.map(record => <ReviewCard key={record.id} {...{ record, levels, facilities }}
            oldNote={String(reviewId) === String(record.id) ? oldNote : null} />)}
        {records.last_page > 1 && <nav className="pagination" aria-label="Review pages">
            {records.prev_page_url && <Button asChild variant="outline"><Link href={records.prev_page_url}>Previous</Link></Button>}
            <span>Page {records.current_page} of {records.last_page}</span>
            {records.next_page_url && <Button asChild variant="outline"><Link href={records.next_page_url}>Next</Link></Button>}
        </nav>}
    </AdminLayout>;
}
