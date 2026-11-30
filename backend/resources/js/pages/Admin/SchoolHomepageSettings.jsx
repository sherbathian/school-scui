import { useState } from 'react';
import { Input } from '../../components/ui/input.jsx';

const presets = [
    ['', 'Theme default', []],
    ['navy-red', 'Navy and Red', ['#0B1F3A', '#B91C1C', '#D97706']],
    ['green-amber', 'Green and Amber', ['#174638', '#A64C00', '#E9A21A']],
    ['blue-orange', 'Blue and Orange', ['#2448A0', '#C2410C', '#0F766E']],
];

const copyFields = [
    ['about_heading', 'About heading', 180, false],
    ['about_intro', 'About introduction', 2000, true],
    ['vision', 'Vision', 1000, true],
    ['mission', 'Mission', 1000, true],
];

function readSettings(raw) {
    try {
        const parsed = raw ? JSON.parse(raw) : {};
        return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null;
    } catch {
        return null;
    }
}

export default function SchoolHomepageSettings({ name, value }) {
    const [json, setJson] = useState(() => typeof value === 'string' ? value : JSON.stringify(value));
    const settings = readSettings(json);
    const [, , colors] = presets.find(([key]) => key === settings?.color_scheme) ?? presets[0];

    function update(key, value) {
        const next = { ...settings };
        if (value) {
            next[key] = value;
        } else {
            delete next[key];
        }
        setJson(JSON.stringify(next, null, 2));
    }

    return <fieldset className="space-y-4">
        <legend>Homepage appearance and About content</legend>
        {settings && <>
            <label>Color scheme
                <select value={settings.color_scheme ?? ''} onChange={event => update('color_scheme', event.target.value)}>
                    {presets.map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                </select>
            </label>
            {colors.length > 0 && <div className="flex gap-2" aria-label="Palette swatches">
                {colors.map(color => <span key={color} className="inline-block rounded border px-2 py-1" style={{ borderColor: color }}>
                    <span aria-hidden="true" className="mr-1 inline-block size-3 rounded" style={{ backgroundColor: color }} />
                    {color}
                </span>)}
            </div>}
            {copyFields.map(([key, label, maxLength, multiline]) => {
                const props = {
                    maxLength,
                    value: typeof settings[key] === 'string' ? settings[key] : '',
                    onChange: event => update(key, event.target.value),
                };
                return <label key={key}>{label}
                    {multiline ? <textarea rows={3} {...props} /> : <Input {...props} />}
                </label>;
            })}
        </>}
        <details open={settings === null ? true : undefined}>
            <summary>Homepage sections (JSON)</summary>
            <textarea aria-label="Homepage sections JSON" name={name} value={json} onChange={event => setJson(event.target.value)} />
        </details>
    </fieldset>;
}
