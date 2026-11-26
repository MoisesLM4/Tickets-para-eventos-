<?php
namespace App\Http\Controllers;
use App\Models\{User,Event,Order,Ticket};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AdminController extends Controller
{
    public function dashboard(){
        $stats=['users'=>User::count(),'events'=>Event::count(),'orders'=>Order::where('status','paid')->count(),'revenue'=>Order::where('status','paid')->sum('total'),'tickets'=>Ticket::count()];
        $recent=Order::with('user')->latest()->take(8)->get(); return view('admin.dashboard',compact('stats','recent'));
    }
    public function users(){return view('admin.users',['users'=>User::latest()->paginate(15)]);}
    public function updateRole(Request $request,User $user){
        $data=$request->validate(['role'=>'required|in:admin,organizer,customer,staff']);
        DB::select('CALL sp_cambiar_rol_usuario(?,?,?)',[$request->user()->id,$user->id,$data['role']]);
        return back()->with('success','Rol actualizado correctamente.');
    }
    public function destroyUser(Request $request,User $user){
        if($user->id===$request->user()->id)return back()->withErrors(['user'=>'No puedes eliminar tu propia cuenta desde el panel.']);
        if($user->role==='admin' && User::where('role','admin')->count()<=1)return back()->withErrors(['user'=>'Debe existir al menos un administrador.']);
        if($user->orders()->exists() || $user->events()->exists())return back()->withErrors(['user'=>'Este usuario tiene historial. Cambia su rol en lugar de eliminarlo.']);
        $user->delete(); return back()->with('success','Usuario eliminado.');
    }
    public function events(){
        $rows=DB::select('CALL sp_listar_eventos(?,?,?)',[null,null,null]);
        $ids=collect($rows)->pluck('id');
        return view('admin.events',['events'=>Event::with('organizer','ticketTypes')->whereIn('id',$ids)->latest()->paginate(15)]);
    }
    public function updateEventStatus(Request $request,Event $event){$data=$request->validate(['status'=>'required|in:draft,published,cancelled,finished']);$event->update($data);return back()->with('success','Estado actualizado correctamente.');}
    public function destroyEvent(Request $request,Event $event){
        DB::select('CALL sp_eliminar_evento_sin_ventas(?,?)',[$event->id,$request->user()->id]);
        return back()->with('success','Evento eliminado definitivamente.');
    }
}
