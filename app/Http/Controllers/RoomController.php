<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RoomController extends CrudController
{
    protected function model(): string { return Room::class; }
    protected function title(): string { return 'Classrooms'; }
    protected function route(): string { return 'rooms'; }
    protected function columns(): array { return ['Code'=>'code','Room'=>'name','Capacity'=>'capacity','Status'=>'status']; }

    public function index(Request $request)
    {
        $term = trim($request->string('q'));
        $status = in_array($request->query('status'), ['available', 'unavailable'], true)
            ? $request->query('status') : '';

        $rooms = Room::query();
        if ($term !== '') {
            $rooms->where(fn ($query) => $query->whereLike('code', "%{$term}%")->orWhereLike('name', "%{$term}%"));
        }

        $counts = (clone $rooms)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $rooms = $rooms->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('code')->paginate($this->perPage)->withQueryString();

        $sections = Section::where(fn ($q) => $q->whereNull('adviser_id')->whereNotNull('adviser'))
            ->orWhere(fn ($q) => $q->whereNull('room_id')->whereNotNull('room'))
            ->orderBy('id')->paginate(15, ['*'], 'section_page')->withQueryString()->fragment('section-reviews');
        $schedules = ClassSchedule::with('section', 'subject')->whereNull('room_id')->whereNotNull('room')
            ->orderBy('id')->paginate(15, ['*'], 'schedule_page')->withQueryString()->fragment('schedule-reviews');

        return view('rooms.index', compact('rooms', 'term', 'status', 'counts', 'sections', 'schedules'));
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name'=>'code','label'=>'Room code','rules'=>'required|string|max:50','unique'=>true],
            ['name'=>'name','label'=>'Room name','rules'=>'required|string|max:150'],
            ['name'=>'capacity','label'=>'Capacity (seats)','type'=>'number','min'=>1,'rules'=>'required|integer|min:1|max:100000'],
            ['name'=>'status','label'=>'Availability','type'=>'select','rules'=>'required','default'=>'available','options'=>['available'=>'Available','unavailable'=>'Unavailable']],
        ];
    }
}
