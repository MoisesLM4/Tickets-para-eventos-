<?php
namespace App\Http\Controllers;
use App\Models\{Event,TicketType};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class OrganizerController extends Controller
{
    public function dashboard(Request $request){
        $rows=DB::select('CALL sp_listar_eventos_organizador(?)',[$request->user()->id]);
        $ids=collect($rows)->pluck('id');
        $events=Event::whereIn('id',$ids)->with('ticketTypes')->latest()->paginate(8);
        $report=DB::select('CALL sp_reporte_ventas_organizador(?)',[$request->user()->id]);
        $sales=collect($report)->sum('tickets_sold');
        return view('organizer.dashboard',compact('events','sales'));
    }
    public function create(){return view('organizer.form',['event'=>new Event(),'ticketTypes'=>collect()]);}
    public function store(Request $request){
        $data=$this->validateEvent($request);$image=$this->processImage($request);unset($data['image_file'],$data['remove_image']);
        $rows=DB::select('CALL sp_crear_evento(?,?,?,?,?,?,?,?,?,?,?,?,?)',[
            $request->user()->id,$data['title'],Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            $data['description'],$data['category'],$data['venue'],$data['city'],$data['address']??null,
            $data['start_at'],$data['end_at']??null,$image,$data['status'],(int)($data['featured']??false)
        ]);
        $event=Event::findOrFail($rows[0]->event_id);$this->saveTicketTypes($event,$request->input('tickets',[]));
        return redirect()->route('organizer.dashboard')->with('success','Evento creado correctamente.');
    }
    public function edit(Request $request,Event $event){$this->authorizeEvent($request,$event);$event->load('ticketTypes');return view('organizer.form',['event'=>$event,'ticketTypes'=>$event->ticketTypes]);}
    public function update(Request $request,Event $event){
        $this->authorizeEvent($request,$event);$data=$this->validateEvent($request);unset($data['image_file'],$data['remove_image']);
        $image=null;
        if($request->hasFile('image_file')){$this->deleteStoredImage($event->image);$image=$this->processImage($request);}
        elseif($request->boolean('remove_image')){$this->deleteStoredImage($event->image);$image='images/events/event-'.random_int(1,8).'.svg';}
        DB::select('CALL sp_editar_evento(?,?,?,?,?,?,?,?,?,?,?,?,?)',[
            $event->id,$request->user()->id,$data['title'],$data['description'],$data['category'],$data['venue'],$data['city'],
            $data['address']??null,$data['start_at'],$data['end_at']??null,$image,$data['status'],(int)($data['featured']??false)
        ]);
        $event->refresh();$this->saveTicketTypes($event,$request->input('tickets',[]));
        return redirect()->route('organizer.dashboard')->with('success','Evento actualizado correctamente.');
    }
    public function changeStatus(Request $request,Event $event){$this->authorizeEvent($request,$event);$data=$request->validate(['status'=>'required|in:draft,published,cancelled,finished']);$event->update($data);return back()->with('success','Estado del evento actualizado a: '.ucfirst($data['status']).'.');}
    public function destroy(Request $request,Event $event){
        $this->authorizeEvent($request,$event);$image=$event->image;
        DB::select('CALL sp_eliminar_evento_sin_ventas(?,?)',[$event->id,$request->user()->id]);
        $this->deleteStoredImage($image);
        return redirect()->route('organizer.dashboard')->with('success','Evento eliminado definitivamente.');
    }
    public function destroyTicketType(Request $request,Event $event,TicketType $ticketType){
        $this->authorizeEvent($request,$event);abort_unless($ticketType->event_id===$event->id,404);
        if($ticketType->sold>0||$ticketType->orderItems()->exists())return back()->withErrors(['ticket'=>'No puedes eliminar este tipo de entrada porque ya tiene ventas.']);
        $ticketType->delete();return back()->with('success','Tipo de entrada eliminado.');
    }
    private function authorizeEvent(Request $request,Event $event):void{abort_unless($event->organizer_id===$request->user()->id||$request->user()->isAdmin(),403);}
    private function validateEvent(Request $request):array{return $request->validate([
        'title'=>'required|string|max:160','description'=>'required|string','category'=>'required|string|max:80','venue'=>'required|string|max:160',
        'city'=>'required|string|max:80','address'=>'nullable|string|max:200','start_at'=>'required|date','end_at'=>'nullable|date|after:start_at',
        'status'=>'required|in:draft,published,cancelled,finished','featured'=>'nullable|boolean','image_file'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096','remove_image'=>'nullable|boolean'
    ]);}
    private function processImage(Request $request):string{if($request->hasFile('image_file'))return 'storage/'.$request->file('image_file')->store('events','public');return 'images/events/event-'.random_int(1,8).'.svg';}
    private function deleteStoredImage(?string $image):void{if($image&&Str::startsWith($image,'storage/events/'))Storage::disk('public')->delete(Str::after($image,'storage/'));}
    private function saveTicketTypes(Event $event,array $tickets):void{
        foreach($tickets as $ticket){if(blank($ticket['name']??''))continue;$payload=['name'=>$ticket['name'],'description'=>$ticket['description']??null,'price'=>max(0,(float)($ticket['price']??0)),'capacity'=>max(1,(int)($ticket['capacity']??100))];
            if(!empty($ticket['id'])){$type=$event->ticketTypes()->find($ticket['id']);if($type){$payload['capacity']=max($type->sold,$payload['capacity']);$type->update($payload);}}
            else $event->ticketTypes()->create($payload);
        }
    }
}
