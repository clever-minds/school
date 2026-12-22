<?php

namespace App\Http\Controllers;

use App\Repositories\CertificateTemplate\CertificateTemplateInterface;
use App\Repositories\ClassSection\ClassSectionInterface;
use App\Repositories\Exam\ExamInterface;
use App\Repositories\FormField\FormFieldsInterface;
use App\Repositories\SessionYear\SessionYearInterface;
use App\Repositories\User\UserInterface;
use App\Services\BootstrapTableService;
use App\Services\CachingService;
use App\Services\ResponseService;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Illuminate\Support\Facades\Auth;
use App\Models\ClassSection;
use Illuminate\Support\Str;
use NumberFormatter;

class CertificateTemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    private CertificateTemplateInterface $certificateTemplate;
    private CachingService $cache;
    private UserInterface $user;
    private ClassSectionInterface $classSection;
    private ExamInterface $exam;
    private SessionYearInterface $sessionYear;
    private FormFieldsInterface $formFields;

    public function __construct(CertificateTemplateInterface $certificateTemplate, CachingService $cache, UserInterface $user, ClassSectionInterface $classSection, ExamInterface $exam, SessionYearInterface $sessionYear, FormFieldsInterface $formFields)
    {
        $this->certificateTemplate = $certificateTemplate;
        $this->cache = $cache;
        $this->user = $user;
        $this->classSection = $classSection;
        $this->exam = $exam;
        $this->sessionYear = $sessionYear;
        $this->formFields = $formFields;
    }

    public function index()
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noAnyPermissionThenRedirect(['certificate-create','certificate-list']);

        $formFields = $this->formFields->builder()->whereNot('type','file')->get();

        return view('certificate.template',compact('formFields'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        ResponseService::noFeatureThenSendJson('ID Card - Certificate Generation');
        ResponseService::noPermissionThenSendJson('certificate-create');

        $request->validate([
            'name' => 'required',
            'page_layout' => 'required',
            'height' => 'required',
            'width' => 'required',
            'user_image_shape' => 'required',
            'image_size' => 'required',
            'description' => 'required',
            'type' => 'required',
        ]);

        try {
            DB::beginTransaction();

            $page_layout = 'A4 Landscape';
            if ($request->height == 210 && $request->width == 297) {
                // A4 Landscape
                $page_layout = 'A4 Landscape';
            } else if($request->height == 297 && $request->width == 210) {
                // A4 Portrait
                $page_layout = 'A4 Portrait';
            } else {
                // Custom
                $page_layout = 'Custom';
            }

            $data = [
                'name' => $request->name,
                'page_layout' => $page_layout,
                'height' => $request->height,
                'width' => $request->width,
                'user_image_shape' => $request->user_image_shape,
                'image_size' => $request->image_size,
                'description' => $request->description,
                'type' => $request->type,
            ];
            if ($request->hasFile('background_image')) {
                $data['background_image'] = $request->background_image;
            }
            $certificateTemplate = $this->certificateTemplate->create($data);
            DB::commit();
            ResponseService::successResponse('Data Stored Successfully');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Store Method");
            ResponseService::errorResponse();
        }

    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenSendJson('certificate-list');
        $offset = request('offset', 0);
        $limit = request('limit', 10);
        $sort = request('sort', 'id');
        $order = request('order', 'DESC');
        $search = request('search');

        $sql = $this->certificateTemplate->builder()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('id', 'LIKE', "%$search%")
                    ->orwhere('name', 'LIKE', "%$search%")
                    ->orwhere('type', 'LIKE', "%$search%");
                });
            });
        $total = $sql->count();

        $sql->orderBy($sort, $order)->skip($offset)->take($limit);
        $res = $sql->get();

        $bulkData = array();
        $bulkData['total'] = $total;
        $rows = array();
        $no = 1;
        foreach ($res as $row) {
            $operate = BootstrapTableService::button('fa fa-edit',route('certificate-template.edit',$row->id),[ 'btn-gradient-primary'],['title' => trans('edit')]);
            $operate .= BootstrapTableService::button('fa fa-table-layout',route('certificate-template.design',$row->id),[ 'btn-gradient-info'],['title' => trans('layout')]);
            $operate .= BootstrapTableService::deleteButton(route('certificate-template.destroy', $row->id));
            $tempRow = $row->toArray();
            $tempRow['no'] = $no++;
            $tempRow['operate'] = $operate;
            $rows[] = $tempRow;
        }
        $bulkData['rows'] = $rows;
        return response()->json($bulkData);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-edit');
        $certificateTemplate = $this->certificateTemplate->findById($id);
        $formFields = $this->formFields->builder()->whereNot('type','file')->get();

        return view('certificate.edit-template',compact('certificateTemplate','formFields'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //
        ResponseService::noFeatureThenSendJson('ID Card - Certificate Generation');
        ResponseService::noPermissionThenSendJson('certificate-edit');

        $request->validate([
            'name' => 'required',
            'page_layout' => 'required',
            'height' => 'required',
            'width' => 'required',
            'user_image_shape' => 'required',
            'image_size' => 'required',
            'description' => 'required',
            'type' => 'required',
        ]);

        try {
            DB::beginTransaction();

            $page_layout = 'A4 Landscape';
            if ($request->height == 210 && $request->width == 297) {
                // A4 Landscape
                $page_layout = 'A4 Landscape';
            } else if($request->height == 297 && $request->width == 210) {
                // A4 Portrait
                $page_layout = 'A4 Portrait';
            } else {
                // Custom
                $page_layout = 'Custom';
            }
            $data = [
                'name' => $request->name,
                'page_layout' => $page_layout,
                'height' => $request->height,
                'width' => $request->width,
                'user_image_shape' => $request->user_image_shape,
                'image_size' => $request->image_size,
                'description' => $request->description,
                'type' => $request->type,
            ];

            if ($request->hasFile('background_image')) {
                $data['background_image'] = $request->background_image;
            }

            $this->certificateTemplate->update($id, $data);
            DB::commit();
            ResponseService::successResponse('Data Stored Successfully');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Store Method");
            ResponseService::errorResponse();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenSendJson('certificate-delete');
        try {
            DB::beginTransaction();
            $this->certificateTemplate->deleteById($id);
            DB::commit();
            ResponseService::successResponse('Data Deleted Successfully');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Destroy Method");
            ResponseService::errorResponse();
        }
    }

    public function design($id)
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-edit');
        try {
            $certificateTemplate = $this->certificateTemplate->findById($id);
            $settings = $this->cache->getSchoolSettings();

            $style = json_decode($certificateTemplate->style, true);

            if (!isset($style['description'])) {
                $style['description'] = 'style="position:absolute; left: 145px;top: 255px"';
            }

            if (!isset($style['title'])) {
                $style['title'] = 'style="position:absolute; left: 145px;top: 290px"';
            }

            if (!isset($style['issue_date'])) {
                $style['issue_date'] = 'style="position:absolute; left: 100px;top: 100px"';
            }

            if (!isset($style['signature'])) {
                $style['signature'] = 'style="position:absolute; left: 150px;top: 150px"';
            }

            if (!isset($style['school_name'])) {
                $style['school_name'] = 'style="position:absolute; left: 480px;top: 60px"';
            }

            if (!isset($style['school_address'])) {
                $style['school_address'] = 'style="position:absolute; left: 125px;top: 85px"';
            }

            if (!isset($style['school_mobile'])) {
                $style['school_mobile'] = 'style="position:absolute; left: 125px;top: 130px"';
            }

            if (!isset($style['school_email'])) {
                $style['school_email'] = 'style="position:absolute; left: 125px;top: 175px"';
            }

            if (!isset($style['dise_code'])) {
                $style['dise_code'] = 'style="position:absolute; left: 125px;top: 220px"';
            }

            if (!isset($style['school_logo'])) {
                $style['school_logo'] = 'style="position:absolute; left: 525px;top: 75px"';
            }

            if (!isset($style['user_image'])) {
                $style['user_image'] = 'style="position:absolute; left: 525px;top: 125px"';
            }

            $height = $certificateTemplate->height * 3.7795275591;
            $width = $certificateTemplate->width * 3.7795275591;

            $layout = [
                'height' => $height.'px',
                'width' => $width.'px'
            ];
            
            
            return view('certificate.design',compact('certificateTemplate','settings','style','layout'));
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Design Method");
            ResponseService::errorResponse();
        }
    }

    public function design_store(Request $request, $id)
    {
        //
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-edit');
        try {
            
            $fields = '';
            if ($request->school_data) {
                $fields = implode(",",$request->school_data);    
            }
            

            $style = array();
            foreach ($request->style as $key => $value) {
                $style[$key] = $value;
            }
            $value = [
                'style' => $style,
                'fields' => $fields
            ];
            $this->certificateTemplate->update($id, $value);

            ResponseService::successResponse('Data Updated Successfully');
            
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Design Store Method");
            ResponseService::errorResponse();
        }
    }

    public function certificate()
    {
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-list');
        try {
            $classSections = $this->classSection->builder()->with('class.stream','section','medium')->get()->pluck('full_name','id');

            $exams = $this->exam->builder()->with('class.medium')->where('publish', 1)->get()->append(['prefix_name']);
            $certificateTemplates = $this->certificateTemplate->builder()->whereNotNull('style')->where('type' ,'Student')->pluck('name','id');

            $sessionYears = $this->sessionYear->builder()->pluck('name','id');

            return view('certificate.student-list', compact('classSections','exams','certificateTemplates','sessionYears'));
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Certificate Store Method");
            ResponseService::errorResponse();
        }
    }

    public function certificate_generate(Request $request)
    {
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-list');

        $request->validate([
            'certificate_template_id' => 'required',
            'user_id' => 'required'
        ],[
            'certificate_template_id.required' => 'The certificate template field is required',
            'user_id.required' => 'Please select at least one record.'
        ]);

        try {
            
            $certificateTemplate = $this->certificateTemplate->findById($request->certificate_template_id);

            $height = $certificateTemplate->height * 3.7795275591;
            $width = $certificateTemplate->width * 3.7795275591;

            $layout = [
                'height' => $height.'px',
                'width' => $width.'px'
            ];
            
            $user_id = explode(",",$request->user_id);

            $users = $this->user->builder()->with(['student' => function($q) use($request) {
                $q->with('class_section.class.stream','class_section.section','class_section.medium','guardian')
                ->when($request->exam_id, function($q) use($request) {
                    $q->with(['exam_result' => function($q) use($request) {
                        $q->where('exam_id', $request->exam_id)->with('exam:id,name');
                    }]);
                });
            }])->whereIn('id',$user_id)->with('extra_student_details.form_field')->get();
            $isLeavingCertificate = $this->isLeavingCertificateTemplate($certificateTemplate);

            $user_data = array();
            foreach ($users as $key => $user) {
                $placeholders = $this->buildStudentPlaceholders($user, $request->exam_id);
                $templateHtml = $certificateTemplate->description;
                if ($isLeavingCertificate && $this->isLegacyLeavingCertificateHtml($templateHtml)) {
                    $templateHtml = view('certificate.leaving-certificate-default-html')->render();
                }
                $user_data[] = [
                    'image' => $user->image,
                    'description' => $this->replacePlaceholders($templateHtml, $user, $request->exam_id, $placeholders),
                ];
            }
            $users = $user_data;
            $style = json_decode($certificateTemplate->style, true);
            $settings = $this->cache->getSchoolSettings();

            return view('certificate.certificate-pdf', compact('certificateTemplate', 'layout', 'users', 'style', 'settings', 'isLeavingCertificate'));
                        
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Certificate Generate Store Method");
            ResponseService::errorResponse();
        }
    }

    private function isLeavingCertificateTemplate($certificateTemplate): bool
    {
        if (($certificateTemplate->type ?? '') !== 'Student') {
            return false;
        }
        $name = strtolower(trim($certificateTemplate->name ?? ''));
        return str_contains($name, 'leaving certificate')
            || str_contains($name, 'school leaving')
            || str_contains($name, 'living certificate')
            || str_contains($name, 'slc');
    }

    private function isLegacyLeavingCertificateHtml(?string $html): bool
    {
        if (empty(trim($html ?? ''))) {
            return true;
        }
        $lower = strtolower($html);
        // Once saved with the new underline-table format, always render the DB HTML as-is
        if (str_contains($lower, 'border-bottom: 1px solid #333333') || str_contains($lower, 'border-bottom:1px solid #333333')) {
            return false;
        }
        return str_contains($lower, 'msonormal')
            || str_contains($lower, "font-family: 'times new roman'")
            || str_contains($lower, 'font-family:times new roman')
            || (str_contains($lower, 'border-bottom: 1px solid #000') && str_contains($lower, 'general register no'));
    }

    private function buildStudentPlaceholders($user, $exam_id = null): array
    {
        $settings = $this->cache->getSchoolSettings();
        $sessionYear = $this->cache->getDefaultSessionYear();
        $student = $user->student;
        $guardian = $student?->guardian;
        $dateFormat = $settings['date_format'] ?? 'd-m-Y';

        $dob_in_words = $user->dob ? $this->dobToWords($user->dob) : '';
        $dobFormatted = $user->dob ? date($dateFormat, strtotime($user->dob)) : '';

        $firstAttendance = $student?->attendance1()?->orderBy('date', 'asc')->first();
        $admissionClass = '';
        if ($firstAttendance) {
            $classSection = ClassSection::with('class', 'section')
                ->where('id', $firstAttendance->class_section_id)
                ->first();
            $admissionClass = $classSection?->full_name ?? '';
        }
        if ($admissionClass === '') {
            $admissionClass = $student?->class_section?->full_name ?? '';
        }

        $lastAttendance = $student?->attendance1()?->orderBy('date', 'desc')->first();
        $lastStudiedClassFigure = '';
        $lastStudiedClassWords = '';
        $lastClassSection = $lastAttendance
            ? ClassSection::with('class')->find($lastAttendance->class_section_id)
            : $student?->class_section;

        if ($lastClassSection && $lastClassSection->class) {
            $className = trim($lastClassSection->class->name);
            $lastStudiedClassFigure = $className;

            if (is_numeric($className)) {
                $fmt = new NumberFormatter('en', NumberFormatter::SPELLOUT);
                $lastStudiedClassWords = Str::ucfirst($fmt->format((int)$className));
            } else {
                $lastStudiedClassWords = ucwords(strtolower($className));
            }
        }

        $lastExam = $student?->exam_result()?->orderBy('created_at', 'desc')->first();
        $lastExamResult = $lastExam->result ?? '';
        $qualifiedForHigherClass = $lastExamResult !== ''
            ? (strtolower($lastExamResult) === 'pass' ? 'Yes' : 'No')
            : '';

        $feesPaidRecord = $student?->fees_paid()?->latest('date')->first();
        $feesPaidRaw = $feesPaidRecord?->date ?? '';
        $feesPaidTill = $feesPaidRaw ? date($dateFormat, strtotime($feesPaidRaw)) : '';

        $admissionDateFormatted = $student?->admission_date
            ? date($dateFormat, strtotime($student->admission_date))
            : '';
        $admissionDateWithClass = $admissionDateFormatted !== ''
            ? $admissionDateFormatted . ($admissionClass ? ' - Class: ' . $admissionClass : '')
            : $admissionClass;

        $guardianName = trim(($guardian?->first_name ?? '') . ' ' . ($guardian?->last_name ?? ''));
        $lastSchool = $student?->last_school ?? '';

        $placeholders = [
            '{dob_in_words}' => $dob_in_words,
            '{dob_words}' => $dob_in_words,
            '{full_name}' => $user->full_name ?? '',
            '{first_name}' => $user->first_name ?? '',
            '{last_name}' => $user->last_name ?? '',
            '{class_section}' => $student?->class_section?->full_name ?? '',
            '{student_mobile}' => $user->mobile ?? '',
            '{dob}' => $dobFormatted,
            '{roll_no}' => $student?->roll_number ?? '',
            '{admission_no}' => $student?->admission_no ?? '',
            '{current_address}' => $user->current_address ?? '',
            '{permanent_address}' => $user->permanent_address ?? '',
            '{student_home_address}' => !empty($user->current_address) ? $user->current_address : ($user->permanent_address ?? ''),
            '{gender}' => $user->gender ?? '',
            '{nationality}' => $student?->nationality ?? '',
            '{dise_code}' => $settings['dise_code'] ?? '',
            '{promotion_class_figure}' => '',
            '{promotion_class_words}' => '',
            '{certificate_no}' => '',
            '{from}' => $firstAttendance ? date($dateFormat, strtotime($firstAttendance->date)) : '',
            '{reason_for_leaving}' => $student?->reason_for_leaving ?? '',
            '{birth_place}' => $student?->birth_place ?? '',
            '{remark}' => $student?->remarks ?? '',
            '{remarks}' => $student?->remarks ?? '',
            '{general_conduct}' => '',
            '{application_date}' => date($dateFormat),
            '{date_of_issue}' => date($dateFormat),
            '{admission_date}' => $admissionDateFormatted,
            '{guardian_name}' => $guardianName,
            '{mother_name}' => $guardian?->mother_name ?? '',
            '{caste_subcaste}' => $student?->cast ?? '',
            '{guardian_mobile}' => $guardian?->mobile ?? '',
            '{guardian_email}' => $guardian?->email ?? '',
            '{session_year}' => $sessionYear->name ?? '',
            '{attendance_days}' => $student ? $student->attendance1()->where('type', 1)->count() : '',
            '{attendance_out_of}' => $student ? $student->attendance1()->count() : '',
            '{last_school_attended}' => $lastSchool,
            '{last_school}' => $lastSchool,
            '{last_cleared_class}' => $student?->last_cleared_class ?? '',
            '{education_board}' => $student?->education_board ?? '',
            '{blood_group}' => $student?->blood_group ?? '',
            '{fees_paid_till}' => $feesPaidTill,
            '{admission_date_with_class}' => $admissionDateWithClass,
            '{class}' => $student?->class_section?->class?->name ?? '',
            '{student_uid}' => $student?->uni_no ?? '',
            '{last_studied_class_figure}' => $lastStudiedClassFigure,
            '{last_exam_result}' => $lastExamResult,
            '{last_studied_class_words}' => $lastStudiedClassWords,
            '{qualified_for_higher_class}' => $qualifiedForHigherClass,
            '{signature}' => !empty($settings['signature'])
                ? '<img src="' . e($settings['signature']) . '" alt="Signature" class="lc-sig-img">'
                : '',

            // Jiam specific placeholders
            '{jiam_school_logo}' => '',
            '{jiam_school_address}' => '',
            '{jiam_school_mobile}' => '',
            ...$this->extraFormFields($user)
        ];

        if ($student?->class_section && str_contains(strtolower($student->class_section->full_name), 'jiam')) {
            $placeholders['{jiam_school_logo}'] = asset('images/Jiam Logo.png');
            $placeholders['{jiam_school_address}'] = 'Jiam English Medium School Tandalja, Vadodara';
            $placeholders['{jiam_school_mobile}'] = 'MOBILE_NUMBER_TO_BE_PROVIDED_BY_USER';
        }

        if ($exam_id && $student && count($student->exam_result)) {
            $result = $student->exam_result[0];
            $placeholders = array_merge($placeholders, [
                '{exam}' => $result->exam->name,
                '{total_marks}' => $result->total_marks,
                '{obtain_marks}' => $result->obtained_marks,
                '{grade}' => $result->grade,
            ]);
        }

        return $placeholders;
    }

    private function replacePlaceholders($templateContent, $user, $exam_id = null, ?array $placeholders = null)
    {
        $placeholders = $placeholders ?? $this->buildStudentPlaceholders($user, $exam_id);

        // Replace the placeholders in the template content
        foreach ($placeholders as $placeholder => $replacement) {
            $templateContent = str_replace($placeholder, (string)$replacement, $templateContent);
        }

        return $templateContent;
    }

    public function extraFormFields($user)
    {
        $extraStudentDetails = array();
        foreach ($user->extra_student_details as $key => $formField) {
            if (in_array($formField->form_field->type, ['radio','text','number','textarea'])) {
                $extraStudentDetails['{'.$formField->form_field->name.'}'] = $formField->data;
            }
            if ($formField->form_field->type == 'checkbox') {
                $data = json_decode($formField->data);
                if ($data) {
                    $extraStudentDetails['{'.$formField->form_field->name.'}'] = implode(", ", $data);
                }
            }
            if ($formField->form_field->type == 'dropdown') {
                if($formField->form_field && isset($formField->form_field->default_values[$formField->data])) {
                    $extraStudentDetails['{'.$formField->form_field->name.'}'] = $formField->form_field->default_values[$formField->data];
                }
            }
        }
        return $extraStudentDetails;
    }

    public function staff_certificate()
    {
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-list');
        try {
            $certificateTemplates = $this->certificateTemplate->builder()->whereNotNull('style')->where('type' ,'Staff')->pluck('name','id');

            return view('certificate.staff-list', compact('certificateTemplates'));
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Staff Certificate Store Method");
            ResponseService::errorResponse();
        }
    }

    public function staff_generate_certificate(Request $request)
    {
        ResponseService::noFeatureThenRedirect('ID Card - Certificate Generation');
        ResponseService::noPermissionThenRedirect('certificate-list');

        $request->validate([
            'certificate_template_id' => 'required',
            'user_id' => 'required'
        ],[
            'certificate_template_id.required' => 'The certificate template field is required',
            'user_id.required' => 'Please select at least one record.'
        ]);

        try {
            
            $certificateTemplate = $this->certificateTemplate->findById($request->certificate_template_id);

            $height = $certificateTemplate->height * 3.7795275591;
            $width = $certificateTemplate->width * 3.7795275591;

            $layout = [
                'height' => $height.'px',
                'width' => $width.'px'
            ];
            
            $user_id = explode(",",$request->user_id);

            $users = $this->user->builder()->with('staff','roles','extra_student_details.form_field')->whereIn('id',$user_id)->get();
            $user_data = array();
            foreach ($users as $key => $user) {
                $user_data[] = [
                    'image' => $user->image,
                    'description' => $this->replaceSatffPlaceholders($certificateTemplate->description, $user)
                ];
            }
            $users = $user_data;
            $style = json_decode($certificateTemplate->style, true);
            $settings = $this->cache->getSchoolSettings();
            

            return view('certificate.certificate-pdf',compact('certificateTemplate','layout','users','style','settings'));
                        
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Certificate Template Controller -> Certificate Generate Store Method");
            ResponseService::errorResponse();
        }
    }

    private function replaceSatffPlaceholders($templateContent, $user)
    {
        $settings = $this->cache->getSchoolSettings();
        $sessionYear = $this->cache->getDefaultSessionYear();

        $today_date = Carbon::now();
        $joining_date = Carbon::parse($user->staff->joining_date);

        $experience = $joining_date->diffInMonths($today_date);
        $experience = $experience / 12;

        // Define the placeholders and their replacements
        $dobWords = $this->dobToWords($user->dob);

        $placeholders = [
            '{dob_words}' => $dobWords,
            '{full_name}' => $user->full_name,
            '{first_name}' => $user->first_name,
            '{last_name}' => $user->last_name,
            '{mobile}' => $user->mobile,
            '{dob}' => date($settings['date_format'],strtotime($user->dob)),
            '{current_address}' => $user->current_address,
            '{permanent_address}' => $user->permanent_address,
            '{gender}' => $user->gender,
            '{email}' => $user->email,
            '{joining_date}' => date($settings['date_format'],strtotime($user->staff->joining_date)),
            '{role}' => implode(',',$user->roles->pluck('name')->toArray()),
            '{qualification}' => $user->staff->qualification,
            '{session_year}' => $sessionYear->name,
            '{experience}' => number_format($experience, 1),
            ...$this->extraFormFields($user)
            // Add more placeholders as needed
        ];

        // Replace the placeholders in the template content
        foreach ($placeholders as $placeholder => $replacement) {
            $templateContent = str_replace($placeholder, $replacement, $templateContent);
        }

        return $templateContent;
    }

private function numberToWords($num)
{
    $ones = [
        "", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine",
        "Ten", "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen",
        "Seventeen", "Eighteen", "Nineteen"
    ];

    $tens = [
        "", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"
    ];

    if ($num < 20) {
        return $ones[$num];
    }

    if ($num < 100) {
        return $tens[intdiv($num, 10)] . (($num % 10) ? " " . $ones[$num % 10] : "");
    }

    return $num; // fallback
}

private function dobToWords($dob)
{
    if (!$dob) return '';

    $date = date('d-m-Y', strtotime($dob));
    list($day, $month, $year) = explode('-', $date);

    $months = [
        "01" => "January", "02" => "February", "03" => "March",
        "04" => "April", "05" => "May", "06" => "June",
        "07" => "July", "08" => "August", "09" => "September",
        "10" => "October", "11" => "November", "12" => "December"
    ];

    $dayWords = $this->numberToWords(intval($day));
    $monthWords = $months[$month];
    $yearWords = $this->yearToWords($year);

    return "$dayWords $monthWords $yearWords";
}

private function yearToWords($year)
{
    $y = str_split($year, 2);

    return $this->numberToWords(intval($y[0])) . " " . $this->numberToWords(intval($y[1]));
}

}
