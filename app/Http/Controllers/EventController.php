<?php
namespace App\Http\Controllers;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class EventController extends Controller
{
    public function index(Request $request)
    {
        $rows=DB::select('CALL sp_listar_eventos(?,?,?)',[$request->input('q'),$request->input('city'),'published']);
        $ids=collect($rows)->pluck('id');
        $events=Event::with('ticketTypes')->whereIn('id',$ids)->orderBy('start_at')->paginate(9)->withQueryString();
        $cities=Event::published()->distinct()->orderBy('city')->pluck('city');
        return view('events.index',compact('events','cities'));
    }
    public function show(Event $event)
    {
        abort_unless($event->status==='published',404);
        DB::select('CALL sp_detalle_evento(?)',[$event->id]);
        $event->load('ticketTypes','organizer');
        return view('events.show',compact('event'));
    }
}
