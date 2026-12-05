<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Morning Routine Checklist Notification' }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333333;">
    <div style="max-width: 640px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background-color: #1e293b; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0; font-size: 20px;">{{ $schoolName ?? 'School' }}</h2>
            <p style="margin: 4px 0 0; font-size: 13px; color: #cbd5e1;">{{ $title ?? 'Morning Routine Protocol & Inspection Checklist' }}</p>
        </div>

        <div style="padding: 24px;">
            <p style="margin-top: 0;">Dear {{ $recipientName ?? 'Principal' }},</p>
            <p style="line-height: 1.5;">{{ $summaryMessage }}</p>

            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold; width: 38%;">Date &amp; Day</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $formattedDate }} ({{ $checklist->day }})</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Duty In-Charge</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $dutyInChargeName }}@if(!empty($checklist->duty_in_charge_emp_id)) ({{ $checklist->duty_in_charge_emp_id }})@endif</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Shift Start Time</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $shiftStartFormatted }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Current Status</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ ucfirst($checklist->status) }}</td>
                </tr>
                @if(!empty($checklist->hazards_perimeter_notes))
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Hazards / Perimeter Notes</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->hazards_perimeter_notes }}</td>
                </tr>
                @endif
                @if(!empty($checklist->late_staff_missing_punch))
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Late Staff / Missing Punch</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->late_staff_missing_punch }}</td>
                </tr>
                @endif
                @if(!empty($checklist->uniform_grooming_defaulters))
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Uniform / Grooming Defaulters</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->uniform_grooming_defaulters }}</td>
                </tr>
                @endif
                @if(!empty($checklist->corrective_action_notes))
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Corrective Action / Escalation</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->corrective_action_notes }}</td>
                </tr>
                @endif
            </table>

            <div style="margin: 24px 0 8px; text-align: center;">
                <a href="{{ $reviewUrl }}" style="display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold; font-size: 14px;">
                    View &amp; Review Checklist
                </a>
            </div>
            <p style="font-size: 12px; color: #64748b; text-align: center; margin-bottom: 0;">
                If the button does not work, open: <a href="{{ $reviewUrl }}" style="color: #2563eb;">{{ $reviewUrl }}</a>
            </p>
        </div>
    </div>
</body>
</html>
