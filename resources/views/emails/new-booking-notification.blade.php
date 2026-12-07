<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New booking request</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f4f5; font-family: Arial, sans-serif; color: #18181b;">
    <div style="max-width: 600px; margin: 0 auto; padding: 24px; background-color: #ffffff; border-radius: 8px;">
        <h1 style="margin: 0 0 16px; font-size: 20px;">New booking request</h1>

        <p style="margin: 0 0 16px; font-size: 14px;">A new booking request has been received.</p>

        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tbody>
                <tr>
                    <th style="width: 120px; padding: 8px 0; text-align: left; color: #52525b;">Member</th>
                    <td style="padding: 8px 0;">{{ $member }}</td>
                </tr>
                <tr>
                    <th style="padding: 8px 0; text-align: left; color: #52525b;">Sport</th>
                    <td style="padding: 8px 0;">{{ $sport }}</td>
                </tr>
                <tr>
                    <th style="padding: 8px 0; text-align: left; color: #52525b;">Date</th>
                    <td style="padding: 8px 0;">{{ $date }}</td>
                </tr>
                <tr>
                    <th style="padding: 8px 0; text-align: left; color: #52525b;">Time</th>
                    <td style="padding: 8px 0;">{{ implode(', ', $times) }}</td>
                </tr>
                <tr>
                    <th style="padding: 8px 0; text-align: left; color: #52525b;">Amount</th>
                    <td style="padding: 8px 0;">{{ $amount }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
