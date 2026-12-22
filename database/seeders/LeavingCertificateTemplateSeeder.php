<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LeavingCertificateTemplateSeeder extends Seeder
{
    /**
     * Update all Student Leaving Certificate templates across main and all tenant
     * databases with the standard A4 Portrait underline-table HTML format.
     */
    public function run(): void
    {
        $html = $this->getLeavingCertificateHtml();

        $this->command?->info('Starting Leaving Certificate template update...');

        // 1. Update main database (if certificate_templates table exists)
        DB::setDefaultConnection('mysql');
        $mainUpdated = $this->updateTemplatesOnConnection('mysql', $html, 'Main DB');
        $totalUpdated = $mainUpdated;

        // 2. Update all tenant databases
        $schools = DB::connection('mysql')->table('schools')->get();

        foreach ($schools as $school) {
            $schoolName = $school->name ?? "School #{$school->id}";
            $tenantDbName = $school->database_name ?? $school->database ?? $school->db_name ?? null;

            if (empty($tenantDbName)) {
                continue;
            }

            try {
                config(['database.connections.school.database' => $tenantDbName]);
                DB::purge('school');
                DB::reconnect('school');
                DB::setDefaultConnection('school');

                $totalUpdated += $this->updateTemplatesOnConnection(
                    'school',
                    $html,
                    "{$schoolName} ({$tenantDbName})"
                );
            } catch (Throwable $e) {
                $this->command?->warn("Skipped {$schoolName} ({$tenantDbName}): " . $e->getMessage());
            }
        }

        DB::setDefaultConnection('mysql');
        $this->command?->info("Done! Total Leaving Certificate templates updated: {$totalUpdated}");
    }

    private function updateTemplatesOnConnection(string $connection, string $html, string $label): int
    {
        if (!Schema::connection($connection)->hasTable('certificate_templates')) {
            return 0;
        }

        $templates = DB::connection($connection)
            ->table('certificate_templates')
            ->where('type', 'Student')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%leaving certificate%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%school leaving%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%living certificate%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%slc%']);
            })
            ->get(['id', 'name']);

        if ($templates->isEmpty()) {
            $this->command?->line("No Leaving Certificate template found in {$label}.");
            return 0;
        }

        $count = 0;
        foreach ($templates as $template) {
            DB::connection($connection)
                ->table('certificate_templates')
                ->where('id', $template->id)
                ->update([
                    'description' => $html,
                    'page_layout' => 'A4 Portrait',
                    'height' => 297,
                    'width' => 210,
                    'updated_at' => now(),
                ]);

            $this->command?->info("Updated [{$label}] ID {$template->id} ({$template->name})");
            $count++;
        }

        return $count;
    }

    private function getLeavingCertificateHtml(): string
    {
        return <<<'HTML'
<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">General register No</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 46%;">{admission_no}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 22px; font-size: 13.5px; color: #1f1f1f;">Certificate no:-</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 4px; font-size: 15px; font-weight: 700; color: #111111; text-align: center; width: 22%;">{certificate_no}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Name of the pupil</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{full_name}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Father's/ guardian's name</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 38%;">{guardian_name}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 18px; font-size: 13.5px; color: #1f1f1f;">Mother's name</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 34%;">{mother_name}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Nationality</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 36%;">{nationality}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 18px; font-size: 13.5px; color: #1f1f1f;">Caste with sub-caste</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 38%;">{caste_subcaste}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Place of birth</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 34%;">{birth_place}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 18px; font-size: 13.5px; color: #1f1f1f;">Date of birth</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 36%;">{dob}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 0 0 5px; font-size: 13px; color: #1f1f1f;">(in figure)</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 2px; font-size: 13px; font-weight: 600; color: #111111;">{dob_in_words}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 0 0 6px; font-size: 13px; color: #1f1f1f;">(in words)</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Last school attended</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{last_school_attended}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Date of admission in the school with class</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{admission_date_with_class}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Class in which pupil last studied (in figure)</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 22%;">{last_studied_class_figure}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 6px; font-size: 13.5px; color: #1f1f1f;">(in words)</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 34%;">{last_studied_class_words}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">School/board annual examination last taken with result</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{last_exam_result}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Whether qualified for promotion to the higher class</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{qualified_for_higher_class}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">If so, to which class (in figure)</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 26%;">{promotion_class_figure}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 6px; font-size: 13.5px; color: #1f1f1f;">(in words)</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 38%;">{promotion_class_words}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Attendance (days)</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 2px 2px 2px; font-size: 13px; font-weight: 600; color: #111111; text-align: center; width: 15%;">{attendance_days}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 6px; font-size: 13.5px; color: #1f1f1f;">out of</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 2px 2px 2px; font-size: 13px; font-weight: 600; color: #111111; text-align: center; width: 15%;">{attendance_out_of}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 6px; font-size: 13.5px; color: #1f1f1f;">class</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 2px 2px 2px; font-size: 13px; font-weight: 600; color: #111111; text-align: center; width: 15%;">{class}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 6px; font-size: 13.5px; color: #1f1f1f;">from</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 2px 2px 2px; font-size: 13px; font-weight: 600; color: #111111; text-align: center; width: 22%;">{from}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Fees paid till</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{fees_paid_till}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">General conduct</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{general_conduct}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Date of application of certificate</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 24%;">{application_date}</td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 18px; font-size: 13.5px; color: #1f1f1f;">Date of issue of certificate</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111; width: 26%;">{date_of_issue}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Reasons for leaving the school</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{reason_for_leaving}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 13px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Remark</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{remark}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 22px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 38%; padding: 0 10px 0 0; font-size: 13.5px; color: #1f1f1f;">Dise Code : <strong style="color: #111111;">{dise_code}</strong></td>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 12px; font-size: 13.5px; color: #1f1f1f;">Student's UID :</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{student_uid}</td>
</tr>
</tbody>
</table>

<p style="font-size: 13.5px; color: #1f1f1f; margin: 0 0 16px 0; line-height: 1.4;">Certified that the above information is in accordance with the school general register.</p>

<table style="width: 34%; border-collapse: collapse; border: 0; margin-bottom: 14px;">
<tbody>
<tr>
<td style="border: 0; white-space: nowrap; width: 1%; padding: 0 5px 0 0; font-size: 13.5px; color: #1f1f1f;">Date</td>
<td style="border: 0; border-bottom: 1px solid #333333; padding: 0 4px 2px 6px; font-size: 13px; font-weight: 600; color: #111111;">{date_of_issue}</td>
</tr>
</tbody>
</table>

<table style="width: 100%; border-collapse: collapse; border: 0; margin-bottom: 14px;">
<tbody>
<tr>
<td style="border: 0; width: 26%; height: 48px; vertical-align: bottom; text-align: center; padding-bottom: 4px;">{signature}</td>
<td style="border: 0; width: 11%;"></td>
<td style="border: 0; width: 26%; height: 48px; vertical-align: bottom; text-align: center; padding-bottom: 4px;"></td>
<td style="border: 0; width: 11%;"></td>
<td style="border: 0; width: 26%; height: 48px; vertical-align: bottom; text-align: center; padding-bottom: 4px;"></td>
</tr>
<tr>
<td style="border: 0; border-top: 1px solid #333333; text-align: center; padding-top: 5px; font-size: 13px; font-weight: 500; color: #1f1f1f;">Principal</td>
<td style="border: 0;"></td>
<td style="border: 0; border-top: 1px solid #333333; text-align: center; padding-top: 5px; font-size: 13px; font-weight: 500; color: #1f1f1f;">Class Teacher</td>
<td style="border: 0;"></td>
<td style="border: 0; border-top: 1px solid #333333; text-align: center; padding-top: 5px; font-size: 13px; font-weight: 500; color: #1f1f1f;">Checked by</td>
</tr>
</tbody>
</table>

<p style="font-size: 10.5px; line-height: 1.4; color: #222222; margin: 4px 0 0 0;">No change in any entry in this Certificate shall be made except by the authority issuing it. Infringement of the rule is liable to be dealt with by rustication or by other suitable punishment.</p>
HTML;
    }
}
