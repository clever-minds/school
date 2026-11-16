<?php

namespace App\Http\Controllers;

use App\Models\StaffTimeSlot;
use App\Services\BootstrapTableService;
use App\Services\ResponseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Throwable;

class StaffTimeSlotController extends Controller
{
    public function index()
    {
        ResponseService::noPermissionThenRedirect('staff-time-slot-list');
        return view('staff_time_slot.index');
    }

    public function store(Request $request)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-create');

        $validator = Validator::make($request->all(), [
            'name'               => 'required|string|max:255',
            'start_time'         => 'required',
            'end_time'           => 'required',
            'grace_time_minutes' => 'nullable|numeric|min:0',
            'total_hours'        => 'nullable|numeric|min:0',
            'friday_end_time'    => 'nullable',
            'status'             => 'nullable|in:0,1'
        ]);

        if ($validator->fails()) {
            return ResponseService::errorResponse($validator->errors()->first());
        }

        try {
            $schoolId = Auth::user()->school_id;
            if (!$schoolId) {
                return ResponseService::errorResponse('School context missing.');
            }

            // Auto-calculate total_hours if not provided
            $start = Carbon::parse($request->start_time);
            $end = Carbon::parse($request->end_time);
            $diffMinutes = $start->diffInMinutes($end);
            $totalHours = $request->total_hours ?: round($diffMinutes / 60, 2);

            StaffTimeSlot::create([
                'name'               => $request->name,
                'start_time'         => date('H:i:s', strtotime($request->start_time)),
                'end_time'           => date('H:i:s', strtotime($request->end_time)),
                'grace_time_minutes' => $request->grace_time_minutes ?? 10,
                'total_hours'        => $totalHours,
                'friday_end_time'    => $request->friday_end_time ? date('H:i:s', strtotime($request->friday_end_time)) : '13:00:00',
                'status'             => $request->status ?? 1,
                'school_id'          => $schoolId,
            ]);

            return ResponseService::successResponse('Staff Time Slot created successfully.');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "StaffTimeSlotController -> store");
            return ResponseService::errorResponse();
        }
    }

    public function show(Request $request)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-list');

        $offset = $request->input('offset', 0);
        $limit = $request->input('limit', 10);
        $sort = $request->input('sort', 'id');
        $order = $request->input('order', 'DESC');
        $search = $request->input('search');

        $sql = StaffTimeSlot::Owner();

        if ($request->show_deleted) {
            $sql = $sql->onlyTrashed();
        }

        if (!empty($search)) {
            $sql = $sql->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%$search%")
                  ->orWhere('name', 'LIKE', "%$search%");
            });
        }

        $total = $sql->count();
        $sql = $sql->orderBy($sort, $order)->skip($offset)->take($limit);
        $res = $sql->get();

        $rows = [];
        $no = $offset + 1;
        $canEdit = Auth::user()->can('staff-time-slot-edit');
        $canDelete = Auth::user()->can('staff-time-slot-delete');

        foreach ($res as $row) {
            $operate = '';
            if ($request->show_deleted) {
                if ($canDelete) {
                    $operate .= BootstrapTableService::restoreButton(route('staff-time-slot.restore', $row->id));
                    $operate .= BootstrapTableService::trashButton(route('staff-time-slot.trash', $row->id));
                }
            } else {
                if ($canEdit) {
                    $operate .= BootstrapTableService::editButton(route('staff-time-slot.update', $row->id));
                }
                if ($canDelete) {
                    $operate .= BootstrapTableService::deleteButton(route('staff-time-slot.destroy', $row->id));
                }
            }

            $tempRow = $row->toArray();
            $tempRow['no'] = $no++;
            $tempRow['start_time_formatted'] = Carbon::parse($row->start_time)->format('h:i A');
            $tempRow['end_time_formatted'] = Carbon::parse($row->end_time)->format('h:i A');
            $tempRow['friday_end_time_formatted'] = $row->friday_end_time ? Carbon::parse($row->friday_end_time)->format('h:i A') : '01:00 PM';
            $tempRow['grace_display'] = ($row->grace_time_minutes ?? 10) . ' mins';
            $tempRow['total_hours_display'] = ($row->total_hours ?? 0) . ' hrs';
            $tempRow['status_badge'] = $row->status == 1
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-danger">Inactive</span>';
            $tempRow['operate'] = $operate;

            $rows[] = $tempRow;
        }

        return response()->json([
            'total' => $total,
            'rows'  => $rows
        ]);
    }

    public function update(Request $request, $id)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-edit');

        $validator = Validator::make($request->all(), [
            'name'               => 'required|string|max:255',
            'start_time'         => 'required',
            'end_time'           => 'required',
            'grace_time_minutes' => 'nullable|numeric|min:0',
            'total_hours'        => 'nullable|numeric|min:0',
            'friday_end_time'    => 'nullable',
            'status'             => 'nullable|in:0,1'
        ]);

        if ($validator->fails()) {
            return ResponseService::errorResponse($validator->errors()->first());
        }

        try {
            $slot = StaffTimeSlot::Owner()->findOrFail($id);

            $start = Carbon::parse($request->start_time);
            $end = Carbon::parse($request->end_time);
            $diffMinutes = $start->diffInMinutes($end);
            $totalHours = $request->total_hours ?: round($diffMinutes / 60, 2);

            $slot->update([
                'name'               => $request->name,
                'start_time'         => date('H:i:s', strtotime($request->start_time)),
                'end_time'           => date('H:i:s', strtotime($request->end_time)),
                'grace_time_minutes' => $request->grace_time_minutes ?? 10,
                'total_hours'        => $totalHours,
                'friday_end_time'    => $request->friday_end_time ? date('H:i:s', strtotime($request->friday_end_time)) : '13:00:00',
                'status'             => $request->status ?? 1,
            ]);

            return ResponseService::successResponse('Staff Time Slot updated successfully.');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "StaffTimeSlotController -> update");
            return ResponseService::errorResponse();
        }
    }

    public function destroy($id)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-delete');
        try {
            $slot = StaffTimeSlot::Owner()->findOrFail($id);
            $slot->delete();
            return ResponseService::successResponse('Staff Time Slot deleted successfully.');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "StaffTimeSlotController -> destroy");
            return ResponseService::errorResponse();
        }
    }

    public function restore($id)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-delete');
        try {
            $slot = StaffTimeSlot::onlyTrashed()->Owner()->findOrFail($id);
            $slot->restore();
            return ResponseService::successResponse('Staff Time Slot restored successfully.');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "StaffTimeSlotController -> restore");
            return ResponseService::errorResponse();
        }
    }

    public function trash($id)
    {
        ResponseService::noPermissionThenSendJson('staff-time-slot-delete');
        try {
            $slot = StaffTimeSlot::onlyTrashed()->Owner()->findOrFail($id);
            $slot->forceDelete();
            return ResponseService::successResponse('Staff Time Slot permanently deleted.');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "StaffTimeSlotController -> trash");
            return ResponseService::errorResponse();
        }
    }
}
