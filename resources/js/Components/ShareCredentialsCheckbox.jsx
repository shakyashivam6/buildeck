import React from 'react';

export default function ShareCredentialsCheckbox({ checked, onChange, email, label = 'Share Login ID & Password via Email' }) {
    const hasEmail = Boolean(email);

    return (
        <div className='form-check mt-3' >
            <input
                type="checkbox"
                id="share_credentials"
                className="form-check-input"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                disabled={!hasEmail}
            />
            <label className="form-check-label" htmlFor="share_credentials">
                {label}
            </label>
            {!hasEmail && (
                <div className='text-warning small mt-1'>
                    Email address is missing, so email sharing is unavailable.
                </div>
            )}
        </div>
    )
}