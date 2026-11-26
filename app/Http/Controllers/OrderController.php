<?php
namespace App\Http\Controllers;
use App\Models\{Event,Order,TicketType};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OrderController extends Controller
{
    public function index(Request $request){$orders=$request->user()->orders()->with('items.ticketType.event')->latest()->paginate(10);return view('tickets.orders',compact('orders'));}
    public function show(Request $request,Order $order){abort_unless($order->user_id===$request->user()->id,403);$order->load('items.ticketType.event','tickets.ticketType.event');return view('tickets.order',compact('order'));}
    public function store(Request $request,Event $event)
    {
        $data=$request->validate(['ticket_type_id'=>'required|integer|exists:ticket_types,id','quantity'=>'required|integer|min:1|max:10','holder_name'=>'required|string|max:120']);
        abort_unless((int)$event->id===(int)TicketType::findOrFail($data['ticket_type_id'])->event_id,404);
        $rows=DB::select('CALL sp_registrar_ticket(?,?,?,?,?)',[$request->user()->id,$data['ticket_type_id'],$data['quantity'],$data['holder_name'],'ORD-'.strtoupper(Str::random(10))]);
        $order=Order::with('tickets.ticketType.event')->findOrFail($rows[0]->order_id);
        return redirect()->route('orders.show',$order)->with('success','Compra realizada. Tus entradas digitales están listas.');
    }
}
