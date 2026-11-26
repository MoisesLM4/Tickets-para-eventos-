<?php
namespace App\Http\Controllers;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class TicketController extends Controller
{
    public function index(Request $request)
    {
        $rows=DB::select('CALL sp_listar_mis_tickets(?)',[$request->user()->id]);
        $ids=collect($rows)->pluck('id');
        $tickets=Ticket::with('ticketType.event')->whereIn('id',$ids)->orderByDesc('created_at')->get();
        return view('tickets.index',compact('tickets'));
    }
    public function scanner(){return view('tickets.scanner');}
    public function validateTicket(Request $request)
    {
        $data=$request->validate(['code'=>'required|string|max:50']);
        $rows=DB::select('CALL sp_validar_ticket(?,?)',[strtoupper(trim($data['code'])),$request->user()->id]);
        $result=$rows[0]??null;
        return back()->with('success','Entrada válida. Acceso registrado para: '.($result->holder_name??'titular').' — '.($result->event_title??'evento'));
    }
}
