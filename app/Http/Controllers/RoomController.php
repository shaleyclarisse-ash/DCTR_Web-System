<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;

class RoomController extends CrudController
{
    protected function model(): string { return Room::class; }
    protected function title(): string { return 'Rooms'; }
    protected function route(): string { return 'rooms'; }
    protected function search(): array { return ['code','name']; }
    protected function columns(): array { return ['Code'=>'code','Room'=>'name','Capacity'=>'capacity','Status'=>'status']; }

    public function index(\Illuminate\Http\Request $request)
    {
        $sections = \App\Models\Section::where(fn ($q) => $q->whereNull('adviser_id')->whereNotNull('adviser'))
            ->orWhere(fn ($q) => $q->whereNull('room_id')->whereNotNull('room'))->orderBy('id')->paginate(15, ['*'], 'section_page');
        $schedules = \App\Models\ClassSchedule::with('section','subject')->whereNull('room_id')->whereNotNull('room')
            ->orderBy('id')->paginate(15, ['*'], 'schedule_page');
        return parent::index($request)->with(compact('sections','schedules'));
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name'=>'code','label'=>'Room code','rules'=>'required|string|max:50','unique'=>true],
            ['name'=>'name','label'=>'Room name','rules'=>'required|string|max:150'],
            ['name'=>'capacity','label'=>'Capacity','type'=>'number','rules'=>'required|integer|min:1|max:100000'],
            ['name'=>'status','label'=>'Availability','type'=>'select','rules'=>'required','options'=>['available'=>'Available','unavailable'=>'Unavailable']],
        ];
    }
}
