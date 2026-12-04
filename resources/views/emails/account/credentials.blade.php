<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Credentials</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#0d6efd; padding:20px 24px; color:#ffffff;">
                            <h2 style="margin:0; font-size:20px;">{{ config('app.name') }} — {{ $accountType }} Account</h2>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px; font-size:15px;">Hello <strong>{{ $user->name }}</strong>,</p>

                            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#4b5563;">
                                Your {{ strtolower($accountType) }} account{{ $accountName ? " ({$accountName})" : '' }} has been approved and your login credentials have been generated.
                            </p>

                            <table width="100%" cellpadding="10" cellspacing="0" style="background-color:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; margin-bottom:24px; font-size:14px;">
                                <tr>
                                    <td style="width:150px; color:#6b7280; border-bottom:1px solid #e5e7eb;"><strong>Login ID (Mobile)</strong></td>
                                    <td style="color:#111827; border-bottom:1px solid #e5e7eb;">{{ $user->mobile }}</td>
                                </tr>
                                <tr>
                                    <td style="color:#6b7280; border-bottom:1px solid #e5e7eb;"><strong>Email</strong></td>
                                    <td style="color:#111827; border-bottom:1px solid #e5e7eb;">{{ $user->email }}</td>
                                </tr>
                                <tr>
                                    <td style="color:#6b7280;"><strong>Password</strong></td>
                                    <td style="color:#111827; font-family:monospace; font-size:15px;"><strong>{{ $plainPassword }}</strong></td>
                                </tr>
                            </table>

                            <div style="text-align:center; margin-bottom:24px;">
                                <a href="{{ url('/login') }}" style="display:inline-block; background-color:#0d6efd; color:#ffffff; text-decoration:none; padding:12px 28px; border-radius:6px; font-size:14px; font-weight:bold;">
                                    Login Now
                                </a>
                            </div>

                            <p style="margin:0; font-size:13px; color:#6b7280;">
                                Please change your password after logging in for security.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#f9fafb; padding:16px 24px; text-align:center; font-size:12px; color:#9ca3af; border-top:1px solid #e5e7eb;">
                            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>